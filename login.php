<?php
require 'db.php';
header("Content-Type: application/json");

$data = json_decode(file_get_contents("php://input"), true);

$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$role = $data['role'] ?? 'user';

// Validate input
if (!$email || !$password) {
    echo json_encode(["success" => false, "message" => "Email and password required"]);
    exit;
}

// Check if admin email is valid
if ($role === 'admin' && !str_ends_with($email, '@smartbuy.com')) {
    echo json_encode(["success" => false, "message" => "Admin access requires @smartbuy.com email"]);
    exit;
}

// Check user credentials
$stmt = $conn->prepare("SELECT id, fullname, password, role FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();

    if (password_verify($password, $user['password'])) {
        if ($user['role'] !== $role) {
            echo json_encode(["success" => false, "message" => "Incorrect role selected"]);
        } else {
            echo json_encode([
                "success" => true,
                "message" => "Login successful!",
                "user_id" => $user['id'],
                "fullname" => $user['fullname'],
                "role" => $user['role']
            ]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "Invalid password"]);
    }
} else {
    echo json_encode(["success" => false, "message" => "User not found"]);
}

$stmt->close();
$conn->close();
?>
