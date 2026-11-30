document.querySelector('[data-nav-toggle]')?.addEventListener('click', () => {
    document.body.classList.toggle('nav-open');
});

document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            event.preventDefault();
            return;
        }
        const button = form.querySelector('[type="submit"]');
        if (button) {
            button.disabled = true;
        }
    });
});
