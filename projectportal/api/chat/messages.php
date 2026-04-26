<?php
header('Content-Type: application/json');
require_once '../../config.php';
session_start();

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$project_id = (int)($_GET['project_id'] ?? 0);
$lead_id    = (int)($_GET['lead_id'] ?? 0);
$last_id    = (int)($_GET['last_id'] ?? 0);
$client_token = $_GET['client_token'] ?? '';

if (!$project_id && !$lead_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing project_id or lead_id']);
    exit;
}

// Если передан lead_id – находим project_id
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

$allowed = false;
if (isset($_SESSION['user_id']) && $_SESSION['user_id']) {
    $role = $_SESSION['role'];
    $uid = $_SESSION['user_id'];
    $proj = $mysqli->query("SELECT responsible_id FROM projects WHERE id = $project_id")->fetch_assoc();
    if ($proj && ($role === 'admin' || ($role === 'pm' && $proj['responsible_id'] == $uid))) {
        $allowed = true;
    }
} elseif ($client_token) {
    $project = $mysqli->query("SELECT lead_id FROM projects WHERE id = $project_id")->fetch_assoc();
    if ($project && $project['lead_id']) {
        $lead = $mysqli->query("SELECT callback_url FROM leads WHERE id = " . $project['lead_id'])->fetch_assoc();
        if ($lead && strpos($lead['callback_url'], 'token=' . urlencode($client_token)) !== false) {
            $allowed = true;
        }
    }
}

if (!$allowed) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}

$sql = "SELECT id, message, is_from_client, created_at 
        FROM chat_messages WHERE project_id = $project_id AND id > $last_id 
        ORDER BY created_at ASC";
$result = $mysqli->query($sql);
$messages = [];
while ($row = $result->fetch_assoc()) {
    $row['from'] = $row['is_from_client'] ? 'client' : 'staff';
    unset($row['is_from_client']);
    $messages[] = $row;
}
echo json_encode(['messages' => $messages]);