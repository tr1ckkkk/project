<?php
require_once 'config.php';
checkAuth();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Статистика (оставляем как было)
if ($role === 'admin') {
    $projects_count = $mysqli->query("SELECT COUNT(*) FROM projects")->fetch_row()[0];
    $users_count = $mysqli->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
    $leads_count = $mysqli->query("SELECT COUNT(*) FROM leads WHERE processed=0")->fetch_row()[0];
} elseif ($role === 'pm') {
    $projects_count = $mysqli->query("SELECT COUNT(*) FROM projects WHERE responsible_id=$user_id")->fetch_row()[0];
    $users_count = 0;
    $leads_count = 0;
} else {
    $projects_count = $mysqli->query("SELECT COUNT(*) FROM projects WHERE customer_id=$user_id")->fetch_row()[0];
    $users_count = 0;
    $leads_count = 0;
}

// ===== ФУНКЦИИ ДЛЯ ПОЛУЧЕНИЯ ДАННЫХ С УЧЁТОМ РОЛИ =====

// Получить последние комментарии (для pm – только по своим проектам)
function getLastCommentsFiltered($role, $user_id, $limit = 5) {
    global $mysqli;
    if ($role === 'admin') {
        $sql = "SELECT c.*, p.name as project_name, u.username 
                FROM comments c 
                JOIN projects p ON c.project_id = p.id 
                JOIN users u ON c.user_id = u.id 
                ORDER BY c.created_at DESC 
                LIMIT $limit";
    } elseif ($role === 'pm') {
        $sql = "SELECT c.*, p.name as project_name, u.username 
                FROM comments c 
                JOIN projects p ON c.project_id = p.id 
                JOIN users u ON c.user_id = u.id 
                WHERE p.responsible_id = $user_id 
                ORDER BY c.created_at DESC 
                LIMIT $limit";
    } else {
        // для клиента – только по его проектам (customer_id)
        $sql = "SELECT c.*, p.name as project_name, u.username 
                FROM comments c 
                JOIN projects p ON c.project_id = p.id 
                JOIN users u ON c.user_id = u.id 
                WHERE p.customer_id = $user_id 
                ORDER BY c.created_at DESC 
                LIMIT $limit";
    }
    return $mysqli->query($sql);
}

// Получить последние документы (для pm – только документы его проектов)
function getLastDocumentsFiltered($role, $user_id, $limit = 5) {
    global $mysqli;
    if ($role === 'admin') {
        $sql = "SELECT d.*, p.name as project_name 
                FROM documents d 
                JOIN projects p ON d.project_id = p.id 
                ORDER BY d.uploaded_at DESC 
                LIMIT $limit";
    } elseif ($role === 'pm') {
        $sql = "SELECT d.*, p.name as project_name 
                FROM documents d 
                JOIN projects p ON d.project_id = p.id 
                WHERE p.responsible_id = $user_id 
                ORDER BY d.uploaded_at DESC 
                LIMIT $limit";
    } else {
        $sql = "SELECT d.*, p.name as project_name 
                FROM documents d 
                JOIN projects p ON d.project_id = p.id 
                WHERE p.customer_id = $user_id 
                ORDER BY d.uploaded_at DESC 
                LIMIT $limit";
    }
    return $mysqli->query($sql);
}

// Получить этапы на текущей неделе (для pm – только этапы его проектов)
function getWeeklyStagesFiltered($role, $user_id) {
    global $mysqli;
    $start_of_week = date('Y-m-d', strtotime('monday this week'));
    $end_of_week = date('Y-m-d', strtotime('sunday this week'));
    if ($role === 'admin') {
        $sql = "SELECT s.*, p.name as project_name 
                FROM stages s 
                JOIN projects p ON s.project_id = p.id 
                WHERE p.status != 'completed' 
                  AND s.end_date BETWEEN '$start_of_week' AND '$end_of_week' 
                ORDER BY s.end_date ASC";
    } elseif ($role === 'pm') {
        $sql = "SELECT s.*, p.name as project_name 
                FROM stages s 
                JOIN projects p ON s.project_id = p.id 
                WHERE p.responsible_id = $user_id 
                  AND p.status != 'completed' 
                  AND s.end_date BETWEEN '$start_of_week' AND '$end_of_week' 
                ORDER BY s.end_date ASC";
    } else {
        $sql = "SELECT s.*, p.name as project_name 
                FROM stages s 
                JOIN projects p ON s.project_id = p.id 
                WHERE p.customer_id = $user_id 
                  AND p.status != 'completed' 
                  AND s.end_date BETWEEN '$start_of_week' AND '$end_of_week' 
                ORDER BY s.end_date ASC";
    }
    return $mysqli->query($sql);
}

$last_comments = getLastCommentsFiltered($role, $user_id, 5);
$last_docs = getLastDocumentsFiltered($role, $user_id, 5);
$weekly_stages = getWeeklyStagesFiltered($role, $user_id);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Дашборд | Основа</title>
    <link rel="stylesheet" href="style.css?v=11">
</head>
<body>
<?php include 'menu.php'; ?>
<div class="main-content">
    <div class="stats-grid">
        <div class="stat-card">
            <span><?= $projects_count ?></span>
            <small>Проектов</small>
        </div>
        <?php if ($role === 'admin'): ?>
        <div class="stat-card">
            <span><?= $users_count ?></span>
            <small>Сотрудников</small>
        </div>
        <div class="stat-card">
            <span><?= $leads_count ?></span>
            <small>Новых заявок</small>
        </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>📝 Последние комментарии</h2>
        <?php if ($last_comments->num_rows == 0): ?>
            <p>Нет комментариев</p>
        <?php else: ?>
            <?php while($c = $last_comments->fetch_assoc()): ?>
                <div class="comment">
                    <strong><?= h($c['username']) ?></strong> 
                    <small><?= $c['created_at'] ?></small><br>
                    <?= nl2br(h($c['content'])) ?><br>
                    <a href="project.php?id=<?= $c['project_id'] ?>&tab=info" class="btn-small">→ к проекту</a>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>📄 Последние документы</h2>
        <?php if ($last_docs->num_rows == 0): ?>
            <p>Нет загруженных документов</p>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr><th>Документ</th><th>Версия</th><th>Проект</th><th>Дата</th><th></th>
                    </thead>
                    <tbody>
                    <?php while($d = $last_docs->fetch_assoc()): ?>
                        <tr>
                            <td><?= h($d['name']) ?></td>
                            <td><?= h($d['version']) ?></td>
                            <td><?= h($d['project_name']) ?></td>
                            <td><?= $d['uploaded_at'] ?></td>
                            <td><a href="<?= $d['file_path'] ?>" target="_blank" class="btn-small">Скачать</a></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>🗓️ Этапы на этой неделе</h2>
        <?php if ($weekly_stages->num_rows == 0): ?>
            <p>Нет этапов на текущей неделе</p>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr><th>Проект</th><th>Этап</th><th>Дата окончания</th><th>Статус</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php while($s = $weekly_stages->fetch_assoc()): ?>
                        <tr>
                            <td><?= h($s['project_name']) ?></td>
                            <td><?= h($s['name']) ?></td>
                            <td><?= $s['end_date'] ?></td>
                            <td><?= $s['status'] ?></td>
                            <td><a href="project.php?id=<?= $s['project_id'] ?>&tab=gantt" class="btn-small">Открыть</a></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php include 'footer.php'; ?>
</body>
</html>