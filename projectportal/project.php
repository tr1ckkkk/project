<?php
require_once 'config.php';
checkAuth();
// Запрещаем доступ клиентам
if ($_SESSION['role'] === 'client') {
    access_denied('Ваша роль "Клиент" не позволяет просматривать эту страницу.');
}
// === СОЗДАНИЕ НОВОГО ПРОЕКТА ===
$is_new = isset($_GET['new']) && $_GET['new'] == 1 && $_SESSION['role'] !== 'client';

if ($is_new) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_project'])) {
        $name = trim($_POST['name']);
        $type = trim($_POST['type']);
        $address = trim($_POST['address']);
        $lead_id = !empty($_POST['lead_id']) ? (int)$_POST['lead_id'] : null;
        $responsible_id = !empty($_POST['responsible_id']) ? (int)$_POST['responsible_id'] : null;
        $start_date = $_POST['start_date'] ?: null;
        $end_date = $_POST['end_date'] ?: null;
        $description = trim($_POST['description']);
        $status = 'new';

        $stmt = $mysqli->prepare("INSERT INTO projects (name, type, address, responsible_id, start_date, end_date, description, status, lead_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssissssi", $name, $type, $address, $responsible_id, $start_date, $end_date, $description, $status, $lead_id);
        if ($stmt->execute()) {
            $new_id = $stmt->insert_id;
            if ($lead_id) {
                $mysqli->query("UPDATE leads SET processed = 1, project_id = $new_id WHERE id = $lead_id");
            }
            header("Location: project.php?id=$new_id&tab=info");
            exit;
        } else {
            $error = "Ошибка создания проекта: " . $mysqli->error;
        }
    }

    $leads = $mysqli->query("SELECT id, name, email, object_type, service_type FROM leads WHERE processed = 0 ORDER BY created_at DESC");
    $pms = $mysqli->query("SELECT id, username FROM users WHERE role = 'pm' ORDER BY username");
    ?>
    <!DOCTYPE html>
    <html>
    <head><title>Новый проект из заявки | Основа</title><link rel="stylesheet" href="style.css?v=11"></head>
    <body>
        <?php include 'menu.php'; ?>
        <div class="main-content">
            <div class="card">
                <h1>Создание проекта из заявки</h1>
                <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>
                <form method="POST">
                    <input type="hidden" name="create_project" value="1">
                    <label>Выберите заявку клиента</label>
                    <select name="lead_id">
                        <option value="">-- выберите заявку --</option>
                        <?php while ($l = $leads->fetch_assoc()): ?>
                            <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['name']) ?> (<?= htmlspecialchars($l['email']) ?>) – <?= htmlspecialchars($l['object_type']) ?> [<?= htmlspecialchars($l['service_type']) ?>]
                        </option>
                        <?php endwhile; ?>
                    </select>

                    <label>Название проекта *</label>
                    <input type="text" name="name" required>

                    <label>Тип объекта</label>
                    <input type="text" name="type">

                    <label>Адрес</label>
                    <input type="text" name="address">

                    <label>Ответственный (руководитель проекта)</label>
                    <select name="responsible_id">
                        <option value="">-- не выбран --</option>
                        <?php while ($p = $pms->fetch_assoc()): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['username']) ?></option>
                        <?php endwhile; ?>
                    </select>

                    <label>Дата начала</label>
                    <input type="date" name="start_date">

                    <label>Дата окончания</label>
                    <input type="date" name="end_date">

                    <label>Описание</label>
                    <textarea name="description" rows="5"></textarea>

                    <button type="submit" class="btn">Создать проект</button>
                    <a href="projects.php" class="btn">Отмена</a>
                </form>
            </div>
        </div>
        <?php include 'footer.php'; ?>
    </body>
    </html>
    <?php
    exit;
}
// === КОНЕЦ БЛОКА СОЗДАНИЯ ===

$project_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'info';

