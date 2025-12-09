<?php
session_start();
include('connect.php');

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header('Location: login.php?msg=login_required');
    exit();
}

$username = $_SESSION['username'];
$user_data = null;

// Fetch user data based on usertype
if ($_SESSION["usertype"] == "admin") {
    $sql = "SELECT * FROM login WHERE username = '$username'";
    $result = mysqli_query($conn, $sql);
    if (!$result || mysqli_num_rows($result) == 0) {
        $sql = "SELECT * FROM admin WHERE Username = '$username'";
        $result = mysqli_query($conn, $sql);
    }
} else {
    $sql = "SELECT * FROM user WHERE Username = '$username'";
    $result = mysqli_query($conn, $sql);
}

if ($result && mysqli_num_rows($result) > 0) {
    $user_data = mysqli_fetch_array($result, MYSQLI_ASSOC);
}

// Profile picture fallback
$profile_pic = $user_data['profile_pic'] ?? 'img/profile-icon.svg';

// Full name logic
$full_name = '';
if (!empty(trim($user_data['FirstName'] ?? '')) || !empty(trim($user_data['LastName'] ?? ''))) {
    $first = trim($user_data['FirstName'] ?? '');
    $last = trim($user_data['LastName'] ?? '');
    $full_name = ucwords($first . ' ' . $last);
} elseif (!empty(trim($user_data['FullName'] ?? ''))) {
    $full_name = ucwords(trim($user_data['FullName']));
} else {
    $full_name = ucwords($_SESSION['username']);
}

// Split first and last name for forms
$name_parts = explode(' ', $full_name);
$first_name = htmlspecialchars($name_parts[0] ?? '');
$last_name = htmlspecialchars(end($name_parts) ?? '');

$address = htmlspecialchars($user_data['Address'] ?? '');
$birthday = htmlspecialchars($user_data['Birthday'] ?? '');
$contact = htmlspecialchars($user_data['ContactNumber'] ?? '');
$email = htmlspecialchars($user_data['Email'] ?? '');

