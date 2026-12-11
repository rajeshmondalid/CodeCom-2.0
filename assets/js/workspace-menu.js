const workspaceMenu = document.querySelector('.workspace-menu');
const sidebar = workspaceMenu.closest('aside');
const narrowWorkspace = window.matchMedia('(max-width: 760px)');
function setWorkspaceMenu(expanded) {
    workspaceMenu.setAttribute('aria-expanded', String(expanded));
    workspaceMenu.textContent = expanded ? 'Close menu' : 'Open menu';
}

setWorkspaceMenu(!narrowWorkspace.matches);
workspaceMenu.hidden = false;
workspaceMenu.addEventListener('click', () => {
    const expanded = workspaceMenu.getAttribute('aria-expanded') === 'true';
    setWorkspaceMenu(!expanded);
});
narrowWorkspace.addEventListener('change', event => setWorkspaceMenu(!event.matches));
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && workspaceMenu.getAttribute('aria-expanded') === 'true') {
        setWorkspaceMenu(false);
        workspaceMenu.focus();
    }
});
document.addEventListener('pointerdown', event => {
    if (narrowWorkspace.matches && !sidebar.contains(event.target)) {
        setWorkspaceMenu(false);
    }
});
