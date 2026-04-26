<?php
session_start();

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'osnova_portal');

$mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($mysqli->connect_error) die("Ошибка подключения: " . $mysqli->connect_error);
$mysqli->set_charset("utf8mb4");

function checkAuth($allowed_roles = []) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
    if (!empty($allowed_roles) && !in_array($_SESSION['role'], $allowed_roles)) {
        header('Location: dashboard.php');
        exit;
    }
}

function roleText($role) {
    return match($role) {
        'admin' => 'Администратор',
        'pm'    => 'Руководитель проекта',
        default => 'Клиент',
    };
}

function h($str) {
    if ($str === null) return '';
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// Получить все документы (с сортировкой)
function getAllDocuments($order = 'DESC') {
    global $mysqli;
    $order = ($order === 'ASC') ? 'ASC' : 'DESC';
    $sql = "SELECT d.*, p.name as project_name, u.username as uploader_name
            FROM documents d
            LEFT JOIN projects p ON d.project_id = p.id
            LEFT JOIN users u ON d.uploaded_by = u.id
            ORDER BY d.uploaded_at $order";
    return $mysqli->query($sql);
}

// Получить этапы на текущей неделе (для незавершённых проектов)
function getWeeklyStages() {
    global $mysqli;
    $start_of_week = date('Y-m-d', strtotime('monday this week'));
    $end_of_week = date('Y-m-d', strtotime('sunday this week'));
    $sql = "SELECT s.*, p.name as project_name, p.status as project_status
            FROM stages s
            JOIN projects p ON s.project_id = p.id
            WHERE p.status != 'completed'
              AND s.end_date BETWEEN '$start_of_week' AND '$end_of_week'
            ORDER BY s.end_date ASC";
    return $mysqli->query($sql);
}

// Получить последние комментарии
function getLastComments($limit = 5) {
    global $mysqli;
    $sql = "SELECT c.*, p.name as project_name, u.username
            FROM comments c
            JOIN projects p ON c.project_id = p.id
            JOIN users u ON c.user_id = u.id
            ORDER BY c.created_at DESC
            LIMIT $limit";
    return $mysqli->query($sql);
}

// Получить последние загруженные документы
function getLastDocuments($limit = 5) {
    global $mysqli;
    $sql = "SELECT d.*, p.name as project_name
            FROM documents d
            JOIN projects p ON d.project_id = p.id
            ORDER BY d.uploaded_at DESC
            LIMIT $limit";
    return $mysqli->query($sql);
}
function access_denied($message = 'У вас недостаточно прав для просмотра этой страницы.') {
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <title>Доступ запрещён</title>
        <link rel="stylesheet" href="style.css?v=11">
        <link rel="icon" href="logo.svg" type="image/svg+xml">
    </head>
    <body>
        <?php include 'menu.php'; ?>
        <div class="main-content">
            <div class="card" style="text-align: center; padding: 40px;">
                <div style="font-size: 72px; margin-bottom: 20px;">⛔</div>
                <h2 style="border:none">Доступ запрещён</h2>
                <p style="color: #666; margin-top: 16px; max-width: 500px; margin-left: auto; margin-right: auto;">
                    <?= htmlspecialchars($message) ?>
                </p>
                <a href="logout.php" class="btn" style="margin-top: 24px;">Выйти с аккаунта</a>
            </div>
        </div>
        <?php include 'footer.php'; ?>
    </body>
    </html>
    <?php
    exit;
}
?>