"use strict";

/* ============================================================
   Prohancer — js/popup.js
   Single-page popup. Contains the view router plus the merged
   logic of the former 1home.js, 2stopwatch.js, 3reminder.js,
   4tasks.js and 5blocker.js. Behavior is unchanged; ids were
   de-duplicated for the single document and sound paths now
   point at assets/.
   ============================================================ */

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
      const newhours = Math.floor(totalSec / 3600);
      const newminutes = Math.floor((totalSec / 60) % 60);
      const newseconds = totalSec % 60;
      displayTime.value = `${newhours}:${newminutes}:${newseconds}`;
      if (totalSec > 0) totalSec--;
      if (totalSec === 0) musicSound.play();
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
      chrome.alarms.create("remind|" + note, { when: alarm_date.getTime() });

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
   Tasks (from 4tasks.js) — ids unchanged; #title/#date are the
   shared topbar elements, #body is the <body> element
   ============================================================ */

function initTasks() {
  var temp;
  var url;
  var input;
  var des;
  var lat, lon;
  function get_todos() {
    var todos = new Array();
    var todos_str = localStorage.getItem("todo");
    if (todos_str !== null) {
      todos = JSON.parse(todos_str);
    }
    return todos;
  }
  function get_color() {
    var color = localStorage.getItem("color");
    return color;
  }
  function get_fontColor() {
    var color = localStorage.getItem("fontColor");
    return color;
  }
  function add() {
    var audio = new Audio("assets/button.mp3");
    audio.play();
    var task = document.getElementById("task").value;
    if (task == "") {
      document.getElementById("task").focus();
      return;
    }
    var todos = get_todos();
    todos.push(task);
    localStorage.setItem("todo", JSON.stringify(todos));
    show();
    document.getElementById("task").value = null;
    document.getElementById("task").focus();
    return false;
  }
  function removee() {
    var audio = new Audio("assets/Task Complete.mp3");
    audio.play();
    var id = this.getAttribute("id");
    var todos = get_todos();
    todos.splice(id, 1);
    localStorage.setItem("todo", JSON.stringify(todos));
    show();
    return false;
  }
  function redcolorChange() {
    localStorage.setItem("color", "#963019");
    localStorage.setItem("titleColor", "#16174f");
    show();
    document.getElementById("task").focus();
  }
  function blackFont() {
    localStorage.setItem("fontColor", "black");
    show();
    document.getElementById("task").focus();
  }
  function whiteFont() {
    localStorage.setItem("fontColor", "white");
    show();
    document.getElementById("task").focus();
  }
  function greyFont() {
    localStorage.setItem("fontColor", "grey");
    show();
    document.getElementById("task").focus();
  }
  function greencolorChange() {
    var color = get_color();
    localStorage.setItem("color", "#49412c");
    localStorage.setItem("titleColor", "#97743a");
    show();
    document.getElementById("task").focus();
  }
  function bluecolorChange() {
    localStorage.setItem("color", "#62bcfa");
    localStorage.setItem("titleColor", "#6534ff");
    show();
    document.getElementById("task").focus();
  }
  function pinkcolorChange() {
    localStorage.setItem("color", "#FFB2AE");
    localStorage.setItem("titleColor", "#efefef");
    show();
    document.getElementById("task").focus();
  }
  function yellowcolorChange() {
    localStorage.setItem("color", "#aa863a");
    localStorage.setItem("titleColor", "#49412c");
    show();
    document.getElementById("task").focus();
  }
  function cyancolorChange() {
    localStorage.setItem("color", "#20b2aa");
    localStorage.setItem("titleColor", "#49412c");
    show();
    document.getElementById("task").focus();
  }

  function show() {
    var todos = get_todos();
    var color = get_color();
    var titleColor = localStorage.getItem("titleColor");
    var fontColor = get_fontColor();
    var l1 = todos.length;
    document.getElementById("title").style.color = titleColor;
    document.getElementById("date").style.color = titleColor;
    document.getElementById("add").style.color = titleColor;
    document.getElementById("task").style.color = titleColor;
    document.getElementById("body").style.backgroundColor = color;
    document.getElementById("todos").style.color = fontColor;
    var html = "<ul>";
    for (var i = 0; i < todos.length; i++) {
      html +=
        "<li>" +
        "   " +
        '<input type = "checkbox" class="removee" id="' +
        i +
        '"></input>' +
        todos[i] +
        "</li>";
    }
    html += "</ul>";
    chrome.action.setBadgeText({ text: todos.length.toString() });
    document.getElementById("todos").innerHTML = html;
    var buttons = document.getElementsByClassName("removee");
    for (var i = 0; i < buttons.length; i++) {
      buttons[i].addEventListener("click", removee);
    }
  }
  function motivation() {
    var audio = new Audio("assets/JUST DO IT.mp3");
    audio.play();
  }
  document.getElementById("task").addEventListener("keyup", function (event) {
    event.preventDefault();
    if (event.keycode == 13) {
      document.getElementById("add").click();
    }
  });
  document.getElementById("add").addEventListener("click", add);
  get_color();
  document.getElementById("redd").addEventListener("click", redcolorChange);
  document.getElementById("greenn").addEventListener("click", greencolorChange);
  document.getElementById("bluee").addEventListener("click", bluecolorChange);
  document.getElementById("yellow").addEventListener("click", yellowcolorChange);
  document.getElementById("pink").addEventListener("click", pinkcolorChange);
  document.getElementById("cyan").addEventListener("click", cyancolorChange);
  get_fontColor();
  document.getElementById("fcolor").addEventListener("click", blackFont);
  document.getElementById("wcolor").addEventListener("click", whiteFont);
  document.getElementById("gcolor").addEventListener("click", greyFont);
  document.getElementById("mot").addEventListener("click", motivation);
  var date = new Date();
  document.getElementById("date").innerHTML = date.toDateString();
  show();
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
  save.addEventListener("click", () => {
    const blocked = textarea.value
      .split("\n")
      .map((s) => s.trim())
      .filter(Boolean);
    chrome.storage.local.set({ blocked });
  });
  checkbox.addEventListener("change", (event) => {
    const enabled = event.target.checked;
    chrome.storage.local.set({ enabled });
  });
  chrome.storage.local.get(["blocked", "enabled"], function (local) {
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
