<?php
require_once 'config.php';
checkAuth();
// Запрещаем доступ клиентам
if ($_SESSION['role'] === 'client') {
    access_denied('Ваша роль "Клиент" не позволяет просматривать эту страницу.');
}
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Исправленный SQL-запрос: подтягиваем имя заказчика из users или leads
if ($role === 'admin') {
    $sql = "SELECT p.*, 
                   COALESCE(u.username, l.name) as customer_name,
                   r.username as responsible_name
            FROM projects p 
            LEFT JOIN users u ON p.customer_id = u.id 
            LEFT JOIN leads l ON p.lead_id = l.id
            LEFT JOIN users r ON p.responsible_id = r.id 
            ORDER BY p.created_at DESC";
    $projects = $mysqli->query($sql);
} elseif ($role === 'pm') {
    $stmt = $mysqli->prepare("SELECT p.*, 
                                      COALESCE(u.username, l.name) as customer_name,
                                      r.username as responsible_name
                               FROM projects p 
                               LEFT JOIN users u ON p.customer_id = u.id 
                               LEFT JOIN leads l ON p.lead_id = l.id
                               LEFT JOIN users r ON p.responsible_id = r.id 
                               WHERE p.responsible_id = ? 
                               ORDER BY p.created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $projects = $stmt->get_result();
} else {
    $stmt = $mysqli->prepare("SELECT p.*, 
                                      COALESCE(u.username, l.name) as customer_name,
                                      r.username as responsible_name
                               FROM projects p 
                               LEFT JOIN users u ON p.customer_id = u.id 
                               LEFT JOIN leads l ON p.lead_id = l.id
                               LEFT JOIN users r ON p.responsible_id = r.id 
                               WHERE p.customer_id = ? 
                               ORDER BY p.created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $projects = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Проекты | Основа</title>
    <link rel="stylesheet" href="style.css?v=11">
    <link rel="icon" href="img/logo.svg" type="image/svg+xml">
</head>
<body>
<?php include 'menu.php'; ?>
<div class="main-content">
    <div class="card">
        <h1>Проекты</h1>
        <?php if ($role !== 'client'): ?>
            <a href="project.php?new=1" class="btn">➕ Создать проект</a>
        <?php endif; ?>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr><th>ID</th><th>Название</th><th>Тип</th><th>Заказчик</th><th>Ответственный</th><th>Статус</th><th></th></tr>
                </thead>
                <tbody>
                <?php while ($p = $projects->fetch_assoc()): ?>
                    <tr>
                        <td><?= $p['id'] ?></td>
                        <td><?= h($p['name']) ?></td>
                        <td><?= h($p['type']) ?></td>
                        <td><?= h($p['customer_name']) ?></td>
                        <td><?= h($p['responsible_name']) ?></td>
                        <td><?= h($p['status']) ?></td>
                        <td><a href="project.php?id=<?= $p['id'] ?>" class="btn-small">Открыть</a></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>
</body>
</html>