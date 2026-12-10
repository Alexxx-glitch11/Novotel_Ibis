(() => {
    document.addEventListener('click', (event) => {
        const toggleBtn = event.target.closest?.('[data-toggle]');
        if (toggleBtn) {
            const target = document.getElementById(toggleBtn.dataset.toggle);
            if (target) target.hidden = !target.hidden;
            return;
        }

        const sidebar = document.querySelector('[data-sidebar]');
        if (sidebar?.classList.contains('is-open') && !sidebar.contains(event.target) && !event.target.closest('[data-sidebar-toggle]')) {
            sidebar.classList.remove('is-open');
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target.closest?.('form[data-confirm]');
        if (form && !confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });

    document.querySelector('[data-sidebar-toggle]')?.addEventListener('click', () => {
        document.querySelector('[data-sidebar]')?.classList.toggle('is-open');
    });
})();
