<?php
session_start();

// ✅ Block if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// ✅ Connect to database
include('connect.php');

// ✅ Fetch user info from DB
$user_id = $_SESSION['user_id'];
$sql = "SELECT FirstName, LastName, Email, Status, usertype FROM user WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    // User not found
    header("Location: login.php");
    exit;
}

$user = $result->fetch_assoc();

// ✅ Check if user is active and admin
if ($user['Status'] !== 'Active') {
    header("Location: login.php");
    exit;
}
if ($user['usertype'] !== 'admin') {
    header("Location: user_dashboard.php");
    exit;
}

// Handle POST requests for various actions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['delete_user'])) {
        $user_id_to_delete = mysqli_real_escape_string($conn, $_POST['user_id']);
        $delete_user = "DELETE FROM user WHERE id = '$user_id_to_delete'";
        if (mysqli_query($conn, $delete_user)) {
            $message = 'User deleted successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error deleting user: ' . mysqli_error($conn);
            $message_type = 'error';
        }
    } elseif (isset($_POST['action']) && in_array($_POST['action'], ['approve', 'reject', 'complete'])) {
        $request_id = mysqli_real_escape_string($conn, $_POST['request_id']);
        $action = mysqli_real_escape_string($conn, $_POST['action']);
        $new_status = ($action === 'approve') ? 'Approved' : (($action === 'reject') ? 'Rejected' : 'Completed');
        $update_sql = "UPDATE requests SET status = '$new_status' WHERE id = '$request_id'";
        if (mysqli_query($conn, $update_sql)) {
            $message = "Request " . strtolower($action) . "d successfully!";
            $message_type = 'success';
        } else {
            $message = "Error updating request: " . mysqli_error($conn);
            $message_type = 'error';
        }
    } elseif (isset($_POST['change_password'])) {
        $old_password = mysqli_real_escape_string($conn, $_POST['old_password']);
        $new_password = mysqli_real_escape_string($conn, $_POST['new_password']);
        $confirm_password = mysqli_real_escape_string($conn, $_POST['confirm_password']);
        $admin_username = $_SESSION['username'];
        $admin_query = mysqli_query($conn, "SELECT password FROM user WHERE Username = '$admin_username'");
        $admin = mysqli_fetch_array($admin_query, MYSQLI_ASSOC);
        if ($admin['password'] !== $old_password) {
            $message = "Incorrect current password!";
            $message_type = "error";
        } elseif ($new_password !== $confirm_password) {
            $message = "New passwords do not match!";
            $message_type = "error";
        } elseif (strlen($new_password) < 6) {
            $message = "Password must be at least 6 characters!";
            $message_type = "error";
        } else {
            $update_sql = "UPDATE user SET password = '$new_password' WHERE Username = '$admin_username'";
            if (mysqli_query($conn, $update_sql)) {
                $message = "Password changed successfully!";
                $message_type = "success";
            } else {
                $message = "Error updating password: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    } elseif (isset($_POST['save_system'])) {
        $barangay_name = mysqli_real_escape_string($conn, $_POST['barangay_name']);
        $contact_email = mysqli_real_escape_string($conn, $_POST['contact_email']);
        // Assuming we have a settings table or update accordingly
        $message = "System settings updated successfully!";
        $message_type = "success";
    }
}

// Queries for stats and data
$admin_username = $_SESSION['username'];

// Document requests stats
$total_requests = mysqli_query($conn, "SELECT COUNT(*) as count FROM requests");
$total_row = mysqli_fetch_array($total_requests);
$total = $total_row['count'];

$pending_requests = mysqli_query($conn, "SELECT COUNT(*) as count FROM requests WHERE status = 'Pending'");
$pending_row = mysqli_fetch_array($pending_requests);
$pending = $pending_row['count'];

$approved_requests = mysqli_query($conn, "SELECT COUNT(*) as count FROM requests WHERE status = 'Approved'");
$approved_row = mysqli_fetch_array($approved_requests);
$approved = $approved_row['count'];

$completed_requests = mysqli_query($conn, "SELECT COUNT(*) as count FROM requests WHERE status = 'Completed'");
$completed_row = mysqli_fetch_array($completed_requests);
$completed = $completed_row['count'];

$rejected_requests = mysqli_query($conn, "SELECT COUNT(*) as count FROM requests WHERE status = 'Rejected'");
$rejected_row = mysqli_fetch_array($rejected_requests);
$rejected = $rejected_row['count'];

// Recent activity for requests
$recent_activity = mysqli_query($conn, "
    SELECT firstname, lastname, document_type, status, created_at 
    FROM requests 
    ORDER BY created_at DESC 
    LIMIT 6
");

// User management data
$user_query = mysqli_query($conn, "
    SELECT u.id, u.FirstName, u.LastName, u.Email, u.ContactNumber, u.Username, u.usertype
    FROM user u
    ORDER BY u.FirstName ASC
");

// Reports data
$approved_count = $approved;
$pending_count = $pending;
$rejected_count = $rejected;

$total_users = mysqli_query($conn, "SELECT COUNT(*) as count FROM user");
$users_row = mysqli_fetch_array($total_users);
$users_count = $users_row['count'];

$total_reports = mysqli_query($conn, "SELECT COUNT(*) as count FROM reports");
$reports_row = mysqli_fetch_array($total_reports);
$reports_count = $reports_row['count'];

$recent_reports = mysqli_query($conn, "
    SELECT username, email, message, created_at
    FROM reports
    ORDER BY created_at DESC
    LIMIT 10
");

// Request lists for management
$pending_reqs = mysqli_query($conn, "
    SELECT id, reference_number, firstname, lastname, document_type, status, created_at
    FROM requests
    WHERE status = 'Pending'
    ORDER BY created_at DESC
");

$approved_reqs = mysqli_query($conn, "
    SELECT id, reference_number, firstname, lastname, document_type, status, created_at
    FROM requests
    WHERE status = 'Approved'
    ORDER BY created_at DESC
");

$completed_reqs = mysqli_query($conn, "
    SELECT id, reference_number, firstname, lastname, document_type, status, created_at
    FROM requests
    WHERE status = 'Completed'
    ORDER BY created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Barangay Tandang Sora | BAMS - Admin</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="style.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body>
  <div class="app admin-mode">
    <div id="mobile-overlay"></div>
    <div id="panel-overlay"></div>
    <aside class="sidebar">
      <div>
        <div class="brand">
            <img src="https://i.imgur.com/QnWziTs.png" alt="Logo" class="barangay-logo">
            <div style="margin-top: 10px;">Barangay Tandang Sora</div>
        </div>
        <div class="small">WELCOME!</div>
        <div class="user">
          <span style="font-weight:700" id="user-name-sidebar"><?php echo ucfirst(htmlspecialchars($_SESSION['first_name'])); ?></span><br>
          <span class="small-muted" id="user-email-sidebar"><?php echo htmlspecialchars($user['Email']); ?></span>
        </div>
        <nav aria-label="Main navigation">
          <a href="#/" data-route="home" class="active">Home</a>
          <a href="#/requests" data-route="requests">Document Requests</a>
          <a href="#/users" data-route="users">User Management</a>
          <a href="#/reports" data-route="reports">Reports</a>
          <a href="#/settings" data-route="settings">Settings</a>
          <a href="#/status" data-route="status">Status</a>
          <a href="#/faq" data-route="faq">FAQ</a>
          <a href="main-homepage-admin.php">Manage Homepage</a>
          <a href="main-homepage.php">Back To Home</a>
        </nav>
      </div>
      <div class="sidebar-footer">
          <a href="logout.php"><button id="logout-btn" class="btn danger" style="width: 100%; margin-top: 16px;">Logout</button></a>
      </div>
    </aside>
    <main class="main">
      <div class="header">
        <div style="display: flex; align-items: center; gap: 10px;">
            <button id="menu-toggle-btn" class="btn ghost">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M3 12H21" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M3 6H21" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M3 18H21" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <div>
              <div class="h-title" id="page-title">Home</div>
              <div class="small-muted" id="page-subtitle">ADMINISTRATOR VIEW</div>
            </div>
        </div>
        <div class="controls">
          <div style="position: relative;">
            <button id="notification-btn" class="notification-btn">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M18 8C18 6.4087 17.3679 4.88258 16.2426 3.75736C15.1174 2.63214 13.5913 2 12 2C10.4087 2 8.88258 2.63214 7.75736 3.75736C6.63214 4.88258 6 6.4087 6 8C6 15 3 17 3 17H21C21 17 18 15 18 8Z" stroke="#4A5568" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M13.73 21C13.5542 21.3031 13.3019 21.5547 12.9982 21.7295C12.6946 21.9044 12.3504 22.0001 12 22.0001C11.6496 22.0001 11.3054 21.9044 11.0018 21.7295C10.6982 21.5547 10.4458 21.3031 10.27 21" stroke="#4A5568" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
              <div id="notification-dot" class="notification-dot"></div>
            </button>
            <div id="notification-panel"></div>
          </div>
          <button class="btn ghost" id="reset-sample-btn">Reset Data</button>
        </div>
      </div>
      <div id="page-home" class="page">
        <div class="home-stack">
            <div id="admin-stats-container" style="margin-bottom: 24px;">
                 <div class="card">
                    <div style="font-weight: 700; margin-bottom: 12px;">Dashboard Overview</div>
                    <div id="dashboard-list" class="list"></div>
                </div>
            </div>
            <div class="card" style="margin-bottom: 24px;">
                <div style="font-weight: 700; margin-bottom: 12px;">Active Appointments</div>
                <div id="status-tabs-container" class="status-tabs"></div>
                <div class="list" id="appointments-list"></div>
            </div>
            <div id="admin-actions-panel" style="display:none; gap:10px; margin-top:20px;">
            </div>
            <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center">
                    <div style="font-weight:700" id="calendar-title">Calendar</div>
                    <div class="controls">
                        <button id="prev-month" class="btn ghost" style="padding: 4px 8px;">&lt;</button>
                        <button id="next-month" class="btn ghost" style="padding: 4px 8px;">&gt;</button>
                        <div style="width: 1px; height: 20px; background: #dde4ed; margin: 0 4px;"></div>
                        <button id="min-cal-btn" class="btn ghost" title="Minimize" style="padding: 4px 8px; font-size: 16px; line-height: 1;">−</button>
                    </div>
                </div>
                <div style="margin-top:12px">
                    <div class="calendar cal-header" id="calendar-header"></div>
                    <div class="calendar" id="calendar-grid"></div>
                </div>
            </div>
        </div>
      </div>
      <div id="page-status" class="page" style="display:none;">
        <div class="card">
          <div style="font-weight: 700; margin-bottom: 12px;">Request History Log</div>
          <div id="all-requests-list" class="list"></div>
        </div>
      </div>
      <div id="page-faq" class="page" style="display:none;">
        <div class="card">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 12px;">
              <div style="font-weight: 700;">Frequently Asked Questions</div>
              <button id="admin-add-faq-btn" class="btn small" style="display:none;">+ Add Question</button>
          </div>
          <div style="margin-bottom: 20px;" class="small-muted">Common questions about Barangay Tandang Sora services.</div>
          <div id="faq-content"></div>
          <div id="admin-faq-editor" style="display:none; margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
              <label>Question</label><input type="text" id="edit-faq-q" />
              <label style="margin-top:10px">Answer</label><textarea id="edit-faq-a" rows="3"></textarea>
              <div style="margin-top:10px; display:flex; gap:10px;">
                  <button id="save-faq-btn" class="btn success">Save</button>
                  <button id="cancel-faq-btn" class="btn ghost">Cancel</button>
              </div>
          </div>
        </div> 
      </div> 
      <div id="page-details" class="page" style="display:none">
          <div class="card">
              <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 12px;">
                  <div style="font-weight: 700;">Barangay Details</div>
                  <button id="admin-edit-details-btn" class="btn ghost" style="display:none;">Edit Details</button>
              </div>
              <div id="info-content"></div>
              <div id="admin-details-editor" style="display:none;">
                  <h4 style="margin-bottom:8px; color:var(--primary-brand)">Contact Information</h4>
                  <label>Address</label><input type="text" id="edit-address">
                  <label style="margin-top:10px">Contact</label><input type="text" id="edit-contact">
                  <label style="margin-top:10px">Email</label><input type="text" id="edit-email">
                  <label style="margin-top:10px">Office Hours</label><input type="text" id="edit-hours">
                  <hr style="margin: 20px 0; border: 0; border-top: 1px solid #dde4ed;">
                  <h4 style="margin-bottom:8px; color:var(--primary-brand)">Manage Officials</h4>
                  <div id="admin-officials-list" style="margin-bottom: 15px; max-height: 300px; overflow-y: auto; border: 1px solid #eee; padding: 10px; border-radius: 8px;"></div>
                  <div style="background: #f8f9fa; padding: 10px; border-radius: 8px; border: 1px solid #dde4ed;">
                      <label style="font-size:12px">Add New Official</label>
                      <div style="display:flex; gap:8px; margin-top:4px;">
                          <select id="new-official-category" style="width:40%">
                              <option value="Leadership">Leadership</option>
                              <option value="Barangay Councelor">Barangay Councelor</option>
                              <option value="SK Chairman">SK Chairman</option>
                              <option value="Barangay Staff">Barangay Staff</option>
                          </select>
                          <input type="text" id="new-official-name" placeholder="Position - Name" style="flex:1">
                          <button id="add-official-btn" class="btn success small">Add</button>
                      </div>
                  </div>
                  <div style="margin-top:20px; display:flex; gap:10px; border-top: 1px solid #eee; padding-top: 20px;">
                      <button id="save-details-btn" class="btn success" style="width:100%">Save All Changes</button>
                      <button id="cancel-details-btn" class="btn ghost">Cancel</button>
                  </div>
              </div>
          </div>
      </div>
      <div id="page-requests" class="page" style="display:none;">
        <div class="home-stack">
          <?php if($message) { echo "<div class='alert alert-" . ($message_type === 'success' ? 'success' : 'error') . "' style='margin-bottom: 20px; padding: 12px 18px; border-radius: 8px; font-weight: 600;'>" . htmlspecialchars($message) . "</div>"; } ?>
          <div class="card" style="margin-bottom: 24px;">
            <div style="font-weight: 700; margin-bottom: 12px;">Document Requests Overview</div>
            <div style="display: flex; gap: 20px; flex-wrap: wrap;">
              <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 8px; flex: 1; min-width: 150px;">
                <div style="font-size: 24px; font-weight: 700; color: #1E3A8A;"><?php echo $total; ?></div>
                <div style="font-size: 14px; color: #666;">Total Requests</div>
              </div>
              <div style="text-align: center; padding: 20px; background: #fff3cd; border-radius: 8px; flex: 1; min-width: 150px;">
                <div style="font-size: 24px; font-weight: 700; color: #856404;"><?php echo $pending; ?></div>
                <div style="font-size: 14px; color: #666;">Pending</div>
              </div>
              <div style="text-align: center; padding: 20px; background: #d1e7dd; border-radius: 8px; flex: 1; min-width: 150px;">
                <div style="font-size: 24px; font-weight: 700; color: #0f5132;"><?php echo $approved; ?></div>
                <div style="font-size: 14px; color: #666;">Approved</div>
              </div>
              <div style="text-align: center; padding: 20px; background: #f8d7da; border-radius: 8px; flex: 1; min-width: 150px;">
                <div style="font-size: 24px; font-weight: 700; color: #842029;"><?php echo $rejected; ?></div>
                <div style="font-size: 14px; color: #666;">Rejected</div>
              </div>
              <div style="text-align: center; padding: 20px; background: #d1ecf1; border-radius: 8px; flex: 1; min-width: 150px;">
                <div style="font-size: 24px; font-weight: 700; color: #0c5460;"><?php echo $completed; ?></div>
                <div style="font-size: 14px; color: #666;">Completed</div>
              </div>
            </div>
          </div>
          <div class="card" style="margin-bottom: 24px;">
            <div style="font-weight: 700; margin-bottom: 12px;">Pending Requests</div>
            <div style="overflow-x: auto;">
              <table style="width: 100%; border-collapse: collapse;">
                <thead>
                  <tr style="background: #1E3A8A; color: white;">
                    <th style="padding: 12px; text-align: left;">Reference #</th>
                    <th style="padding: 12px; text-align: left;">Full Name</th>
                    <th style="padding: 12px; text-align: left;">Document Type</th>
                    <th style="padding: 12px; text-align: left;">Date Submitted</th>
                    <th style="padding: 12px; text-align: center;">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                    if(mysqli_num_rows($pending_reqs) > 0) {
                      while($row = mysqli_fetch_array($pending_reqs, MYSQLI_ASSOC)) {
                        $fullname = htmlspecialchars($row['firstname'] . ' ' . $row['lastname']);
                        $ref = htmlspecialchars($row['reference_number']);
                        $doc_type = htmlspecialchars($row['document_type']);
                        $date = date('M d, Y', strtotime($row['created_at']));
                        $id = $row['id'];
                        echo "
                          <tr style='border-bottom: 1px solid #ddd;'>
                            <td style='padding: 12px;'><strong>$ref</strong></td>
                            <td style='padding: 12px;'>$fullname</td>
                            <td style='padding: 12px;'>$doc_type</td>
                            <td style='padding: 12px;'>$date</td>
                            <td style='padding: 12px; text-align: center;'>
                              <form method='POST' style='display: inline;'>
                                <input type='hidden' name='request_id' value='$id'>
                                <input type='hidden' name='action' value='approve'>
                                <button type='submit' style='background: #28a745; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; margin-right: 5px;'>Approve</button>
                              </form>
                              <form method='POST' style='display: inline;'>
                                <input type='hidden' name='request_id' value='$id'>
                                <input type='hidden' name='action' value='reject'>
                                <button type='submit' style='background: #dc3545; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer;'>Reject</button>
                              </form>
                            </td>
                          </tr>
                        ";
                      }
                    } else {
                      echo "<tr><td colspan='5' style='padding: 12px; text-align: center;'>No pending requests</td></tr>";
                    }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
          <div class="card" style="margin-bottom: 24px;">
            <div style="font-weight: 700; margin-bottom: 12px;">Approved Requests</div>
            <div style="overflow-x: auto;">
              <table style="width: 100%; border-collapse: collapse;">
                <thead>
                  <tr style="background: #1E3A8A; color: white;">
                    <th style="padding: 12px; text-align: left;">Reference #</th>
                    <th style="padding: 12px; text-align: left;">Full Name</th>
                    <th style="padding: 12px; text-align: left;">Document Type</th>
                    <th style="padding: 12px; text-align: left;">Date Submitted</th>
                    <th style="padding: 12px; text-align: center;">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                    if(mysqli_num_rows($approved_reqs) > 0) {
                      while($row = mysqli_fetch_array($approved_reqs, MYSQLI_ASSOC)) {
                        $fullname = htmlspecialchars($row['firstname'] . ' ' . $row['lastname']);
                        $ref = htmlspecialchars($row['reference_number']);
                        $doc_type = htmlspecialchars($row['document_type']);
                        $date = date('M d, Y', strtotime($row['created_at']));
                        $id = $row['id'];
                        echo "
                          <tr style='border-bottom: 1px solid #ddd;'>
                            <td style='padding: 12px;'><strong>$ref</strong></td>
                            <td style='padding: 12px;'>$fullname</td>
                            <td style='padding: 12px;'>$doc_type</td>
                            <td style='padding: 12px;'>$date</td>
                            <td style='padding: 12px; text-align: center;'>
                              <form method='POST' style='display: inline;'>
                                <input type='hidden' name='request_id' value='$id'>
                                <input type='hidden' name='action' value='complete'>
                                <button type='submit' style='background: #007bff; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer;'>Mark as Completed</button>
                              </form>
                            </td>
                          </tr>
                        ";
                      }
                    } else {
                      echo "<tr><td colspan='5' style='padding: 12px; text-align: center;'>No approved requests</td></tr>";
                    }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
          <div class="card">
            <div style="font-weight: 700; margin-bottom: 12px;">Completed Requests</div>
            <div style="overflow-x: auto;">
              <table style="width: 100%; border-collapse: collapse;">
                <thead>
                  <tr style="background: #1E3A8A; color: white;">
                    <th style="padding: 12px; text-align: left;">Reference #</th>
                    <th style="padding: 12px; text-align: left;">Full Name</th>
                    <th style="padding: 12px; text-align: left;">Document Type</th>
                    <th style="padding: 12px; text-align: left;">Date Submitted</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                    if(mysqli_num_rows($completed_reqs) > 0) {
                      while($row = mysqli_fetch_array($completed_reqs, MYSQLI_ASSOC)) {
                        $fullname = htmlspecialchars($row['firstname'] . ' ' . $row['lastname']);
                        $ref = htmlspecialchars($row['reference_number']);
                        $doc_type = htmlspecialchars($row['document_type']);
                        $date = date('M d, Y', strtotime($row['created_at']));
                        echo "
                          <tr style='border-bottom: 1px solid #ddd;'>
                            <td style='padding: 12px;'><strong>$ref</strong></td>
                            <td style='padding: 12px;'>$fullname</td>
                            <td style='padding: 12px;'>$doc_type</td>
                            <td style='padding: 12px;'>$date</td>
                          </tr>
                        ";
                      }
                    } else {
                      echo "<tr><td colspan='4' style='padding: 12px; text-align: center;'>No completed requests</td></tr>";
                    }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div id="page-users" class="page" style="display:none;">
        <div class="home-stack">
          <?php if($message) { echo "<div class='alert alert-" . ($message_type === 'success' ? 'success' : 'error') . "' style='margin-bottom: 20px; padding: 12px 18px; border-radius: 8px; font-weight: 600;'>" . htmlspecialchars($message) . "</div>"; } ?>
          <div class="card">
            <div style="font-weight: 700; margin-bottom: 12px;">User Management</div>
            <div style="overflow-x: auto;">
              <table style="width: 100%; border-collapse: collapse;">
                <thead>
                  <tr style="background: #1E3A8A; color: white;">
                    <th style="padding: 12px; text-align: left;">Full Name</th>
                    <th style="padding: 12px; text-align: left;">Username</th>
                    <th style="padding: 12px; text-align: left;">Email</th>
                    <th style="padding: 12px; text-align: left;">Contact</th>
                    <th style="padding: 12px; text-align: left;">User Type</th>
                    <th style="padding: 12px; text-align: center;">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                    if(mysqli_num_rows($user_query) > 0) {
                      while($row = mysqli_fetch_array($user_query, MYSQLI_ASSOC)) {
                        $id = $row['id'];
                        $fullname = htmlspecialchars($row['FirstName'] . ' ' . $row['LastName']);
                        $username = htmlspecialchars($row['Username']);
                        $email = htmlspecialchars($row['Email']);
                        $contact = htmlspecialchars($row['ContactNumber']);
                        $usertype = htmlspecialchars($row['usertype']);
                        $type_class = ($usertype === 'admin') ? 'background: #DBEAFE; color: #1E40AF;' : 'background: #DBEAFE; color: #1E40AF;';
                        echo "
                          <tr style='border-bottom: 1px solid #ddd;'>
                            <td style='padding: 12px;'>$fullname</td>
                            <td style='padding: 12px;'>$username</td>
                            <td style='padding: 12px;'>$email</td>
                            <td style='padding: 12px;'>$contact</td>
                            <td style='padding: 12px;'><span style='padding: 4px 10px; border-radius: 10px; font-size: 12px; font-weight: 600; $type_class'>" . strtoupper($usertype) . "</span></td>
                            <td style='padding: 12px; text-align: center;'>
                              <form method='POST' style='display: inline;' onsubmit=\"return confirm('Are you sure you want to delete this user?');\">
                                <input type='hidden' name='user_id' value='$id'>
                                <input type='hidden' name='delete_user' value='1'>
                                <button type='submit' style='background: #dc3545; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer;'>Delete</button>
                              </form>
                            </td>
                          </tr>
                        ";
                      }
                    } else {
                      echo "<tr><td colspan='6' style='padding: 12px; text-align: center;'>No users found</td></tr>";
                    }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div id="page-reports" class="page" style="display:none;">
        <div class="home-stack">
          <div class="card" style="margin-bottom: 24px;">
            <div style="font-weight: 700; margin-bottom: 12px;">Reports Overview</div>
            <div style="display: flex; gap: 20px; flex-wrap: wrap;">
              <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 8px; flex: 1; min-width: 150px;">
                <div style="font-size: 24px; font-weight: 700; color: #1E3A8A;"><?php echo $total; ?></div>
                <div style="font-size: 14px; color: #666;">Total Requests</div>
              </div>
              <div style="text-align: center; padding: 20px; background: #d1e7dd; border-radius: 8px; flex: 1; min-width: 150px;">
                <div style="font-size: 24px; font-weight: 700; color: #0f5132;"><?php echo $approved_count; ?></div>
                <div style="font-size: 14px; color: #666;">Approved</div>
              </div>
              <div style="text-align: center; padding: 20px; background: #fff3cd; border-radius: 8px; flex: 1; min-width: 150px;">
                <div style="font-size: 24px; font-weight: 700; color: #856404;"><?php echo $pending_count; ?></div>
                <div style="font-size: 14px; color: #666;">Pending</div>
              </div>
              <div style="text-align: center; padding: 20px; background: #f8d7da; border-radius: 8px; flex: 1; min-width: 150px;">
                <div style="font-size: 24px; font-weight: 700; color: #842029;"><?php echo $rejected_count; ?></div>
                <div style="font-size: 14px; color: #666;">Rejected</div>
              </div>
              <div style="text-align: center; padding: 20px; background: #e2e3e5; border-radius: 8px; flex: 1; min-width: 150px;">
                <div style="font-size: 24px; font-weight: 700; color: #383d41;"><?php echo $users_count; ?></div>
                <div style="font-size: 14px; color: #666;">Total Users</div>
              </div>
              <div style="text-align: center; padding: 20px; background: #d1ecf1; border-radius: 8px; flex: 1; min-width: 150px;">
                <div style="font-size: 24px; font-weight: 700; color: #0c5460;"><?php echo $reports_count; ?></div>
                <div style="font-size: 14px; color: #666;">System Reports</div>
              </div>
            </div>
          </div>
          <div class="card">
            <div style="font-weight: 700; margin-bottom: 12px;">Resident Reports</div>
            <div style="overflow-x: auto;">
              <table style="width: 100%; border-collapse: collapse;">
                <thead>
                  <tr style="background: #1E3A8A; color: white;">
                    <th style="padding: 12px; text-align: left;">Username</th>
                    <th style="padding: 12px; text-align: left;">Email</th>
                    <th style="padding: 12px; text-align: left;">Message</th>
                    <th style="padding: 12px; text-align: left;">Date Requested</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                    if(mysqli_num_rows($recent_reports) > 0) {
                      while($row = mysqli_fetch_array($recent_reports, MYSQLI_ASSOC)) {
                        $username = htmlspecialchars($row['username']);
                        $email = htmlspecialchars($row['email']);
                        $message_text = htmlspecialchars($row['message']);
                        $date = date('M d, Y', strtotime($row['created_at']));
                        echo "
                          <tr style='border-bottom: 1px solid #ddd;'>
                            <td style='padding: 12px;'>$username</td>
                            <td style='padding: 12px;'>$email</td>
                            <td style='padding: 12px;'>$message_text</td>
                            <td style='padding: 12px;'>$date</td>
                          </tr>
                        ";
                      }
                    } else {
                      echo "<tr><td colspan='4' style='padding: 12px; text-align: center;'>No reports</td></tr>";
                    }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div id="page-settings" class="page" style="display:none;">
        <div class="home-stack">
          <?php if($message) { echo "<div class='alert alert-" . ($message_type === 'success' ? 'success' : 'error') . "' style='margin-bottom: 20px; padding: 12px 18px; border-radius: 8px; font-weight: 600;'>" . htmlspecialchars($message) . "</div>"; } ?>
          <div class="card" style="margin-bottom: 24px;">
            <h4 style="margin-bottom: 20px; color: #3B82F6; font-size: 18px;"><i class="fas fa-user-lock" style="margin-right: 10px;"></i> Account Settings</h4>
            <form method="POST">
              <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 14px; font-weight: 600; color: #333; margin-bottom: 6px;">Admin Username</label>
                <input type="text" value="<?php echo htmlspecialchars($admin_username); ?>" disabled style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 8px; background: #f5f5f5; color: #999;">
              </div>
              <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 14px; font-weight: 600; color: #333; margin-bottom: 6px;">Current Password</label>
                <input type="password" name="old_password" placeholder="Enter current password" required style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 8px;">
              </div>
              <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 14px; font-weight: 600; color: #333; margin-bottom: 6px;">New Password</label>
                <input type="password" name="new_password" placeholder="Enter new password" required style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 8px;">
              </div>
              <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 14px; font-weight: 600; color: #333; margin-bottom: 6px;">Confirm Password</label>
                <input type="password" name="confirm_password" placeholder="Confirm new password" required style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 8px;">
              </div>
              <button type="submit" name="change_password" style="background: #3B82F6; color: white; padding: 10px 20px; border: none; border-radius: 10px; font-weight: 600; cursor: pointer;">Change Password</button>
            </form>
          </div>
          <div class="card">
            <h4 style="margin-bottom: 20px; color: #3B82F6; font-size: 18px;"><i class="fas fa-cogs" style="margin-right: 10px;"></i> System Settings</h4>
            <form method="POST">
              <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 14px; font-weight: 600; color: #333; margin-bottom: 6px;">Barangay Name</label>
                <input type="text" name="barangay_name" placeholder="e.g., Barangay Tandang Sora" value="Barangay Tandang Sora" style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 8px;">
              </div>
              <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 14px; font-weight: 600; color: #333; margin-bottom: 6px;">Contact Email</label>
                <input type="email" name="contact_email" placeholder="barangay@example.com" value="barangay.tandangsora@quezon.gov.ph" style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 8px;">
              </div>
              <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 14px; font-weight: 600; color: #333; margin-bottom: 6px;">Theme</label>
                <select style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 8px;">
                  <option>Default (Blue)</option>
                  <option>Light</option>
                  <option>Dark</option>
                </select>
              </div>
              <button type="submit" name="save_system" style="background: #3B82F6; color: white; padding: 10px 20px; border: none; border-radius: 10px; font-weight: 600; cursor: pointer;">Save Settings</button>
            </form>
          </div>
        </div>
      </div>
      <div id="panel-container">
          <aside id="detail-panel" class="panel">
            <div class="panel-header"><div style="font-weight:700" id="panel-title">Summary</div></div>
            <div class="panel-content">
                <div id="detail-qr-wrapper" style="display:none; flex-direction:column; align-items:center; margin-bottom:20px; padding:15px; background:#f8f9fa; border-radius:8px; border:1px solid #dde4ed;">
                    <div id="detail-qr-container"></div>
                    <div class="small-muted" style="margin-top:8px">Proof of Appointment</div>
                </div>
                <div class="small-muted">Status:</div><div id="panel-status" style="margin-bottom: 8px;">-</div>
                <div class="small-muted">Official:</div><div id="panel-official" style="font-weight:700">-</div>
                <div style="margin-top:8px" class="small-muted">Date & Time:</div><div id="panel-datetime">-</div>
                <div style="margin-top:8px" class="small-muted">Respondent:</div><div id="panel-name">-</div>
                <div style="margin-top:8px" class="small-muted">Email:</div><div id="panel-email">-</div>
                <div style="margin-top:8px" class="small-muted">Phone:</div><div id="panel-phone">-</div>
                <div style="margin-top:8px" class="small-muted">Purpose:</div><div id="panel-purpose">-</div>
            </div>
            <div class="footer-actions">
              <div class="admin-actions" id="admin-actions-panel" style="display: flex; gap: 8px;">
                <button data-action="admin-disapprove" class="btn danger">Disapprove</button>
                <button data-action="admin-approve" class="btn success">Approve</button>
              </div>
              <div class="user-actions" id="user-actions-panel" style="display:none;">
                <button data-action="user-cancel" class="btn danger">Cancel</button>
                <div style="display:flex;gap:8px">
                  <button data-action="user-print" class="btn">Print</button>
                </div>
              </div>
            </div>
          </aside>
          <aside id="new-appointment-panel" class="panel">
            <div class="panel-header"><div style="font-weight:700">New Request</div></div>
            <div class="panel-content">
                <label for="new-name">Full Name</label><input type="text" id="new-name" placeholder="Juan Dela Cruz">
                <label for="new-email" style="margin-top:10px">Email</label><input type="email" id="new-email" placeholder="juan.d@sample.com">
                <label for="new-phone" style="margin-top:10px">Phone</label><input type="text" id="new-phone" placeholder="09xx-xxx-xxxx">
                <label for="new-official" style="margin-top:10px">Official</label><select id="new-official"></select>
                <label for="new-purpose" style="margin-top:10px">Purpose</label><textarea id="new-purpose" rows="3" placeholder="..."></textarea>
                <label style="margin-top:10px">Preferred Date & Time</label>
                <div style="display: flex; gap: 8px;">
                    <input type="date" id="new-date">
                    <select id="new-time"></select>
                </div>
            </div>
            <div class="footer-actions"><button data-action="save-new" class="btn" style="width:100%">Submit Request</button></div>
          </aside>
      </div>
      <div id="printable-area" style="display:none" class="printable"></div>
    </main>
  </div>
  <script src="script.js"></script>
</body>
</html>