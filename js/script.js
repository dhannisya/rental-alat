/* ==========================================================================
   RimbaRent — script.js
   Interaksi frontend:
   - mobile menu toggle
   - galeri thumbnail (detail)
   - estimasi rental real-time preview (rental)
   - tahun footer otomatis
   ========================================================================== */
(function () {
  "use strict";

  var rupiah = new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0
  });

  function formatRupiah(n) {
    return rupiah.format(Number.isFinite(n) ? n : 0);
  }

  /* ------------------------------------------------------------------ */
  /* 1. Mobile menu                                                     */
  /* ------------------------------------------------------------------ */
  function initMobileMenu() {
    var toggle = document.querySelector("[data-nav-toggle]");
    var drawer = document.querySelector("[data-nav-drawer]");
    if (!toggle || !drawer) return;

    function close() {
      toggle.setAttribute("aria-expanded", "false");
      drawer.classList.remove("is-open");
    }
    function open() {
      toggle.setAttribute("aria-expanded", "true");
      drawer.classList.add("is-open");
    }

    toggle.addEventListener("click", function () {
      var expanded = toggle.getAttribute("aria-expanded") === "true";
      expanded ? close() : open();
    });

    drawer.addEventListener("click", function (e) {
      if (e.target.closest("a")) close();
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") close();
    });

    window.addEventListener("resize", function () {
      if (window.innerWidth > 992) close();
    });
  }

  /* ------------------------------------------------------------------ */
  /* 2. Galeri thumbnail (detail)                                       */
  /* ------------------------------------------------------------------ */
  function initDetailGallery() {
    var thumbs = document.querySelectorAll("[data-thumb]");
    var main = document.querySelector("[data-detail-image]");
    if (!thumbs.length || !main) return;

    thumbs.forEach(function (thumb) {
      thumb.addEventListener("click", function () {
        var src = thumb.getAttribute("data-thumb");
        main.setAttribute("src", src);
        thumbs.forEach(function (t) { t.classList.remove("is-active"); });
        thumb.classList.add("is-active");
      });
    });
  }

  /* ------------------------------------------------------------------ */
  /* 3. Estimasi rental (real-time preview)                             */
  /* ------------------------------------------------------------------ */
  function initEstimate() {
    var form = document.querySelector("[data-rental-form]");
    if (!form) return;

    var select = form.querySelector("[data-field='alat']");
    var qty = form.querySelector("[data-field='jumlah']");
    var start = form.querySelector("[data-field='mulai']");
    var end = form.querySelector("[data-field='kembali']");

    var outPerDay = document.querySelector("[data-estimate='perday']");
    var outDays = document.querySelector("[data-estimate='days']");
    var outQty = document.querySelector("[data-estimate='qty']");
    var outTotal = document.querySelector("[data-estimate='total']");
    var outName = document.querySelector("[data-estimate='name']");

    function priceOf(option) {
      if (!option) return 0;
      var direct = option.getAttribute("data-price");
      if (direct) return parseInt(direct, 10) || 0;
      var value = option.value || "";
      var parsed = parseInt(value.replace(/[^\d]/g, ""), 10);
      return Number.isFinite(parsed) ? parsed : 0;
    }

    function daysBetween(a, b) {
      if (!a || !b) return 0;
      var d1 = new Date(a);
      var d2 = new Date(b);
      if (isNaN(d1) || isNaN(d2)) return 0;
      var diff = Math.round((d2 - d1) / 86400000);
      return diff > 0 ? diff : 0;
    }

    function update() {
      var option = select && select.selectedIndex >= 0 ? select.options[select.selectedIndex] : null;
      var perDay = priceOf(option);
      var qtyVal = qty ? Math.max(1, parseInt(qty.value, 10) || 1) : 1;
      var days = daysBetween(start && start.value, end && end.value);
      var total = perDay * qtyVal * days;

      if (outPerDay) outPerDay.textContent = perDay ? formatRupiah(perDay) : "—";
      if (outQty) outQty.textContent = qty ? qtyVal + " unit" : "—";
      if (outDays) outDays.textContent = days ? days + " hari" : "—";
      if (outTotal) outTotal.textContent = total ? formatRupiah(total) : formatRupiah(0);
      if (outName) {
        var label = option && option.value ? option.textContent.trim() : "—";
        outName.textContent = label || "—";
      }
    }

    [select, qty, start, end].forEach(function (el) {
      if (!el) return;
      el.addEventListener("input", update);
      el.addEventListener("change", update);
    });

    // Sinkronkan tanggal minimum
    if (start && end) {
      var today = new Date().toISOString().split("T")[0];
      if (!start.min) start.min = today;
      start.addEventListener("change", function () {
        if (!end.min || end.min < start.value) end.min = start.value;
        if (end.value && end.value < start.value) end.value = start.value;
        update();
      });
    }

    update();
  }

  /* ------------------------------------------------------------------ */
  /* 4. Tahun footer otomatis                                           */
  /* ------------------------------------------------------------------ */
  function initYear() {
    var el = document.querySelector("[data-year]");
    if (el) el.textContent = String(new Date().getFullYear());
  }

  /* ------------------------------------------------------------------ */
  /* 5. Modern Toast Notification & Confirmation Dialog                 */
  /* ------------------------------------------------------------------ */
  function toastIcon(type) {
    if (type === "success") {
      return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';
    }
    if (type === "danger") {
      return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>';
    }
    if (type === "warning") {
      return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';
    }
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>';
  }

  function getToastStack() {
    var stack = document.getElementById("rrToastStack");
    if (!stack) {
      stack = document.createElement("div");
      stack.id = "rrToastStack";
      stack.className = "rr-toast-stack";
      stack.setAttribute("aria-live", "polite");
      if (typeof stack.showPopover === "function") {
        stack.setAttribute("popover", "manual");
      }
      document.body.appendChild(stack);
    }
    if (typeof stack.showPopover === "function") {
      try {
        if (!stack.matches(":popover-open")) stack.showPopover();
      } catch (e) {}
    }
    return stack;
  }

  function pillIcon(type) {
    if (type === "success") {
      return '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2Zm4.3 7.7-4.9 5a1 1 0 0 1-1.4 0l-2.3-2.3a1 1 0 1 1 1.4-1.4l1.6 1.6 4.2-4.3a1 1 0 0 1 1.4 1.4Z"/></svg>';
    }
    if (type === "warning" || type === "danger") {
      return '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0ZM12 9a1 1 0 0 1 1 1v4a1 1 0 0 1-2 0v-4a1 1 0 0 1 1-1Zm0 9a1.25 1.25 0 1 1 1.25-1.25A1.25 1.25 0 0 1 12 18Z"/></svg>';
    }
    return '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2Zm1 15h-2v-6h2Zm0-8h-2V7h2Z"/></svg>';
  }

  window.rrNotify = function (message, type, duration) {
    var tone = type || "info";
    var timeout = typeof duration === "number" ? duration : 3000;
    var stack = getToastStack();

    // Tampilkan satu pop-up tengah terbaru agar rapi dan tidak menumpuk
    stack.innerHTML = "";

    var titleMap = {
      success: "Berhasil",
      warning: "Perhatian",
      danger: "Tidak Dapat Diproses",
      info: "Informasi"
    };

    var toast = document.createElement("div");
    toast.className = "rr-toast rr-toast--" + tone;
    toast.setAttribute("role", "status");

    var main = document.createElement("div");
    main.className = "rr-toast__main";

    var head = document.createElement("div");
    head.className = "rr-toast__head";

    var icon = document.createElement("span");
    icon.className = "rr-toast__icon";
    icon.setAttribute("aria-hidden", "true");
    icon.innerHTML = pillIcon(tone);

    var title = document.createElement("span");
    title.className = "rr-toast__title";
    title.textContent = titleMap[tone] || "Perhatian";

    head.appendChild(icon);
    head.appendChild(title);

    var body = document.createElement("div");
    body.className = "rr-toast__body";
    body.textContent = String(message || "");

    main.appendChild(head);
    main.appendChild(body);

    var actionBtn = document.createElement("button");
    actionBtn.type = "button";
    actionBtn.className = "rr-toast__btn";
    actionBtn.textContent = "Mengerti";

    var closed = false;
    function dismiss() {
      if (closed) return;
      closed = true;
      toast.classList.remove("is-visible");
      setTimeout(function () {
        if (toast.parentNode) toast.parentNode.removeChild(toast);
        if (stack.children.length === 0 && typeof stack.hidePopover === "function") {
          try {
            if (stack.matches(":popover-open")) stack.hidePopover();
          } catch (e) {}
        }
      }, 200);
    }

    stack.onclick = function (e) {
      if (e.target === stack) dismiss();
    };
    actionBtn.addEventListener("click", dismiss);
    toast.appendChild(main);
    toast.appendChild(actionBtn);
    stack.appendChild(toast);

    requestAnimationFrame(function () {
      toast.classList.add("is-visible");
    });

    if (timeout > 0) {
      setTimeout(dismiss, timeout);
    }
  };

  window.rrConfirm = function (message, options) {
    var opts = options || {};
    var tone = opts.tone || "warning";
    var title = opts.title || "Konfirmasi Tindakan";
    var confirmText = opts.confirmText || "Ya, Lanjutkan";
    var cancelText = opts.cancelText || "Batal";

    var dlg = document.getElementById("rrConfirmDialog");
    if (!dlg) {
      dlg = document.createElement("dialog");
      dlg.id = "rrConfirmDialog";
      dlg.className = "rr-confirm-dialog";
      dlg.innerHTML =
        '<div class="modal-icon" data-rr-icon aria-hidden="true"></div>' +
        '<h3 class="modal-title" data-rr-title></h3>' +
        '<p class="modal-desc" data-rr-desc></p>' +
        '<div class="rr-confirm-dialog__actions">' +
          '<button type="button" class="btn btn--ghost" data-rr-cancel></button>' +
          '<button type="button" class="btn" data-rr-ok></button>' +
        '</div>';
      document.body.appendChild(dlg);
    }

    var iconEl = dlg.querySelector("[data-rr-icon]");
    var titleEl = dlg.querySelector("[data-rr-title]");
    var descEl = dlg.querySelector("[data-rr-desc]");
    var cancelBtn = dlg.querySelector("[data-rr-cancel]");
    var okBtn = dlg.querySelector("[data-rr-ok]");

    var iconTone = tone === "danger" ? "danger" : (tone === "primary" ? "info" : "warning");
    iconEl.className = "modal-icon modal-icon--" + iconTone;
    iconEl.innerHTML = toastIcon(iconTone);
    titleEl.textContent = title;
    descEl.textContent = String(message || "");
    cancelBtn.textContent = cancelText;
    okBtn.textContent = confirmText;
    okBtn.className = "btn " + (tone === "danger" ? "btn--danger" : "btn--primary");

    return new Promise(function (resolve) {
      var settled = false;
      function finish(result) {
        if (settled) return;
        settled = true;
        dlg.removeEventListener("cancel", onCancel);
        dlg.removeEventListener("click", onBackdrop);
        cancelBtn.removeEventListener("click", onCancel);
        okBtn.removeEventListener("click", onOk);
        if (dlg.open) dlg.close();
        resolve(result);
      }
      function onCancel(e) {
        if (e) e.preventDefault();
        finish(false);
      }
      function onOk() {
        finish(true);
      }
      function onBackdrop(e) {
        if (e.target === dlg) finish(false);
      }

      dlg.addEventListener("cancel", onCancel);
      dlg.addEventListener("click", onBackdrop);
      cancelBtn.addEventListener("click", onCancel);
      okBtn.addEventListener("click", onOk);
      dlg.showModal();
      okBtn.focus();
    });
  };

  function initDeclarativeConfirm() {
    document.addEventListener("click", function (e) {
      var btn = e.target.closest("button[data-confirm], input[data-confirm]");
      if (!btn) return;
      var form = btn.form || btn.closest("form");
      if (!form) return;
      if (form.dataset.rrConfirmed === "1") {
        delete form.dataset.rrConfirmed;
        return;
      }
      e.preventDefault();
      if (typeof form.reportValidity === "function" && !form.reportValidity()) {
        return;
      }
      window.rrConfirm(btn.getAttribute("data-confirm"), {
        title: btn.getAttribute("data-confirm-title") || "Konfirmasi Tindakan",
        confirmText: btn.getAttribute("data-confirm-ok") || "Ya, Lanjutkan",
        tone: btn.getAttribute("data-confirm-tone") || "warning"
      }).then(function (ok) {
        if (ok) {
          form.dataset.rrConfirmed = "1";
          form.submit();
        }
      });
    });

    document.addEventListener("submit", function (e) {
      var form = e.target;
      if (!form || !form.matches || !form.matches("form[data-confirm]")) return;
      if (form.dataset.rrConfirmed === "1") {
        delete form.dataset.rrConfirmed;
        return;
      }
      e.preventDefault();
      if (typeof form.reportValidity === "function" && !form.reportValidity()) {
        return;
      }
      window.rrConfirm(form.getAttribute("data-confirm"), {
        title: form.getAttribute("data-confirm-title") || "Konfirmasi Tindakan",
        confirmText: form.getAttribute("data-confirm-ok") || "Ya, Lanjutkan",
        tone: form.getAttribute("data-confirm-tone") || "warning"
      }).then(function (ok) {
        if (ok) {
          form.dataset.rrConfirmed = "1";
          form.submit();
        }
      });
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initMobileMenu();
    initDetailGallery();
    initEstimate();
    initYear();
    initDeclarativeConfirm();
  });
})();
