<?php
session_start();

header('Content-Type: application/json');

// Check if user is authenticated
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_token'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Not authenticated.", "authenticated" => false]);
    exit;
}

echo json_encode([
    "status" => "success",
    "authenticated" => true,
    "username" => $_SESSION['admin_username'] ?? 'Admin'
]);
?>