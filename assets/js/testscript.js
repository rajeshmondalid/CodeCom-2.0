const separator = document.querySelector(".separator");
const leftPanel = document.querySelector(".left-panel");
const rightPanel = document.querySelector(".right-panel");
const container = document.querySelector(".container");

let isResizing = false;

separator.addEventListener("mousedown", (event) => {
  isResizing = true;
  document.body.style.cursor = "ew-resize";
  document.addEventListener("mousemove", onMouseMove);
  document.addEventListener("mouseup", onMouseUp);
});

function onMouseMove(event) {
  const containerRect = container.getBoundingClientRect();
  const separatorWidth = separator.offsetWidth;

  // Calculate the new width of the left panel
  const newLeftWidth = event.clientX - containerRect.left;

  // Apply constraints to avoid panels being too small
  const minPanelWidth = 200; // Minimum width for each panel
  if (
    newLeftWidth < minPanelWidth ||
    newLeftWidth > containerRect.width - separatorWidth - minPanelWidth
  )
    return;

  leftPanel.style.width = `${newLeftWidth}px`;
  rightPanel.style.width = `${containerRect.width - newLeftWidth - separatorWidth
    }px`;
}

function onMouseUp() {
  isResizing = false;
  document.body.style.cursor = "";
  document.removeEventListener("mousemove", onMouseMove);
  document.removeEventListener("mouseup", onMouseUp);
}

var editor = ace.edit("editor");
editor.setTheme("ace/theme/dracula");
editor.session.setMode("ace/mode/c_cpp");
editor.setOptions({
  fontFamily: "monospace",
  fontSize: "16px",
  showPrintMargin: false,
});

const totalTime = 0.1; // Minutes
let timeLeft = totalTime * 60; // seconds
const timerEl = document.querySelector("#timer");
const timerWrapperEl = document.querySelector("#timer-wrapper");

const countdown = setInterval(() => {
  timeLeft -= 1;
  if (timeLeft <= 0) {
    clearInterval(countdown);
    timerEl.textContent = "Time's up!";
    timerWrapperEl.style.backgroundColor = "#aa0000";
    return;
  }
  const minutes = Math.floor(timeLeft / 60);
  const seconds = timeLeft % 60;
  timerEl.textContent = `${minutes.toString().padStart(2, "0")}:${seconds
    .toString()
    .padStart(2, "0")}`;
}, 1000);

const editorTab = document.querySelector("#editor");
const outputTab = document.querySelector("#output-tab");
const editorTabBtn = document.querySelector("#editor-tab-button");
const outputTabBtn = document.querySelector("#output-tab-button");
outputTab.style.display = "none";
editorTabBtn.addEventListener("click", () => {
  outputTab.style.display = "none";
  editorTab.style.display = "block";
  if (editorTabBtn.classList.contains("active")) {
    return;
  }
  editorTabBtn.classList.toggle("active");
  outputTabBtn.classList.toggle("active");
});
outputTabBtn.addEventListener("click", () => {
  outputTab.style.display = "block";
  editorTab.style.display = "none";
  if (outputTabBtn.classList.contains("active")) {
    return;
  }
  editorTabBtn.classList.toggle("active");
  outputTabBtn.classList.toggle("active");
});


let code;

window.addEventListener("load", (event) => {
  document.getElementById("runcode-btn").addEventListener("click", () => {
    code = editor.getValue();
  })
});

(async () => {
    try {
        const response = await axios.get('https://emkc.org/api/v2/piston/runtimes');
        console.log(response.data); // Log the response data
    } catch (error) {
        console.error('Error fetching runtimes:', error.message);
    }
})();