// Calculate age
$age = '';
if (!empty($birthday)) {
    $birthDate = new DateTime($birthday);
    $today = new DateTime('today');
    $age = $birthDate->diff($today)->y;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profile | Barangay Tandang Sora</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root { --sidebar-color: #01497c; --sidebar-hover: #013a63; --accent-text: #1e2b6f; }
* { margin:0; padding:0; box-sizing:border-box; font-family:"Montserrat", sans-serif;}
body { display:flex; height:100vh; background: linear-gradient(to bottom right, #f9fcff, #eef6fb); overflow:hidden; }
.sidebar { width:260px; background-color: var(--sidebar-color); color:white; display:flex; flex-direction:column; align-items:center; padding-top:30px; box-shadow:4px 0 15px rgba(0,0,0,0.15); border-radius:0 20px 20px 0; }
.sidebar img { width:110px; height:110px; object-fit:contain; margin-bottom:10px; }
.sidebar h2 { font-size:18px; margin-bottom:30px; text-align:center; line-height:1.3; }
.sidebar a { text-decoration:none; color:white; width:90%; padding:12px 15px; border-radius:10px; display:flex; align-items:center; gap:12px; margin-bottom:10px; transition:all 0.3s ease; }
.sidebar a:hover { background-color: var(--sidebar-hover); transform: translateX(4px);}
.sidebar a.active { background-color:white; color:var(--sidebar-color); font-weight:700; }
.main { flex:1; padding:40px 60px; overflow-y:auto; }
.header { display:flex; justify-content:space-between; align-items:center; margin-bottom:25px; }
.header h1 { color: var(--sidebar-color); font-size:26px; font-weight:800; }
.profile-container { background-color:white; border-radius:20px; box-shadow:0 6px 18px rgba(0,0,0,0.1); padding:35px 40px; width:100%; max-width:950px; margin:0 auto; }
.profile-header { display:flex; justify-content:space-between; align-items:flex-end; border-bottom:2px solid #e5e7eb; padding-bottom:12px; margin-bottom:25px; }
.profile-header h2 { font-size:28px; color: var(--accent-text); font-weight:800; }
.edit-btn { font-size:14px; color:gray; cursor:pointer; transition: color 0.3s; }
.edit-btn:hover { color:var(--sidebar-color); text-decoration:underline; }
.profile-body { display:flex; flex-wrap:wrap; gap:30px; }
.profile-pic { width:220px; height:250px; background:#e8f1f9; border-radius:15px; display:flex; align-items:center; justify-content:center; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.1); cursor:pointer; position:relative; }
.profile-pic img { width:100%; height:100%; object-fit:cover; }
.profile-details { flex:1; min-width:300px; }
.name-block { border-bottom:2px solid #d1d5db; padding-bottom:10px; margin-bottom:15px; }
.name-block h3 { margin:0; color:#000; font-size:24px; font-weight:700; }
.info-grid { display:grid; gap:12px; }
.info-grid input { padding:12px; border:1.5px solid #d0d7de; border-radius:10px; font-size:15px; transition:border 0.3s; }
.info-grid input:focus { border-color: var(--sidebar-color); outline:none; }
.row { display:flex; gap:12px; }
.row input { flex:1; }
#edit-actions { margin-top:20px; display:none; }
#edit-actions button { padding:10px 20px; border:none; border-radius:5px; cursor:pointer; }
#edit-actions button:first-child { background:#01497c; color:white; }
#edit-actions button:last-child { background:#ccc; color:black; margin-left:10px; }
.success-message { color:green; margin-bottom:15px; }

/* Mobile Responsiveness */
@media (max-width: 768px) {
  .sidebar { width: 250px; }
  .sidebar img { width: 80px; height: 80px; }
  .sidebar h2 { font-size: 16px; margin-bottom: 20px; }
  .sidebar a { padding: 10px 12px; font-size: 13px; }
  .main { padding: 20px 20px; }
  .header h1 { font-size: 22px; }
  .profile-container { padding: 25px 20px; max-width: 100%; }
  .profile-header h2 { font-size: 24px; }
  .edit-btn { font-size: 13px; }
  .profile-body { flex-direction: column; gap: 20px; }
  .profile-pic { width: 180px; height: 200px; }
  .profile-details { min-width: unset; }
  .name-block h3 { font-size: 20px; }
  .info-grid { gap: 10px; }
  .row { flex-direction: column; gap: 8px; }
  .row input { flex: unset; width: 100%; }
  #edit-actions { margin-top: 15px; }
  #edit-actions button { padding: 8px 16px; font-size: 14px; }
}

@media (max-width: 480px) {
  .sidebar { width: 220px; }
  .sidebar img { width: 70px; height: 70px; }
  .sidebar h2 { font-size: 14px; }
  .sidebar a { padding: 8px 10px; font-size: 12px; }
  .main { padding: 15px 15px; }
  .header h1 { font-size: 20px; }
  .profile-container { padding: 20px 15px; border-radius: 15px; }
  .profile-header { padding-bottom: 8px; margin-bottom: 20px; }
  .profile-header h2 { font-size: 22px; }
  .edit-btn { font-size: 12px; }
  .profile-body { gap: 15px; }
  .profile-pic { width: 150px; height: 170px; }
  .name-block { padding-bottom: 8px; margin-bottom: 12px; }
  .name-block h3 { font-size: 18px; }
  .info-grid { gap: 8px; }
  label { font-size: 13px; }
  input { padding: 10px 12px; font-size: 14px; }
  #edit-actions button { padding: 6px 12px; font-size: 13px; }
}
</style>
</head>
<body>
<div class="sidebar">
    <img src="img/tandangSora-logo.svg" alt="Logo">
    <h2>Barangay<br>Tandang Sora</h2>
    <a href="residents-dashboard-page.php"><i class="fa-solid fa-house"></i> Dashboard</a>
    <a href="request.php"><i class="fa-solid fa-file-lines"></i> Request Document</a>
    <a href="track.php"><i class="fa-solid fa-location-arrow"></i> Track Request</a>
    <a href="profile.php" class="active"><i class="fa-solid fa-user"></i> Profile</a>
    <a href="help.php"><i class="fa-solid fa-circle-question"></i> Help</a>
    <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
</div>

<div class="main">
    <div class="header">
        <h1><i class="fa-solid fa-user"></i> Profile</h1>
    </div>

    <div class="profile-container">
        <?php if (isset($_GET['update']) && $_GET['update'] == 'success'): ?>
            <div class="success-message">Profile updated successfully!</div>
        <?php endif; ?>
        <div class="profile-header">
            <h2>Profile Information</h2>
            <div class="edit-btn" onclick="toggleEdit()">Edit Information</div>
        </div>

        <form method="POST" action="profile_update.php" enctype="multipart/form-data">
            <div class="profile-body">
                <div class="profile-pic">
                    <img src="<?php echo $profile_pic; ?>" alt="Profile Picture">
                    <input type="file" name="profile_pic" accept="image/*" style="display:none;" id="profile-pic-input">
                </div>

                <div class="profile-details">
                    <div class="name-block">
                        <h3><?php echo htmlspecialchars($full_name); ?></h3>
                    </div>
                    <div class="info-grid">
                        <div class="row">
                            <input type="text" name="FirstName" value="<?php echo $first_name; ?>" placeholder="First Name" readonly>
                            <input type="text" name="LastName" value="<?php echo $last_name; ?>" placeholder="Last Name" readonly>
                        </div>
                        <input type="text" name="Address" value="<?php echo $address; ?>" placeholder="Address" readonly>
                        <div class="row">
                            <input type="date" name="Birthday" value="<?php echo $birthday; ?>" readonly>
                            <input type="text" placeholder="Age" value="<?php echo $age; ?>" readonly>
                        </div>
                        <input type="text" name="ContactNumber" value="<?php echo $contact; ?>" placeholder="Contact Number" readonly>
                        <input type="email" name="Email" value="<?php echo $email; ?>" placeholder="Email" readonly>
                    </div>
                    <div id="edit-actions">
                        <button type="submit">Save Changes</button>
                        <button type="button" onclick="toggleEdit()">Cancel</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function toggleEdit() {
    const inputs = document.querySelectorAll('.info-grid input');
    const actions = document.getElementById('edit-actions');
    const isReadonly = inputs[0].hasAttribute('readonly');

    inputs.forEach(input => {
        if(isReadonly) input.removeAttribute('readonly');
        else input.setAttribute('readonly', true);
    });

    actions.style.display = isReadonly ? 'block' : 'none';
}

// Profile picture preview
document.querySelector('.profile-pic').addEventListener('click', () => {
    document.getElementById('profile-pic-input').click();
});
document.getElementById('profile-pic-input').addEventListener('change', function(event) {
    const file = event.target.files[0];
    if(file){
        const reader = new FileReader();
        reader.onload = e => {
            document.querySelector('.profile-pic img').src = e.target.result;
        };
        reader.readAsDataURL(file);
    }
});
</script>
</body>
</html>
