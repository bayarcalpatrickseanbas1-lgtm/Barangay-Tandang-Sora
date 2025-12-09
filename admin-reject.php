<?php
include("connect.php");
include("session_check.php");

if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);

    // Update request status to Denied and set Payment/Service to Denied
    $sql = "UPDATE requests SET status = 'Denied', Payment = 'Denied', Service = 'Denied' WHERE id = '$id'";

    if (mysqli_query($conn, $sql)) {
        echo "<script type='text/javascript'>alert('Request Denied!'); window.location.href = 'admin-all-requests.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
} else {
    header("Location: admin-all-requests.php");
    exit();
}
?>
