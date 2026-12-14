"use strict";

/* ============================================================
   Prohancer — js/popup.js
   Single-page popup. Contains the view router plus the merged
   logic of the former 1home.js, 2stopwatch.js, 3reminder.js,
   4tasks.js and 5blocker.js. Behavior is unchanged; ids were
   de-duplicated for the single document and sound paths now
   point at assets/.
   ============================================================ */

/* ------------------ extension runtime seam ------------------
   chrome.* exists only inside the installed extension. When the
   popup runs as a web demo (projects/prohancer/ on the site),
   the calls are guarded and the blocker falls back to
   localStorage with the same get/set shape. */

const ext = typeof chrome !== "undefined" ? chrome : null;

const localStore =
  ext && ext.storage && ext.storage.local
    ? ext.storage.local
    : {
        get(keys, callback) {
          const out = {};
          (Array.isArray(keys) ? keys : [keys]).forEach((key) => {
            const raw = window.localStorage.getItem("prohancer:" + key);
            if (raw !== null) out[key] = JSON.parse(raw);
          });
          callback(out);
        },
        set(items) {
          Object.keys(items).forEach((key) => {
            window.localStorage.setItem(
              "prohancer:" + key,
              JSON.stringify(items[key])
            );
          });
        },
      };

/* ------------------ view router ------------------ */

const VIEW_TITLES = {
  home: "Stay on track.",
  timer: "Timer",
  reminders: "Reminders",
  tasks: "Tasks",
  blocker: "Blocker",
};

const VIEW_SUBS = {
  home: "Pick a tool and make the next hour count.",
  timer: "Count down and stay on task",
  reminders: "A nudge at the time you pick",
  blocker: "Keep distracting sites out of reach",
};

/* the tasks view's sub-line is the date (same as the old tasks page) */
function viewSubText(name) {
  if (name === "tasks") return new Date().toDateString();
  return VIEW_SUBS[name] || "";
}

function showView(name) {
  if (!VIEW_TITLES[name]) name = "home";

  document.querySelectorAll(".view").forEach((view) => {
    view.classList.toggle("active", view.id === "view-" + name);
  });

  document.getElementById("title").textContent = VIEW_TITLES[name];
  document.getElementById("date").textContent = viewSubText(name);

  document.querySelectorAll(".dock-link").forEach((link) => {
    const isActive = link.dataset.view === name;
    link.classList.toggle("is-active", isActive);
    if (isActive) link.setAttribute("aria-current", "page");
    else link.removeAttribute("aria-current");
  });

  if (location.hash !== "#" + name) location.hash = "#" + name;
}

document.addEventListener("click", (event) => {
  const trigger = event.target.closest("[data-view]");
  if (trigger) showView(trigger.dataset.view);
});

window.addEventListener("hashchange", () => {
  showView(location.hash.slice(1));
});

/* ------------------ init ------------------ */

document.addEventListener("DOMContentLoaded", () => {
  initClock();
  initTimer();
  initReminders();
  initTasks();
  initBlocker();
  showView(location.hash ? location.hash.slice(1) : "home");
});

/* ============================================================
   Clock (from 1home.js) — hands are #clock-hour/-minute/-second
   ============================================================ */

function initClock() {
  const hour = document.getElementById("clock-hour");
  const minute = document.getElementById("clock-minute");
  const second = document.getElementById("clock-second");
  setInterval(() => {
    const d = new Date();
    const htime = d.getHours();
    const mtime = d.getMinutes();
    const stime = d.getSeconds();
    const hrotation = 30 * htime + mtime / 2;
    const mrotation = 6 * mtime;
    const srotation = 6 * stime;
    hour.style.transform = `rotate(${hrotation}deg)`;
    minute.style.transform = `rotate(${mrotation}deg)`;
    second.style.transform = `rotate(${srotation}deg)`;
  }, 1000);
}

/* ============================================================
   Timer (from 2stopwatch.js) — ids unchanged
   ============================================================ */

