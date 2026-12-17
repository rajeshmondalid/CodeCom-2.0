// UI References
const leftPanel = document.querySelector(".left-panel");
const timerEl = document.querySelector("#timer");
const timerWrapperEl = document.querySelector("#timer-wrapper");
const outputTextEl = document.querySelector("#output-text");
const errorTextEl = document.querySelector("#error-text");
const successTextEl = document.querySelector("#success-text");
const loadingSVGEl = document.querySelector("#loading-svg");
const runcodeBtn = document.querySelector("#runcode-btn");
const submitBtn = document.querySelector("#submitcode-btn"); // Ensure ID matches your HTML
const customInput = document.querySelector("#custom-input");

// State
let isCompiling = false;

const fullscreenGate = document.querySelector("#fullscreen-gate");
const fullscreenButton = document.querySelector("#enter-fullscreen");
const fullscreenStatus = document.querySelector("#fullscreen-status");
const examWorkspace = document.querySelector("#code-container");
let examReady = false;
let enteredFullscreen = false;
let leavingQuestion = false;
let focusCheck;
const lastExamEvent = new Map();
let monitorState = initialMonitor;
let monitorQueue = Promise.resolve();
let hiddenTimer = null;
let attemptReset = false;
let countdownInterval;

function showMonitorState(next) {
  if (next?.reset) {
    attemptReset = true;
    examReady = false;
    leavingQuestion = true;
    clearInterval(countdownInterval);
    clearTimeout(hiddenTimer);
    clearTimeout(focusCheck);
    timerEl.textContent = "Reset";
    examWorkspace.inert = true;
    fullscreenGate.hidden = false;
    document.querySelector("#fullscreen-title").textContent = "Attempt reset";
    fullscreenStatus.textContent = "Rejoin the exam to start again with the full exam duration.";
    for (const element of fullscreenGate.querySelectorAll("[data-monitor-status], [data-monitor-connection]")) {
      element.textContent = "";
    }
    fullscreenButton.hidden = true;
    const rejoin = document.querySelector("#rejoin-exam");
    rejoin.hidden = false;
    rejoin.focus();
    return;
  }
  if (attemptReset) return;
  if (next?.terminated) {
    leavingQuestion = true;
    location.replace("examlocked.php");
    return;
  }
  if (Number.isInteger(next?.tabIncidents) && next.tabIncidents >= monitorState.tabIncidents) {
    monitorState = next;
  }
  const { warnings, remaining, screenshotSignals } = monitorState;
  const message = warnings ? "Warning: the next tab-visibility incident ends this attempt. " : "";
  for (const status of document.querySelectorAll("[data-monitor-status]")) {
    const text = `${message}Tab warnings: ${warnings}/1 · Incidents remaining: ${remaining} · Screenshot signals: ${screenshotSignals}`;
    if (status.textContent !== text) status.textContent = text;
    status.classList.toggle("has-warning", warnings > 0);
  }
}

function sendMonitorRequest(url, payload) {
  monitorQueue = monitorQueue.then(async () => {
    if (attemptReset) return;
    const retryable = ["tab-hidden", "tab-visible"].includes(payload.event);
    for (let attempt = 0; attempt < (retryable ? 2 : 1); attempt++) {
      try {
        const response = await fetch(url, {
          method: "POST",
          headers: { "Content-Type": "application/json", "X-Exam-Token": examToken },
          body: JSON.stringify(payload),
          keepalive: true,
          signal: AbortSignal.timeout(4000),
        });
        if (response.status >= 500) throw new Error("Monitoring unavailable");
        const state = await response.json();
        showMonitorState(state);
        if (response.ok && Number.isInteger(state.tabIncidents)) {
          for (const element of document.querySelectorAll("[data-monitor-connection]")) element.textContent = "";
        }
        return;
      } catch {
        for (const element of document.querySelectorAll("[data-monitor-connection]")) {
          element.textContent = "Monitoring connection interrupted. Keep this tab open.";
        }
      }
    }
  });
}

