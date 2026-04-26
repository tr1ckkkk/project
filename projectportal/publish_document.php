<?php
require_once 'config.php';
checkAuth(['admin', 'pm']);

$doc_id = (int)($_GET['document_id'] ?? 0);
$project_id = (int)($_GET['project_id'] ?? 0);

if (!$doc_id || !$project_id) die("Не указаны параметры.");

$doc = $mysqli->query("SELECT * FROM documents WHERE id = $doc_id AND project_id = $project_id")->fetch_assoc();
if (!$doc) die("Документ не найден.");

$project = $mysqli->query("SELECT lead_id FROM projects WHERE id = $project_id")->fetch_assoc();
if (!$project || !$project['lead_id']) die("Проект не связан с заявкой клиента.");

$lead = $mysqli->query("SELECT callback_url FROM leads WHERE id = {$project['lead_id']}")->fetch_assoc();
if (!$lead || empty($lead['callback_url'])) die("У заявки нет callback URL.");

parse_str(parse_url($lead['callback_url'], PHP_URL_QUERY), $query);
$token = $query['token'] ?? '';
if (!$token) die("Не удалось извлечь токен клиента.");

$base_url = strtok($lead['callback_url'], '?');
$client_api = str_replace('webhook.php', 'api/upload_document.php', $base_url);
$client_api .= "?token=" . urlencode($token);

// Абсолютный путь к файлу на портале
$file_path_absolute = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($doc['file_path'], '/');
if (!file_exists($file_path_absolute)) {
    die("Файл не найден на сервере портала: " . $file_path_absolute);
}

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $client_api);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, [
    'lead_id' => $project['lead_id'],
    'name' => $doc['name'],
    'version' => $doc['version'],
    'file' => new CURLFile($file_path_absolute)
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

file_put_contents('publish_log.txt', date('Y-m-d H:i:s') . " URL: $client_api | HTTP: $http_code | Response: $response\n", FILE_APPEND);

if ($http_code == 200) {
    header("Location: project.php?id=$project_id&tab=files&msg=Документ опубликован");
} else {
    header("Location: project.php?id=$project_id&tab=files&error=Ошибка публикации (код $http_code)");
}
exit;