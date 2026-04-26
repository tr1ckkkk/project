<?php
require_once 'config.php';
checkAuth(['admin']);

// Запрещаем доступ клиентам
if ($_SESSION['role'] === 'client') {
    access_denied('Ваша роль "Клиент" не позволяет просматривать эту страницу.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_user'])) {
        $id = (int)$_POST['user_id'];
        $mysqli->query("DELETE FROM users WHERE id=$id AND role != 'admin'");
        header("Location: users.php");
        exit;
    }
    if (isset($_POST['update_role'])) {
        $id = (int)$_POST['user_id'];
        $role = $_POST['role'];
        $mysqli->query("UPDATE users SET role='$role' WHERE id=$id");
        header("Location: users.php");
        exit;
    }
}

$users = $mysqli->query("SELECT id, username, email, role, full_name, created_at FROM users ORDER BY id");
?>
<!DOCTYPE html>
<html>
    <head>
        <title>Пользователи | Основа</title>
        <link rel="stylesheet" href="style.css?v=11">
        <link rel="icon" href="img/logo.svg" type="image/svg+xml">
    </head>
<body>
<?php include 'menu.php'; ?>
<div class="main-content">
<div class="card">
    <h1>Управление пользователями</h1>
    <div class="table-wrapper">
        <table class="table">
            <thead><tr><th>ID</th><th>Имя</th><th>Email</th><th>Роль</th><th>Действия</th></tr></thead>
            <tbody>
                <?php while($u = $users->fetch_assoc()): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td><?= h($u['full_name'] ?: $u['username']) ?></td>
                    <td><?= h($u['email']) ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <select name="role">
                                <option value="client" <?= $u['role']=='client'?'selected':'' ?>>Клиент</option>
                                <option value="pm" <?= $u['role']=='pm'?'selected':'' ?>>Руководитель проекта</option>
                                <option value="admin" <?= $u['role']=='admin'?'selected':'' ?>>Администратор</option>
                            </select>
                            <button type="submit" name="update_role" class="btn-small">Изменить</button>
                        </form>
                    </td>
                    <td>
                        <?php if ($u['role'] !== 'admin'): ?>
                        <form method="POST" onsubmit="return confirm('Удалить пользователя?')">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button type="submit" name="delete_user" class="btn-small">Удалить</button>
                        </form>
                        <?php endif; ?>
                    </td>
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