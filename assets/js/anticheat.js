// Anticheat State Variables
let isFocused = true;
let idleTime = 0;
let isFullscreen = false;
let tabSwitchCount = 0;

// Warnings
const warningMessage = document.getElementById("warning");

// Add Anticheat Listeners
function setupAnticheat() {

  // Monitor Tab Switches
  document.addEventListener("visibilitychange", () => {
    if (document.hidden) {
      showWarning("Switching tabs is not allowed!");
      tabSwitchCount++;
    }
  });

  // Monitor Screen Focus
  window.addEventListener("focus", () => {
    isFocused = true;
  });

  window.addEventListener("blur", () => {
    isFocused = false;
    showWarning("Keep the exam window in focus!");
  });

  document.addEventListener("keydown", function (e) {
    // Disable F12 key
    if (e.key === "F12" || e.keyCode === 123) {
      e.preventDefault();
      return false;
    }

    // Disable Ctrl+Shift+I or Cmd+Option+I
    if ((e.ctrlKey || e.metaKey) && e.shiftKey && e.key === "I") {
      e.preventDefault();
      return false;
    }

    // Disable Ctrl+Shift+J (or Cmd+Opt+J)
    if ((e.ctrlKey || e.metaKey) && e.shiftKey && e.key === "J") {
      e.preventDefault();
      return false;
    }

    // Disable Ctrl+U (View Source)
    if ((e.ctrlKey || e.metaKey) && e.key === "U") {
      e.preventDefault();
      return false;
    }
  });

  // Disable Right-Click
  document.addEventListener("contextmenu", (e) => {
    e.preventDefault();
    showWarning("Right-clicking is not allowed!");
  });

  // Detect Fullscreen Exit
  document.addEventListener("fullscreenchange", () => {
    isFullscreen = !!document.fullscreenElement;
    if (!isFullscreen) {
      showWarning("You must stay in fullscreen mode!");
      pauseExamToggle();
    }
  });

  // Detect Developer Tools
  setInterval(() => {
    if (isDevToolsOpen()) {
      showWarning("Developer tools are not allowed!");
    }
  }, 1000);
}

// Show Warning Messages
function showWarning(message) {
  warningMessage.innerText = message;
  warningMessage.style.color = "red";
  setTimeout(() => (warningMessage.innerText = ""), 5000);
}

// Developer Tools Detection
function isDevToolsOpen() {
  let devtools = false;
  const threshold = 160;
  const widthThreshold = window.outerWidth - window.innerWidth > threshold;
  const heightThreshold = window.outerHeight - window.innerHeight > threshold;
  if (widthThreshold || heightThreshold) {
    devtools = true;
  }
  return devtools;
}

// Setup and Initialize Anticheat
setupAnticheat();