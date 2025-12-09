<?php
include('includes/session_check.php');
include('connect.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_SESSION['username'];

    // Validate and sanitize inputs
    $firstName = trim($_POST['FirstName'] ?? '');
    $lastName = trim($_POST['LastName'] ?? '');
    $address = trim($_POST['Address'] ?? '');
    $birthday = $_POST['Birthday'] ?? '';
    $contact = trim($_POST['ContactNumber'] ?? '');
    $email = trim($_POST['Email'] ?? '');

    // Basic validation for fields only if they are provided, to support partial updates
    if (isset($_POST['FirstName']) && empty($firstName)) {
        die("First Name cannot be empty.");
    }
    if (isset($_POST['LastName']) && empty($lastName)) {
        die("Last Name cannot be empty.");
    }
    if (isset($_POST['Address']) && empty($address)) {
        die("Address cannot be empty.");
    }
    if (isset($_POST['Birthday']) && empty($birthday)) {
        die("Birthday cannot be empty.");
    }
    if (isset($_POST['ContactNumber']) && empty($contact)) {
        die("Contact Number cannot be empty.");
    }
    if (isset($_POST['Email']) && empty($email)) {
        die("Email cannot be empty.");
    }

    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Invalid email format.");
    }

    if (!empty($contact) && !preg_match('/^\+?[0-9]{7,15}$/', $contact)) {
        die("Invalid contact number format.");
    }

    // Handle profile picture upload if provided
    $profilePicPath = null;
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['profile_pic']['tmp_name'];
        $fileName = basename($_FILES['profile_pic']['name']);
        $fileSize = $_FILES['profile_pic']['size'];
        $fileType = $_FILES['profile_pic']['type'];

        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
        $maxSize = 2 * 1024 * 1024; // 2MB

        if (!in_array($fileType, $allowedTypes)) {
            die("Only JPG, JPEG, PNG images are allowed.");
        }

        if ($fileSize > $maxSize) {
            die("File size exceeds 2MB.");
        }

        $uploadDir = 'uploads/profiles/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $ext = pathinfo($fileName, PATHINFO_EXTENSION);
        $newFileName = $username . '_profile.' . $ext;
        $destPath = $uploadDir . $newFileName;

        if (move_uploaded_file($fileTmpPath, $destPath)) {
            $profilePicPath = $destPath;
        } else {
            die("Error uploading the profile picture.");
        }
    }

    // Determine table based on usertype
    $table = ($_SESSION['usertype'] == 'admin') ? 'admin' : 'user';

    // Prepare SQL update statement
    if ($profilePicPath) {
        $sql = "UPDATE $table SET FirstName = ?, LastName = ?, Address = ?, Birthday = ?, ContactNumber = ?, Email = ?, profile_pic = ? WHERE Username = ?";
    } else {
        $sql = "UPDATE $table SET FirstName = ?, LastName = ?, Address = ?, Birthday = ?, ContactNumber = ?, Email = ? WHERE Username = ?";
    }

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Database prepare error: " . htmlspecialchars($conn->error));
    }

    if ($profilePicPath) {
        $stmt->bind_param('ssssssss', $firstName, $lastName, $address, $birthday, $contact, $email, $profilePicPath, $username);
    } else {
        $stmt->bind_param('sssssss', $firstName, $lastName, $address, $birthday, $contact, $email, $username);
    }

    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();

        // Update session variables to reflect First Name and Last Name
        $_SESSION['first_name'] = $firstName;
        $_SESSION['last_name'] = $lastName;

        header("Location: profile.php?update=success");
        exit;
    } else {
        die("Update failed: " . htmlspecialchars($stmt->error));
    }
} else {
    header("Location: profile.php");
    exit;
}
?>
