/**
 * CodePulse — Typing Engine
 * Includes Fisher-Yates shuffle, round-boundary deduplication,
 * 32-bit Seeded PRNG (Mulberry32) for future battle sync,
 * WPM / Accuracy calculation, and XP / Rank helpers.
 */
(function (global) {
  "use strict";

  function createSeededRng(seed) {
    let a = seed >>> 0;
    return function () {
      a |= 0;
      a = (a + 0x6d2b79f5) | 0;
      let t = Math.imul(a ^ (a >>> 15), 1 | a);
      t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
  }

  function fisherYates(arr, rng = Math.random) {
    const copy = arr.slice();
    for (let i = copy.length - 1; i > 0; i--) {
      const j = Math.floor(rng() * (i + 1));
      const tmp = copy[i];
      copy[i] = copy[j];
      copy[j] = tmp;
    }
    return copy;
  }

  function buildWordDeck(items, targetCount, seed = null) {
    const rng = seed !== null ? createSeededRng(seed) : Math.random;
    const deck = [];
    let lastTerm = null;
    while (deck.length < targetCount) {
      const round = fisherYates(items, rng);
      if (round.length > 1 && lastTerm !== null && round[0].term === lastTerm) {
        const swapIdx = 1 + Math.floor(rng() * (round.length - 1));
        const tmp = round[0];
        round[0] = round[swapIdx];
        round[swapIdx] = tmp;
      }
      for (const item of round) {
        deck.push(item);
        lastTerm = item.term;
        if (deck.length >= targetCount) break;
      }
    }
    return deck;
  }

  function calculateStats({ elapsedMs, totalTypedChars, totalCorrectChars, totalKeystrokes }) {
    const minutes = Math.max(elapsedMs / 60000, 1 / 600);
    const rawWpm = (totalTypedChars / 5) / minutes;
    const netWpm = Math.max(0, (totalCorrectChars / 5) / minutes);
    const acc = totalKeystrokes > 0
      ? Math.min(100, (totalCorrectChars / totalKeystrokes) * 100)
      : 100;
    return { rawWpm, netWpm, acc };
  }

  function getRankTitle(level) {
    if (level >= 50) return { en: "Pulse Legend", zh: "代碼傳奇" };
    if (level >= 35) return { en: "Velocity", zh: "極速專家" };
    if (level >= 20) return { en: "Pulse", zh: "脈衝高手" };
    if (level >= 10) return { en: "Sprint", zh: "語法衝刺者" };
    if (level >= 5) return { en: "Rhythm", zh: "節奏練習生" };
    return { en: "Spark", zh: "入門敲擊者" };
  }

  function nextLevelXp(level) {
    return Math.floor(100 * level * 1.15);
  }

  function computeLevelInfo(totalXp) {
    let level = 1;
    let remaining = totalXp || 0;
    while (true) {
      const need = nextLevelXp(level);
      if (remaining >= need) {
        remaining -= need;
        level += 1;
      } else {
        return {
          level,
          xpIntoLevel: remaining,
          xpNeeded: need,
          pct: Math.min(100, Math.round((remaining / need) * 100)),
          rank: getRankTitle(level)
        };
      }
    }
  }

  function calculateSessionXp({ completedWords, acc, mode, modeValue }) {
    const accFactor = acc < 80 ? 0.25 : acc / 100;
    const baseXp = Math.floor(completedWords * (0.6 + accFactor * 0.8));
    const bonusXp = (
      ((mode === "time" && modeValue >= 30) || (mode === "words" && modeValue >= 30)) &&
      completedWords >= 5
    ) ? 8 : 0;
    return Math.max(0, baseXp + bonusXp);
  }

  global.CodePulseEngine = {
    createSeededRng,
    fisherYates,
    buildWordDeck,
    calculateStats,
    getRankTitle,
    nextLevelXp,
    computeLevelInfo,
    calculateSessionXp
  };
})(window);
