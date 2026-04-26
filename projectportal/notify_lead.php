<?php
// notify_lead.php – отправка уведомления о статусе заявки
require_once 'config.php';
checkAuth(['admin']);

$lead_id = isset($_GET['lead_id']) ? (int)$_GET['lead_id'] : 0;
if (!$lead_id) die("Не указан ID заявки");

// Получаем данные заявки
$lead = $mysqli->query("SELECT * FROM leads WHERE id=$lead_id")->fetch_assoc();
if (!$lead) die("Заявка не найдена");

$callback_url = $lead['callback_url'];
if (empty($callback_url)) {
    die("Для этой заявки не указан callback URL. Уведомление невозможно.");
}
// ... внутри notify_lead.php после получения $lead
$callback_url = $lead['callback_url']; // уже содержит http://clientsite/webhook.php?token=...
$data = [
    'lead_id' => $lead_id,
    'status' => 'in_development'
];
// Отправка через curl (как было ранее)

// Данные для отправки
$status = "in_development"; // статус "в разработке"
$data = [
    'lead_id' => $lead_id,
    'status' => $status,
    'message' => 'Ваша заявка принята и находится в разработке.'
];

// Отправка POST-запроса
$ch = curl_init($callback_url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
file_put_contents('curl_log.txt', date('Y-m-d H:i:s') . ' URL: ' . $callback_url . ' HTTP код: ' . $http_code . ' Ответ: ' . $response . PHP_EOL, FILE_APPEND);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code >= 200 && $http_code < 300) {
    // Успешно, можно обновить статус заявки или записать лог
    $mysqli->query("UPDATE leads SET processed = 1 WHERE id=$lead_id");
    header("Location: leads.php?msg=Уведомление отправлено");
} else {
    header("Location: leads.php?error=Не удалось отправить уведомление. Код: $http_code");
}
exit;