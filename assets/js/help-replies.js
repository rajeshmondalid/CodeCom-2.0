const replyDialog = document.querySelector("#help-reply-dialog");
if (replyDialog) {
  const teamId = replyDialog.dataset.teamId;
  const issueText = document.querySelector("#help-reply-issue");
  const messageText = document.querySelector("#help-reply-message");
  const statusText = document.querySelector("#help-reply-status");
  const locallyDismissedVersions = new Map();
  let currentReplyId = 0;
  let currentVersion = "";
  let storageWarningShown = false;
  let feedWarningShown = false;
  let polling = false;

  function getDismissedVersion(replyId) {
    try {
      return localStorage.getItem(`codecom:help-reply-dismissed:${teamId}:${replyId}`)
        || locallyDismissedVersions.get(replyId)
        || "";
    } catch (error) {
      if (!storageWarningShown) {
        console.warn("Help reply dismissal could not be saved in this browser.", error);
        storageWarningShown = true;
      }
      return locallyDismissedVersions.get(replyId) || "";
    }
  }

  function saveDismissedVersion(replyId, version) {
    locallyDismissedVersions.set(replyId, version);
    try {
      localStorage.setItem(`codecom:help-reply-dismissed:${teamId}:${replyId}`, version);
    } catch (error) {
      if (!storageWarningShown) {
        console.warn("Help reply dismissal could not be saved in this browser.", error);
        storageWarningShown = true;
      }
    }
  }

  replyDialog.addEventListener("close", () => {
    if (currentReplyId && currentVersion) saveDismissedVersion(currentReplyId, currentVersion);
  });
  document.querySelector("#help-reply-close").addEventListener("click", () => replyDialog.close());

  async function checkForReply() {
    if (polling || document.visibilityState === "hidden") return;
    polling = true;
    try {
      const response = await fetch("help_replies.php", {
        headers: { Accept: "application/json" },
        cache: "no-store",
      });
      if (!response.ok) throw new Error(`Help reply request failed with HTTP ${response.status}.`);
      const result = await response.json();
      if (!Array.isArray(result.replies)) {
        feedWarningShown = false;
        return;
      }

      const reply = result.replies.slice().reverse().find(item => item && Number.isInteger(item.id)
        && typeof item.message === "string" && typeof item.description === "string"
        && typeof item.replied_at === "string"
        && getDismissedVersion(item.id) !== item.replied_at);
      if (!reply) {
        if (replyDialog.open && currentReplyId && getDismissedVersion(currentReplyId) === currentVersion) {
          replyDialog.close();
        }
        feedWarningShown = false;
        return;
      }

      currentReplyId = reply.id;
      currentVersion = reply.replied_at;
      issueText.textContent = `Your report (#${reply.id}): ${reply.description}`;
      messageText.textContent = reply.message;
      statusText.textContent = reply.status === "resolved"
        ? "This query is marked resolved."
        : "This query is still open.";
      if (!replyDialog.open) replyDialog.showModal();
      feedWarningShown = false;
    } catch (error) {
      if (!feedWarningShown) {
        console.error("Could not check for help desk replies.", error);
        feedWarningShown = true;
      }
    } finally {
      polling = false;
    }
  }

  checkForReply();
  window.setInterval(checkForReply, 15000);
  document.addEventListener("visibilitychange", checkForReply);
}
