<?php
/**
 * LOGOUT
 */

session_start();

// Destroy session
session_destroy();

// Redirect ke login
header("Location: pages/login.php?success=Anda telah logout");
exit();
?>