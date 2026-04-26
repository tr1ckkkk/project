<?php
require_once 'config.php';
checkAuth();

// Запрещаем доступ клиентам
if ($_SESSION['role'] === 'client') {
    access_denied('Ваша роль "Клиент" не позволяет просматривать эту страницу.');
}

$order = isset($_GET['order']) && $_GET['order'] === 'asc' ? 'ASC' : 'DESC';
$documents = getAllDocuments($order);
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Все документы | Основа</title>
    <link rel="stylesheet" href="style.css?v=11">
    <link rel="icon" href="img/logo.svg" type="image/svg+xml">
</head>
<body>
<?php include 'menu.php'; ?>
<div class="main-content">
    <div class="card">
        <h2>📄 Все документы</h2>
        <form method="GET" style="margin-bottom: 20px;">
            <input type="text" name="search" placeholder="Поиск по названию..." value="<?= h($search) ?>">
            <button type="submit" style="margin-left: 10px;">Найти</button>
            <a href="?order=<?= $order === 'DESC' ? 'asc' : 'desc' ?>" class="btn-small">Сортировать по дате <?= $order === 'DESC' ? '↑' : '↓' ?></a>
        </form>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr><th>Название</th><th>Версия</th><th>Проект</th><th>Загрузил</th><th>Дата</th><th></th></tr>
                </thead>
                <tbody>
                <?php 
                $found = false;
                while($d = $documents->fetch_assoc()):
                    if ($search && stripos($d['name'], $search) === false) continue;
                    $found = true;
                ?>
                    <tr>
                        <td><?= h($d['name']) ?></td>
                        <td><?= h($d['version']) ?></td>
                        <td><a href="project.php?id=<?= $d['project_id'] ?>&tab=files"><?= h($d['project_name']) ?></a></td>
                        <td><?= h($d['uploader_name']) ?></td>
                        <td><?= $d['uploaded_at'] ?></td>
                        <td><a href="<?= $d['file_path'] ?>" target="_blank" class="btn-small">Скачать</a></td>
                    </tr>
                <?php endwhile; ?>
                <?php if (!$found): ?>
                    <tr><td colspan="6">Нет документов</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>
</body>
</html>