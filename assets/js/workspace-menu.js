const workspaceMenu = document.querySelector('.workspace-menu');
workspaceMenu.hidden = false;
workspaceMenu.addEventListener('click', () => {
    const expanded = workspaceMenu.getAttribute('aria-expanded') === 'true';
    workspaceMenu.setAttribute('aria-expanded', String(!expanded));
});
workspaceMenu.closest('aside').addEventListener('keydown', event => {
    if (event.key === 'Escape' && workspaceMenu.getAttribute('aria-expanded') === 'true') {
        workspaceMenu.setAttribute('aria-expanded', 'false');
        workspaceMenu.focus();
    }
});
