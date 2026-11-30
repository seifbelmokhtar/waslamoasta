/* =====================================================================
   WASLA — wizard.js (progressive step forms + MediaRecorder voice capture)
   No external calls, no framework. All user-facing strings come from the
   view (dictionary translations) via data-* attributes.
   ===================================================================== */
(function () {
  "use strict";

  function toArray(list) { return Array.prototype.slice.call(list); }

  function hasHiddenAncestor(el, stop) {
    var node = el.parentElement;
    while (node && node !== stop) {
      if (node.hidden) { return true; }
      node = node.parentElement;
    }
    return stop && stop.hidden ? true : false;
  }

  function formatTemplate(template, values) {
    var out = String(template || "");
    Object.keys(values).forEach(function (key) {
      out = out.split("{" + key + "}").join(String(values[key]));
    });
    return out;
  }

  function setFileInput(input, file) {
    try {
      var dt = new DataTransfer();
      if (file) { dt.items.add(file); }
      input.files = dt.files;
      input.dispatchEvent(new Event("change", { bubbles: true }));
      return true;
    } catch (e) {
      return false;
    }
  }

  /* ── Step wizard ─────────────────────────────────────────────────── */
  function initWizard(form) {
    var steps = toArray(form.querySelectorAll("[data-step]"));
    if (steps.length === 0) { return; }

    var progress = toArray(form.querySelectorAll("[data-progress-step]"));
    var errorEl = form.querySelector("[data-wizard-error]");
    var counterEl = form.querySelector("[data-wizard-counter]");
    var titleEl = form.querySelector("[data-wizard-title]");
    var labelEl = form.querySelector("[data-wizard-step-label]");
    var prevBtn = form.querySelector("[data-wizard-prev]");
    var nextBtn = form.querySelector("[data-wizard-next]");
    var submitBtn = form.querySelector("[data-wizard-submit]");
    var confirmBox = form.querySelector("[data-wizard-confirm-box]");
    var current = 0;
    var msgFix = form.getAttribute("data-msg-fix") || "";
    var msgStep = form.getAttribute("data-msg-step") || "{n} / {t}";
    var msgFiles = form.getAttribute("data-msg-files") || "{n}";

    function syncFields(step, active) {
      toArray(step.querySelectorAll("input, select, textarea, button")).forEach(function (field) {
        if (field.type === "hidden") { return; }
        field.disabled = !active || hasHiddenAncestor(field, step);
      });
    }

    function hideError() {
      if (errorEl) { errorEl.hidden = true; errorEl.textContent = ""; }
    }

    function showError(message, focusEl) {
      if (!errorEl) { return; }
      errorEl.textContent = message;
      errorEl.hidden = false;
      if (focusEl && typeof focusEl.focus === "function") { focusEl.focus(); }
    }

    function writeSummary() {
      var collect = toArray(form.querySelectorAll("[data-summary]"));
      collect.forEach(function (source) {
        var key = source.getAttribute("data-summary");
        var target = form.querySelector('[data-summary-for="' + key + '"]');
        if (!target) { return; }
        var value = "";
        if (source.disabled) {
          value = "";
        } else if (source.tagName === "FIELDSET") {
          var checked = source.querySelector("input:checked");
          value = checked ? (checked.getAttribute("data-summary-label") || checked.value) : "";
        } else if (source.tagName === "SELECT") {
          value = source.selectedIndex >= 0 ? source.options[source.selectedIndex].text : "";
        } else if (source.type === "checkbox") {
          value = source.checked ? (source.getAttribute("data-summary-label") || "") : "";
        } else if (source.type === "file") {
          value = source.files && source.files.length
            ? formatTemplate(msgFiles, { n: source.files.length }) : "";
        } else {
          value = source.value || "";
        }
        value = String(value).trim();
        target.textContent = value !== "" ? value : (target.getAttribute("data-empty") || "—");
      });

      // Voice summary is maintained by the recorder module.
      var voiceTarget = form.querySelector('[data-summary-for="voice"]');
      if (voiceTarget && voiceTarget.textContent === "—") {
        var voiceRecorder = form.querySelector("[data-voice-recorder]");
        var consent = form.querySelector('input[name="voice_consent"]');
        if (voiceRecorder && consent && consent.value === "1") {
          voiceTarget.textContent = voiceRecorder.getAttribute("data-msg-ready") || "";
        }
      }
    }

    function show(index) {
      current = Math.max(0, Math.min(steps.length - 1, index));
      steps.forEach(function (step, i) {
        var active = i === current;
        step.hidden = !active;
        step.setAttribute("aria-hidden", active ? "false" : "true");
        syncFields(step, active);
      });
      progress.forEach(function (item, i) {
        var active = i === current;
        item.classList.toggle("is-active", active);
        item.classList.toggle("is-done", i < current);
        if (active) { item.setAttribute("aria-current", "step"); }
        else { item.removeAttribute("aria-current"); }
      });
      var label = steps[current].getAttribute("data-label") || "";
      if (counterEl) { counterEl.textContent = (current + 1) + " / " + steps.length; }
      if (titleEl) { titleEl.textContent = label; }
      if (labelEl) {
        labelEl.textContent = formatTemplate(msgStep, { n: current + 1, t: steps.length });
      }
      if (prevBtn) { prevBtn.hidden = current === 0; }
      if (nextBtn) { nextBtn.hidden = current === steps.length - 1; }
      if (submitBtn) { submitBtn.hidden = current !== steps.length - 1; }
      if (current === steps.length - 1) { writeSummary(); }
      var stepField = form.querySelector('input[name="form_step"]');
      if (stepField) { stepField.value = current; }
      hideError();
    }

    function invalidFields(step) {
      var bad = [];
      toArray(step.querySelectorAll("input, select, textarea")).forEach(function (field) {
        if (field.disabled || field.type === "hidden" || field.type === "button") { return; }
        if (field.required && !field.checkValidity()) { bad.push(field); }
      });
      // A required radio group only reports validity on its checked member.
      toArray(step.querySelectorAll("fieldset")).forEach(function (set) {
        var radios = toArray(set.querySelectorAll('input[type="radio"]'));
        if (radios.length === 0) { return; }
        if (!radios.some(function (r) { return r.checked; })) { bad.push(radios[0]); }
      });
      return bad;
    }

    function validate(step) {
      hideError();
      var voiceInput = form.querySelector('input[name="voice"]');
      if (voiceInput && step.contains(voiceInput) && voiceInput.files && voiceInput.files.length > 0) {
        var consent = form.querySelector('input[name="voice_consent"]');
        var voiceCheck = form.querySelector("[data-voice-consent-check]");
        if ((!consent || consent.value !== "1") && voiceCheck && !voiceCheck.checked) {
          showError(form.getAttribute("data-msg-voice-consent") || "", voiceCheck);
          if (window.WASLA && typeof window.WASLA.showFieldError === "function") {
            window.WASLA.showFieldError(voiceCheck, form.getAttribute("data-msg-voice-consent") || "val.required");
          }
          return false;
        }
      }
      if (window.WASLA && typeof window.WASLA.validateStep === "function") {
        return window.WASLA.validateStep(step);
      }
      var bad = invalidFields(step);
      if (bad.length > 0) { showError(msgFix, bad[0]); return false; }
      return true;
    }

    if (prevBtn) {
      prevBtn.addEventListener("click", function () { show(current - 1); });
    }
    if (nextBtn) {
      nextBtn.addEventListener("click", function () {
        if (validate(steps[current])) { show(current + 1); }
      });
    }

    form.addEventListener("submit", function (ev) {
      if (confirmBox && !confirmBox.checked) {
        ev.preventDefault();
        // app.js may have armed its double-submit guard already: reset it so
        // the citizen can correct the confirmation and submit again.
        form.removeAttribute("data-submitting");
        toArray(form.querySelectorAll('button[type="submit"], input[type="submit"]')).forEach(function (b) {
          b.disabled = false;
        });
        show(steps.length - 1);
        showError(form.getAttribute("data-msg-confirm") || "", confirmBox);
        return;
      }
      if (!validate(steps[current])) { ev.preventDefault(); }
    });

    window.WASLA_WIZARD = { show: show };
    show(0);
    var initialStep = parseInt(form.getAttribute("data-form-step") || "0", 10);
    if (!isNaN(initialStep) && initialStep > 0 && initialStep < steps.length) {
      show(initialStep);
    }
  }

  /* ── Voice recorder ──────────────────────────────────────────────── */
  function initVoiceRecorder(container) {
    var startBtn = container.querySelector("[data-voice-start]");
    var pauseBtn = container.querySelector("[data-voice-pause]");
    var resumeBtn = container.querySelector("[data-voice-resume]");
    var stopBtn = container.querySelector("[data-voice-stop]");
    var deleteBtn = container.querySelector("[data-voice-redelete]");
    var timerEl = container.querySelector("[data-voice-timer]");
    var statusEl = container.querySelector("[data-voice-status]");
    var player = container.querySelector("[data-voice-player]");
    var audioEl = container.querySelector("[data-voice-audio]");
    var fallback = container.querySelector("[data-voice-fallback]");
    var consentCheck = container.querySelector("[data-voice-consent-check]");
    var form = container.closest("form");
    var voiceInput = form ? form.querySelector('input[name="voice"]') : null;
    var consentHidden = form ? form.querySelector('input[name="voice_consent"]') : null;
    var durationHidden = form ? form.querySelector('input[name="voice_duration"]') : null;

    if (!voiceInput || !consentHidden || !durationHidden) { return; }

    var recorder = null;
    var stream = null;
    var chunks = [];
    var ticker = null;
    var accumulated = 0;
    var tickStart = 0;
    var elapsed = 0;
    var previewUrl = null;

    function pad(n) { return n < 10 ? "0" + n : String(n); }
    function fmt(seconds) {
      var s = Math.max(0, Math.floor(seconds));
      return pad(Math.floor(s / 60)) + ":" + pad(s % 60);
    }
    function status(text) { if (statusEl) { statusEl.textContent = text; } }
    function tick() {
      elapsed = accumulated + (Date.now() - tickStart) / 1000;
      if (timerEl) { timerEl.textContent = fmt(elapsed); }
      if (elapsed >= 600 && recorder && recorder.state === "recording") { stop(); }
    }
    function startTicker() {
      tickStart = Date.now();
      if (ticker) { window.clearInterval(ticker); }
      ticker = window.setInterval(tick, 250);
    }
    function stopTicker() {
      if (ticker) { window.clearInterval(ticker); ticker = null; }
    }

    function setButtons(state) {
      if (startBtn) { startBtn.hidden = state === "recording" || state === "paused"; }
      if (pauseBtn) { pauseBtn.hidden = state !== "recording"; }
      if (resumeBtn) { resumeBtn.hidden = state !== "paused"; }
      if (stopBtn) { stopBtn.hidden = state !== "recording" && state !== "paused"; }
      if (deleteBtn) { deleteBtn.hidden = state !== "ready"; }
      container.classList.toggle("is-recording", state === "recording");
      container.classList.toggle("is-paused", state === "paused");
    }

    function syncConsent() {
      var hasFile = !!(voiceInput.files && voiceInput.files.length > 0);
      consentHidden.value = hasFile && consentCheck && consentCheck.checked ? "1" : "";
    }

    function setPreview(url, name) {
      if (previewUrl) { URL.revokeObjectURL(previewUrl); }
      previewUrl = url;
      if (audioEl) { audioEl.src = url || ""; }
      if (player) { player.hidden = !url; }
      if (name && statusEl) { statusEl.textContent = name; }
    }

    function clear() {
      if (recorder && recorder.state !== "inactive") {
        try { recorder.stop(); } catch (e) { /* ignore */ }
      }
      recorder = null;
      if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; }
      stopTicker();
      chunks = [];
      accumulated = 0;
      elapsed = 0;
      if (timerEl) { timerEl.textContent = "00:00"; }
      setFileInput(voiceInput, null);
      consentHidden.value = "";
      durationHidden.value = "";
      durationHidden.disabled = true;
      if (consentCheck) { consentCheck.checked = false; }
      setPreview(null);
      setButtons("idle");
      status(container.getAttribute("data-msg-idle") || "");
    }

    function readDuration(file) {
      var url = URL.createObjectURL(file);
      var probe = new Audio();
      probe.preload = "metadata";
      probe.onloadedmetadata = function () {
        var seconds = Math.round(probe.duration);
        if (isFinite(seconds) && seconds >= 1 && seconds <= 600) {
          durationHidden.value = String(seconds);
          durationHidden.disabled = false;
        } else {
          durationHidden.value = "";
          durationHidden.disabled = true;
        }
        probe.src = "";
      };
      probe.onerror = function () {
        durationHidden.value = "";
        durationHidden.disabled = true;
        probe.src = "";
      };
      probe.src = url;
    }

    function finalize() {
      stopTicker();
      if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; }
      var type = (recorder && recorder.mimeType) || "audio/webm";
      var blob = new Blob(chunks, { type: type });
      chunks = [];
      recorder = null;
      if (blob.size === 0) {
        status(container.getAttribute("data-msg-error") || "");
        setButtons("idle");
        return;
      }
      var ext = type.indexOf("ogg") !== -1 ? ".ogg" : (type.indexOf("mp4") !== -1 ? ".m4a" : ".webm");
      var stamp = new Date().toISOString().replace(/[:T]/g, "-").slice(0, 19);
      var file = new File([blob], "voice-" + stamp + ext, { type: type });
      setFileInput(voiceInput, file);
      var seconds = Math.max(1, Math.round(accumulated));
      durationHidden.value = String(Math.min(600, seconds));
      durationHidden.disabled = false;
      syncConsent();
      setPreview(URL.createObjectURL(blob), container.getAttribute("data-msg-ready") || "");
      setButtons("ready");
    }

    function stop() {
      if (recorder && recorder.state !== "inactive") {
        accumulated += (Date.now() - tickStart) / 1000;
        stopTicker();
        recorder.stop();
      }
    }

    if (startBtn) {
      startBtn.addEventListener("click", function () {
        if (recorder && recorder.state !== "inactive") { return; }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof window.MediaRecorder === "undefined") {
          status(container.getAttribute("data-msg-error") || "");
          if (fallback) { fallback.focus(); }
          return;
        }
        // A new recording replaces the previous one.
        setFileInput(voiceInput, null);
        durationHidden.value = "";
        durationHidden.disabled = true;
        setPreview(null);
        setButtons("idle");

        navigator.mediaDevices.getUserMedia({ audio: true }).then(function (media) {
          stream = media;
          chunks = [];
          var options = {};
          if (window.MediaRecorder.isTypeSupported) {
            var candidates = ["audio/webm;codecs=opus", "audio/webm", "audio/ogg;codecs=opus", "audio/mp4"];
            for (var i = 0; i < candidates.length; i += 1) {
              if (MediaRecorder.isTypeSupported(candidates[i])) { options.mimeType = candidates[i]; break; }
            }
          }
          recorder = new MediaRecorder(stream, options);
          recorder.ondataavailable = function (ev) { if (ev.data && ev.data.size > 0) { chunks.push(ev.data); } };
          recorder.onstop = finalize;
          recorder.onerror = function () {
            status(container.getAttribute("data-msg-error") || "");
            setButtons("idle");
          };
          accumulated = 0;
          elapsed = 0;
          if (timerEl) { timerEl.textContent = "00:00"; }
          recorder.start();
          startTicker();
          status(container.getAttribute("data-msg-recording") || "");
          setButtons("recording");
        }).catch(function () {
          status(container.getAttribute("data-msg-error") || "");
          if (fallback) { fallback.focus(); }
        });
      });
    }

    if (pauseBtn) {
      pauseBtn.addEventListener("click", function () {
        if (recorder && recorder.state === "recording") {
          accumulated += (Date.now() - tickStart) / 1000;
          stopTicker();
          recorder.pause();
          status(container.getAttribute("data-msg-paused") || "");
          setButtons("paused");
        }
      });
    }
    if (resumeBtn) {
      resumeBtn.addEventListener("click", function () {
        if (recorder && recorder.state === "paused") {
          recorder.resume();
          startTicker();
          status(container.getAttribute("data-msg-recording") || "");
          setButtons("recording");
        }
      });
    }
    if (stopBtn) { stopBtn.addEventListener("click", stop); }
    if (deleteBtn) {
      deleteBtn.addEventListener("click", function () { clear(); });
    }
    if (consentCheck) { consentCheck.addEventListener("change", syncConsent); }

    if (fallback) {
      fallback.addEventListener("change", function () {
        var file = fallback.files && fallback.files[0];
        if (!file) { return; }
        setFileInput(voiceInput, file);
        readDuration(file);
        syncConsent();
        setPreview(URL.createObjectURL(file), container.getAttribute("data-msg-ready") || "");
        setButtons("ready");
      });
    }
  }

  document.addEventListener("DOMContentLoaded", function () {
    toArray(document.querySelectorAll("form[data-wizard]")).forEach(initWizard);
    toArray(document.querySelectorAll("[data-voice-recorder]")).forEach(initVoiceRecorder);
  });
})();
