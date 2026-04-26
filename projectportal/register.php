<?php
require_once 'config.php';
// Регистрация открыта, но роль по умолчанию client
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $full_name = trim($_POST['full_name']);

    // Проверка уникальности
    $check = $mysqli->prepare("SELECT id FROM users WHERE username=? OR email=?");
    $check->bind_param("ss", $username, $email);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        $error = 'Пользователь с таким именем или email уже существует';
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare("INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, 'client')");
        $stmt->bind_param("ssss", $username, $email, $hashed, $full_name);
        if ($stmt->execute()) {
            $success = 'Регистрация успешна. Теперь вы можете войти.';
        } else {
            $error = 'Ошибка регистрации';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация | Основа</title>
    <link rel="stylesheet" href="style.css?v=11">
    <link rel="icon" href="img/logo.svg" type="image/svg+xml">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <h2>Регистрация</h2>
            <?php if ($error): ?><div class="error"><?= h($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="success"><?= h($success) ?></div><?php endif; ?>
            <form method="POST">
                <input type="text" name="username" placeholder="Имя пользователя" required>
                <input type="email" name="email" placeholder="Email" required>
                <input type="text" name="full_name" placeholder="Полное имя" required>
                <input type="password" name="password" placeholder="Пароль" required>
                <button type="submit">Зарегистрироваться</button>
            </form>
            <p>Уже есть аккаунт? <a href="login.php">Войти</a></p>
        </div>
    </div>
</body>
</html>