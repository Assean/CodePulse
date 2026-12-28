/**
 * CodePulse — RealtimeAdapter
 * 抽象即時連線層（首選 Ably Free Package Token Auth，私鑰不外洩前端）。
 * 未來若更換平台（如 Pusher Channels），僅需修改此單一檔案。
 */
(function (global) {
  "use strict";

  const ABLY_CDN_URL = "https://cdn.ably.com/lib/ably.min-1.js";

  function loadScriptOnce(src) {
    return new Promise((resolve, reject) => {
      if (document.querySelector(`script[src="${src}"]`)) {
        resolve();
        return;
      }
      const s = document.createElement("script");
      s.src = src;
      s.async = true;
      s.onload = () => resolve();
      s.onerror = () => reject(new Error("無法載入即時連線 SDK"));
      document.head.appendChild(s);
    });
  }

  class RealtimeAdapter {
    constructor() {
      this.provider = "none";
      this.client = null;
      this.channel = null;
      this.roomCode = null;
      this.handlers = new Map();
      this.lastProgressSentAt = 0;
      this.throttleMs = 450; // Spec §5.2: 400–500ms 節流
    }

    onMessage(eventName, callback) {
      if (!this.handlers.has(eventName)) {
        this.handlers.set(eventName, []);
      }
      this.handlers.get(eventName).push(callback);
    }

    emitLocal(eventName, data) {
      const list = this.handlers.get(eventName) || [];
      list.forEach(fn => {
        try { fn(data); } catch (e) { /* ignore handler error */ }
      });
    }

    async connect(csrfToken) {
      try {
        const res = await fetch("./api/battle/token.php", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-Token": csrfToken || ""
          }
        });
        if (!res.ok) {
          this.provider = "none";
          return { connected: false, provider: "none" };
        }
        const data = await res.json();
        if (!data.ok || data.provider !== "ably" || !data.token_request) {
          this.provider = "none";
          return { connected: false, provider: "none", message: data.message || "" };
        }

        await loadScriptOnce(ABLY_CDN_URL);
        if (!global.Ably) {
          throw new Error("Ably SDK 尚未就緒");
        }

        this.provider = "ably";
        this.client = new global.Ably.Realtime({
          authCallback: async (tokenParams, callback) => {
            try {
              const r = await fetch("./api/battle/token.php", {
                method: "POST",
                headers: {
                  "Content-Type": "application/json",
                  "X-CSRF-Token": csrfToken || ""
                }
              });
              const d = await r.json();
              if (d.ok && d.token_request) callback(null, d.token_request);
              else callback(new Error("Token refresh failed"), null);
            } catch (err) {
              callback(err, null);
            }
          }
        });

        return { connected: true, provider: "ably" };
      } catch (err) {
        this.provider = "none";
        return { connected: false, provider: "none", message: err.message };
      }
    }

    async joinRoom(roomCode) {
      this.roomCode = String(roomCode || "").toUpperCase();
      if (this.provider !== "ably" || !this.client) return;

      if (this.channel) {
        try { this.channel.unsubscribe(); } catch (e) {}
      }

      const channelName = `codepulse:battle:${this.roomCode}`;
      this.channel = this.client.channels.get(channelName);

      ["ready", "start", "progress", "finish", "rematch"].forEach(evt => {
        this.channel.subscribe(evt, msg => {
          this.emitLocal(evt, msg.data || {});
        });
      });
    }

    publishEvent(eventName, payload) {
      if (this.provider !== "ably" || !this.channel) return false;
      try {
        this.channel.publish(eventName, payload);
        return true;
      } catch (e) {
        return false;
      }
    }

    sendProgress(payload, force = false) {
      const now = Date.now();
      if (!force && now - this.lastProgressSentAt < this.throttleMs) {
        return false;
      }
      this.lastProgressSentAt = now;
      return this.publishEvent("progress", payload);
    }

    disconnect() {
      if (this.channel) {
        try { this.channel.unsubscribe(); } catch (e) {}
        this.channel = null;
      }
      if (this.client) {
        try { this.client.close(); } catch (e) {}
        this.client = null;
      }
      this.provider = "none";
    }
  }

  global.CodePulseRealtime = RealtimeAdapter;
})(window);
