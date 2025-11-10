<?php
require_once 'config.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);
$request_uri = $_SERVER['REQUEST_URI'];
$parts = explode('/', trim($request_uri, '/'));
$id = null;
foreach ($parts as $part) {
    if (is_numeric($part)) {
        $id = intval($part);
        break;
    }
}
switch ($method) {
    case 'GET':
        if ($id) {
            $result = $conn->query("SELECT * FROM users WHERE id = $id");
            $data = $result->fetch_assoc();
            echo json_encode($data ?: ["message" => "User not found"]);
        } else {
            $result = $conn->query("SELECT * FROM users");
            $users = [];
            while ($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
            echo json_encode($users);
        }
        break;

    case 'POST':
        if (!empty($input['username']) && !empty($input['email']) && !empty($input['password'])) {
            $username = $conn->real_escape_string($input['username']);
            $email = $conn->real_escape_string($input['email']);
            $password_hash = password_hash($input['password'], PASSWORD_BCRYPT);

            $sql = "INSERT INTO users (username, email, password_hash) VALUES ('$username', '$email', '$password_hash')";
            if ($conn->query($sql)) {
                echo json_encode(["status" => "success", "message" => "User created successfully"]);
            } else {
                echo json_encode(["status" => "error", "message" => $conn->error]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Missing required fields"]);
        }
        break;

    case 'PUT':
        if ($id) {
            $updates = [];

            if (!empty($input['username'])) $updates[] = "username = '{$conn->real_escape_string($input['username'])}'";
            if (!empty($input['email'])) $updates[] = "email = '{$conn->real_escape_string($input['email'])}'";
            if (!empty($input['password'])) $updates[] = "password_hash = '" . password_hash($input['password'], PASSWORD_BCRYPT) . "'";

            if (count($updates) > 0) {
                $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = $id";
                if ($conn->query($sql)) {
                    echo json_encode(["status" => "success", "message" => "User updated successfully"]);
                } else {
                    echo json_encode(["status" => "error", "message" => $conn->error]);
                }
            } else {
                echo json_encode(["status" => "error", "message" => "No data to update"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "User ID required"]);
        }
        break;

    case 'DELETE':
        if ($id) {
            $sql = "DELETE FROM users WHERE id = $id";
            if ($conn->query($sql)) {
                echo json_encode(["status" => "success", "message" => "User deleted successfully"]);
            } else {
                echo json_encode(["status" => "error", "message" => $conn->error]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "User ID required"]);
        }
        break;

    default:
        echo json_encode(["status" => "error", "message" => "Invalid HTTP method"]);
        break;
}
?>