// Получение проекта с данными заказчика (из users или из leads)
$project = $mysqli->query("SELECT p.*, 
                                  u.username as customer_name, 
                                  r.username as responsible_name,
                                  l.name as lead_name,
                                  l.email as lead_email,
                                  l.phone as lead_phone
                           FROM projects p 
                           LEFT JOIN users u ON p.customer_id = u.id 
                           LEFT JOIN users r ON p.responsible_id = r.id 
                           LEFT JOIN leads l ON p.lead_id = l.id
                           WHERE p.id = $project_id")->fetch_assoc();
if (!$project) die("Проект не найден");

// Формируем отображаемое имя заказчика
$customer_display = 'Не указан';
if ($project['customer_name']) {
    $customer_display = h($project['customer_name']);
} elseif ($project['lead_name']) {
    $customer_display = h($project['lead_name']) . ' (' . h($project['lead_email']) . ', ' . h($project['lead_phone']) . ')';
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Проверка доступа
if ($role === 'client' && $project['customer_id'] != $user_id) die("Доступ запрещён");
if ($role === 'pm' && $project['responsible_id'] != $user_id && $role !== 'admin') die("Доступ запрещён");

// ===== Обработчики POST =====

// Добавление комментария
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    $content = trim($_POST['content']);
    if ($content) {
        $stmt = $mysqli->prepare("INSERT INTO comments (project_id, user_id, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $project_id, $user_id, $content);
        $stmt->execute();
    }
    header("Location: project.php?id=$project_id&tab=$tab");
    exit;
}

// Добавление этапа
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_stage']) && $role !== 'client') {
    $stage_name = trim($_POST['stage_name']);
    $stage_start = $_POST['stage_start'] ?: null;
    $stage_end = $_POST['stage_end'] ?: null;
    $stage_order = (int)$_POST['stage_order'];
    $stage_description = trim($_POST['stage_description']);
    $stage_progress = isset($_POST['stage_progress']) ? (int)$_POST['stage_progress'] : 0;
    
    $stmt = $mysqli->prepare("INSERT INTO stages (project_id, name, start_date, end_date, description, order_index, progress) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssii", $project_id, $stage_name, $stage_start, $stage_end, $stage_description, $stage_order, $stage_progress);
    $stmt->execute();
    header("Location: project.php?id=$project_id&tab=gantt");
    exit;
}

// Обновление прогресса этапа
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_progress']) && $role !== 'client') {
    $stage_id = (int)$_POST['stage_id'];
    $new_progress = (int)$_POST['progress'];
    $stmt = $mysqli->prepare("UPDATE stages SET progress=? WHERE id=? AND project_id=?");
    $stmt->bind_param("iii", $new_progress, $stage_id, $project_id);
    $stmt->execute();
    header("Location: project.php?id=$project_id&tab=gantt");
    exit;
}

