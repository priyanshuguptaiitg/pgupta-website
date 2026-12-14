"use strict";

// ------------------ offscreen audio --------------------
// Service workers have no DOM, so alarm sounds are played by a
// short-lived offscreen document (AUDIO_PLAYBACK).
const OFFSCREEN_URL = "offscreen.html";
let creatingOffscreen;

async function setupOffscreenDocument() {
  const contexts = await chrome.runtime.getContexts({
    contextTypes: ["OFFSCREEN_DOCUMENT"],
    documentUrls: [OFFSCREEN_URL],
  });
  if (contexts.length > 0) return;

  if (creatingOffscreen) {
    await creatingOffscreen;
    return;
  }
  creatingOffscreen = chrome.offscreen.createDocument({
    url: OFFSCREEN_URL,
    reasons: ["AUDIO_PLAYBACK"],
    justification: "Play Prohancer reminder alarm sounds",
  });
  await creatingOffscreen;
  creatingOffscreen = null;
}

// for blacklisting the urls.
chrome.runtime.onInstalled.addListener(function () {
  chrome.storage.local.get(["blocked", "enabled"], function (local) {
    if (!Array.isArray(local.blocked)) {
      chrome.storage.local.set({ blocked: [] });
    }

    if (typeof local.enabled !== "boolean") {
      chrome.storage.local.set({ enabled: false });
    }
  });
});

chrome.tabs.onUpdated.addListener(function (tabId, changeInfo) {
  const url = changeInfo.pendingUrl || changeInfo.url;
  if (!url || !url.startsWith("http")) {
    return;
  }

  const hostname = new URL(url).hostname;

  chrome.storage.local.get(["blocked", "enabled"], function (local) {
    const { blocked, enabled } = local;
    if (
      Array.isArray(blocked) &&
      enabled &&
      blocked.find((domain) => hostname.includes(domain))
    ) {
      chrome.tabs.remove(tabId);
    }
  });
});

//   ------------------alarm---------------------
// Reminder alarms are named "remind|<note>" so the note can be
// shown in the notification (service workers cannot use alert()).
chrome.alarms.onAlarm.addListener(async function (alarm) {
  await setupOffscreenDocument();
  chrome.runtime.sendMessage({
    type: "play-audio",
    file: "assets/JUST DO IT.mp3",
  });

  if (alarm.name.startsWith("remind")) {
    const note = alarm.name.split("|")[1] || "";
    chrome.notifications.create({
      type: "basic",
      iconUrl: "icons/96.png",
      title: "Prohancer Reminder",
      message: note ? "Reminder: " + note : "ALARM NOTIFICATION",
    });
  }
});
