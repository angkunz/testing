(function () {
    document.addEventListener('DOMContentLoaded', () => {
        const navToggle = document.getElementById('navToggle');
        const mainNav = document.getElementById('mainNav');
        if (navToggle && mainNav) {
            navToggle.addEventListener('click', () => {
                mainNav.classList.toggle('open');
            });
        }

        const hero = document.body.dataset.hero;
        if (hero) {
            document.body.style.setProperty('--hero-image', `url('${hero}')`);
        }

        document.querySelectorAll('[data-chart]').forEach((canvas) => {
            if (typeof Chart === 'undefined') {
                return;
            }
            try {
                const config = JSON.parse(canvas.dataset.chart || '{}');
                new Chart(canvas, config);
            } catch (error) {
                console.error('ไม่สามารถสร้างกราฟได้', error);
            }
        });

        const importTriggers = document.querySelectorAll('[data-import-toggle]');
        importTriggers.forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = document.querySelector(btn.dataset.importToggle);
                if (target) {
                    target.classList.toggle('hidden');
                }
            });
        });

        document.querySelectorAll('[data-autosubmit] select').forEach((select) => {
            select.addEventListener('change', () => {
                select.closest('form').submit();
            });
        });
    });
})();