function reportExamEvent(event) {
  if (!enteredFullscreen || leavingQuestion) return;
  if (!["tab-hidden", "tab-visible"].includes(event)) {
    const now = Date.now();
    if (now - (lastExamEvent.get(event) ?? 0) < 1000) return;
    lastExamEvent.set(event, now);
  }
  sendMonitorRequest("exam_event.php", { event });
}

function updateExamGate() {
  if (attemptReset) return;
  const wasReady = examReady;
  examReady = enteredFullscreen && document.fullscreenElement === document.documentElement &&
    !document.hidden && document.hasFocus();
  fullscreenGate.hidden = examReady;
  examWorkspace.inert = !examReady;
  if (examReady !== wasReady) startCurrentProblemTimer();
}

fullscreenButton.addEventListener("click", async () => {
  try {
    if (document.fullscreenElement !== document.documentElement) {
      await document.documentElement.requestFullscreen();
      enteredFullscreen = true;
      reportExamEvent("tab-visible");
      reportExamEvent("fullscreen-enter");
    }
    enteredFullscreen = true;
    updateExamGate();
    if (examReady) focusCurrentQuestion();
    else fullscreenStatus.textContent = "Click the exam window to continue in fullscreen.";
  } catch {
    fullscreenStatus.textContent = "Fullscreen was blocked. Use a desktop browser that allows fullscreen and try again.";
  }
});

fullscreenButton.disabled = false;
fullscreenStatus.textContent = "Enter fullscreen to open the exam workspace. The timer keeps running.";
showMonitorState(initialMonitor);

document.addEventListener("fullscreenchange", () => {
  if (!document.fullscreenElement && enteredFullscreen) {
    reportExamEvent("fullscreen-exit");
    fullscreenStatus.textContent = "Fullscreen was exited. Re-enter fullscreen to continue.";
  }
  updateExamGate();
});
document.addEventListener("visibilitychange", () => {
  if (enteredFullscreen && !leavingQuestion) {
    if (document.hidden) {
      // Let pagehide cancel a navigation signal. Record a quick switch on return.
      hiddenTimer = setTimeout(() => {
        hiddenTimer = null;
        reportExamEvent("tab-hidden");
      }, 250);
    } else {
      if (hiddenTimer !== null) {
        clearTimeout(hiddenTimer);
        hiddenTimer = null;
        reportExamEvent("tab-hidden");
      }
      reportExamEvent("tab-visible");
    }
  }
  updateExamGate();
});
window.addEventListener("blur", () => {
  updateExamGate();
  clearTimeout(focusCheck);
  focusCheck = setTimeout(() => {
    if (!document.hidden && !document.hasFocus()) reportExamEvent("focus-lost");
  }, 1000);
});
window.addEventListener("focus", () => {
  clearTimeout(focusCheck);
  updateExamGate();
});
window.addEventListener("pagehide", () => {
  clearTimeout(hiddenTimer);
  hiddenTimer = null;
  if (Date.now() + examClockOffset < examDeadline) reportExamEvent("page-left");
  leavingQuestion = true;
  clearTimeout(focusCheck);
});
let printScreenLogged = false;
document.addEventListener("keydown", event => {
  if (!examReady || event.repeat) return;
  const key = event.key.toLowerCase();
  if (key === "printscreen" || (event.metaKey && event.shiftKey && key === "s")) {
    if (key === "printscreen") printScreenLogged = true;
    if (event.cancelable) event.preventDefault();
    reportExamEvent("screenshot-shortcut");
    document.querySelector("#warning").textContent = "A screenshot shortcut signal was logged.";
  } else if (key === "meta" || key === "f12" || (key === "tab" && (event.ctrlKey || event.altKey)) ||
      ((event.ctrlKey || event.metaKey) && ["p", "s", "u", "t", "n", "w", "l"].includes(key))) {
    if (event.cancelable) event.preventDefault();
  }
}, true);
document.addEventListener("keyup", event => {
  if (event.key !== "PrintScreen") return;
  if (examReady && !printScreenLogged) reportExamEvent("screenshot-shortcut");
  printScreenLogged = false;
}, true);
window.addEventListener("pageshow", () => {
  leavingQuestion = false;
  updateExamGate();
});
for (const event of ["copy", "cut", "paste", "drop"]) {
  document.addEventListener(event, (action) => {
    action.preventDefault();
    if (examReady) {
      reportExamEvent(event);
      document.querySelector("#warning").textContent = "Clipboard and drag-and-drop actions are disabled during the exam.";
    }
  }, true);
}

