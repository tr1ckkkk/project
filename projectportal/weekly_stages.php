<?php
require_once 'config.php';
checkAuth();
// Запрещаем доступ клиентам
if ($_SESSION['role'] === 'client') {
    access_denied('Ваша роль "Клиент" не позволяет просматривать эту страницу.');
}
$stages = getWeeklyStages();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Этапы на этой неделе | Основа</title>
    <link rel="stylesheet" href="style.css?v=11">
    <link rel="icon" href="img/logo.svg" type="image/svg+xml">
</head>
<body>
<?php include 'menu.php'; ?>
<div class="main-content">
    <div class="card">
        <h2>🗓️ Этапы на текущей неделе (<?= date('d.m.Y', strtotime('monday this week')) ?> – <?= date('d.m.Y', strtotime('sunday this week')) ?>)</h2>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr><th>Проект</th><th>Этап</th><th>Дата начала</th><th>Дата окончания</th><th></th></tr>
                </thead>
                <tbody>
                <?php if ($stages->num_rows == 0): ?>
                    <tr><td colspan="6">Нет этапов на этой неделе</td></tr>
                <?php else: ?>
                    <?php while($s = $stages->fetch_assoc()): ?>
                        <tr>
                            <td><?= h($s['project_name']) ?></td>
                            <td><?= h($s['name']) ?></td>
                            <td><?= $s['start_date'] ?></td>
                            <td><?= $s['end_date'] ?></td>
                            <td><a href="project.php?id=<?= $s['project_id'] ?>&tab=gantt" class="btn-small">Открыть проект</a></td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>
</body>
</html>