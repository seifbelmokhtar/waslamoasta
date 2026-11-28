/* =====================================================================
   WASLA — app.js (Phase 3 skeleton behaviours)
   Progressively enhanced; no external calls (BR-12). Phase 4 wires forms.
   ===================================================================== */
(function () {
  "use strict";

  // Mobile sidebar toggle (institutional spaces)
  document.querySelectorAll("[data-menu-toggle]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var side = document.querySelector(".shell__side");
      if (side) { side.classList.toggle("open"); }
    });
  });
  document.addEventListener("click", function (ev) {
    var side = document.querySelector(".shell__side.open");
    if (side && !side.contains(ev.target) && !ev.target.closest("[data-menu-toggle]")) {
      side.classList.remove("open");
    }
  });

  // Public mobile navigation drawer
  var navToggle = document.querySelector("[data-nav-toggle]");
  var publicNav = document.getElementById("public-nav");
  function setNav(open) {
    if (!publicNav || !navToggle) { return; }
    publicNav.classList.toggle("is-open", open);
    navToggle.setAttribute("aria-expanded", open ? "true" : "false");
  }
  if (navToggle) {
    navToggle.addEventListener("click", function () {
      setNav(!publicNav.classList.contains("is-open"));
    });
  }
  document.querySelectorAll("[data-nav-close]").forEach(function (btn) {
    btn.addEventListener("click", function () { setNav(false); });
  });
  if (publicNav) {
    publicNav.addEventListener("click", function (ev) {
      if (ev.target.closest("a")) { setNav(false); }
    });
  }
  document.addEventListener("keydown", function (ev) {
    if (ev.key === "Escape") { setNav(false); }
  });

  // Password visibility toggle
  document.querySelectorAll("[data-reveal-password]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var input = document.getElementById(btn.getAttribute("data-reveal-password"));
      if (!input) { return; }
      input.type = input.type === "password" ? "text" : "password";
      btn.setAttribute("aria-pressed", input.type === "text" ? "true" : "false");
    });
  });

  // File input: show chosen file names (upload zone)
  document.querySelectorAll("[data-upload-zone]").forEach(function (zone) {
    var input = zone.querySelector("input[type=file]");
    var list = zone.parentElement.querySelector(".file-list");
    if (!input || !list) { return; }
    input.addEventListener("change", function () {
      list.textContent = "";
      Array.prototype.forEach.call(input.files, function (f) {
        var item = document.createElement("div");
        item.className = "file-item";
        var name = document.createElement("span");
        name.textContent = f.name;
        var size = document.createElement("span");
        size.className = "muted xsmall";
        size.textContent = (f.size / 1024 / 1024).toFixed(2) + " MB";
        item.append(name, size);
        list.appendChild(item);
      });
    });
  });

  // Client-side early preview for captured media (C-08); server-side
  // validation always runs again in Phase 4 (ATT-01..02).
  document.querySelectorAll("[data-media-preview]").forEach(function (input) {
    input.addEventListener("change", function () {
      var targetId = input.getAttribute("data-media-preview");
      var target = document.getElementById(targetId);
      if (!target || !input.files || !input.files[0]) { return; }
      target.src = URL.createObjectURL(input.files[0]);
      target.hidden = false;
      target.load();
    });
  });

  // ── MediaRecorder capture (C-08: audio/video attachment capture) ──
  // Progressive enhancement: buttons only appear when the browser supports
  // capture; the recorded blob is added to the upload zone's file input so
  // the server-side ATT-01..05 validation stays the single gatekeeper.
  if (navigator.mediaDevices && typeof window.MediaRecorder !== "undefined") {
    document.querySelectorAll("[data-capture]").forEach(function (btn) {
      btn.hidden = false;
      var kind = btn.getAttribute("data-capture");            // audio | video
      var zone = btn.closest(".field");
      var input = zone ? zone.querySelector("[data-upload-zone] input[type=file]") : null;
      var status = zone ? zone.querySelector("[data-capture-status]") : null;
      var list = zone ? zone.querySelector(".file-list") : null;
      var stop = zone ? zone.querySelector("[data-capture-stop]") : null;
      if (!input || !status) { return; }
      var recorder = null;
      var chunks = [];

      function setStatus(text) { status.textContent = text; }

      function addBlob(blob) {
        var ext = kind === "audio" ? ".webm" : ".webm";
        var stamp = new Date().toISOString().replace(/[:T]/g, "-").slice(0, 19);
        var file = new File([blob], "capture-" + kind + "-" + stamp + ext, { type: blob.type });
        try {
          var dt = new DataTransfer();
          Array.prototype.forEach.call(input.files, function (f) { dt.items.add(f); });
          dt.items.add(file);
          input.files = dt.files;
        } catch (e) {
          // DataTransfer unavailable (rare): fall back to a direct append attempt
          return;
        }
        if (list) {
          var item = document.createElement("div");
          item.className = "file-item";
          var name = document.createElement("span");
          name.textContent = file.name;
          var size = document.createElement("span");
          size.className = "muted xsmall";
          size.textContent = (file.size / 1024 / 1024).toFixed(2) + " MB";
          item.append(name, size);
          list.appendChild(item);
        }
        input.dispatchEvent(new Event("change"));
      }

      btn.addEventListener("click", function () {
        if (recorder) { return; }
        var constraints = kind === "audio" ? { audio: true } : { audio: true, video: true };
        navigator.mediaDevices.getUserMedia(constraints).then(function (stream) {
          chunks = [];
          recorder = new MediaRecorder(stream);
          recorder.ondataavailable = function (ev) { if (ev.data.size > 0) { chunks.push(ev.data); } };
          recorder.onstop = function () {
            stream.getTracks().forEach(function (t) { t.stop(); });
            addBlob(new Blob(chunks, { type: recorder.mimeType || (kind === "audio" ? "audio/webm" : "video/webm") }));
            recorder = null;
            setStatus("");
            if (stop) { stop.hidden = true; }
            if (btn) { btn.hidden = false; }
          };
          recorder.start();
          setStatus(kind === "audio" ? "REC ●" : "REC ● (camera active)");
          if (stop) { stop.hidden = false; }
          if (btn) { btn.hidden = true; }
        }).catch(function () {
          setStatus("");   // permission denied: normal upload still works
        });
      });
      if (stop) {
        stop.hidden = true;
        stop.addEventListener("click", function () {
          if (recorder && recorder.state === "recording") { recorder.stop(); }
        });
      }
    });
  }

  // ── Progressive disclosure (type / anonymity / statement / reception) ──
  // Hidden blocks are disabled so they cannot be submitted by accident;
  // required flags are restored when the block becomes visible again.
  function setConditionalVisible(el, show) {
    el.hidden = !show;
    el.setAttribute("aria-hidden", show ? "false" : "true");
    var fields = el.querySelectorAll("input, select, textarea, button");
    Array.prototype.forEach.call(fields, function (field) {
      if (field.type === "hidden") { return; }
      if (show) {
        field.disabled = false;
        if (field.getAttribute("data-required-on-show") === "1") { field.required = true; }
      } else {
        if (field.required) {
          field.setAttribute("data-required-on-show", "1");
          field.required = false;
        }
        field.disabled = true;
      }
    });
  }

  function bindConditionalGroup(attribute, radioName) {
    var blocks = document.querySelectorAll("[" + attribute + "]");
    var inputs = document.querySelectorAll('input[name="' + radioName + '"]');
    if (!blocks.length || !inputs.length) { return; }

    function apply() {
      var checked = document.querySelector('input[name="' + radioName + '"]:checked');
      var current = checked ? checked.value : "";
      Array.prototype.forEach.call(blocks, function (block) {
        var expected = (block.getAttribute(attribute) || "").split(/[\s,]+/).filter(Boolean);
        setConditionalVisible(block, expected.indexOf(current) !== -1);
      });
    }

    Array.prototype.forEach.call(inputs, function (input) {
      input.addEventListener("change", apply);
    });
    apply();
  }

  bindConditionalGroup("data-conditional-type", "type");
  bindConditionalGroup("data-conditional-anonymity", "anonymity");
  bindConditionalGroup("data-conditional-statement", "statement_type");
  bindConditionalGroup("data-reception-mode", "reception_mode");

  // ── Double-submit guard ─────────────────────────────────────────────
  // Forms opt in via data-prevent-double on the form or on any control.
  document.querySelectorAll("form").forEach(function (form) {
    form.addEventListener("submit", function (ev) {
      var guarded = form.hasAttribute("data-prevent-double")
        || form.querySelector("[data-prevent-double]") !== null;
      if (!guarded) { return; }
      if (form.getAttribute("data-submitting") === "1") {
        ev.preventDefault();
        return;
      }
      form.setAttribute("data-submitting", "1");
      Array.prototype.forEach.call(
        form.querySelectorAll('button[type="submit"], input[type="submit"]'),
        function (button) { button.disabled = true; }
      );
    });
  });

  // Standalone controls outside a form (e.g. JS-driven actions).
  document.querySelectorAll("[data-prevent-double]").forEach(function (el) {
    if (el.closest("form")) { return; }
    el.addEventListener("click", function (ev) {
      if (el.getAttribute("data-busy") === "1") {
        ev.preventDefault();
        return;
      }
      el.setAttribute("data-busy", "1");
    });
  });
})();
