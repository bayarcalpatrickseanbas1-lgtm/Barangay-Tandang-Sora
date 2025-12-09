<?php
session_start();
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

// ✅ Check if user is active
if ($user['Status'] !== 'Active') {
    header("Location: login.php");
    exit;
}

// ✅ Redirect admins to admin dashboard
if ($user['usertype'] === 'admin') {
    header("Location: admin_dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Barangay Tandang Sora | BAMS - User</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="style.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body>
  <div class="app user-mode">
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
          <span style="font-weight:700" id="user-name-sideba"><?php echo ucfirst(htmlspecialchars($_SESSION['first_name']));?><br></span>
          <span class="small-muted" id="user-email-sideba">
          <?php $email = $user['email'] ?? $user['Email'] ?? null;  // handles both cases
          echo htmlspecialchars($email ?? '—'); ?>             
          </span>
        </div>
        <nav aria-label="Main navigation">
          <a href="#/" data-route="home" class="active">Home</a>
          <a href="#/status" data-route="status">Status</a>
          <a href="#/faq" data-route="faq">FAQ</a>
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
              <div class="small-muted" id="page-subtitle">Barangay Appointment Management System</div>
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
          <button class="btn" id="new-appointment-btn">New Appointment</button>
        </div>
      </div>
      <div id="page-home" class="page">
        <div class="home-stack">
            <div id="admin-stats-container" style="display:none; margin-bottom: 24px;">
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
              <div class="admin-actions"><button data-action="admin-disapprove" class="btn danger">Disapprove</button><button data-action="admin-approve" class="btn success">Approve</button></div>
              <div class="user-actions">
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