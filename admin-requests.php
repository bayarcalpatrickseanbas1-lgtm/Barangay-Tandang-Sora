<?php include('connect.php');

if(!isset($_SESSION['username']) || $_SESSION['usertype'] != 'admin') {
    header("Location: C.php");
    exit();
}

$admin_username = $_SESSION['username'];

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $request_id = mysqli_real_escape_string($conn, $_POST['request_id']);
    $action = mysqli_real_escape_string($conn, $_POST['action']);

    if($action === 'complete') {
        $new_status = 'Completed';
    } else {
        $new_status = ($action === 'approve') ? 'Approved' : 'Rejected';
    }

    $update_sql = "UPDATE requests SET status = '$new_status' WHERE id = '$request_id'";

    if(mysqli_query($conn, $update_sql)) {
        $success_msg = "Request " . strtolower($action) . "d successfully!";
    } else {
        $error_msg = "Error updating request: " . mysqli_error($conn);
    }
}

$pending_requests = mysqli_query($conn, "
    SELECT id, reference_number, firstname, lastname, document_type, status, created_at
    FROM requests
    WHERE status = 'Pending'
    ORDER BY created_at DESC
");

$approved_requests = mysqli_query($conn, "
    SELECT id, reference_number, firstname, lastname, document_type, status, created_at
    FROM requests
    WHERE status = 'Approved'
    ORDER BY created_at DESC
");

$completed_requests = mysqli_query($conn, "
    SELECT id, reference_number, firstname, lastname, document_type, status, created_at
    FROM requests
    WHERE status = 'Completed'
    ORDER BY created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document Requests - Admin | Barangay Tandang Sora</title>
  <link rel="icon" href="img/logo.png" type="image/png">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
:root {
  --primary-color: #1E3A8A;
  --primary-dark: #1E40AF;
  --highlight-color: #3B82F6;
  --bg-gradient: linear-gradient(to bottom right, #E0F2FE, #BFDBFE);
  --card-bg: #ffffff;
  --card-shadow: rgba(0,0,0,0.1);
  --btn-hover: #2563EB;
}

/* GLOBAL */
* { margin:0; padding:0; box-sizing:border-box; font-family:"Montserrat", sans-serif; }
body { background: var(--bg-gradient); display:flex; flex-direction: column; }

hr {
  margin: 0 30px;
  border: none;
  border-top: 1px solid #ddd;
}

/* TOP HEADER */
.top-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 15px 40px;
  background: white;
  box-shadow: 0 2px 10px rgba(0,0,0,0.1);
  border-bottom: 3px solid var(--highlight-color);
}

.logo {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  border: 3px solid var(--highlight-color);
}

.header-left { display: flex; align-items: center; gap: 15px; }
.header-text p { font-size: 12px; color: var(--primary-dark); line-height: 1.3; }
.header-text h2 { color: var(--primary-dark); font-size: 20px; }

.admin-username { color: var(--primary-dark); font-weight: 600; font-size: 14px; }

.logout-link {
  background: var(--highlight-color);
  color: white;
  padding: 8px 18px;
  border-radius: 20px;
  text-decoration: none;
  transition: 0.3s;
  font-weight: 600;
  font-size: 13px;
}
.logout-link:hover { background: var(--btn-hover); }

/* SIDEBAR */
.main-container { display: flex; margin: 0; }

.sidebar {
  width: 220px;
  background: linear-gradient(180deg, #1E3A8A, #3B82F6);
  color: white;
  min-height: 100vh;
  padding-top: 40px;
  border-radius: 0 15px 15px 0;
  box-shadow: 4px 0 15px rgba(0,0,0,0.1);
  position: sticky;
  top: 0;
}

.admin-profile { display: flex; flex-flow: column; align-items: center; margin-bottom: 20px; }
.profile-image { width: 70px; height: 70px; border-radius: 100px; border: 2px solid white; }
.admin-profile h3 { margin-top: 10px; font-size: 16px; color: white; }

.sidebar a {
  display: block;
  padding: 12px 15px;
  margin-left: 10px;
  text-decoration: none;
  text-align: right;
  color: white;
  border-radius: 8px 0 0 8px;
  transition: 0.3s;
  font-size: 14px;
}

.sidebar a.active,
.sidebar a:hover {
  background: #DBEAFE;
  color: var(--highlight-color);
  transform: translateX(6px);
  box-shadow: inset 5px 0 0 var(--highlight-color);
}

/* DASHBOARD CONTENT */
.dashboard { flex: 1; padding: 40px; }
.dashboard h3 { color: var(--primary-dark); margin-bottom: 20px; font-size: 22px; }

.dashboard-content {
  background: var(--card-bg);
  border-radius: 15px;
  padding: 20px;
  box-shadow: 0 10px 25px var(--card-shadow);
  width: 100%;
}

/* ALERTS */
.alert-success {
  background: #DBEAFE;
  border: 1px solid #93C5FD;
  color: #1E3A8A;
  padding: 12px 18px;
  border-radius: 10px;
  font-weight: 600;
  margin-bottom: 20px;
}

.alert-error {
  background: #fde2e2;
  border: 1px solid #ffb3b3;
  color: #8a1f1f;
  padding: 12px 18px;
  border-radius: 10px;
  font-weight: 600;
  margin-bottom: 20px;
}

/* TABLES */
.card-table {
  background: var(--card-bg);
  border-radius: 20px;
  box-shadow: 0 10px 25px var(--card-shadow);
  overflow: hidden;
  margin-bottom: 30px;
}

table { width: 100%; border-collapse: collapse; }
th {
  background: var(--primary-color);
  color: white;
  padding: 12px;
  font-weight: 600;
}
td { padding: 12px; text-align: center; background: white; border-bottom: 1px solid #ddd; }
tr:nth-child(even) { background: #F3F8FF; }

/* BUTTONS */
.action-btn {
  padding: 6px 12px;
  border-radius: 12px;
  font-size: 13px;
  color: white;
  border: none;
  cursor: pointer;
  transition: 0.3s;
  font-weight: 600;
}

.approve { background: var(--primary-color); }
.approve:hover { background: var(--btn-hover); }

.reject { background: #d9534f; }
.reject:hover { background: #b02a2a; }

/* MODAL */
.modal { 
  display: none; 
  position: fixed; 
  z-index: 1000; 
  left: 0; top: 0; 
  width: 100%; height: 100%; 
  background: rgba(0,0,0,0.5); 
}

.modal-content {
  background: white;
  padding: 25px;
  border-radius: 12px;
  width: 90%;
  max-width: 400px;
  margin: 10% auto;
  box-shadow: 0 5px 20px rgba(0,0,0,0.3);
}

.modal-btn-confirm {
  background: var(--highlight-color);
  color: white;
}
.modal-btn-confirm:hover { background: var(--btn-hover); }

/* FOOTER */
.footer {
  background: white;
  padding: 20px 40px;
  border-top: 3px solid var(--highlight-color);
}

.footer-left h3 { color: var(--primary-dark); }
.footer-bottom {
  border-top: 1px solid #93C5FD;
  padding-top: 15px;
  font-size: 12px;
  color: var(--primary-dark);
}

  </style>
</head>
<body>

  <header class="top-header">
    <div class="header-left">
      <img src="img/tandangSora-logo.svg" alt="Barangay Logo" class="logo">
      <div class="header-text">
        <p>REPUBLIC OF THE PHILIPPINES<br>
        NATIONAL CAPITAL REGION<br>
        QUEZON CITY</p>
        <h2>BARANGAY TANDANG SORA</h2>
      </div>
    </div>
    <div class="header-right">
      <span class="admin-username">Admin: <?php echo htmlspecialchars($admin_username); ?></span>
      <a href="logout.php" class="logout-link">Logout</a>
    </div>
  </header>
<hr>

  <main class="main-container">
    <aside class="sidebar">
        <div class="admin-profile">
          <img src="img/tandangSora-logo.svg" class="profile-image" alt="Admin Profile">
          <h3>ADMIN</h3>
        </div>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin-users.php">User Management</a>
        <a href="admin-requests.php" class="active">Document Requests</a>
        <a href="admin-reports.php">Reports</a>
        <a href="admin-settings.php">Settings</a>
    </aside>

    <section class="dashboard">
      <h3>DOCUMENT REQUESTS</h3>
      <div class="dashboard-content">

        <?php if(isset($success_msg)) { echo "<div class='alert alert-success'>" . htmlspecialchars($success_msg) . "</div>"; } ?>
        <?php if(isset($error_msg)) { echo "<div class='alert alert-error'>" . htmlspecialchars($error_msg) . "</div>"; } ?>

        <div class="section-heading">Pending Requests</div>
        <div class="card-table">
          <table>
            <thead>
              <tr>
                <th>Reference #</th>
                <th>Full Name</th>
                <th>Document Type</th>
                <th>Status</th>
                <th>Date Submitted</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php
                if(mysqli_num_rows($pending_requests) > 0) {
                  while($row = mysqli_fetch_array($pending_requests, MYSQLI_ASSOC)) {
                    $fullname = htmlspecialchars($row['firstname'] . ' ' . $row['lastname']);
                    $ref = htmlspecialchars($row['reference_number']);
                    $doc_type = htmlspecialchars($row['document_type']);
                    $date = date('M d, Y', strtotime($row['created_at']));
                    $id = $row['id'];
                    
                    echo "
                      <tr>
                        <td><strong>$ref</strong></td>
                        <td>$fullname</td>
                        <td>$doc_type</td>
                        <td>Pending</td>
                        <td>$date</td>
                        <td>
                          <button class='action-btn approve' onclick=\"openModal($id, 'approve')\">Approve</button>
                          <button class='action-btn reject' onclick=\"openModal($id, 'reject')\">Reject</button>
                        </td>
                      </tr>
                    ";
                  }
                } else {
                  echo "<tr><td colspan='6'>No pending requests</td></tr>";
                }
              ?>
            </tbody>
          </table>
        </div>

        <div class="section-heading">Approved Requests</div>
        <div class="card-table">
          <table>
            <thead>
              <tr>
                <th>Reference #</th>
                <th>Full Name</th>
                <th>Document Type</th>
                <th>Status</th>
                <th>Date Submitted</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php
                if(mysqli_num_rows($approved_requests) > 0) {
                  while($row = mysqli_fetch_array($approved_requests, MYSQLI_ASSOC)) {
                    $fullname = htmlspecialchars($row['firstname'] . ' ' . $row['lastname']);
                    $ref = htmlspecialchars($row['reference_number']);
                    $doc_type = htmlspecialchars($row['document_type']);
                    $date = date('M d, Y', strtotime($row['created_at']));
                    $id = $row['id'];

                    echo "
                      <tr>
                        <td><strong>$ref</strong></td>
                        <td>$fullname</td>
                        <td>$doc_type</td>
                        <td>Approved</td>
                        <td>$date</td>
                        <td>
                          <button class='action-btn approve' onclick=\"openModal($id, 'complete')\">Mark as Completed</button>
                        </td>
                      </tr>
                    ";
                  }
                } else {
                  echo "<tr><td colspan='6'>No approved requests</td></tr>";
                }
              ?>
            </tbody>
          </table>
        </div>

        <div class="section-heading">Completed Requests</div>
        <div class="card-table">
          <table>
            <thead>
              <tr>
                <th>Reference #</th>
                <th>Full Name</th>
                <th>Document Type</th>
                <th>Status</th>
                <th>Date Submitted</th>
              </tr>
            </thead>
            <tbody>
              <?php
                if(mysqli_num_rows($completed_requests) > 0) {
                  while($row = mysqli_fetch_array($completed_requests, MYSQLI_ASSOC)) {
                    $fullname = htmlspecialchars($row['firstname'] . ' ' . $row['lastname']);
                    $ref = htmlspecialchars($row['reference_number']);
                    $doc_type = htmlspecialchars($row['document_type']);
                    $date = date('M d, Y', strtotime($row['created_at']));

                    echo "
                      <tr>
                        <td><strong>$ref</strong></td>
                        <td>$fullname</td>
                        <td>$doc_type</td>
                        <td>Completed</td>
                        <td>$date</td>
                      </tr>
                    ";
                  }
                } else {
                  echo "<tr><td colspan='5'>No completed requests</td></tr>";
                }
              ?>
            </tbody>
          </table>
        </div>

      </div>
    </section>
  </main>

<hr>
  <footer class="footer">
    <div class="footer-top">
      <div class="footer-left">
        <h3>BARANGAY TANDANG SORA</h3>
        <p>116 Mindanao Avenue, Tandang Sora Barangay Hall, Quezon City, Philippines</p>
        <p>Hotline: 09295132453 | Emergency: 911</p>
      </div>
    </div>
    <div class="footer-bottom">
      <p>ALL RIGHTS RESERVED. 2025</p>
    </div>
  </footer>

  <div id="confirmModal" class="modal">
    <div class="modal-content">
      <div class="modal-header" id="modalTitle">Confirm Action</div>
      <p id="modalMessage"></p>
      <form id="actionForm" method="POST">
        <input type="hidden" name="request_id" id="requestId">
        <input type="hidden" name="action" id="actionType">
        <div class="modal-buttons">
          <button type="button" class="modal-btn modal-btn-cancel" onclick="closeModal()">Cancel</button>
          <button type="submit" class="modal-btn modal-btn-confirm">Confirm</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function openModal(requestId, action) {
      const modal = document.getElementById('confirmModal');
      const title = document.getElementById('modalTitle');
      const message = document.getElementById('modalMessage');
      const reqIdInput = document.getElementById('requestId');
      const actionInput = document.getElementById('actionType');

      let actionText = '';
      if (action === 'approve') {
        actionText = 'APPROVE';
      } else if (action === 'reject') {
        actionText = 'REJECT';
      } else if (action === 'complete') {
        actionText = 'MARK AS COMPLETED';
      }

      title.textContent = `Confirm ${actionText}`;
      message.textContent = `Are you sure you want to ${action} this request?`;

      reqIdInput.value = requestId;
      actionInput.value = action;

      modal.style.display = 'block';
    }
    
    function closeModal() {
      document.getElementById('confirmModal').style.display = 'none';
    }
    
    window.onclick = function(event) {
      const modal = document.getElementById('confirmModal');
      if (event.target == modal) {
        modal.style.display = 'none';
      }
    }
  </script>

</body>
</html>