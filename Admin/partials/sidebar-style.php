<style>
body:has(> .admin-sidebar) { padding-left: 260px !important; }
@media screen and (min-width: 761px) {
    .shared-admin > body:has(> .admin-sidebar) {
        padding-inline: 300px 40px !important;
    }
}
.admin-sidebar {
    box-sizing: border-box;
    position: fixed;
    z-index: 1000;
    inset: 0 auto 0 0;
    display: flex;
    flex-direction: column;
    width: 244px;
    height: 100vh;
    height: 100dvh;
    padding: 1.15rem .8rem .85rem;
    border-right: 1px solid #263244;
    background: #111827;
    color: #cbd5e1;
    font: 500 .9rem/1.35 Inter, system-ui, sans-serif;
}
.admin-sidebar-brand {
    display: flex;
    align-items: flex-start;
    flex-direction: column;
    gap: .15rem;
    min-height: 3.2rem;
    margin: 0 .4rem 1.5rem;
    color: #f8fafc;
    text-decoration: none;
}
.admin-sidebar-brand-copy { display: grid; gap: .1rem; }
.admin-sidebar-brand-copy small {
    color: #94a3b8;
    font-size: .65rem;
    font-weight: 700;
    letter-spacing: .12em;
}
.admin-sidebar-label {
    margin: 0 .65rem .5rem;
    color: #7c8ba1;
    font-size: .67rem;
    font-weight: 700;
    letter-spacing: .1em;
    text-transform: uppercase;
}
.admin-sidebar nav {
    display: flex;
    flex: 1;
    flex-direction: column;
    justify-content: flex-start;
    gap: .18rem;
    min-height: 0;
    min-width: 0;
    margin: 0;
    overflow-y: auto;
    overflow-x: hidden;
}
.admin-sidebar nav a,
.admin-sidebar summary,
.admin-sidebar-footer a {
    display: flex;
    align-items: center;
    min-height: 2.55rem;
    padding: .55rem .7rem;
    border: 0;
    border-radius: .5rem;
    background: transparent;
    color: #cbd5e1;
    font-size: .87rem;
    font-weight: 550;
    text-decoration: none;
    white-space: nowrap;
    cursor: pointer;
    transition: background-color .15s ease, color .15s ease;
}
.admin-sidebar nav a:hover,
.admin-sidebar summary:hover,
.admin-sidebar-footer a:hover {
    background: #1f2937;
    color: #f8fafc;
}
.admin-sidebar nav a:is(.admin-sidebar-active, [aria-current="page"]),
.admin-sidebar summary.admin-sidebar-active {
    background: #172554;
    color: #bfdbfe;
    font-weight: 650;
}
.admin-sidebar nav a:is(.admin-sidebar-active, [aria-current="page"]) {
    box-shadow: inset 3px 0 #60a5fa;
}
.admin-sidebar-more summary {
    justify-content: space-between;
    list-style: none;
}
.admin-sidebar-more summary::-webkit-details-marker { display: none; }
.admin-sidebar-more summary::after {
    width: .4rem;
    height: .4rem;
    margin: 0 .2rem .2rem 0;
    border-right: 1.5px solid currentColor;
    border-bottom: 1.5px solid currentColor;
    content: "";
    transform: rotate(45deg);
    transition: transform .15s ease;
}
.admin-sidebar-more[open] summary::after {
    margin-bottom: 0;
    transform: rotate(225deg);
}
.admin-sidebar-subnav {
    display: grid;
    gap: .1rem;
    margin: .15rem 0 .35rem .65rem;
    padding-left: .5rem;
    border-left: 1px solid #263244;
}
.admin-sidebar-subnav a { min-height: 2.3rem !important; font-size: .82rem !important; }
.admin-sidebar-footer {
    display: grid;
    gap: .18rem;
    margin-top: .8rem;
    padding-top: .75rem;
    border-top: 1px solid #263244;
}
.admin-sidebar-footer a { min-height: 2.35rem; font-size: .82rem; }
.admin-sidebar-footer a:last-child { color: #fca5a5; }
@media (max-width: 760px) {
    body:has(> .admin-sidebar) { padding-left: 0 !important; padding-bottom: calc(76px + env(safe-area-inset-bottom)) !important; }
    .shared-admin > body:has(> .admin-sidebar) { padding-inline: 1rem !important; }
    .admin-sidebar {
        inset: auto 0 0;
        flex-direction: row;
        width: 100%;
        height: calc(68px + env(safe-area-inset-bottom));
        padding: .35rem .35rem calc(.35rem + env(safe-area-inset-bottom));
        border-top: 1px solid #263244;
        border-right: 0;
    }
    .admin-sidebar-brand, .admin-sidebar-label { display: none; }
    .admin-sidebar nav {
        flex-direction: row;
        align-items: center;
        gap: .15rem;
        overflow-x: auto;
        overflow-y: hidden;
    }
    .admin-sidebar nav a,
    .admin-sidebar summary {
        flex: none;
        min-height: 44px;
        padding: .55rem .65rem;
        font-size: .78rem;
    }
    .admin-sidebar nav a:is(.admin-sidebar-active, [aria-current="page"]) { box-shadow: inset 0 -3px #60a5fa; }
    .admin-sidebar-more[open] { display: flex; align-items: center; }
    .admin-sidebar-subnav {
        display: flex;
        flex-direction: row;
        gap: .15rem;
        margin: 0;
        padding: 0;
        border: 0;
    }
    .admin-sidebar-subnav a { flex: none; }
    .admin-sidebar-footer {
        display: flex;
        flex: none;
        gap: .1rem;
        margin: 0 0 0 .2rem;
        padding: 0 0 0 .2rem;
        border-top: 0;
        border-left: 1px solid #263244;
    }
    .admin-sidebar-footer a { min-height: 44px; padding: .4rem; font-size: .73rem; }
}
@media print {
    body:has(> .admin-sidebar) { padding: 0 !important; }
    .admin-sidebar { display: none !important; }
}
.admin-sidebar { box-shadow: 8px 0 28px rgb(0 0 0 / 12%); }
</style>