function initTimer() {
  const start = document.getElementById("start");
  const pause = document.getElementById("pause");
  const displayTime = document.getElementById("display");
  const hours = document.getElementById("hours");
  const minutes = document.getElementById("minutes");
  const seconds = document.getElementById("seconds");
  const reset = document.getElementById("reset");
  const para = document.getElementById("countdown");
  const sound = document.getElementById("sound");
  const resume = document.getElementById("resume");
  const musicSound = new Audio("assets/timer.mp3");
  start.addEventListener("click", function () {
    const hoursValue = hours.value;
    const minutesValue = minutes.value;
    const secondsValue = seconds.value;
    displayTime.value = hoursValue + ":" + minutesValue + ":" + secondsValue;
    let startinghours = hours.value * 3600;
    let startingminutes = minutes.value * 60;
    let startingseconds = seconds.value * 1;
    let totalSec = startinghours + startingminutes + startingseconds;
    let myinterval = setInterval(timer, 1000);
    pause.addEventListener("click", function () {
      clearInterval(myinterval);
    });
    resume.addEventListener("click", function () {
      myinterval = setInterval(timer, 1000);
    });
  function timer() {
    if (totalSec > 0) totalSec--;
    const newhours = Math.floor(totalSec / 3600);
    const newminutes = Math.floor((totalSec / 60) % 60);
    const newseconds = totalSec % 60;
    displayTime.value = `${newhours}:${newminutes}:${newseconds}`;
    if (totalSec === 0) {
      musicSound.play();
      clearInterval(myinterval);
    }
  }
    reset.addEventListener("click", function () {
      window.location.reload();
    });
  });
}

/* ============================================================
   Reminders (from 3reminder.js) — ids prefixed rem-
   ============================================================ */

function initReminders() {
  var entries = localStorage.getItem("entries");
  if (entries) {
    entries = JSON.parse(entries);
    for (var i = 0; i < entries.length; i++) {
      addReminder(entries, entries[i]);
    }
  }
  document.getElementById("rem-hour").addEventListener("focus", function () {
    this.select();
  });
  document.getElementById("rem-minutes").addEventListener("focus", function () {
    this.select();
  });
  document.getElementById("rem-minutes").addEventListener("blur", function () {
    var minute = parseInt(this.value);
    if (isNaN(minute)) minute = "00";
    else if (minute < 10) minute = "0" + minute;
    this.value = minute;
  });
  document
    .getElementById("rem-create")
    .addEventListener("click", function () {
      new Audio("assets/button.mp3").play();
      if (!entries) entries = [];
      var hour = document.getElementById("rem-hour").value;
      var minute = document.getElementById("rem-minutes").value;
      var note = document.getElementById("rem-note").value;
      var meridiem;

      if (document.getElementById("rem-am").checked) meridiem = "AM";
      else meridiem = "PM";

      var flag = 0;
      if (hour.match(/^[0-9]+$/) === null || hour > 12 || hour < 0) {
        document.getElementById("rem-hour").style.border = "solid 1px red";
        flag = 1;
      } else {
        hour = parseInt(hour, 10);
        document.getElementById("rem-hour").style.border = "";
      }
      if (minute.match(/^[0-9]+$/) === null || minute > 60 || minute < 0) {
        document.getElementById("rem-minutes").style.border = "solid 1px red";
        flag = 1;
      } else {
        minute = parseInt(minute, 10);
        document.getElementById("rem-minutes").style.border = "";
      }
      if (flag) return;

      if (minute < 10) minute = "0" + minute;

      var entry = [hour, minute, meridiem, note];
      entries.push(entry);
      localStorage.setItem("entries", JSON.stringify(entries));
      addReminder(entries, entry);

      if (meridiem === "PM") hour += 12;
      if (hour === 12 && meridiem === "AM") hour = 0;

      var today = new Date();
      var alarm_date = new Date();
      if (
        hour < alarm_date.getHours() ||
        (hour == alarm_date.getHours() && minute < alarm_date.getMinutes())
      )
        alarm_date.setDate(alarm_date.getDate() + 1);
      alarm_date.setHours(hour);
      alarm_date.setMinutes(minute);
      alarm_date.setMilliseconds(0);

      // Unique alarm name per reminder (carries the note for the
      // notification); re-using one name would overwrite previous alarms.
      // In the web demo (no chrome.alarms) the entry is still saved
      // and listed — it just can't fire outside the extension.
      if (ext && ext.alarms) {
        ext.alarms.create("remind|" + note, { when: alarm_date.getTime() });
      }

      document.getElementById("rem-hour").value = "12";
      document.getElementById("rem-minutes").value = "00";
      document.getElementById("rem-note").value = "";
    });

  document.getElementById("rem-clear").addEventListener("click", function () {
    new Audio("assets/button.mp3").play();
    window.localStorage.clear("entries");
    var saved = document.getElementById("rem-saved");
    while (saved.firstChild) {
      saved.removeChild(saved.firstChild);
    }
  });

  function addReminder(entries, entry) {
    var saved = document.getElementById("rem-saved");
    var child = document.createElement("div");
    child.innerHTML =
      entry[0] + ":" + entry[1] + " " + entry[2] + " " + entry[3] + " ";
    saved.appendChild(child);

    var remove = document.createElement("button");
    remove.class = "remove";
    remove.innerHTML = "X";
    remove.addEventListener("click", function () {
      var idx = entries.indexOf(entry);
      var node = saved.childNodes[idx];
      while (node.firstChild) {
        node.removeChild(node.firstChild);
      }
      saved.removeChild(node);
      entries.splice(idx, 1);
      localStorage.setItem("entries", JSON.stringify(entries));
    });
    child.appendChild(remove);
  }
}

