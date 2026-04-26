<div class="menu">
    <div class="logo">
        <img src="logo.svg" alt="Логотип">
        <a href="dashboard.php">🏗️ Основа</a>
    </div>
    <div class="nav" id="mainNav">
        <a href="dashboard.php">📊 Дашборд</a>
        <a href="projects.php">📁 Проекты</a>
        <a href="documents.php">📄 Документы</a>
        <a href="weekly_stages.php">🗓️ Этапы недели</a>
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="users.php">👥 Пользователи</a>
            <a href="leads.php">📋 Заявки</a>
        <?php endif; ?>
        <a href="logout.php">🚪 Выход</a>
    </div>
    <div class="user-info">
        <span>👋 <?= h($_SESSION['username']) ?></span>
        <span>(<?= roleText($_SESSION['role']) ?>)</span>
    </div>
    <button class="burger" id="burgerBtn">☰</button>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const burger = document.getElementById('burgerBtn');
        const nav = document.getElementById('mainNav');
        if (burger && nav) {
            burger.addEventListener('click', function(e) {
                e.preventDefault();
                nav.classList.toggle('active');
            });
        }
    });
</script>