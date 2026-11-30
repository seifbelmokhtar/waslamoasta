// WASLA shared form validation (P1/P2 follow-up): one client-side path for
// every POST form. Server-side validation remains authoritative.
(function () {
  'use strict';

  function readJson(id) {
    var el = document.getElementById(id);
    if (!el) { return null; }
    try { return JSON.parse(el.textContent || ''); } catch (e) { return null; }
  }
  var MESSAGES = readJson('wasla-form-messages') || {};

  function message(key) {
    return (MESSAGES && MESSAGES[key]) ? MESSAGES[key] : key;
  }

  function labelFor(field) {
    var label = null;
    if (field.id) {
      label = document.querySelector('label[for="' + CSS.escape(field.id) + '"]');
    }
    if (!label) { label = field.closest('label'); }
    return label ? label.textContent.replace(/\s+/g, ' ').trim() : field.name;
  }

  function isVisible(field) {
    if (field.disabled || field.type === 'hidden' || field.type === 'button' ||
        field.type === 'submit' || field.type === 'reset' || field.type === 'image') {
      return false;
    }
    if (field.hasAttribute('hidden')) { return false; }
    var node = field;
    while (node && node !== document.body) {
      if (node.hasAttribute && node.hasAttribute('hidden')) { return false; }
      node = node.parentNode;
    }
    return true;
  }

  function isRequired(field, submitter) {
    if (field.hasAttribute('required')) { return true; }
    if (field.getAttribute('data-required-on-show') === '1') { return true; }
    var requiredFor = field.getAttribute('data-required-for');
    if (requiredFor) {
      var button = submitter || document.activeElement;
      return !!(button && button.value === requiredFor);
    }
    return false;
  }

  function errorSpanId(field) {
    return 'err-' + field.name;
  }

  function clearFieldError(field) {
    field.removeAttribute('aria-invalid');
    field.removeAttribute('aria-describedby');
    var span = document.getElementById(errorSpanId(field));
    if (span) { span.remove(); }
  }

  function showFieldError(field, key) {
    clearFieldError(field);
    field.setAttribute('aria-invalid', 'true');
    var span = document.createElement('span');
    span.className = 'field-error';
    span.id = errorSpanId(field);
    span.setAttribute('role', 'alert');
    span.textContent = message(key);
    field.insertAdjacentElement('afterend', span);
    field.setAttribute('aria-describedby', span.id);
  }

  function validateField(field, form, submitter) {
    if (!isVisible(field)) { return true; }
    var name = field.name;
    if (!name) { return true; }
    var value = (field.type === 'checkbox' || field.type === 'radio') ? '' : String(field.value || '').trim();

    if (field.type === 'radio') {
      if (field.getAttribute('data-radio-group-validated') === '1') { return true; }
      var group = form.querySelectorAll('input[type="radio"][name="' + CSS.escape(name) + '"]');
      if (group.length > 1) {
        Array.prototype.forEach.call(group, function (r) { r.setAttribute('data-radio-group-validated', '1'); });
        if (isRequired(field, submitter)) {
          var checked = Array.prototype.some.call(group, function (r) { return r.checked; });
          if (!checked) {
            showFieldError(field, 'val.required');
            return false;
          }
        }
        return true;
      }
    }

    if (isRequired(field, submitter) && value === '' && field.type !== 'checkbox') {
      showFieldError(field, 'val.required');
      return false;
    }
    if (field.type === 'checkbox' && isRequired(field, submitter) && !field.checked) {
      showFieldError(field, 'val.required');
      return false;
    }
    if (value !== '' && field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
      showFieldError(field, 'val.email');
      return false;
    }
    if (value !== '' && field.hasAttribute('minlength')) {
      var min = parseInt(field.getAttribute('minlength'), 10);
      if (!isNaN(min) && value.length < min) {
        showFieldError(field, 'val.min');
        return false;
      }
    }
    if (value !== '' && field.hasAttribute('maxlength')) {
      var max = parseInt(field.getAttribute('maxlength'), 10);
      if (!isNaN(max) && value.length > max) {
        showFieldError(field, 'val.max');
        return false;
      }
    }
    if (value !== '' && field.hasAttribute('pattern')) {
      try {
        if (!new RegExp('^(?:' + field.getAttribute('pattern') + ')$').test(value)) {
          showFieldError(field, 'val.pattern');
          return false;
        }
      } catch (e) { /* invalid pattern is a markup error, not a user error */ }
    }
    if (value !== '' && field.hasAttribute('data-rule-ref')) {
      if (!/^WS-\d{4}-\d{6}$/.test(value)) {
        showFieldError(field, 'val.ref_format');
        return false;
      }
    }
    return true;
  }

  function validateScope(scope, submitter) {
    var fields = Array.prototype.slice.call(scope.querySelectorAll('input, select, textarea'));
    var firstInvalid = null;
    var valid = true;
    Array.prototype.forEach.call(fields, function (field) {
      if (field.getAttribute('data-radio-group-validated') === '1') { return; }
      if (!validateField(field, scope, submitter)) {
        valid = false;
        if (!firstInvalid) { firstInvalid = field; }
      }
    });
    if (!valid && firstInvalid) {
      firstInvalid.focus();
      if (typeof firstInvalid.scrollIntoView === 'function') {
        firstInvalid.scrollIntoView({ block: 'center', behavior: 'smooth' });
      }
    }
    return valid;
  }

  function validateForm(form, submitter) {
    Array.prototype.forEach.call(form.querySelectorAll('input[type="radio"]'), function (r) {
      r.removeAttribute('data-radio-group-validated');
    });
    return validateScope(form, submitter);
  }

  function clearForm(form) {
    Array.prototype.forEach.call(form.querySelectorAll('input, select, textarea'), function (field) {
      clearFieldError(field);
    });
  }

  function restoreServerState() {
    var errors = readJson('wasla-form-errors');
    var old = readJson('wasla-form-old');
    if (old && typeof old === 'object') {
      Object.keys(old).forEach(function (key) {
        var field = document.querySelector('[name="' + CSS.escape(key) + '"]');
        if (field && (field.value === '' || field.value == null) && field.type !== 'password' &&
            field.type !== 'hidden' && field.type !== 'file') {
          field.value = old[key];
        }
      });
    }
    if (Array.isArray(errors) && errors.length) {
      errors.forEach(function (err) {
        var field = document.querySelector('[name="' + CSS.escape(err.field) + '"]');
        if (field) { showFieldError(field, err.key); }
      });
      var first = document.querySelector('[name="' + CSS.escape(errors[0].field) + '"]');
      if (first) {
        first.focus();
        if (typeof first.scrollIntoView === 'function') { first.scrollIntoView({ block: 'center' }); }
        var form = first.closest('form');
        if (form && window.WASLA_WIZARD) {
          var stepField = form.querySelector('input[name="form_step"]');
          var step = stepField ? parseInt(stepField.value, 10) : 0;
          if (!isNaN(step) && step > 0 && window.WASLA_WIZARD.show) {
            window.WASLA_WIZARD.show(step);
          }
        }
      }
    }
  }

  document.querySelectorAll('form').forEach(function (form) {
    if (!form.hasAttribute('data-validate')) { return; }
    form.setAttribute('novalidate', 'novalidate');
    form.addEventListener('input', function (ev) {
      if (ev.target && ev.target.nodeType === 1) { clearFieldError(ev.target); }
    }, true);
    form.addEventListener('change', function (ev) {
      if (ev.target && ev.target.nodeType === 1) { clearFieldError(ev.target); }
    }, true);
    form.addEventListener('submit', function (ev) {
      var submitter = ev.submitter || document.activeElement;
      if (validateForm(form, submitter)) { return; }
      ev.preventDefault();
      form.removeAttribute('data-submitting');
      Array.prototype.forEach.call(
        form.querySelectorAll('button[type="submit"], input[type="submit"]'),
        function (button) { button.disabled = false; }
      );
    }, true);
  });

  restoreServerState();

  window.WASLA = window.WASLA || {};
  window.WASLA.validateStep = function (scope) {
    return validateScope(scope instanceof Element ? scope : document, null);
  };
  window.WASLA.validateForm = validateForm;
  window.WASLA.showFieldError = showFieldError;
  window.WASLA.clearFieldError = clearFieldError;
  window.WASLA.clearForm = clearForm;
  window.WASLA.restoreStep = function (step) {
    if (window.WASLA_WIZARD && typeof window.WASLA_WIZARD.show === 'function') {
      window.WASLA_WIZARD.show(step);
    } else {
      document.dispatchEvent(new CustomEvent('wasla:restore-step', { detail: { step: step } }));
    }
  };
})();
