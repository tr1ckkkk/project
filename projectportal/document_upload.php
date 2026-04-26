<?php
require_once 'config.php';
checkAuth(['admin', 'pm']);

// Получаем project_id из POST
$project_id = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;

// Проверяем существование проекта
$proj = $mysqli->query("SELECT id FROM projects WHERE id=$project_id")->fetch_assoc();
if (!$proj) {
    die("Проект не найден");
}

$stage_id = isset($_POST['stage_id']) ? (int)$_POST['stage_id'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doc_name = trim($_POST['doc_name']);
    $version = trim($_POST['version']);
    $file = $_FILES['file'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $safe_name = time() . '_' . uniqid() . '.' . $ext;
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $target = $upload_dir . $safe_name;

        if (move_uploaded_file($file['tmp_name'], $target)) {
            $stmt = $mysqli->prepare("INSERT INTO documents (project_id, stage_id, name, version, file_path, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iisssi", $project_id, $stage_id, $doc_name, $version, $target, $_SESSION['user_id']);
            if ($stmt->execute()) {
                header("Location: project.php?id=$project_id&tab=files");
                exit;
            } else {
                $error = "Ошибка БД: " . $mysqli->error;
            }
        } else {
            $error = "Ошибка сохранения файла";
        }
    } else {
        $error = "Ошибка загрузки файла. Код ошибки: " . $file['error'];
    }
}
?>
<!DOCTYPE html>
<html>
    <head>
        <title>Загрузка документа | Основа</title>
        <link rel="stylesheet" href="style.css?v=11">
        <link rel="icon" href="img/logo.svg" type="image/svg+xml">
    </head>
<body>
<?php include 'menu.php'; ?>
<div class="container">
    <h1>Загрузка документа</h1>
    <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="project_id" value="<?= $project_id ?>">
        <label>Название документа *</label>
        <input type="text" name="doc_name" required>

        <label>Версия (например, 1.0)</label>
        <input type="text" name="version" value="1.0">

        <label>Файл *</label>
        <input type="file" name="file" required>

        <button type="submit" class="btn">Загрузить</button>
        <a href="project.php?id=<?= $project_id ?>&tab=files" class="btn">Отмена</a>
    </form>
</div>
<?php include 'footer.php'; ?>
</body>
</html>