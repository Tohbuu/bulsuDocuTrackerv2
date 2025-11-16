<?php
session_start();

// Clear session
session_destroy();
setcookie("PHPSESSID", "", time() - 3600, "/");

// Clear localStorage (handled by JavaScript)
header('Content-Type: application/json');
echo json_encode(["status" => "success", "message" => "Logged out successfully."]);
?>