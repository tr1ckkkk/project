document.addEventListener('DOMContentLoaded', function() {
    // Активная вкладка на странице проекта
    const urlParams = new URLSearchParams(window.location.search);
    const activeTab = urlParams.get('tab') || 'info';
    document.querySelectorAll('.tab-link').forEach(link => {
        if (link.dataset.tab === activeTab) {
            link.classList.add('active');
        } else {
            link.classList.remove('active');
        }
    });
});

(function() {
    function initToggle() {
        var toggles = document.querySelectorAll('.stage-desc-toggle');
        for (var i = 0; i < toggles.length; i++) {
            var toggle = toggles[i];
            toggle.removeEventListener('click', handler);
            toggle.addEventListener('click', handler);
        }
    }

    function handler(e) {
        e.preventDefault();
        var container = this.parentNode;
        if (!container) return;
        var shortSpan = container.querySelector('.stage-desc-short');
        var fullSpan = container.querySelector('.stage-desc-full');
        if (fullSpan && shortSpan) {
            if (fullSpan.style.display === 'none') {
                fullSpan.style.display = 'inline';
                shortSpan.style.display = 'none';
                this.textContent = 'Скрыть';
            } else {
                fullSpan.style.display = 'none';
                shortSpan.style.display = 'inline';
                this.textContent = 'Подробнее';
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initToggle);
    } else {
        initToggle();
    }
})();

