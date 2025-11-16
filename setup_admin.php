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
    echo json_encode(["status" => "error", "message" => "Database connection failed: " . $conn->connect_error]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = trim($_POST["action"] ?? '');
    
    // CREATE NEW ADMIN
    if ($action === "create") {
        $username = trim($_POST["username"] ?? '');
        $password = trim($_POST["password"] ?? '');
        $email = trim($_POST["email"] ?? '');

        if (!$username || !$password) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Username and password are required."]);
            exit;
        }

        if (strlen($password) < 6) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Password must be at least 6 characters."]);
            exit;
        }

        // Hash the password
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $conn->prepare("INSERT INTO admin_accounts (username, password, email) VALUES (?, ?, ?)");
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Prepare failed: " . $conn->error]);
            exit;
        }

        $stmt->bind_param("sss", $username, $hashedPassword, $email);

        if ($stmt->execute()) {
            echo json_encode([
                "status" => "success",
                "message" => "Admin account created successfully.",
                "username" => $username
            ]);
        } else {
            if ($stmt->errno === 1062) {
                http_response_code(409);
                echo json_encode(["status" => "error", "message" => "Username already exists."]);
            } else {
                http_response_code(500);
                echo json_encode(["status" => "error", "message" => "Failed to create admin: " . $stmt->error]);
            }
        }
        $stmt->close();
    }
    
    // LIST ALL ADMINS
    else if ($action === "list") {
        $stmt = $conn->prepare("SELECT id, username, email, last_login, created_at FROM admin_accounts");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $admins = [];
        while ($row = $result->fetch_assoc()) {
            $admins[] = $row;
        }
        
        echo json_encode([
            "status" => "success",
            "data" => $admins
        ]);
        $stmt->close();
    }
    
    // DELETE ADMIN
    else if ($action === "delete") {
        $adminId = intval($_POST["id"] ?? 0);
        
        if ($adminId <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Invalid admin ID."]);
            exit;
        }
        
        $stmt = $conn->prepare("DELETE FROM admin_accounts WHERE id = ?");
        $stmt->bind_param("i", $adminId);
        
        if ($stmt->execute()) {
            echo json_encode(["status" => "success", "message" => "Admin account deleted."]);
        } else {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Failed to delete admin."]);
        }
        $stmt->close();
    }
    
    // UPDATE PASSWORD
    else if ($action === "update_password") {
        $adminId = intval($_POST["id"] ?? 0);
        $newPassword = trim($_POST["password"] ?? '');
        
        if ($adminId <= 0 || !$newPassword) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Invalid ID or password."]);
            exit;
        }
        
        if (strlen($newPassword) < 6) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Password must be at least 6 characters."]);
            exit;
        }
        
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        
        $stmt = $conn->prepare("UPDATE admin_accounts SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashedPassword, $adminId);
        
        if ($stmt->execute()) {
            echo json_encode(["status" => "success", "message" => "Password updated successfully."]);
        } else {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Failed to update password."]);
        }
        $stmt->close();
    }
    
    else {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Invalid action."]);
    }
    
    $conn->close();
} else {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Invalid request method."]);
}
?>