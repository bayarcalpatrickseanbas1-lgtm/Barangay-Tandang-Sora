<?php
include('connect.php');

$username = $_SESSION['username'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_pic'])) {
    $errors = [];
    $allowed_ext = ['jpg', 'jpeg', 'png'];
    $max_size = 2 * 1024 * 1024; // 2MB

    $file = $_FILES['profile_pic'];
    $filename = $file['name'];
    $filetmp = $file['tmp_name'];
    $filesize = $file['size'];
    $fileerror = $file['error'];
    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    // Validate file extension
    if (!in_array($file_ext, $allowed_ext)) {
        $errors[] = "Invalid file type. Only JPG, JPEG, and PNG allowed.";
    }

    // Validate file size
    if ($filesize > $max_size) {
        $errors[] = "File size exceeds 2MB limit.";
    }

    // Check for errors during upload
    if ($fileerror !== 0) {
        $errors[] = "There was an error uploading the file.";
    }

    if (empty($errors)) {
        $upload_dir = "uploads/profiles/";
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $newfilename = $username . '_' . uniqid() . '.' . $file_ext;
        $target = $upload_dir . $newfilename;

        if (move_uploaded_file($filetmp, $target)) {
            $update_sql = "UPDATE user SET profile_pic = ? WHERE Username = ?";
            $stmt = $conn->prepare($update_sql);
            if ($stmt === false) {
                $errors[] = "Database statement preparation failed: " . $conn->error;
            } else {
                $stmt->bind_param('ss', $target, $username);
                $exec_result = $stmt->execute();
                if ($exec_result) {
                    $_SESSION['profile_pic'] = $target;
                    error_log("Profile picture updated successfully for user: " . $username);
                    header("Location: profile.php?upload=success");
                    exit;
                } else {
                    $errors[] = "Failed to update profile picture in database: " . $stmt->error;
                    error_log("Database execute error: " . $stmt->error);
                }
                $stmt->close();
            }
        } else {
            $errors[] = "Failed to move uploaded file.";
            error_log("Failed to move uploaded file for user: " . $username);
        }
    }
}

if (!empty($errors)): ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Upload Error</title>
</head>
<body>
<h3>Errors uploading profile picture:</h3>
<ul>
<?php foreach ($errors as $err): ?>
<li><?php echo htmlspecialchars($err); ?></li>
<?php endforeach; ?>
</ul>
<a href="profile.php">Go back to Profile</a>
</body>
</html>
<?php endif; ?>
