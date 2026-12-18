const button = document.getElementById('site-menu-button');
const navigation = document.getElementById('site-navigation');
const header = button.closest('.site-header');
const mobile = window.matchMedia('(max-width: 680px)');
const hoverInput = window.matchMedia('(hover: hover) and (pointer: fine)');

navigation.querySelectorAll('.site-nav-menu').forEach(menu => {
    menu.addEventListener('toggle', () => {
        if (menu.open) {
            navigation.querySelectorAll('.site-nav-menu[open]').forEach(otherMenu => {
                if (otherMenu !== menu) otherMenu.open = false;
            });
        }
    });

    if (hoverInput.matches) {
        menu.addEventListener('pointerenter', () => {
            if (!menu.open) {
                menu.dataset.hoverOpened = 'true';
                menu.open = true;
            }
        });
        menu.addEventListener('pointerleave', () => {
            if (menu.dataset.hoverOpened === 'true') {
                delete menu.dataset.hoverOpened;
                if (!menu.contains(document.activeElement)) menu.open = false;
            }
        });
        menu.addEventListener('focusout', event => {
            if (menu.dataset.hoverOpened === 'true' && !menu.matches(':hover') && !menu.contains(event.relatedTarget)) {
                delete menu.dataset.hoverOpened;
                menu.open = false;
            }
        });
    }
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

function updateHeaderScrollState() {
    header.classList.toggle('is-scrolled', !mobile.matches && window.scrollY > 12);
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
mobile.addEventListener('change', () => {
    updateLayout();
    updateHeaderScrollState();
});
window.addEventListener('scroll', updateHeaderScrollState, { passive: true });
updateLayout();
updateHeaderScrollState();
