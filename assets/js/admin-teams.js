const teamGrid = document.querySelector("#team-grid");
if (teamGrid) {
  const cards = [...teamGrid.querySelectorAll(".teams-card")];
  const search = document.querySelector("#team-search");
  const order = document.querySelector("#team-order");
  const results = document.querySelector("#team-results");
  const noMatches = document.querySelector("#team-no-matches");
  const dialog = document.querySelector("#team-delete-dialog");
  const collator = new Intl.Collator(undefined, { sensitivity: "base", numeric: true });
  const searchable = new Map(cards.map(card => [card, card.dataset.search.toLocaleLowerCase()]));

  function filterTeams() {
    const terms = search.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
    let visible = 0;
    for (const card of cards) {
      card.hidden = !terms.every(term => searchable.get(card).includes(term));
      if (!card.hidden) visible++;
    }
    results.textContent = `Showing ${visible} of ${cards.length} teams`;
    noMatches.hidden = visible !== 0;
  }

  search.addEventListener("input", filterTeams);
  order.addEventListener("change", () => {
    cards.sort((left, right) => {
      const newest = Number(right.dataset.id) - Number(left.dataset.id);
      return order.value === "name" ? collator.compare(left.dataset.name, right.dataset.name) || newest : newest;
    });
    teamGrid.append(...cards);
  });
  document.querySelector("#team-clear-search").addEventListener("click", () => {
    search.value = "";
    filterTeams();
    search.focus();
  });
  teamGrid.addEventListener("click", event => {
    const trigger = event.target.closest(".team-delete-trigger");
    if (!trigger) return;
    const card = trigger.closest(".teams-card");
    document.querySelector("#team-delete-name").textContent = card.dataset.name;
    document.querySelector("#team-delete-id").value = card.dataset.id;
    dialog.showModal();
  });
}
