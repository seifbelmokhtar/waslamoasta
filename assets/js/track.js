/* assets/js/track.js — tracking page helpers (CSP-safe, no inline handlers).
 * 1. [data-qr] present (success panel): render the offline QR from the
 *    bundled MIT qrcode-generator library (TRK-05, BR-12). The QR encodes the
 *    tracking URL with the secret in the URL FRAGMENT, so the secret never
 *    reaches server access logs or the Referrer header (audit fix).
 * 2. #tsec present (tracking form): if the URL carries a fragment
 *    #r=<reference>&s=<secret> (from a scanned QR), prefill the POST form,
 *    submit it once, and strip the fragment from the address bar. */
(function () {
  "use strict";

  function renderQr() {
    var box = document.querySelector("[data-qr]");
    if (!box || typeof window.qrcode !== "function") { return; }
    try {
      var qr = window.qrcode(0, "M");
      qr.addData(box.getAttribute("data-qr"));
      qr.make();
      var img = qr.createImgTag(4, 8);
      img.setAttribute("alt", box.getAttribute("aria-label") || "QR");
      box.appendChild(img);
    } catch (e) {
      box.textContent = box.getAttribute("data-qr");   // graceful fallback
    }
  }

  function consumeFragment() {
    var form = document.getElementById("tform");   // W-13: the FORM, not the secret field
    if (!form || !window.location.hash) { return; }
    var m = window.location.hash.match(/^#r=([^&]+)&s=([^&]+)$/);
    if (!m) { return; }
    var refField = document.getElementById("tref");
    var secretField = document.getElementById("tsec");
    if (!refField || !secretField) { return; }
    refField.value = decodeURIComponent(m[1]);
    secretField.value = decodeURIComponent(m[2]);
    // strip the fragment immediately so it does not linger in history/screens
    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, "", window.location.pathname + window.location.search);
    }
    if (typeof form.requestSubmit === "function") { form.requestSubmit(); }
    else { form.submit(); }
  }

  var qrBox = document.querySelector("[data-qr]");
  if (qrBox) { renderQr(); }
  else { consumeFragment(); }
})();
