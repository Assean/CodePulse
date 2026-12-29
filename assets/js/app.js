/**
 * CodePulse — Main Application Controller
 * Dynamically loads track index & JSON word banks from ./data/
 * Manages UI state, localStorage persistence, and typing loop.
 */
(() => {
  "use strict";

  const Engine = window.CodePulseEngine;
  const sound = new window.CodePulseSound();

  const MODE_VALUES = {
    time: [15, 30, 60, 120],
    words: [15, 30, 50, 100]
  };

  const STORAGE_KEYS = {
    settings: "codepulse_settings",
    best: "codepulse_best_scores",
    history: "codepulse_history",
    xp: "codepulse_xp_state"
  };

  function loadJSON(key, fallback) {
    try {
      const raw = localStorage.getItem(key);
      return raw ? JSON.parse(raw) : fallback;
    } catch (e) {
      return fallback;
    }
  }

  function saveJSON(key, val) {
    try {
      localStorage.setItem(key, JSON.stringify(val));
    } catch (e) {
      // ignore storage errors
    }
  }

  const defaultSettings = {
    trackId: "php",
    mode: "time",
    modeValue: 30,
    glossMode: "always", // always | on_error | blind
    soundEnabled: true,
    ghostEnabled: true
  };

  const settings = Object.assign({}, defaultSettings, loadJSON(STORAGE_KEYS.settings, {}));
  if (!MODE_VALUES[settings.mode]) settings.mode = "time";
  if (!MODE_VALUES[settings.mode].includes(settings.modeValue)) {
    settings.modeValue = 30;
  }

  let trackList = [];
  const trackCache = {}; // track_id -> full parsed JSON { meta, items }

  let bestScores = loadJSON(STORAGE_KEYS.best, {});
  let historyRecords = loadJSON(STORAGE_KEYS.history, []);
  let xpState = loadJSON(STORAGE_KEYS.xp, { totalXp: 0 });
  const cloudState = { authenticated: false, csrfToken: "" };
  async function checkCloudAuth() {
    try {
      const res = await fetch("./api/auth/me.php");
      if (!res.ok) return;
      const data = await res.json();
      cloudState.authenticated = Boolean(data.authenticated);
      cloudState.csrfToken = data.csrf_token || "";
      if (cloudState.authenticated && data.user) {
        xpState.totalXp = Math.max(xpState.totalXp || 0, Number(data.user.xp || 0));
        updateHeaderXp();
    checkCloudAuth();
      }
    } catch (e) {
      // Static mirror mode — safely ignore
    }
  }
  async function submitScoreToCloud(payload) {
    if (!cloudState.authenticated || !cloudState.csrfToken) return;
    try {
      const res = await fetch("./api/scores/submit.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": cloudState.csrfToken
        },
        body: JSON.stringify(payload)
      });
      if (!res.ok) return;
      const data = await res.json();
      if (data.ok && !data.is_flagged) {
        xpState.totalXp = Number(data.total_xp || xpState.totalXp);
        saveJSON(STORAGE_KEYS.xp, xpState);
        updateHeaderXp();
      }
    } catch (e) {
      // ignore network failure
    }
  }
  sound.enabled = settings.soundEnabled;

  const session = {
    status: "idle", // idle | running | finished
    deck: [],
    wordIndex: 0,
    currentInput: "",
    hadErrorOnCurrentWord: false,
    startTime: 0,
    elapsedMs: 0,
    timerId: null,
    totalKeystrokes: 0,
    totalTypedChars: 0,
    totalCorrectChars: 0,
    totalErrorChars: 0,
    completedWords: 0,
    combo: 0,
    maxCombo: 0,
    missedWords: [],
    tabArmedAt: 0
  };

  const el = {
    trackSelector: document.getElementById("track-selector"),
    trackMetaBadge: document.getElementById("track-meta-badge"),
    modeSelector: document.getElementById("mode-selector"),
    valueSelector: document.getElementById("value-selector"),
    glossSelector: document.getElementById("gloss-selector"),
    btnGhostToggle: document.getElementById("btn-ghost-toggle"),
    ghostDot: document.getElementById("ghost-dot"),
    btnSoundToggle: document.getElementById("btn-sound-toggle"),
    iconSoundOn: document.getElementById("icon-sound-on"),
    iconSoundOff: document.getElementById("icon-sound-off"),
    btnLogoHome: document.getElementById("btn-logo-home"),
    btnOpenProfile: document.getElementById("btn-open-profile"),
    btnOpenRecords: document.getElementById("btn-open-records"),
    headerLevel: document.getElementById("header-level"),
    headerRank: document.getElementById("header-rank"),

    viewTyping: document.getElementById("view-typing"),
    viewResults: document.getElementById("view-results"),

    hudPrimaryLabel: document.getElementById("hud-primary-label"),
    hudPrimaryValue: document.getElementById("hud-primary-value"),
    hudWpm: document.getElementById("hud-wpm"),
    hudAcc: document.getElementById("hud-acc"),
    hudCombo: document.getElementById("hud-combo"),
    hudPrMini: document.getElementById("hud-pr-mini"),

    playerProgressBar: document.getElementById("player-progress-bar"),
    ghostPacerBar: document.getElementById("ghost-pacer-bar"),

    typingStage: document.getElementById("typing-stage"),
    typingInput: document.getElementById("typing-input"),
    statusIndicator: document.getElementById("status-indicator"),
    currentCategoryTag: document.getElementById("current-category-tag"),
    activeWordContainer: document.getElementById("active-word-container"),
    activeGloss: document.getElementById("active-gloss"),
    upcomingWords: document.getElementById("upcoming-words"),
    focusHint: document.getElementById("focus-hint"),
    btnRestart: document.getElementById("btn-restart"),

    resSubtitle: document.getElementById("res-subtitle"),
    resPrBadge: document.getElementById("res-pr-badge"),
    resXp: document.getElementById("res-xp"),
    resNetWpm: document.getElementById("res-net-wpm"),
    resWpmDelta: document.getElementById("res-wpm-delta"),
    resAcc: document.getElementById("res-acc"),
    resTime: document.getElementById("res-time"),
    resTimeDelta: document.getElementById("res-time-delta"),
    resRawWpm: document.getElementById("res-raw-wpm"),
    resCorrectChars: document.getElementById("res-correct-chars"),
    resErrorChars: document.getElementById("res-error-chars"),
    resWords: document.getElementById("res-words"),
    resMaxCombo: document.getElementById("res-max-combo"),
    resLevelProgress: document.getElementById("res-level-progress"),
    resMissedSection: document.getElementById("res-missed-section"),
    resMissedList: document.getElementById("res-missed-list"),
    btnResRetry: document.getElementById("btn-res-retry"),
    btnResRecords: document.getElementById("btn-res-records"),

    modalRecords: document.getElementById("modal-records"),
    btnCloseModal: document.getElementById("btn-close-modal"),
    btnModalDone: document.getElementById("btn-modal-done"),
    modalXpSummary: document.getElementById("modal-xp-summary"),
    modalRankLabel: document.getElementById("modal-rank-label"),
    modalXpNext: document.getElementById("modal-xp-next"),
    modalXpBar: document.getElementById("modal-xp-bar"),
    tabPr: document.getElementById("tab-pr"),
    tabHistory: document.getElementById("tab-history"),
    panelPr: document.getElementById("panel-pr"),
    panelHistory: document.getElementById("panel-history"),
    prEmpty: document.getElementById("pr-empty"),
    prTable: document.getElementById("pr-table"),
    prTbody: document.getElementById("pr-tbody"),
    historyEmpty: document.getElementById("history-empty"),
    historyList: document.getElementById("history-list"),
    btnClearAsk: document.getElementById("btn-clear-ask"),
    clearConfirmBox: document.getElementById("clear-confirm-box"),
    btnClearYes: document.getElementById("btn-clear-yes"),
    btnClearNo: document.getElementById("btn-clear-no"),

    toast: document.getElementById("toast")
  };

  let toastTimer = null;
  function showToast(msg) {
    el.toast.textContent = msg;
    el.toast.style.opacity = "1";
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      el.toast.style.opacity = "0";
    }, 2000);
  }

  function getPRKey(trackId = settings.trackId, mode = settings.mode, modeValue = settings.modeValue) {
    return `${trackId}__${mode}__${modeValue}`;
  }

  function getTrackName(trackId) {
    const found = trackList.find(t => t.track_id === trackId);
    return found ? found.name : trackId;
  }

  function updateHeaderXp() {
    const info = Engine.computeLevelInfo(xpState.totalXp || 0);
    el.headerLevel.textContent = `Lv ${info.level}`;
    el.headerRank.textContent = info.rank.en;
  }

  async function loadTrackData(trackId) {
    if (trackCache[trackId]) return trackCache[trackId];
    const meta = trackList.find(t => t.track_id === trackId);
    const url = meta ? meta.file : `./data/${trackId}.json`;
    const res = await fetch(url);
    if (!res.ok) throw new Error(`無法載入題庫：${url}`);
    const data = await res.json();
    trackCache[trackId] = data;
    return data;
  }

  function renderControls() {
    el.trackSelector.innerHTML = "";
    trackList.forEach(t => {
      const btn = document.createElement("button");
      btn.type = "button";
      btn.textContent = t.name;
      btn.className = `pill-btn px-3 py-1.5 rounded-xl text-xs sm:text-sm border border-transparent ${
        settings.trackId === t.track_id ? "active" : "text-[#94A3B8] bg-[#0F172A]/80 border-slate-700/50"
      }`;
      btn.addEventListener("click", async () => {
        if (settings.trackId === t.track_id) return;
        settings.trackId = t.track_id;
        saveJSON(STORAGE_KEYS.settings, settings);
        renderControls();
        await resetSession();
      });
      el.trackSelector.appendChild(btn);
    });

    const curCached = trackCache[settings.trackId];
    const curMeta = trackList.find(t => t.track_id === settings.trackId);
    if (curCached) {
      el.trackMetaBadge.textContent = `${curCached.meta.track_type} • ${curCached.items.length} 詞`;
    } else if (curMeta) {
      el.trackMetaBadge.textContent = `${curMeta.track_type} • ${curMeta.count || "--"} 詞`;
    }

    el.modeSelector.querySelectorAll("button[data-mode]").forEach(btn => {
      btn.classList.toggle("active", btn.dataset.mode === settings.mode);
    });

    el.valueSelector.innerHTML = "";
    MODE_VALUES[settings.mode].forEach(val => {
      const btn = document.createElement("button");
      btn.type = "button";
      btn.textContent = settings.mode === "time" ? `${val}s` : `${val}`;
      btn.className = `pill-btn px-2.5 py-1 rounded-lg text-xs sm:text-sm ${
        settings.modeValue === val ? "active" : "text-[#94A3B8]"
      }`;
      btn.addEventListener("click", async () => {
        if (settings.modeValue === val) return;
        settings.modeValue = val;
        saveJSON(STORAGE_KEYS.settings, settings);
        renderControls();
        await resetSession();
      });
      el.valueSelector.appendChild(btn);
    });

    el.glossSelector.querySelectorAll("button[data-gloss]").forEach(btn => {
      btn.classList.toggle("active", btn.dataset.gloss === settings.glossMode);
    });

    el.ghostDot.style.backgroundColor = settings.ghostEnabled ? "#F59E0B" : "#475569";
    el.btnGhostToggle.classList.toggle("text-[#E2E8F0]", settings.ghostEnabled);
    el.btnGhostToggle.classList.toggle("border-amber-500/40", settings.ghostEnabled);

    el.iconSoundOn.classList.toggle("hidden", !settings.soundEnabled);
    el.iconSoundOff.classList.toggle("hidden", settings.soundEnabled);

    const pr = bestScores[getPRKey()];
    el.hudPrMini.textContent = pr ? `PR ${pr.bestWpm.toFixed(1)}` : "PR --";
  }

  function renderActiveWord() {
    const item = session.deck[session.wordIndex];
    if (!item) return;

    el.currentCategoryTag.textContent = item.category || "core";
    const term = item.term;
    const typed = session.currentInput;
    el.activeWordContainer.innerHTML = "";

    const maxLen = Math.max(term.length, typed.length);
    for (let i = 0; i < maxLen; i++) {
      if (i === typed.length) {
        const caret = document.createElement("span");
        caret.className = "caret-bar" + (session.status === "running" ? " typing-active" : "");
        el.activeWordContainer.appendChild(caret);
      }

      const span = document.createElement("span");
      if (i < typed.length) {
        if (i < term.length) {
          span.textContent = term[i];
          span.style.color = typed[i] === term[i] ? "#E2E8F0" : "#F43F5E";
          if (typed[i] !== term[i]) {
            span.style.textDecoration = "underline";
            span.style.textDecorationColor = "#F43F5E";
            span.style.textUnderlineOffset = "6px";
          }
        } else {
          span.textContent = typed[i];
          span.style.color = "#F43F5E";
          span.style.opacity = "0.8";
        }
      } else {
        span.textContent = term[i];
        span.style.color = "#64748B";
      }
      el.activeWordContainer.appendChild(span);
    }

    if (typed.length >= term.length) {
      const caret = document.createElement("span");
      caret.className = "caret-bar" + (session.status === "running" ? " typing-active" : "");
      el.activeWordContainer.appendChild(caret);
    }

    updateGlossVisibility(item);

    el.upcomingWords.innerHTML = "";
    for (let k = 1; k <= 7; k++) {
      const nextItem = session.deck[session.wordIndex + k];
      if (!nextItem) break;
      const sp = document.createElement("span");
      sp.textContent = nextItem.term;
      sp.style.opacity = Math.max(0.28, 0.72 - k * 0.07).toFixed(2);
      el.upcomingWords.appendChild(sp);
    }
  }

  function updateGlossVisibility(item) {
    if (!item) return;
    if (settings.glossMode === "always") {
      el.activeGloss.textContent = item.gloss;
      el.activeGloss.style.opacity = "1";
      el.activeGloss.style.color = "#94A3B8";
    } else if (settings.glossMode === "on_error") {
      if (session.hadErrorOnCurrentWord) {
        el.activeGloss.textContent = item.gloss;
        el.activeGloss.style.opacity = "1";
        el.activeGloss.style.color = "#F59E0B";
      } else {
        el.activeGloss.textContent = "（錯誤時顯示提示）";
        el.activeGloss.style.opacity = "0.28";
        el.activeGloss.style.color = "#64748B";
      }
    } else {
      el.activeGloss.textContent = "";
      el.activeGloss.style.opacity = "0";
    }
  }

  function computeLiveStats() {
    const elapsedMs = session.status === "running"
      ? Math.max(100, performance.now() - session.startTime)
      : Math.max(0, session.elapsedMs);
    const { rawWpm, netWpm, acc } = Engine.calculateStats({
      elapsedMs,
      totalTypedChars: session.totalTypedChars,
      totalCorrectChars: session.totalCorrectChars,
      totalKeystrokes: session.totalKeystrokes
    });
    return { elapsedMs, rawWpm, netWpm, acc };
  }

  function updateHUD() {
    const { elapsedMs, netWpm, acc } = computeLiveStats();

    if (settings.mode === "time") {
      const remainSec = Math.max(0, settings.modeValue - elapsedMs / 1000);
      el.hudPrimaryLabel.textContent = "剩餘時間";
      el.hudPrimaryValue.textContent = `${Math.ceil(remainSec)}s`;
      el.hudPrimaryValue.style.color = (session.status === "running" && remainSec <= 5) ? "#F59E0B" : "#22D3EE";
      el.playerProgressBar.style.width = `${Math.min(100, (elapsedMs / (settings.modeValue * 1000)) * 100).toFixed(1)}%`;
    } else {
      el.hudPrimaryLabel.textContent = "剩餘詞數";
      el.hudPrimaryValue.textContent = `${Math.max(0, settings.modeValue - session.completedWords)} / ${settings.modeValue}`;
      el.hudPrimaryValue.style.color = "#22D3EE";
      el.playerProgressBar.style.width = `${Math.min(100, (session.completedWords / settings.modeValue) * 100).toFixed(1)}%`;
    }

    const pr = bestScores[getPRKey()];
    if (settings.ghostEnabled && pr && session.status === "running") {
      el.ghostPacerBar.classList.remove("hidden");
      let ghostPct = 0;
      if (settings.mode === "words" && pr.bestDurationMs > 0) {
        ghostPct = (elapsedMs / pr.bestDurationMs) * 100;
      } else if (settings.mode === "time" && pr.bestWpm > 0) {
        const expectedCharsAtPR = (pr.bestWpm * 5) * (elapsedMs / 60000);
        const currentRatio = session.totalCorrectChars / Math.max(1, expectedCharsAtPR);
        ghostPct = Math.min(100, (elapsedMs / (settings.modeValue * 1000)) * 100);
        el.ghostPacerBar.style.backgroundColor = currentRatio >= 1 ? "#10B981" : "#F59E0B";
      }
      el.ghostPacerBar.style.left = `calc(${Math.min(100, Math.max(0, ghostPct)).toFixed(1)}% - 3px)`;
    } else {
      el.ghostPacerBar.classList.add("hidden");
    }

    el.hudWpm.textContent = session.status === "idle" ? "0" : Math.round(netWpm).toString();
    el.hudAcc.textContent = `${Math.round(acc)}%`;
    el.hudCombo.textContent = session.combo.toString();
    el.hudCombo.style.color = session.combo >= 10 ? "#F59E0B" : session.combo >= 5 ? "#22D3EE" : "#E2E8F0";
  }

  function clearTimer() {
    if (session.timerId !== null) {
      clearInterval(session.timerId);
      session.timerId = null;
    }
  }

  async function resetSession() {
    clearTimer();
    let trackData;
    try {
      trackData = await loadTrackData(settings.trackId);
    } catch (err) {
      el.activeWordContainer.innerHTML = `<span class="text-lg text-[#F43F5E]">載入題庫失敗</span>`;
      el.activeGloss.textContent = "請透過本地伺服器（如 php -S localhost:8080）開啟網站";
      return;
    }

    el.trackMetaBadge.textContent = `${trackData.meta.track_type} • ${trackData.items.length} 詞`;
    const neededCount = settings.mode === "words" ? settings.modeValue : Math.max(160, settings.modeValue * 3);

    session.status = "idle";
    session.deck = Engine.buildWordDeck(trackData.items, neededCount);
    session.wordIndex = 0;
    session.currentInput = "";
    session.hadErrorOnCurrentWord = false;
    session.startTime = 0;
    session.elapsedMs = 0;
    session.totalKeystrokes = 0;
    session.totalTypedChars = 0;
    session.totalCorrectChars = 0;
    session.totalErrorChars = 0;
    session.completedWords = 0;
    session.combo = 0;
    session.maxCombo = 0;
    session.missedWords = [];

    el.typingInput.value = "";
    el.viewResults.classList.add("hidden");
    el.viewTyping.classList.remove("hidden");
    el.focusHint.classList.add("hidden");
    el.statusIndicator.innerHTML = `<span class="w-1.5 h-1.5 rounded-full bg-[#22D3EE] animate-pulse"></span> 直接打字立即開局`;

    renderActiveWord();
    updateHUD();
    focusTypingInput();
  }

  function startSessionIfIdle() {
    if (session.status !== "idle") return;
    session.status = "running";
    session.startTime = performance.now();
    el.statusIndicator.innerHTML = `<span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span> 練習進行中`;
    clearTimer();
    session.timerId = setInterval(() => {
      if (session.status !== "running") return;
      const elapsed = performance.now() - session.startTime;
      if (settings.mode === "time" && elapsed >= settings.modeValue * 1000) {
        finishSession(settings.modeValue * 1000);
      } else {
        updateHUD();
      }
    }, 80);
  }

  function finishSession(forcedElapsedMs = null) {
    if (session.status === "finished") return;
    clearTimer();
    session.status = "finished";
    session.elapsedMs = forcedElapsedMs !== null
      ? forcedElapsedMs
      : Math.max(200, performance.now() - session.startTime);

    const currentItem = session.deck[session.wordIndex];
    if (settings.mode === "time" && currentItem && session.currentInput.length > 0) {
      for (let i = 0; i < session.currentInput.length; i++) {
        session.totalTypedChars += 1;
        if (i < currentItem.term.length && session.currentInput[i] === currentItem.term[i]) {
          session.totalCorrectChars += 1;
        } else {
          session.totalErrorChars += 1;
        }
      }
    }

    const stats = Engine.calculateStats({
      elapsedMs: session.elapsedMs,
      totalTypedChars: session.totalTypedChars,
      totalCorrectChars: session.totalCorrectChars,
      totalKeystrokes: session.totalKeystrokes
    });
    const rawWpm = Number(stats.rawWpm.toFixed(1));
    const netWpm = Number(stats.netWpm.toFixed(1));
    const acc = session.totalKeystrokes > 0 ? Number(stats.acc.toFixed(1)) : 0;
    const durationSec = Number((session.elapsedMs / 1000).toFixed(2));

    const gainedXp = Engine.calculateSessionXp({
      completedWords: session.completedWords,
      acc,
      mode: settings.mode,
      modeValue: settings.modeValue
    });
    xpState.totalXp = (xpState.totalXp || 0) + gainedXp;
    saveJSON(STORAGE_KEYS.xp, xpState);
    updateHeaderXp();

    const prKey = getPRKey();
    const prevPR = bestScores[prKey];
    let isPR = false;
    let wpmDelta = 0;
    let timeDelta = 0;

    if (session.totalCorrectChars > 0) {
      if (!prevPR) {
        isPR = true;
      } else if (settings.mode === "time") {
        if (netWpm > prevPR.bestWpm) {
          isPR = true;
          wpmDelta = Number((netWpm - prevPR.bestWpm).toFixed(1));
        }
      } else if (session.elapsedMs < prevPR.bestDurationMs) {
        isPR = true;
        timeDelta = Number(((session.elapsedMs - prevPR.bestDurationMs) / 1000).toFixed(2));
        wpmDelta = Number((netWpm - prevPR.bestWpm).toFixed(1));
      } else if (netWpm > prevPR.bestWpm) {
        wpmDelta = Number((netWpm - prevPR.bestWpm).toFixed(1));
      }

      if (isPR) {
        bestScores[prKey] = {
          trackId: settings.trackId,
          mode: settings.mode,
          modeValue: settings.modeValue,
          bestWpm: Math.max(netWpm, prevPR ? prevPR.bestWpm : 0),
          bestDurationMs: Math.round(session.elapsedMs),
          bestAccuracy: acc,
          updatedAt: new Date().toISOString()
        };
        saveJSON(STORAGE_KEYS.best, bestScores);
        sound.playPR();
      }
    }

    historyRecords.unshift({
      trackId: settings.trackId,
      mode: settings.mode,
      modeValue: settings.modeValue,
      netWpm,
      rawWpm,
      acc,
      durationSec,
      words: session.completedWords,
      maxCombo: session.maxCombo,
      isPR,
      at: new Date().toISOString()
    });
    if (historyRecords.length > 40) historyRecords = historyRecords.slice(0, 40);
    saveJSON(STORAGE_KEYS.history, historyRecords);
    submitScoreToCloud({
      track_id: settings.trackId,
      mode: settings.mode,
      mode_value: settings.modeValue,
      wpm: netWpm,
      raw_wpm: rawWpm,
      accuracy: acc,
      duration_ms: Math.round(session.elapsedMs),
      correct_chars: session.totalCorrectChars,
      error_chars: session.totalErrorChars,
      word_count: session.completedWords
    });

    const trackData = trackCache[settings.trackId];
    const glossLabels = { always: "全程顯示", on_error: "錯誤提示", blind: "純盲測" };
    el.resSubtitle.textContent = `${trackData ? trackData.meta.full_name : settings.trackId} • ${
      settings.mode === "time" ? `計時 ${settings.modeValue} 秒` : `字數 ${settings.modeValue} 詞`
    } • ${glossLabels[settings.glossMode]}`;
    el.resPrBadge.classList.toggle("hidden", !isPR);
    el.resXp.textContent = `+${gainedXp} XP`;
    el.resNetWpm.textContent = netWpm.toFixed(1);
    el.resRawWpm.textContent = rawWpm.toFixed(1);
    el.resAcc.textContent = `${acc.toFixed(1)}%`;
    el.resTime.textContent = `${durationSec}s`;

    el.resWpmDelta.classList.toggle("hidden", !(isPR && prevPR && wpmDelta > 0));
    if (isPR && prevPR && wpmDelta > 0) el.resWpmDelta.textContent = `+${wpmDelta} WPM`;

    el.resTimeDelta.classList.toggle("hidden", !(isPR && prevPR && settings.mode === "words" && timeDelta < 0));
    if (isPR && prevPR && settings.mode === "words" && timeDelta < 0) el.resTimeDelta.textContent = `${timeDelta}s`;

    el.resCorrectChars.textContent = session.totalCorrectChars.toString();
    el.resErrorChars.textContent = session.totalErrorChars.toString();
    el.resWords.textContent = session.completedWords.toString();
    el.resMaxCombo.textContent = session.maxCombo.toString();

    const lvlInfo = Engine.computeLevelInfo(xpState.totalXp);
    el.resLevelProgress.textContent = `Lv ${lvlInfo.level} (${lvlInfo.pct}%)`;

    const seen = new Set();
    const uniqueMissed = session.missedWords.filter(m => !seen.has(m.term) && seen.add(m.term));
    if (uniqueMissed.length > 0) {
      el.resMissedSection.classList.remove("hidden");
      el.resMissedList.innerHTML = "";
      uniqueMissed.slice(0, 12).forEach(m => {
        const chip = document.createElement("span");
        chip.className = "inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#0F172A] border border-rose-500/35 text-xs";
        chip.innerHTML = `<code class="font-mono-code text-[#F43F5E] font-semibold"></code><span class="text-[#94A3B8]"></span>`;
        chip.querySelector("code").textContent = m.term;
        chip.querySelector("span").textContent = m.gloss;
        el.resMissedList.appendChild(chip);
      });
    } else {
      el.resMissedSection.classList.add("hidden");
    }

    renderControls();
    el.viewTyping.classList.add("hidden");
    el.viewResults.classList.remove("hidden");
    el.typingInput.blur();
  }

  function focusTypingInput() {
    if (session.status === "finished" || !el.modalRecords.classList.contains("hidden")) return;
    el.typingInput.focus({ preventScroll: true });
  }

  function commitCurrentWord() {
    const item = session.deck[session.wordIndex];
    if (!item || session.currentInput.length === 0) return;

    const typed = session.currentInput;
    const target = item.term;
    let wordCorrect = 0;
    let wordErrors = 0;

    for (let i = 0; i < Math.max(typed.length, target.length); i++) {
      if (i < typed.length && i < target.length && typed[i] === target[i]) wordCorrect += 1;
      else wordErrors += 1;
    }

    session.totalTypedChars += typed.length;
    session.totalCorrectChars += wordCorrect;
    session.totalErrorChars += wordErrors;
    session.completedWords += 1;

    const isPerfect = wordErrors === 0;
    if (isPerfect) {
      session.combo += 1;
      if (session.combo > session.maxCombo) session.maxCombo = session.combo;
      el.hudCombo.classList.remove("combo-pop");
      void el.hudCombo.offsetWidth;
      el.hudCombo.classList.add("combo-pop");
    } else {
      session.combo = 0;
      session.missedWords.push({ term: item.term, gloss: item.gloss });
    }

    sound.playWordConfirm(isPerfect);

    session.wordIndex += 1;
    session.currentInput = "";
    session.hadErrorOnCurrentWord = false;
    el.typingInput.value = "";

    if (settings.mode === "words" && session.completedWords >= settings.modeValue) {
      finishSession();
      return;
    }

    if (session.wordIndex >= session.deck.length - 10 && trackCache[settings.trackId]) {
      session.deck = session.deck.concat(Engine.buildWordDeck(trackCache[settings.trackId].items, 60));
    }

    renderActiveWord();
    updateHUD();
  }

  el.typingInput.addEventListener("paste", e => {
    e.preventDefault();
    showToast("練習模式已停用貼上功能");
  });

  el.typingInput.addEventListener("input", () => {
    if (session.status === "finished") {
      el.typingInput.value = "";
      return;
    }

    const rawVal = el.typingInput.value;
    if (rawVal.endsWith(" ")) {
      startSessionIfIdle();
      session.currentInput = rawVal.slice(0, -1).replace(/\s+/g, "");
      commitCurrentWord();
      return;
    }

    const prevLen = session.currentInput.length;
    const cleanVal = rawVal.replace(/\s+/g, "");
    el.typingInput.value = cleanVal;

    if (cleanVal.length > prevLen) {
      startSessionIfIdle();
      const item = session.deck[session.wordIndex];
      const idx = cleanVal.length - 1;
      const isOk = item && idx < item.term.length && cleanVal[idx] === item.term[idx];

      session.totalKeystrokes += 1;
      if (!isOk) {
        session.hadErrorOnCurrentWord = true;
        sound.playKey(true);
        el.activeWordContainer.classList.remove("shake-err");
        void el.activeWordContainer.offsetWidth;
        el.activeWordContainer.classList.add("shake-err");
      } else {
        sound.playKey(false);
      }
    }

    session.currentInput = cleanVal;

    if (settings.mode === "words" && session.wordIndex === settings.modeValue - 1) {
      const item = session.deck[session.wordIndex];
      if (item && cleanVal === item.term) {
        commitCurrentWord();
        return;
      }
    }

    renderActiveWord();
    updateHUD();
  });

  document.addEventListener("keydown", e => {
    if (!el.modalRecords.classList.contains("hidden")) {
      if (e.key === "Escape") closeRecordsModal();
      return;
    }

    if (e.key === "Escape") {
      e.preventDefault();
      resetSession();
      showToast("已重新洗牌開局");
      return;
    }

    if (e.key === "Tab") {
      e.preventDefault();
      session.tabArmedAt = Date.now();
      showToast("再按 Enter 即可重開新局");
      return;
    }

    if (e.key === "Enter" && Date.now() - session.tabArmedAt < 1800) {
      e.preventDefault();
      session.tabArmedAt = 0;
      resetSession();
      showToast("已重新洗牌開局");
      return;
    }

    if (session.status === "finished" && e.key === "Enter") {
      e.preventDefault();
      resetSession();
      return;
    }

    if (
      session.status !== "finished" &&
      document.activeElement !== el.typingInput &&
      !e.ctrlKey && !e.metaKey && !e.altKey &&
      e.key.length === 1
    ) {
      focusTypingInput();
    }
  });

  el.typingStage.addEventListener("click", focusTypingInput);
  el.typingInput.addEventListener("focus", () => el.focusHint.classList.add("hidden"));
  el.typingInput.addEventListener("blur", () => {
    if (session.status === "running") el.focusHint.classList.remove("hidden");
  });

  function openRecordsModal(defaultTab = "pr") {
    const info = Engine.computeLevelInfo(xpState.totalXp || 0);
    el.modalXpSummary.textContent = `Lv ${info.level} ${info.rank.en} • 累積 ${xpState.totalXp || 0} XP`;
    el.modalRankLabel.textContent = `Lv ${info.level} • ${info.rank.en}（${info.rank.zh}）`;
    el.modalXpNext.textContent = `${info.xpIntoLevel} / ${info.xpNeeded} XP`;
    el.modalXpBar.style.width = `${info.pct}%`;

    const prEntries = Object.values(bestScores).sort((a, b) => b.bestWpm - a.bestWpm);
    el.prEmpty.classList.toggle("hidden", prEntries.length > 0);
    el.prTable.classList.toggle("hidden", prEntries.length === 0);
    el.prTbody.innerHTML = "";
    prEntries.forEach(entry => {
      const tr = document.createElement("tr");
      tr.innerHTML = `
        <td class="py-2.5 pr-3 text-[#E2E8F0] font-sans"></td>
        <td class="py-2.5 px-3 text-[#94A3B8]"></td>
        <td class="py-2.5 px-3 text-right text-[#22D3EE] font-bold"></td>
        <td class="py-2.5 px-3 text-right text-[#E2E8F0]"></td>
        <td class="py-2.5 pl-3 text-right text-[#10B981]"></td>
      `;
      const tds = tr.querySelectorAll("td");
      tds[0].textContent = getTrackName(entry.trackId);
      tds[1].textContent = entry.mode === "time" ? `${entry.modeValue}s` : `${entry.modeValue} 詞`;
      tds[2].textContent = entry.bestWpm.toFixed(1);
      tds[3].textContent = `${(entry.bestDurationMs / 1000).toFixed(2)}s`;
      tds[4].textContent = `${entry.bestAccuracy.toFixed(1)}%`;
      el.prTbody.appendChild(tr);
    });

    el.historyEmpty.classList.toggle("hidden", historyRecords.length > 0);
    el.historyList.innerHTML = "";
    historyRecords.forEach(rec => {
      const card = document.createElement("div");
      card.className = "flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl bg-[#0F172A]/80 border border-slate-700/50 text-xs sm:text-sm";
      const dateStr = rec.at ? new Date(rec.at).toLocaleString("zh-TW", { month: "2-digit", day: "2-digit", hour: "2-digit", minute: "2-digit" }) : "";
      card.innerHTML = `
        <div class="flex items-center gap-2">
          <span class="font-semibold text-[#E2E8F0]"></span>
          <span class="font-mono-code text-xs text-[#94A3B8]"></span>
          ${rec.isPR ? `<span class="text-[10px] px-1.5 py-0.5 rounded bg-[#10B981]/20 text-[#10B981] font-bold">PR</span>` : ""}
        </div>
        <div class="flex items-center gap-4 font-mono-code text-xs sm:text-sm">
          <span class="text-[#22D3EE] font-bold"></span>
          <span class="text-[#E2E8F0]"></span>
          <span class="text-[#94A3B8]"></span>
          <span class="hidden sm:inline text-[#64748B]"></span>
        </div>
      `;
      const left = card.querySelectorAll("div:first-child span");
      left[0].textContent = getTrackName(rec.trackId);
      left[1].textContent = rec.mode === "time" ? `${rec.modeValue}s` : `${rec.modeValue}詞`;
      const right = card.querySelectorAll("div:last-child span");
      right[0].textContent = `${rec.netWpm.toFixed(1)} WPM`;
      right[1].textContent = `${rec.acc.toFixed(0)}%`;
      right[2].textContent = `${rec.durationSec}s`;
      right[3].textContent = dateStr;
      el.historyList.appendChild(card);
    });

    switchModalTab(defaultTab);
    el.clearConfirmBox.classList.add("hidden");
    el.btnClearAsk.classList.remove("hidden");
    el.modalRecords.classList.remove("hidden");
  }

  function closeRecordsModal() {
    el.modalRecords.classList.add("hidden");
    focusTypingInput();
  }

  function switchModalTab(tab) {
    const isPr = tab === "pr";
    el.panelPr.classList.toggle("hidden", !isPr);
    el.panelHistory.classList.toggle("hidden", isPr);
    el.tabPr.classList.toggle("border-[#22D3EE]", isPr);
    el.tabPr.classList.toggle("text-[#22D3EE]", isPr);
    el.tabPr.classList.toggle("border-transparent", !isPr);
    el.tabPr.classList.toggle("text-[#94A3B8]", !isPr);
    el.tabHistory.classList.toggle("border-[#22D3EE]", !isPr);
    el.tabHistory.classList.toggle("text-[#22D3EE]", !isPr);
    el.tabHistory.classList.toggle("border-transparent", isPr);
    el.tabHistory.classList.toggle("text-[#94A3B8]", isPr);
  }

  el.modeSelector.querySelectorAll("button[data-mode]").forEach(btn => {
    btn.addEventListener("click", async () => {
      const newMode = btn.dataset.mode;
      if (settings.mode === newMode) return;
      settings.mode = newMode;
      settings.modeValue = 30;
      saveJSON(STORAGE_KEYS.settings, settings);
      renderControls();
      await resetSession();
    });
  });

  el.glossSelector.querySelectorAll("button[data-gloss]").forEach(btn => {
    btn.addEventListener("click", () => {
      settings.glossMode = btn.dataset.gloss;
      saveJSON(STORAGE_KEYS.settings, settings);
      renderControls();
      updateGlossVisibility(session.deck[session.wordIndex]);
      focusTypingInput();
    });
  });

  el.btnGhostToggle.addEventListener("click", () => {
    settings.ghostEnabled = !settings.ghostEnabled;
    saveJSON(STORAGE_KEYS.settings, settings);
    renderControls();
    updateHUD();
    focusTypingInput();
  });

  el.btnSoundToggle.addEventListener("click", () => {
    settings.soundEnabled = !settings.soundEnabled;
    sound.enabled = settings.soundEnabled;
    saveJSON(STORAGE_KEYS.settings, settings);
    renderControls();
    if (settings.soundEnabled) sound.playKey(false);
    focusTypingInput();
  });

  el.btnLogoHome.addEventListener("click", resetSession);
  el.btnRestart.addEventListener("click", resetSession);
  el.btnResRetry.addEventListener("click", resetSession);

  el.btnOpenRecords.addEventListener("click", () => openRecordsModal("pr"));
  el.btnOpenProfile.addEventListener("click", () => openRecordsModal("pr"));
  el.btnResRecords.addEventListener("click", () => openRecordsModal("history"));
  el.btnCloseModal.addEventListener("click", closeRecordsModal);
  el.btnModalDone.addEventListener("click", closeRecordsModal);
  el.tabPr.addEventListener("click", () => switchModalTab("pr"));
  el.tabHistory.addEventListener("click", () => switchModalTab("history"));
  el.modalRecords.addEventListener("click", e => {
    if (e.target === el.modalRecords) closeRecordsModal();
  });

  el.btnClearAsk.addEventListener("click", () => {
    el.btnClearAsk.classList.add("hidden");
    el.clearConfirmBox.classList.remove("hidden");
  });
  el.btnClearNo.addEventListener("click", () => {
    el.clearConfirmBox.classList.add("hidden");
    el.btnClearAsk.classList.remove("hidden");
  });
  el.btnClearYes.addEventListener("click", () => {
    bestScores = {};
    historyRecords = [];
    xpState = { totalXp: 0 };
    saveJSON(STORAGE_KEYS.best, bestScores);
    saveJSON(STORAGE_KEYS.history, historyRecords);
    saveJSON(STORAGE_KEYS.xp, xpState);
    updateHeaderXp();
    renderControls();
    openRecordsModal("pr");
    showToast("已清除所有本機紀錄");
  });

  async function init() {
    updateHeaderXp();
    try {
      const res = await fetch("./data/tracks.json");
      if (!res.ok) throw new Error("無法載入 tracks.json");
      const indexData = await res.json();
      trackList = indexData.tracks || [];
      const urlTrack = new URLSearchParams(window.location.search).get("track");
      if (urlTrack && trackList.some(t => t.track_id === urlTrack)) {
        settings.trackId = urlTrack;
      } else if (trackList.length > 0 && !trackList.some(t => t.track_id === settings.trackId)) {
        settings.trackId = trackList[0].track_id;
      }
      renderControls();
      await resetSession();
    } catch (err) {
      el.activeWordContainer.innerHTML = `<span class="text-lg text-[#F43F5E]">無法讀取 data/tracks.json</span>`;
      el.activeGloss.textContent = "請透過本地伺服器（如 php -S localhost:8080）或靜態網站託管開啟";
    }
  }

  init();
})();
