<?php
session_start();
session_unset();
session_destroy();

// Prevent cache issues after logout
header("Cache-Control: no-cache, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

header("Location: main-homepage.php");
exit();
?>
