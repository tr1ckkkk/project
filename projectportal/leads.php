<?php
require_once 'config.php';
checkAuth(['admin']);

// Обработка изменения статуса и отправки уведомления
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lead_id']) && isset($_POST['action']) && $_POST['action'] !== 'delete') {
    $lead_id = (int)$_POST['lead_id'];
    $action = $_POST['action'];
    
    $lead = $mysqli->query("SELECT * FROM leads WHERE id = $lead_id")->fetch_assoc();
    if (!$lead) {
        header("Location: leads.php?error=Заявка не найдена");
        exit;
    }
    
    $new_status = '';
    if ($action === 'development') $new_status = 'in_development';
    elseif ($action === 'complete') $new_status = 'completed';
    
    if ($new_status && $lead['callback_url']) {
        $data = ['lead_id' => $lead_id, 'status' => $new_status];
        $ch = curl_init($lead['callback_url']);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code >= 200 && $http_code < 300) {
            $mysqli->query("UPDATE leads SET status = '$new_status' WHERE id = $lead_id");
            $msg = "Статус изменён на '$new_status', уведомление отправлено";
        } else {
            $msg = "Ошибка отправки уведомления (код $http_code), статус не изменён";
        }
    } else {
        $msg = "Некорректное действие или отсутствует callback_url";
    }
    header("Location: leads.php?msg=" . urlencode($msg));
    exit;
}

// Удаление заявки

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_lead'])) {
    $lead_id = (int)$_POST['lead_id'];
    
    // Проверяем, есть ли проект, связанный с заявкой
    $project = $mysqli->query("SELECT id FROM projects WHERE lead_id = $lead_id")->fetch_assoc();
    if ($project) {
        // Удаляем только заявку
        $mysqli->query("DELETE FROM leads WHERE id = $lead_id");
        $msg = "✅ Заявка #$lead_id удалена.";
    }
    header("Location: leads.php?msg=" . urlencode($msg));
    exit;
}

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$leads = $mysqli->query("SELECT * FROM leads ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Заявки | Основа</title>
    <link rel="stylesheet" href="style.css?v=11">
</head>
<body>
<?php include 'menu.php'; ?>
<div class="main-content">
    <div class="card">
        <h1>📋 Входящие заявки клиентов</h1>
        <?php if (isset($_GET['msg'])): ?>
            <div class="success"><?= htmlspecialchars($_GET['msg']) ?></div>
        <?php endif; ?>
        
        <div class="leads-filter">
            <a href="?filter=all" class="filter-btn <?= $filter == 'all' ? 'active' : '' ?>">Все</a>
            <a href="?filter=new" class="filter-btn <?= $filter == 'new' ? 'active' : '' ?>">Новые</a>
            <a href="?filter=development" class="filter-btn <?= $filter == 'development' ? 'active' : '' ?>">В работе</a>
            <a href="?filter=completed" class="filter-btn <?= $filter == 'completed' ? 'active' : '' ?>">Завершённые</a>
        </div>
        
        <div class="leads-grid">
            <?php 
            $has_leads = false;
            while ($lead = $leads->fetch_assoc()):
                $status = $lead['status'] ?? 'new';
                if ($filter != 'all') {
                    if ($filter == 'new' && $status != 'new') continue;
                    if ($filter == 'development' && $status != 'in_development') continue;
                    if ($filter == 'completed' && $status != 'completed') continue;
                }
                $has_leads = true;
                $created = date('d.m.Y H:i', strtotime($lead['created_at']));
                $status_class = '';
                $status_text = '';
                switch ($status) {
                    case 'new': $status_class = 'status-new'; $status_text = '🟡 Новая'; break;
                    case 'in_development': $status_class = 'status-development'; $status_text = '🔵 В работе'; break;
                    case 'completed': $status_class = 'status-completed'; $status_text = '✅ Завершена'; break;
                    default: $status_text = $status;
                }
            ?>
            <div class="lead-card">
                <div class="card-header">
                    <h3><?= htmlspecialchars($lead['name'] ?: 'Без имени') ?></h3>
                    <div class="date">📅 <?= $created ?></div>
                </div>
                <div class="card-body">
                    <?php if ($lead['email']): ?>
                        <div class="info-row"><div class="info-label">📧 Email:</div><div class="info-value"><?= htmlspecialchars($lead['email']) ?></div></div>
                    <?php endif; ?>
                    <?php if ($lead['phone']): ?>
                        <div class="info-row"><div class="info-label">📞 Телефон:</div><div class="info-value"><?= htmlspecialchars($lead['phone']) ?></div></div>
                    <?php endif; ?>
                    <?php if ($lead['service_type']): ?>
                        <div class="info-row"><div class="info-label">🔧 Услуга:</div><div class="info-value"><?= htmlspecialchars($lead['service_type']) ?></div></div>
                    <?php endif; ?>
                    <?php if ($lead['object_type']): ?>
                        <div class="info-row"><div class="info-label">🏢 Тип объекта:</div><div class="info-value"><?= htmlspecialchars($lead['object_type']) ?></div></div>
                    <?php endif; ?>
                    <?php if ($lead['floors']): ?>
                        <div class="info-row"><div class="info-label">📐 Этажность:</div><div class="info-value"><?= htmlspecialchars($lead['floors']) ?></div></div>
                    <?php endif; ?>
                    <?php if ($lead['area']): ?>
                        <div class="info-row"><div class="info-label">📏 Площадь:</div><div class="info-value"><?= htmlspecialchars($lead['area']) ?> м²</div></div>
                    <?php endif; ?>
                    <?php if ($lead['deadline']): ?>
                        <div class="info-row"><div class="info-label">⏱️ Сроки:</div><div class="info-value"><?= htmlspecialchars($lead['deadline']) ?></div></div>
                    <?php endif; ?>
                    <?php if ($lead['documentation']): ?>
                        <div class="info-row"><div class="info-label">📄 Состав док.:</div><div class="info-value"><?= nl2br(htmlspecialchars($lead['documentation'])) ?></div></div>
                    <?php endif; ?>
                    <?php if ($lead['additional_info']): ?>
                        <div class="info-row"><div class="info-label">📝 Доп. инфо:</div><div class="info-value"><?= nl2br(htmlspecialchars($lead['additional_info'])) ?></div></div>
                    <?php endif; ?>
                    <div class="status-badge <?= $status_class ?>"><?= $status_text ?></div>
                </div>
                <div class="card-actions">
                    <?php if ($status == 'new'): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="lead_id" value="<?= $lead['id'] ?>">
                            <input type="hidden" name="action" value="development">
                            <button type="submit" class="btn-card btn">🚀 В работу</button>
                        </form>
                    <?php elseif ($status == 'in_development'): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="lead_id" value="<?= $lead['id'] ?>">
                            <input type="hidden" name="action" value="complete">
                            <button type="submit" class="btn-card btn">✅ Завершить</button>
                        </form>
                    <?php endif; ?>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Удалить заявку? Это удалит связанный с заявкой проект!!!');">
                        <input type="hidden" name="delete_lead" value="1">
                        <input type="hidden" name="lead_id" value="<?= $lead['id'] ?>">
                        <button type="submit" class="btn-card btn" style="background:#dc3545;">🗑 Удалить</button>
                    </form>
                    <?php if (!$lead['callback_url']): ?>
                        <span class="callback-missing">⚠️ Нет callback URL</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
            <?php if (!$has_leads): ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 40px;">Нет заявок для отображения.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>
</body>
</html>