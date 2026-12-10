const standingsStatus = document.querySelector("#standings-status");
const refreshStandingsButton = document.querySelector("#refresh-standings");
let refreshingStandings = false;

async function refreshStandings() {
  if (document.hidden || refreshingStandings) return;
  refreshingStandings = true;
  refreshStandingsButton.disabled = true;
  try {
    const response = await fetch("rankings.php?fragment=1", { cache: "no-store" });
    if (response.status === 401) {
      standingsStatus.textContent = "Your session ended. Sign in to refresh the standings.";
      return;
    }
    if (!response.ok) throw new Error("Leaderboard unavailable");
    const content = new DOMParser().parseFromString(await response.text(), "text/html");
    const updated = content.querySelector("#standings-data");
    if (!updated) throw new Error("Invalid standings response");
    const current = document.querySelector("#standings-data");
    const currentTable = current.querySelector(".rankings-table");
    const focus = current.contains(document.activeElement) ? document.activeElement : null;
    const openTeams = new Set([...current.querySelectorAll("details[open]")].map(detail => detail.dataset.team));
    const focusedTeam = focus?.closest("details")?.dataset.team;
    for (const detail of updated.querySelectorAll("details")) detail.open = openTeams.has(detail.dataset.team);
    current.replaceWith(updated);
    const updatedTable = updated.querySelector(".rankings-table");
    if (updatedTable && currentTable) updatedTable.scrollLeft = currentTable.scrollLeft;
    if (focus === currentTable) updatedTable?.focus({ preventScroll: true });
    if (focusedTeam) {
      updated.querySelector(`details[data-team="${CSS.escape(focusedTeam)}"] summary`)?.focus({ preventScroll: true });
    }
    const stamp = new Intl.DateTimeFormat(undefined, { timeStyle: "short" }).format(new Date());
    standingsStatus.textContent = `Updated ${stamp} · refreshes every 30 seconds`;
  } catch {
    standingsStatus.textContent = "Could not refresh. Showing the last available standings.";
  } finally {
    refreshStandingsButton.disabled = false;
    refreshingStandings = false;
  }
}

refreshStandingsButton.addEventListener("click", refreshStandings);
setInterval(refreshStandings, 30000);
document.addEventListener("visibilitychange", () => {
  if (!document.hidden) refreshStandings();
});