// Удаление этапа
if (isset($_GET['delete_stage']) && $role !== 'client') {
    $stage_id = (int)$_GET['delete_stage'];
    $stmt = $mysqli->prepare("DELETE FROM stages WHERE id=? AND project_id=?");
    $stmt->bind_param("ii", $stage_id, $project_id);
    $stmt->execute();
    header("Location: project.php?id=$project_id&tab=gantt");
    exit;
}
// Обновление статуса проекта (только admin и pm)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_project_status']) && $role !== 'client') {
    $new_status = $_POST['project_status'];
    $allowed = ['new', 'in_progress', 'completed', 'archived'];
    if (in_array($new_status, $allowed)) {
        $stmt = $mysqli->prepare("UPDATE projects SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $project_id);
        $stmt->execute();
        header("Location: project.php?id=$project_id&tab=info");
        exit;
    }
}
// Удаление документа
if (isset($_GET['delete_document']) && $role !== 'client') {
    $doc_id = (int)$_GET['delete_document'];
    $file = $mysqli->query("SELECT file_path FROM documents WHERE id = $doc_id AND project_id = $project_id")->fetch_assoc();
    if ($file) {
        if (file_exists($file['file_path'])) {
            unlink($file['file_path']);
        }
        $mysqli->query("DELETE FROM documents WHERE id = $doc_id");
    }
    header("Location: project.php?id=$project_id&tab=files");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Проект: <?= h($project['name']) ?> | Основа</title>
    <link rel="stylesheet" href="style.css?v=11">
    <link rel="stylesheet" href="assets/frappe-gantt.css?v=4">
    <script src="assets/frappe-gantt.umd.js"></script>
    <link rel="icon" href="img/logo.svg" type="image/svg+xml">
    
</head>
<body>
<?php include 'menu.php'; ?>
<div class="main-content">
    <div class="card">
        <h1><?= h($project['name']) ?></h1>
        <div class="tabs">
            <a href="?id=<?= $project_id ?>&tab=info" class="tab-link <?= $tab === 'info' ? 'active' : '' ?>">📄 Описание</a>
            <a href="?id=<?= $project_id ?>&tab=gantt" class="tab-link <?= $tab === 'gantt' ? 'active' : '' ?>">📊 Ганта</a>
            <a href="?id=<?= $project_id ?>&tab=files" class="tab-link <?= $tab === 'files' ? 'active' : '' ?>">📁 Файлы</a>
            <a href="?id=<?= $project_id ?>&tab=chat" class="tab-link <?= $tab === 'chat' ? 'active' : '' ?>">💬 Чат</a>
        </div>

        <?php if ($tab === 'info'): ?>
            <div>
                <p><strong>Заказчик:</strong> <?= $customer_display ?><br>
                    <?php if ($project['lead_id']): 
                    $lead = $mysqli->query("SELECT * FROM leads WHERE id = " . $project['lead_id'])->fetch_assoc();
                    if ($lead):
                ?>
                <div class="lead-details" style="margin-top: 20px; border-top: 1px solid #e2e8f0; padding-top: 20px;">
                    <h3>Детали заявки</h3>
                    <table class="details-table" style="width: 100%; border-collapse: collapse;">
                        <?php if ($lead['service_type']): ?>
                        <tr><td style="padding: 6px 0;"><strong>Вид услуги:</strong></td><td><?= h($lead['service_type']) ?></td></tr>
                        <?php endif; ?>
                        <?php if ($lead['object_type']): ?>
                        <tr><td style="padding: 6px 0;"><strong>Тип объекта:</strong></td><td><?= h($lead['object_type']) ?></td></tr>
                        <?php endif; ?>
                        <?php if ($lead['floors']): ?>
                        <tr><td style="padding: 6px 0;"><strong>Этажность:</strong></td><td><?= h($lead['floors']) ?></td></tr>
                        <?php endif; ?>
                        <?php if ($lead['area']): ?>
                        <tr><td style="padding: 6px 0;"><strong>Площадь:</strong></td><td><?= h($lead['area']) ?> м²</td></tr>
                        <?php endif; ?>
                        <?php if ($lead['documentation']): ?>
                        <tr><td style="padding: 6px 0;"><strong>Состав документации:</strong></td><td><?= nl2br(h($lead['documentation'])) ?></td></tr>
                        <?php endif; ?>
                        <?php if ($lead['deadline']): ?>
                        <tr><td style="padding: 6px 0;"><strong>Желаемые сроки:</strong></td><td><?= h($lead['deadline']) ?></td></tr>
                        <?php endif; ?>
                        <?php if ($lead['additional_info']): ?>
                        <tr><td style="padding: 6px 0;"><strong>Дополнительная информация:</strong></td><td><?= nl2br(h($lead['additional_info'])) ?></td></tr>
                        <?php endif; ?>
                        <?php if ($lead['phone']): ?>
                        <tr><td style="padding: 6px 0;"><strong>Телефон клиента:</strong></td><td><?= h($lead['phone']) ?></td></tr>
                        <?php endif; ?>
                        <?php if ($lead['email']): ?>
                        <tr><td style="padding: 6px 0;"><strong>Email клиента:</strong></td><td><?= h($lead['email']) ?></td></tr>
                        <?php endif; ?>
                    </table>
                </div>
                <?php endif; endif; ?>
                <div class="project-info-card">
                    <div class="project-info-grid">
                        <div class="project-info-item">
                            <div class="label">👤 Руководитель</div>
                            <div class="value"><?= h($project['responsible_name']) ?></div>
                        </div>
                        <div class="project-info-item">
                            <div class="label">📅 Период</div>
                            <div class="value"><?= $project['start_date'] ?> – <?= $project['end_date'] ?></div>
                        </div>
                        <div class="project-info-item">
                            <div class="label">🏷️ Статус</div>
                            <div class="status-control">
                                <span class="status-badge-project status-<?= $project['status'] ?>">
                                    <?php
                                        $status_icon = '';
                                        if ($project['status'] == 'new') $status_icon = '🟡';
                                        elseif ($project['status'] == 'in_progress') $status_icon = '🔵';
                                        elseif ($project['status'] == 'completed') $status_icon = '✅';
                                        else $status_icon = '📦';
                                        echo $status_icon . ' ' . h($project['status']);
                                    ?>
                                </span>
                                <?php if ($role !== 'client'): ?>
                                <form method="POST" style="display: inline-flex; gap: 5px; align-items: center;">
                                    <input type="hidden" name="update_project_status" value="1">
                                    <select name="project_status" class="status-select">
                                        <option value="new" <?= $project['status'] == 'new' ? 'selected' : '' ?>>Новый</option>
                                        <option value="in_progress" <?= $project['status'] == 'in_progress' ? 'selected' : '' ?>>В работе</option>
                                        <option value="completed" <?= $project['status'] == 'completed' ? 'selected' : '' ?>>Завершён</option>
                                        <option value="archived" <?= $project['status'] == 'archived' ? 'selected' : '' ?>>Архив</option>
                                    </select>
                                    <button type="submit" class="btn-small">Изменить</button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php if ($project['description']): ?>
                    <div class="description-box">
                        <?= nl2br(h($project['description'])) ?>
                    </div>
                    <?php endif; ?>
                </div>
                <h3>Комментарии</h3>
                <?php
                $comments = $mysqli->query("SELECT c.*, u.username FROM comments c JOIN users u ON c.user_id=u.id WHERE c.project_id=$project_id ORDER BY c.created_at DESC");
                while($c = $comments->fetch_assoc()):
                ?>
                <div class="comment">
                    <strong><?= h($c['username']) ?></strong> <small><?= $c['created_at'] ?></small><br>
                    <?= nl2br(h($c['content'])) ?>
                </div>
                <?php endwhile; ?>
                <form method="POST">
                    <input type="hidden" name="add_comment" value="1">
                    <textarea name="content" rows="3" placeholder="Ваш комментарий..." required></textarea>
                    <button type="submit" class="btn">Отправить</button>
                </form>
            </div>

        <?php elseif ($tab === 'gantt'): ?>
            <div>
                <div class="gantt-container">
                    <svg id="gantt"></svg>
                </div>

                <?php if ($role !== 'client'): ?>
                <h3>Добавить этап</h3>
                <form method="POST">
                    <input type="hidden" name="add_stage" value="1">
                    <input type="text" name="stage_name" placeholder="Название этапа" required>
                    <input type="date" name="stage_start">
                    <input type="date" name="stage_end">
                    <input type="number" name="stage_order" placeholder="Порядок (0,1,2...)">
                    <textarea name="stage_description" placeholder="Описание" rows="2"></textarea>
                    <button type="submit" class="btn">Добавить этап</button>
                </form>
                <?php endif; ?>

                <h3>Список этапов</h3>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr><th>Название</th><th>Описание</th><th>Начало</th><th>Окончание</th><th>Прогресс</th><th>Действия</th>
                        </thead>
                        <tbody>
                        <?php
                        $stages = $mysqli->query("SELECT * FROM stages WHERE project_id=$project_id ORDER BY order_index, start_date");
                        while($s = $stages->fetch_assoc()):
                        ?>
                         <tr>
                            <td><?= h($s['name']) ?></td>
                            <td class="description-cell">
                                <?php 
                                $desc = $s['description'];
                                $max_len = 70;
                                if ($desc && mb_strlen($desc) > $max_len):
                                    $short = mb_substr($desc, 0, $max_len) . '...';
                                ?>
                                    <span class="stage-desc-short"><?= nl2br(h($short)) ?></span>
                                    <span class="stage-desc-full" style="display:none;"><?= nl2br(h($desc)) ?></span>
                                    <a href="#" class="stage-desc-toggle" data-state="short">Подробнее</a>
                                <?php else: ?>
                                    <?= nl2br(h($desc)) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= $s['start_date'] ?></td>
                            <td><?= $s['end_date'] ?></td>
                             <td>
                                 <?php if ($role !== 'client'): ?>
                                 <form method="POST" style="display:inline-flex; gap:5px;">
                                     <input type="hidden" name="update_progress" value="1">
                                     <input type="hidden" name="stage_id" value="<?= $s['id'] ?>">
                                     <select name="progress" style="width:80px;">
                                         <option value="0" <?= $s['progress']==0?'selected':'' ?>>0%</option>
                                         <option value="25" <?= $s['progress']==25?'selected':'' ?>>25%</option>
                                         <option value="50" <?= $s['progress']==50?'selected':'' ?>>50%</option>
                                         <option value="75" <?= $s['progress']==75?'selected':'' ?>>75%</option>
                                         <option value="100" <?= $s['progress']==100?'selected':'' ?>>100%</option>
                                     </select>
                                     <button type="submit" class="btn-small">Обновить</button>
                                 </form>
                                 <?php else: ?>
                                     <?= $s['progress'] ?>%
                                 <?php endif; ?>
                             </td>
                             <td>
                                 <?php if ($role !== 'client'): ?>
                                 <a href="?id=<?= $project_id ?>&tab=gantt&delete_stage=<?= $s['id'] ?>" onclick="return confirm('Удалить этап?')" class="btn-small">🗑️ Удалить</a>
                                 <?php endif; ?>
                             </td>
                         </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const tasks = [
                        <?php
                        $stages2 = $mysqli->query("SELECT * FROM stages WHERE project_id=$project_id ORDER BY order_index, start_date");
                        $first = true;
                        while($s = $stages2->fetch_assoc()) {
                            if (!$first) echo ",";
                            $first = false;
                            $start = $s['start_date'] ?: $project['start_date'];
                            $end = $s['end_date'] ?: $project['end_date'];
                            if (!$start) $start = date('Y-m-d');
                            if (!$end) $end = date('Y-m-d', strtotime('+7 days'));
                            $progress = isset($s['progress']) ? (int)$s['progress'] : 0;
                            echo "{ name: '" . addslashes($s['name']) . "', start: '$start', end: '$end', progress: $progress }";
                        }
                        ?>
                    ];
                    if (tasks.length > 0) {
                        if (typeof Gantt !== 'undefined') {
                            new Gantt("#gantt", tasks);
                        } else {
                            document.querySelector('.gantt-container').innerHTML = '<p style="color:red">Ошибка: библиотека Ганта не загружена. Проверьте папку assets.</p>';
                        }
                    } else {
                        document.querySelector('.gantt-container').innerHTML = '<p>Нет этапов для отображения диаграммы. Добавьте этапы с датами.</p>';
                    }
                });
            </script>

        <?php elseif ($tab === 'files'): ?>
            <div>
                <?php if ($role !== 'client'): ?>
                <h3>Загрузить документ</h3>
                <form action="document_upload.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="project_id" value="<?= $project_id ?>">
                    <input type="text" name="doc_name" placeholder="Название документа" required>
                    <input type="text" name="version" placeholder="Версия (1.0)" value="1.0">
                    <input type="file" name="file" required>
                    <button type="submit" class="btn">Загрузить</button>
                </form>
                <?php endif; ?>

                <h3>Документы проекта</h3>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Название</th>
                                <th>Версия</th>
                                <th>Загрузил</th>
                                <th>Дата</th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th>Связь с клиентом</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $docs = $mysqli->query("SELECT d.*, u.username as uploader_name FROM documents d LEFT JOIN users u ON d.uploaded_by=u.id WHERE d.project_id=$project_id ORDER BY d.name, d.version DESC");
                        $grouped = [];
                        while($d = $docs->fetch_assoc()) {
                            $key = $d['name'];
                            if (!isset($grouped[$key])) $grouped[$key] = [];
                            $grouped[$key][] = $d;
                        }
                        foreach ($grouped as $doc_name => $versions):
                            $latest = $versions[0];
                        ?>
                        <tr>
                            <td><?= h($doc_name) ?></td>
                            <td><?= h($latest['version']) ?></td>
                            <td><?= h($latest['uploader_name']) ?></td>
                            <td><?= $latest['uploaded_at'] ?></td>
                            <td><a href="<?= $latest['file_path'] ?>" target="_blank" class="btn-small">Скачать</a></td>
                            <td>
                                <?php if ($role !== 'client'): ?>
                                    
                                <?php endif; ?>
                                <?php if (count($versions) > 1){ ?>
                                    <details><summary>История (<?= count($versions) ?> версий)</summary>
                                        <ul>
                                        <?php foreach ($versions as $v): ?>
                                            <li>v<?= h($v['version']) ?> – <a href="<?= $v['file_path'] ?>" target="_blank">скачать</a> (<?= $v['uploaded_at'] ?>)</li>
                                        <?php endforeach; ?>
                                        </ul>
                                    </details>
                                <?php } else{ ?>
                                           <p>1 версия</p>
                                    </details>
                                <?php }?>
                            </td>
                            <td>
                                <?php if ($role !== 'client' && $project['lead_id']): ?>
                                    <a href="publish_document.php?document_id=<?= $latest['id'] ?>&project_id=<?= $project_id ?>" class="btn-small btn-publish" onclick="return confirm('Опубликовать этот документ для клиента?')">📤 Опубликовать</a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($role !== 'client'): ?>
                                    <a href="?id=<?= $project_id ?>&tab=files&delete_document=<?= $latest['id'] ?>" class="btn-small btn-danger" onclick="return confirm('Удалить документ? Это действие необратимо.')">🗑 Удалить</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php elseif ($tab === 'chat'): ?>
                        <div id="chat-container" style="display: flex; flex-direction: column; height: 500px; border: 1px solid #eef2f8; border-radius: 12px; overflow: hidden;">
                        <div id="chat-messages" style="flex: 1; overflow-y: auto; padding: 15px; background: #f9fbfd;">
                            
                        </div>
                            <div style="padding: 12px; background: white; border-top: 1px solid #eef2f8;">
                                <textarea id="chat-input" rows="2" placeholder="Введите сообщение..." style="width: 100%; border-radius: 20px; padding: 8px 12px;"></textarea>
                                <button id="chat-send" class="btn" style="margin-top: 8px;">Отправить</button>
                            </div>
                        </div>