function initTimer() {
  const renderTime = () => {
    const distance = examDeadline - (Date.now() + examClockOffset);

    // Time expired
    if (distance <= 0) {
      clearInterval(countdownInterval);
      timerEl.textContent = "00:00:00";
      timerWrapperEl.style.backgroundColor = "#aa0000";
      alert("Time is up! Redirecting...");
      window.location.href = "examended.php"; // Or force submit
      return;
    }

    // Formatting
    const totalSeconds = Math.ceil(distance / 1000);
    const minutes = Math.floor(totalSeconds / 60);
    const seconds = totalSeconds % 60;
    
    timerEl.textContent = `${minutes.toString().padStart(2, "0")}:${seconds.toString().padStart(2, "0")}`;
  };
  countdownInterval = setInterval(renderTime, 250);
  renderTime();
}

// Initialize Timer
initTimer();

// ==========================================
// 4. EDITOR SETUP
// ==========================================
var editor = ace.edit("editor");
editor.setTheme("ace/theme/dracula");
editor.session.setMode("ace/mode/c_cpp");
editor.setOptions({
  fontFamily: "JetBrains Mono, monospace", // Better font
  fontSize: "16px",
  showPrintMargin: false,
  enableLiveAutocompletion: true,
});

const languagePicker = document.querySelector("#language");
const previousQuestion = document.querySelector("#previous-question");
const nextQuestion = document.querySelector("#next-question");
const problemTitle = document.querySelector("#problem-title");
const completion = document.querySelector("#completion");
const completionTitle = document.querySelector("#completion-title");
const completionPrevious = document.querySelector("#completion-previous");
const completionNext = document.querySelector("#completion-next");
const completionExit = document.querySelector("#completion-exit");
const exampleButton = document.querySelector("#sample-input-btn");
let questionIndex = initialQuestion;
let draftPrefix;
let selectedLanguage;
let loadingDraft = false;

function loadDraft() {
  const [, , mode, starter] = examLanguages[selectedLanguage];
  languagePicker.value = selectedLanguage;
  editor.session.setMode("ace/mode/" + mode);
  loadingDraft = true;
  editor.setValue(localStorage.getItem(draftPrefix + selectedLanguage) ?? starter, -1);
  editor.session.getUndoManager().reset();
  loadingDraft = false;
}

languagePicker.addEventListener("change", () => {
  selectedLanguage = languagePicker.value;
  localStorage.setItem(draftPrefix + "language", selectedLanguage);
  loadDraft();
});
editor.session.on("change", () => {
  if (!loadingDraft) localStorage.setItem(draftPrefix + selectedLanguage, editor.getValue());
});

// ==========================================
// 5. UI TABS & OUTPUT
// ==========================================
const editorTab = document.querySelector("#editor");
const outputTab = document.querySelector("#output-tab");
const editorTabBtn = document.querySelector("#editor-tab-button");
const outputTabBtn = document.querySelector("#output-tab-button");

outputTab.style.display = "none";

function gotoEditorTab() {
  outputTab.style.display = "none";
  editorTab.style.display = "block";
  editorTabBtn.classList.add("active");
  outputTabBtn.classList.remove("active");
  editorTabBtn.setAttribute("aria-pressed", "true");
  outputTabBtn.setAttribute("aria-pressed", "false");
  editor.resize();
}
editorTabBtn.addEventListener("click", gotoEditorTab);

