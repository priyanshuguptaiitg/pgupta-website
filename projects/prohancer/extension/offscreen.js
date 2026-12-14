"use strict";

// Offscreen document: plays alarm sounds on behalf of the
// service worker, which has no DOM access.
chrome.runtime.onMessage.addListener(function (message) {
  if (message && message.type === "play-audio") {
    new Audio(message.file).play();
  }
});
