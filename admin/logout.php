<?php
/**
 * admin/logout.php - Admin Logout handler
 */
session_start();
session_destroy();
header("Location: login.php");
exit;
