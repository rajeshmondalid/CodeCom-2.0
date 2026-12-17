const standingsStatus = document.querySelector("#standings-status");
const refreshStandingsButton = document.querySelector("#refresh-standings");
let refreshingStandings = false;
let refreshSeconds;
let refreshTimer;

function updateRefreshInterval(board) {
  const seconds = Number(board.dataset.refreshSeconds);
  const interval = [15, 30, 60, 120].includes(seconds) ? seconds : 30;
  if (interval !== refreshSeconds) {
    clearInterval(refreshTimer);
    refreshSeconds = interval;
    refreshTimer = setInterval(refreshStandings, refreshSeconds * 1000);
  }
}

async function refreshStandings() {
  if (document.hidden || refreshingStandings) return;
  refreshingStandings = true;
  refreshStandingsButton.disabled = true;
  try {
    const exam = document.querySelector("#standings-data").dataset.exam;
    const response = await fetch(`rankings.php?fragment=1&exam=${encodeURIComponent(exam)}`, { cache: "no-store" });
    if (response.status === 401) {
      document.querySelector("#standings-data").replaceChildren();
      standingsStatus.textContent = "Your session ended. Sign in to refresh the standings.";
      return;
    }
    if (response.status === 403) {
      document.querySelector("#standings-data").replaceChildren();
      standingsStatus.textContent = "The participant leaderboard is currently hidden.";
      return;
    }
    if (!response.ok) throw new Error("Leaderboard unavailable");
    const content = new DOMParser().parseFromString(await response.text(), "text/html");
    const updated = content.querySelector("#standings-data");
    if (!updated) throw new Error("Invalid standings response");
    const current = document.querySelector("#standings-data");
    const currentTeams = current.querySelectorAll("details[data-team]");
    const openTeams = new Set([...currentTeams].filter(detail => detail.open).map(detail => detail.dataset.team));
    const focusedDetail = document.activeElement?.closest("details[data-team]");
    const focusedTeam = current.contains(focusedDetail) ? focusedDetail.dataset.team : null;
    for (const detail of updated.querySelectorAll("details[data-team]")) detail.open = openTeams.has(detail.dataset.team);
    current.replaceWith(updated);
    updateRefreshInterval(updated);
    if (focusedTeam) {
      updated.querySelector(`details[data-team="${CSS.escape(focusedTeam)}"] summary`)?.focus({ preventScroll: true });
    }
    const stamp = new Intl.DateTimeFormat(undefined, { timeStyle: "short" }).format(new Date());
    standingsStatus.textContent = `Updated ${stamp} · refreshes every ${refreshSeconds} seconds`;
  } catch {
    standingsStatus.textContent = "Could not refresh. Showing the last available standings.";
  } finally {
    refreshStandingsButton.disabled = false;
    refreshingStandings = false;
  }
}

refreshStandingsButton.addEventListener("click", refreshStandings);
updateRefreshInterval(document.querySelector("#standings-data"));
document.addEventListener("visibilitychange", () => {
  if (!document.hidden) refreshStandings();
});
