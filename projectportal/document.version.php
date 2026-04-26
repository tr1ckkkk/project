<?php
require_once 'config.php';
checkAuth(['admin', 'pm']);

$original_id = (int)$_GET['document_id'];
$project_id = (int)$_GET['project_id'];

// Получаем исходный документ
$orig = $mysqli->query("SELECT * FROM documents WHERE id=$original_id")->fetch_assoc();
if (!$orig) die("Документ не найден");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_version = trim($_POST['new_version']);
    $file = $_FILES['file'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $safe_name = time() . '_' . uniqid() . '.' . $ext;
        $target = 'uploads/' . $safe_name;

        if (move_uploaded_file($file['tmp_name'], $target)) {
            $stmt = $mysqli->prepare("INSERT INTO documents (project_id, stage_id, name, version, file_path, uploaded_by, parent_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iisssii", $orig['project_id'], $orig['stage_id'], $orig['name'], $new_version, $target, $_SESSION['user_id'], $original_id);
            if ($stmt->execute()) {
                header("Location: project.php?id={$orig['project_id']}");
                exit;
            } else {
                $error = "Ошибка БД";
            }
        } else {
            $error = "Ошибка сохранения файла";
        }
    } else {
        $error = "Ошибка загрузки файла";
    }
}
?>
<!DOCTYPE html>
<html>
    <head>
        <title>Новая версия документа | Основа</title>
        <link rel="stylesheet" href="style.css?v=11">
        <link rel="icon" href="img/logo.svg" type="image/svg+xml">
    </head>
<body>
<?php include 'menu.php'; ?>
<div class="container">
    <h1>Новая версия документа: <?= h($orig['name']) ?></h1>
    <p>Текущая версия: <?= h($orig['version']) ?></p>
    <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>
    <form method="POST" enctype="multipart/form-data">
        <label>Новая версия (например, 2.0)</label>
        <input type="text" name="new_version" required>

        <label>Файл новой версии *</label>
        <input type="file" name="file" required>

        <button type="submit" class="btn">Загрузить новую версию</button>
        <a href="project.php?id=<?= $project_id ?>" class="btn">Отмена</a>
    </form>
</div>
</body>
</html>