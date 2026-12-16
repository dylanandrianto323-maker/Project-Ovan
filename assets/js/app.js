document.addEventListener('DOMContentLoaded', () => {
    const menuToggle = document.querySelector('.menu-toggle');
    const mainNav = document.querySelector('.main-nav');
    if (menuToggle && mainNav) {
        menuToggle.addEventListener('click', () => {
            const expanded = menuToggle.getAttribute('aria-expanded') === 'true';
            menuToggle.setAttribute('aria-expanded', String(!expanded));
            mainNav.classList.toggle('is-open', !expanded);
        });
    }

    const profileTrigger = document.querySelector('.profile-trigger');
    const profileMenu = document.querySelector('.profile-menu');
    if (profileTrigger && profileMenu) {
        profileTrigger.addEventListener('click', () => {
            const expanded = profileTrigger.getAttribute('aria-expanded') === 'true';
            profileTrigger.setAttribute('aria-expanded', String(!expanded));
            profileMenu.classList.toggle('is-open', !expanded);
        });
        document.addEventListener('click', (event) => {
            if (!profileMenu.contains(event.target)) {
                profileTrigger.setAttribute('aria-expanded', 'false');
                profileMenu.classList.remove('is-open');
            }
        });
    }

    document.querySelectorAll('form[onsubmit]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm('Hapus produk ini?')) event.preventDefault();
        });
        form.removeAttribute('onsubmit');
    });
});
