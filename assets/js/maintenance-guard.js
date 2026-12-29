(() => {
  "use strict";
  fetch("./api/system/status.php", { cache: "no-store" })
    .then(r => (r.ok ? r.json() : null))
    .then(d => {
      if (!d || !d.ok) return;
      if (d.mode && d.mode !== "normal" && !d.is_admin) {
        window.location.replace("./status.php");
      }
    })
    .catch(() => {});
})();