outputTabBtn.addEventListener("click", gotoOutputTab);

function gotoOutputTab() {
  outputTab.style.display = "block";
  editorTab.style.display = "none";
  outputTabBtn.classList.add("active");
  editorTabBtn.classList.remove("active");
  outputTabBtn.setAttribute("aria-pressed", "true");
  editorTabBtn.setAttribute("aria-pressed", "false");
}

function clearOutput() {
  outputTextEl.textContent = "";
  errorTextEl.textContent = "";
  successTextEl.textContent = "";
}

function setCompilerLoadingState(loading) {
  isCompiling = loading;
  loadingSVGEl.style.display = loading ? "block" : "none";
  updateQuestionControls();
}

function allProblemsSolved() {
  return examQuestions.length > 0 && examQuestions.every(question => acceptedQuestions.has(Number(question.id)));
}

function updateQuestionControls() {
  const question = examQuestions[questionIndex];
  const solved = acceptedQuestions.has(Number(question.id));
  const finished = allProblemsSolved();
  completion.hidden = !solved;
  examWorkspace.classList.toggle("is-complete", solved);
  document.querySelector("#question-position").textContent = `${questionIndex + 1} of ${examQuestions.length}`;
  const progress = `${acceptedQuestions.size} of ${examQuestions.length} problems completed`;
  document.querySelector("#question-progress").textContent = progress;
  document.querySelector("#completion-progress").textContent = progress;
  document.querySelector("#completion-problem").textContent = question.title;
  document.querySelector("#completion-problem").hidden = finished;
  completionTitle.textContent = finished ? "All problems completed" : "Problem completed";
  completionPrevious.hidden = completionNext.hidden = finished;
  completionExit.hidden = !finished;
  completionExit.disabled = isCompiling;
  previousQuestion.disabled = completionPrevious.disabled = isCompiling || questionIndex === 0;
  nextQuestion.disabled = completionNext.disabled = isCompiling || questionIndex === examQuestions.length - 1;
  const unavailable = availableLanguages.length === 0;
  runcodeBtn.disabled = submitBtn.disabled = exampleButton.disabled = isCompiling || solved || unavailable;
  languagePicker.disabled = isCompiling || solved || unavailable;
  customInput.disabled = isCompiling || solved;
  editor.setReadOnly(isCompiling || solved);
}

function focusCurrentQuestion() {
  (completion.hidden ? problemTitle : completionTitle).focus();
}

function startCurrentProblemTimer() {
  const question = examQuestions[questionIndex];
  if (!enteredFullscreen || leavingQuestion) return;
  const active = examReady && !isCompiling && question && !acceptedQuestions.has(Number(question.id));
  sendMonitorRequest("startProblem.php", { question_id: active ? Number(question.id) : null });
}

function openQuestion(index) {
  questionIndex = index;
  const question = examQuestions[index];
  draftPrefix = examDraftPrefix + question.id + ":";
  const savedLanguage = localStorage.getItem(draftPrefix + "language");
  selectedLanguage = availableLanguages.includes(savedLanguage) ? savedLanguage : availableLanguages[0] || "c";
  loadDraft();
  problemTitle.textContent = question.title;
  document.querySelector("#problem-description").textContent = question.description ?? "";
  document.querySelector("#example-input").textContent = question.ex_in ?? "";
  document.querySelector("#example-output").textContent = question.ex_out ?? "";
  document.querySelector("#warning").textContent = "";
  leftPanel.scrollTop = 0;
  customInput.value = "";
  clearOutput();
  outputTextEl.textContent = availableLanguages.length ? "Run your code to see its output here." : "No language runtime is available. Contact the exam administrator.";
  updateQuestionControls();
  gotoEditorTab();
  startCurrentProblemTimer();
}

function moveQuestion(offset) {
  const index = questionIndex + offset;
  if (!examReady || isCompiling || index < 0 || index >= examQuestions.length) return;
  openQuestion(index);
  focusCurrentQuestion();
}

