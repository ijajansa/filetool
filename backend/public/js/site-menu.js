const button = document.getElementById('site-menu-button');
const navigation = document.getElementById('site-navigation');
const mobile = window.matchMedia('(max-width: 680px)');

navigation.querySelectorAll('.site-nav-menu').forEach(menu => {
    menu.addEventListener('toggle', () => {
        if (menu.open) {
            navigation.querySelectorAll('.site-nav-menu[open]').forEach(otherMenu => {
                if (otherMenu !== menu) otherMenu.open = false;
            });
        }
    });
});

function setMenu(open) {
    button.setAttribute('aria-expanded', String(open));
    navigation.hidden = mobile.matches && !open;
}

function updateLayout() {
    button.hidden = !mobile.matches;
    setMenu(false);
    if (mobile.matches && navigation.contains(document.activeElement)) {
        button.focus();
    }
}

button.addEventListener('click', () => setMenu(button.getAttribute('aria-expanded') !== 'true'));
button.closest('header').addEventListener('keydown', event => {
    if (event.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
        setMenu(false);
        button.focus();
    }
});
navigation.addEventListener('click', event => {
    if (mobile.matches && event.target.closest('a')) setMenu(false);
});
navigation.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        const openMenu = event.target.closest('details[open]');
        if (openMenu) {
            openMenu.open = false;
            openMenu.querySelector('summary').focus();
            event.stopPropagation();
        }
    }
});
mobile.addEventListener('change', updateLayout);
updateLayout();