/* ============================================================
   Tasks — { text, done } model: completing keeps history,
   per-row delete, progress header, clear-done, Enter to add.
   The add bar and progress stay fixed; the list scrolls in
   its own region (.todos-scroll).
   ============================================================ */

function initTasks() {
  const taskInput = document.getElementById("task");
  const addButton = document.getElementById("add");
  const listEl = document.getElementById("todos");
  const motButton = document.getElementById("mot");
  const progressBlock = document.getElementById("progress-block");
  const progressLabel = document.getElementById("progress-label");
  const progressFill = document.getElementById("progress-fill");
  const clearDoneButton = document.getElementById("clear-done");

  /* ---------- helpers ---------- */

  function escapeHtml(text) {
    return text
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  /* localStorage["todo"] is an array of { text, done }.
     Legacy builds stored plain strings — those are read as
     { text, done: false } and the normalized array is re-saved,
     so nobody loses their list on upgrade. */
  function loadTodos() {
    let stored = [];
    const raw = localStorage.getItem("todo");
    if (raw !== null) {
      try {
        stored = JSON.parse(raw);
      } catch (e) {
        stored = [];
      }
    }
    if (!Array.isArray(stored)) stored = [];
    let migrated = false;
    const todos = [];
    for (const entry of stored) {
      if (typeof entry === "string") {
        migrated = true;
        if (entry !== "") todos.push({ text: entry, done: false });
      } else if (entry && typeof entry === "object" && typeof entry.text === "string") {
        todos.push({ text: entry.text, done: Boolean(entry.done) });
      } else {
        migrated = true;
      }
    }
    if (migrated) localStorage.setItem("todo", JSON.stringify(todos));
    return todos;
  }

  let todos = loadTodos();

  function save() {
    localStorage.setItem("todo", JSON.stringify(todos));
  }

  /* ---------- render ---------- */

  function rowHtml(task, index) {
    const label = escapeHtml(task.text);
    return (
      '<li class="task-row' + (task.done ? " done" : "") + '">' +
      '<input type="checkbox" class="task-check" data-index="' + index + '"' +
      (task.done ? " checked" : "") +
      ' aria-label="' + (task.done ? "Mark as not done: " : "Mark as done: ") + label + '">' +
      '<span class="task-text">' + label + "</span>" +
      '<button type="button" class="task-del" data-index="' + index + '" aria-label="Delete task: ' + label + '">' +
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>' +
      "</button></li>"
    );
  }

  function render() {
    const total = todos.length;
    const done = todos.filter((task) => task.done).length;
    const pending = total - done;

    if (total === 0) {
      progressBlock.hidden = true;
    } else {
      progressBlock.hidden = false;
      if (pending === 0) {
        progressLabel.textContent = "All done — nice work.";
        progressLabel.classList.add("is-complete");
      } else {
        progressLabel.textContent = done + " of " + total + " done";
        progressLabel.classList.remove("is-complete");
      }
      progressFill.style.width = Math.round((done / total) * 100) + "%";
    }

    clearDoneButton.hidden = done === 0;
    clearDoneButton.textContent = "Clear done (" + done + ")";

    if (total === 0) {
      listEl.innerHTML = "";
    } else {
      let html = '<ul class="task-pending">';
      todos.forEach((task, index) => {
        if (!task.done) html += rowHtml(task, index);
      });
      html += "</ul>";
      if (done > 0) {
        html += '<div class="done-label">Done (' + done + ")</div>";
        html += '<ul class="task-done">';
        todos.forEach((task, index) => {
          if (task.done) html += rowHtml(task, index);
        });
        html += "</ul>";
      }
      listEl.innerHTML = html;
    }

    /* badge shows the pending count, guarded by the ext seam */
    if (ext && ext.action) {
      ext.action.setBadgeText({ text: String(pending) });
    }
  }

  /* ---------- interactions ---------- */

  function addTask() {
    const text = taskInput.value.trim();
    if (text === "") {
      taskInput.focus();
      return;
    }
    new Audio("assets/button.mp3").play();
    todos.push({ text: text, done: false });
    save();
    render();
    taskInput.value = "";
    taskInput.focus();
  }

  addButton.addEventListener("click", addTask);

  /* Enter adds — the old event.keycode check never fired */
  taskInput.addEventListener("keydown", (event) => {
    if (event.key === "Enter") {
      event.preventDefault();
      addTask();
    }
  });

  /* one delegated listener survives every re-render */
  listEl.addEventListener("click", (event) => {
    const check = event.target.closest(".task-check");
    if (check) {
      const index = Number(check.dataset.index);
      if (!todos[index]) return;
      todos[index].done = !todos[index].done;
      if (todos[index].done) {
        new Audio("assets/Task Complete.mp3").play();
      }
      save();
      render();
      return;
    }
    const del = event.target.closest(".task-del");
    if (del) {
      const index = Number(del.dataset.index);
      if (!todos[index]) return;
      todos.splice(index, 1);
      save();
      render();
    }
  });

  clearDoneButton.addEventListener("click", () => {
    todos = todos.filter((task) => !task.done);
    save();
    render();
  });

  motButton.addEventListener("click", () => {
    new Audio("assets/JUST DO IT.mp3").play();
  });

  render();
}

/* ============================================================
   Blocker (from 5blocker.js) — ids unchanged; the storage load
   ran on DOMContentLoaded in the old page, so it runs directly
   here (popup.js already executes after the DOM is ready)
   ============================================================ */

function initBlocker() {
  const textarea = document.getElementById("textarea");
  const save = document.getElementById("save");
  const checkbox = document.getElementById("checkbox");
  textarea.placeholder = ["facebook.com", "google.com", "youtube.com"].join("\n");
  let saveTimer;
  save.addEventListener("click", () => {
    const blocked = textarea.value
      .split("\n")
      .map((s) => s.trim())
      .filter(Boolean);
    localStore.set({ blocked });
    save.textContent = "Saved \u2713";
    clearTimeout(saveTimer);
    saveTimer = setTimeout(() => {
      save.textContent = "Save";
    }, 1200);
  });
  checkbox.addEventListener("change", (event) => {
    const enabled = event.target.checked;
    localStore.set({ enabled });
  });
  localStore.get(["blocked", "enabled"], function (local) {
    const { blocked, enabled } = local;
    if (!Array.isArray(blocked)) {
      return;
    }
    var value = blocked.join("\r\n");
    textarea.value = value;
    checkbox.checked = enabled;
    document.body.classList.add("ready");
  });
}