previousQuestion.addEventListener("click", () => moveQuestion(-1));
nextQuestion.addEventListener("click", () => moveQuestion(1));
completionPrevious.addEventListener("click", () => moveQuestion(-1));
completionNext.addEventListener("click", () => moveQuestion(1));
completionExit.addEventListener("click", () => {
  if (isCompiling || !allProblemsSolved()) return;
  leavingQuestion = true;
  clearTimeout(hiddenTimer);
  hiddenTimer = null;
  clearTimeout(focusCheck);
  location.replace("index.php");
});
exampleButton.addEventListener("click", () => {
  customInput.value = examQuestions[questionIndex].ex_in ?? "";
  customInput.focus();
});
openQuestion(initialQuestion);
setInterval(() => {
  if (attemptReset || leavingQuestion || document.hidden) return;
  if (examReady) {
    startCurrentProblemTimer();
  } else {
    sendMonitorRequest("startProblem.php", { question_id: null, status_only: true });
  }
}, 5000);
if (location.search || location.hash) history.replaceState(null, "", location.pathname);

// ==========================================
// 6. EXECUTION LOGIC
// ==========================================

async function requestJudge(action) {
  const questionId = Number(examQuestions[questionIndex].id);
  if (isCompiling || !examReady || acceptedQuestions.has(questionId)) return;
  if (!availableLanguages.includes(selectedLanguage)) {
    alert("No code runtime is available. Refresh once the judge is ready.");
    return;
  }
  const previewInput = action === "run" ? customInput.value : "";
  clearOutput();
  gotoOutputTab();
  setCompilerLoadingState(true);
  try {
    const response = await fetch("submitCode.php", {
      method: "POST",
      headers: { "Content-Type": "application/json", "X-Exam-Token": examToken },
      body: JSON.stringify({
        action,
        question_id: questionId,
        language: selectedLanguage,
        code: editor.getValue(),
        stdin: previewInput,
      }),
    });
    const data = await response.json();
    if (!response.ok) {
      errorTextEl.textContent = data.message || "Judge request failed. Please retry.";
      return;
    }
    if (data.passed || data.solved) {
      acceptedQuestions.add(questionId);
    } else {
      const feedback = {
        wrong_answer: "Wrong answer. Your output did not match a hidden test. Check your logic and print only the requested result, without labels, prompts, or debug output.",
        compilation_error: action === "run" ? "Compilation failed. Check the compiler message below." : "Compilation failed. Use Run Code to see the compiler message and fix your syntax.",
        runtime_error: "Your program stopped with an error on a hidden test. Check how your code handles input and edge cases.",
        time_limit_exceeded: "Your program ran out of time on a hidden test. Check for slow or infinite loops.",
        memory_limit_exceeded: "Your program exceeded the memory limit on a hidden test.",
        output_limit_exceeded: "Your program printed too much output. Check for debug prints or loops that do not stop.",
      };
      const messages = [feedback[data.verdict] ?? "Some hidden tests did not pass. Edit your code and try again."];
      if (action === "run") {
        if (typeof data.output === "string") {
          outputTextEl.textContent = `Preview input:\n${previewInput || "(empty)"}\n\nPreview output:\n${data.output || "(empty)"}\n\nHidden-test result:`;
        }
        if (data.error) messages.push(data.error);
        if (data.sample?.matches) {
          successTextEl.textContent = "The public sample passed. The hidden verdict is shown above.";
        } else if (data.sample) {
          messages.push(`${data.sample.message}\nExpected sample output:\n${data.sample.expected || "(empty)"}`);
        }
      }
      errorTextEl.textContent = messages.join("\n\n");
    }
  } catch {
    errorTextEl.textContent = "Judge request failed. Please retry.";
  } finally {
    setCompilerLoadingState(false);
    startCurrentProblemTimer();
    if (examReady && !completion.hidden) focusCurrentQuestion();
  }
}

runcodeBtn.addEventListener("click", () => requestJudge("run"));
submitBtn.addEventListener("click", () => requestJudge("submit"));
