const menuButton = document.getElementById('admin-menu-button');
const sidebar = document.getElementById('admin-sidebar');
const closeButton = document.getElementById('admin-sidebar-close');
const backdrop = document.getElementById('admin-sidebar-backdrop');
const accountMenu = document.querySelector('.admin-account-menu');
const mobile = window.matchMedia('(max-width: 780px)');

function setSidebarOpen(open) {
    menuButton.setAttribute('aria-expanded', String(open));
    sidebar.classList.toggle('is-open', open);
    backdrop.hidden = !open;
    backdrop.classList.toggle('is-visible', open);
    if (open) {
        closeButton.focus();
    }
}

function updateLayout() {
    menuButton.hidden = !mobile.matches;
    closeButton.hidden = !mobile.matches;
    setSidebarOpen(false);
}

menuButton.addEventListener('click', () => {
    setSidebarOpen(menuButton.getAttribute('aria-expanded') !== 'true');
});
closeButton.addEventListener('click', () => {
    setSidebarOpen(false);
    menuButton.focus();
});
backdrop.addEventListener('click', () => {
    setSidebarOpen(false);
    menuButton.focus();
});
sidebar.addEventListener('click', event => {
    if (mobile.matches && event.target.closest('a')) {
        setSidebarOpen(false);
    }
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && menuButton.getAttribute('aria-expanded') === 'true') {
        setSidebarOpen(false);
        menuButton.focus();
    }
    if (event.key === 'Escape' && accountMenu.open) {
        accountMenu.open = false;
        accountMenu.querySelector('summary').focus();
    }
});
document.addEventListener('click', event => {
    if (accountMenu.open && !accountMenu.contains(event.target)) {
        accountMenu.open = false;
    }
});
mobile.addEventListener('change', updateLayout);
updateLayout();
