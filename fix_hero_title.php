<?php
include('connect.php');

$sql = "UPDATE homepage_content SET title = 'TANDANG SORA' WHERE section = 'hero_title'";
if ($conn->query($sql) === TRUE) {
    echo "Hero title updated successfully.";
} else {
    echo "Error updating record: " . $conn->error;
}
$conn->close();
?>
