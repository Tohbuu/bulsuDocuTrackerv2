<?php
session_start();

header('Content-Type: application/json');

$host = "sql100.infinityfree.com";
$db   = "if0_39606867_bulsu_docu_tracker";
$user = "if0_39606867";
$pass = "JsfJmMbmffxwzYV";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database connection failed."]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? '');
    $password = trim($_POST["password"] ?? '');

    if (!$username || !$password) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Username and password are required."]);
        exit;
    }

    // Query admin account (create this table in your database)
    $stmt = $conn->prepare("SELECT id, password FROM admin_accounts WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows !== 1) {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Invalid username or password."]);
        $stmt->close();
        $conn->close();
        exit;
    }

    $stmt->bind_result($adminId, $hashedPassword);
    if (!$stmt->fetch() || is_null($hashedPassword)) {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Invalid username or password."]);
        $stmt->close();
        $conn->close();
        exit;
    }

    // Verify password
    if (!password_verify($password, $hashedPassword)) {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Invalid username or password."]);
        $stmt->close();
        $conn->close();
        exit;
    }

    // Generate session token
    $token = bin2hex(random_bytes(32));
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['admin_username'] = $username;
    $_SESSION['admin_token'] = $token;

    // Store token in database (optional, for added security)
    $stmtToken = $conn->prepare("UPDATE admin_accounts SET last_login = NOW() WHERE id = ?");
    $stmtToken->bind_param("i", $adminId);
    $stmtToken->execute();
    $stmtToken->close();

    echo json_encode([
        "status" => "success",
        "message" => "Login successful.",
        "token" => $token
    ]);

    $stmt->close();
    $conn->close();
} else {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Invalid request method."]);
}
?>