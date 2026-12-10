const helpDialog = document.querySelector("#help-desk-dialog");
const helpForm = document.querySelector("#help-desk-form");
if (!helpDialog || !helpForm) {
  throw new Error("Help desk dialog markup is missing.");
}
const helpFeedback = document.querySelector("#help-feedback");
const helpSend = helpForm.querySelector('button[type="submit"]');

for (const button of document.querySelectorAll("[data-open-help]")) {
  button.addEventListener("click", () => {
    if (!helpDialog.open) helpDialog.showModal();
  });
}
document.querySelector("#help-close").addEventListener("click", () => helpDialog.close());

helpForm.addEventListener("submit", async event => {
  event.preventDefault();
  if (helpSend.disabled) return;
  helpSend.disabled = true;
  helpFeedback.classList.remove("help-error");
  helpFeedback.textContent = "Sending your report…";
  let response;
  try {
    response = await fetch(helpForm.action, {
      method: "POST",
      body: new URLSearchParams(new FormData(helpForm)),
      headers: { Accept: "application/json" },
    });
    const body = await response.text();
    let result;
    try {
      result = JSON.parse(body.replace(/^\uFEFF/, "").trim());
    } catch (error) {
      if (!(error instanceof SyntaxError)) throw error;
      helpFeedback.classList.add("help-error");
      helpFeedback.textContent = `The server returned an unexpected response (HTTP ${response.status}). Your message is still in the form.`;
      return;
    }
    if (!response.ok || !result || typeof result !== "object" || !Number.isInteger(result.id)) {
      helpFeedback.classList.add("help-error");
      helpFeedback.textContent = typeof result?.message === "string"
        ? result.message
        : "Could not send the report. Please try again.";
      return;
    }
    helpForm.reset();
    helpFeedback.textContent = `Report #${result.id} sent to the exam team.`;
  } catch {
    helpFeedback.classList.add("help-error");
    helpFeedback.textContent = `Could not connect to the help desk${response ? ` (HTTP ${response.status})` : ""}. Your message is still in the form.`;
  } finally {
    helpSend.disabled = false;
  }
});