<script>
    (function() {
        const projectId = <?= $project_id ?>;
        let lastMessageId = 0;
        let pollInterval = null;

        function loadMessages() {
            fetch(`api/chat/messages.php?project_id=${projectId}&last_id=${lastMessageId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.messages && data.messages.length) {
                        const container = document.getElementById('chat-messages');
                        data.messages.forEach(msg => {
                            const div = document.createElement('div');
                            div.className = `chat-message ${msg.from === 'client' ? 'client' : 'staff'}`;
                            const time = new Date(msg.created_at).toLocaleTimeString();
                            const name = msg.from === 'client' ? 'Клиент' : 'Сотрудник';
                            div.innerHTML = `<strong>${name}</strong> <small>${time}</small><br><div class="message-text">${escapeHtml(msg.message)}</div>`;
                            container.appendChild(div);
                            lastMessageId = msg.id;
                        });
                        container.scrollTop = container.scrollHeight;
                    }
                })
                .catch(err => console.error('Load error:', err));
        }

        function sendMessage() {
            const input = document.getElementById('chat-input');
            const message = input.value.trim();
            if (!message) return;
            fetch('api/chat/send.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ project_id: projectId, message: message })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'ok') {
                    input.value = '';
                    loadMessages();
                } else {
                    alert('Ошибка отправки: ' + (data.error || 'Неизвестная ошибка'));
                }
            })
            .catch(err => console.error('Send error:', err));
        }

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }

        const sendBtn = document.getElementById('chat-send');
        const chatInput = document.getElementById('chat-input');
        sendBtn.addEventListener('click', sendMessage);
        chatInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        loadMessages();
        pollInterval = setInterval(loadMessages, 4000);
        window.addEventListener('beforeunload', () => clearInterval(pollInterval));
    })();
</script>
            <style>
                .chat-message {
                    margin-bottom: 15px;
                    padding: 8px 12px;
                    border-radius: 18px;
                    max-width: 70%;
                    clear: both;
                }
                .chat-message.staff {
                    background: #e3f2fd;
                    float: left;
                }
                .chat-message.client {
                    background: #d4edda;
                    float: right;
                }
                .chat-message strong {
                    font-size: 0.8rem;
                }
                .chat-message small {
                    font-size: 0.7rem;
                    color: #6c757d;
                    margin-left: 8px;
                }
                #chat-container {
                    margin: 20px 0;
                }
            </style>
        <?php endif; ?>
    </div>
</div>
<?php include 'footer.php'; ?>
<script src="script.js?v=3"></script>
</body>
</html>