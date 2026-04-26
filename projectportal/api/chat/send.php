<?php
header('Content-Type: application/json');
require_once '../../config.php';
session_start();

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

$project_id = (int)($input['project_id'] ?? 0);
$lead_id    = (int)($input['lead_id'] ?? 0);
$message = trim($input['message'] ?? '');
$client_token = $input['client_token'] ?? '';

if ((!$project_id && !$lead_id) || !$message) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing project_id or lead_id, or message']);
    exit;
}

// Если передан lead_id – находим соответствующий project_id
if ($lead_id && !$project_id) {
    $projRes = $mysqli->query("SELECT id FROM projects WHERE lead_id = $lead_id LIMIT 1");
    if ($projRes && $projRes->num_rows) {
        $project_id = (int)$projRes->fetch_assoc()['id'];
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'No project found for this lead_id']);
        exit;
    }
}

$user_id = null;
$is_from_client = 0;

// Отправитель – сотрудник портала
if (isset($_SESSION['user_id']) && $_SESSION['user_id']) {
    $role = $_SESSION['role'];
    $uid = $_SESSION['user_id'];
    $proj = $mysqli->query("SELECT responsible_id FROM projects WHERE id = $project_id")->fetch_assoc();
    if (!$proj) {
        http_response_code(404);
        echo json_encode(['error' => 'Project not found']);
        exit;
    }
    if ($role === 'admin' || ($role === 'pm' && $proj['responsible_id'] == $uid)) {
        $user_id = $uid;
    } else {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied for staff']);
        exit;
    }
}
// Отправитель – клиент (через токен)
elseif ($client_token) {
    $proj = $mysqli->query("SELECT lead_id FROM projects WHERE id = $project_id")->fetch_assoc();
    if (!$proj || !$proj['lead_id']) {
        http_response_code(404);
        echo json_encode(['error' => 'Project not linked to any lead']);
        exit;
    }
    $lead = $mysqli->query("SELECT callback_url FROM leads WHERE id = " . $proj['lead_id'])->fetch_assoc();
    if ($lead && strpos($lead['callback_url'], 'token=' . urlencode($client_token)) !== false) {
        $is_from_client = 1;
    } else {
        http_response_code(403);
        echo json_encode(['error' => 'Invalid client token']);
        exit;
    }
} else {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$stmt = $mysqli->prepare("INSERT INTO chat_messages (project_id, user_id, client_token, message, is_from_client) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("iissi", $project_id, $user_id, $client_token, $message, $is_from_client);
if ($stmt->execute()) {
    echo json_encode(['status' => 'ok', 'message_id' => $stmt->insert_id]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $mysqli->error]);
}