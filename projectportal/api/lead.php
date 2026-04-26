<?php
header('Content-Type: application/json');
require_once '../config.php';

// CORS (если нужно)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, X-API-Key");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$api_key = $_SERVER['HTTP_X_API_KEY'] ?? '';
if ($api_key !== 'your_secret_key_here') {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid API key']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

// Экранируем все поля
$name = $mysqli->real_escape_string($data['name'] ?? '');
$email = $mysqli->real_escape_string($data['email'] ?? '');
$phone = $mysqli->real_escape_string($data['phone'] ?? '');
$service_type = $mysqli->real_escape_string($data['service_type'] ?? '');
$object_type = $mysqli->real_escape_string($data['object_type'] ?? '');
$floors = $mysqli->real_escape_string($data['floors'] ?? '');
$area = $mysqli->real_escape_string($data['area'] ?? '');
$documentation = $mysqli->real_escape_string($data['documentation'] ?? '');
$deadline = $mysqli->real_escape_string($data['deadline'] ?? '');
$additional_info = $mysqli->real_escape_string($data['additional_info'] ?? '');
$callback_url = $mysqli->real_escape_string($data['callback_url'] ?? '');
$message = $mysqli->real_escape_string($data['message'] ?? ($additional_info ?: ''));

$sql = "INSERT INTO leads (name, email, phone, service_type, object_type, floors, area, documentation, deadline, additional_info, callback_url, message, processed) 
        VALUES ('$name', '$email', '$phone', '$service_type', '$object_type', '$floors', '$area', '$documentation', '$deadline', '$additional_info', '$callback_url', '$message', 0)";

if ($mysqli->query($sql)) {
    echo json_encode(['status' => 'ok', 'lead_id' => $mysqli->insert_id]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $mysqli->error]);
}