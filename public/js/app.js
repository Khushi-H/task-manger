/* Task Manager - modals, toasts, AJAX forms, live search */
(() => {
  "use strict";

  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) =>
    Array.from(root.querySelectorAll(selector));
  const csrf = ($('meta[name="csrf-token"]') || {}).content || "";
  const jsonHeaders = () => ({
    Accept: "application/json",
    "Content-Type": "application/json",
    "X-CSRF-TOKEN": csrf,
    "X-Requested-With": "XMLHttpRequest",
  });

  /* ---------------- Top progress bar ---------------- */
  let progressTimer = null;
  function showProgress() {
    const bar = $("#progress");
    if (!bar) return;
    clearInterval(progressTimer);
    bar.style.opacity = "1";
    bar.style.width = "25%";
    progressTimer = setInterval(() => {
      const w = parseFloat(bar.style.width) || 0;
      if (w < 90) bar.style.width = w + (90 - w) * 0.12 + "%";
    }, 200);
  }
  function hideProgress() {
    const bar = $("#progress");
    if (!bar) return;
    clearInterval(progressTimer);
    bar.style.width = "100%";
    setTimeout(() => {
      bar.style.opacity = "0";
      bar.style.width = "0";
    }, 250);
  }

  /* ---------------- Toasts ---------------- */
  const TOAST_ICONS = {
    success: "check-circle",
    error: "x-circle",
    info: "info",
    warning: "alert",
  };
  const TOAST_TITLES = {
    success: "Success",
    error: "Error",
    info: "Info",
    warning: "Warning",
  };

  // How long each toast stays on screen (milliseconds)
  const TOAST_DURATIONS = {
    success: 7000,
    error: 10000,
    info: 7000,
    warning: 9000,
  };

  function dismissToast(el) {
    if (!el || el.classList.contains("leaving")) return;
    el.classList.add("leaving");
    setTimeout(() => el.remove(), 240);
  }

  function toast(message, type = "success", duration) {
    const box = $("#toasts");
    if (!box || !message) return;
    if (!TOAST_ICONS[type]) type = "info";
    duration = duration || TOAST_DURATIONS[type];

    const el = document.createElement("div");
    el.className = "toast toast-" + type;
    el.setAttribute("role", type === "error" ? "alert" : "status");
    el.style.setProperty("--dur", duration + "ms");
    el.innerHTML =
      '<span class="toast-icon"><svg class="ic"><use href="#i-' +
      TOAST_ICONS[type] +
      '"/></svg></span>' +
      '<div class="toast-body"><strong>' +
      TOAST_TITLES[type] +
      "</strong><span></span></div>" +
      '<button type="button" class="toast-close" aria-label="Dismiss"><svg class="ic"><use href="#i-x"/></svg></button>' +
      '<i class="toast-bar"></i>';
    $(".toast-body span", el).textContent = message;

    $(".toast-close", el).addEventListener("click", () => dismissToast(el));

    // A JavaScript timer closes the toast, so it stays visible even when
    // animations are turned off in Windows / the browser.
    let remaining = duration;
    let startedAt = 0;
    let timer = null;
    const bar = $(".toast-bar", el);
    const resume = () => {
      clearTimeout(timer);
      startedAt = Date.now();
      timer = setTimeout(() => dismissToast(el), remaining);
      bar.style.animationPlayState = "running";
    };
    const pause = () => {
      if (timer === null) return;
      clearTimeout(timer);
      timer = null;
      remaining = Math.max(0, remaining - (Date.now() - startedAt));
      bar.style.animationPlayState = "paused";
    };
    el.addEventListener("mouseenter", pause);
    el.addEventListener("mouseleave", resume);

    box.appendChild(el);
    resume();
    while (box.children.length > 4) dismissToast(box.firstElementChild);
  }
  window.toast = toast;

  /* ---------------- Modals ---------------- */
  function openModal(modal) {
    modal.classList.add("open");
    modal.setAttribute("aria-hidden", "false");
    document.body.classList.add("modal-open");
    const first = $("input:not([type=hidden]), select, textarea", modal);
    if (first) setTimeout(() => first.focus(), 60);
  }

  function closeModal(modal) {
    if (!modal) return;
    modal.classList.remove("open");
    modal.setAttribute("aria-hidden", "true");
    if (!$(".modal.open")) document.body.classList.remove("modal-open");
  }

  function clearErrors(form) {
    $$("[data-error-for]", form).forEach((el) => {
      el.textContent = "";
    });
    $$(".invalid", form).forEach((el) => el.classList.remove("invalid"));
  }

  function showErrors(form, errors) {
    let firstField = null;
    Object.keys(errors).forEach((name) => {
      const msg = $('[data-error-for="' + name + '"]', form);
      if (msg) msg.textContent = errors[name][0];
      const input = form.elements[name];
      if (input) {
        input.classList.add("invalid");
        if (!firstField) firstField = input;
      }
    });
    if (firstField) firstField.focus();
  }

  function setLoading(btn, on) {
    if (!btn) return;
    btn.classList.toggle("loading", on);
    btn.disabled = on;
  }

  /** Opens a create/edit modal. `data` = null for "new", an object for "edit". */
  function openFormModal(modalId, data) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    const form = $("form", modal);
    const editing = !!data;

    form.reset();
    clearErrors(form);

    const values = editing ? data : JSON.parse(modal.dataset.defaults || "{}");
    Array.from(form.elements).forEach((el) => {
      if (el.name && Object.prototype.hasOwnProperty.call(values, el.name)) {
        el.value = values[el.name] === null ? "" : values[el.name];
      }
    });

    form.dataset.url = editing ? data.update_url : modal.dataset.storeUrl;
    form.dataset.method = editing ? "PUT" : "POST";
    $("[data-modal-title]", modal).textContent = editing
      ? modal.dataset.titleEdit
      : modal.dataset.titleNew;
    $(".btn-label", modal).textContent = editing
      ? modal.dataset.labelEdit
      : modal.dataset.labelNew;
    openModal(modal);
  }

  /* ---------------- Confirm modal ---------------- */
  let confirmConfig = null;
  const confirmIcons = { danger: "trash", success: "check", primary: "undo" };

  function openConfirm(cfg) {
    const modal = $("#confirm-modal");
    confirmConfig = cfg;
    const variant = cfg.variant || "primary";
    $("#confirm-title").textContent = cfg.title || "Are you sure?";
    $("#confirm-message").textContent = cfg.message || "";
    const ok = $("#confirm-ok");
    ok.className = "btn " + (variant === "primary" ? "" : variant);
    $(".btn-label", ok).textContent = cfg.confirm || "Confirm";
    const icon = $("#confirm-icon");
    icon.className = "confirm-icon " + variant;
    $("use", icon).setAttribute(
      "href",
      "#i-" + (confirmIcons[variant] || "info"),
    );
    openModal(modal);
    ok.focus();
  }

  async function runConfirmed() {
    if (!confirmConfig) return;
    const cfg = confirmConfig;
    const modal = $("#confirm-modal");
    const ok = $("#confirm-ok");
    setLoading(ok, true);
    try {
      const res = await fetch(cfg.url, {
        method: cfg.method || "POST",
        headers: jsonHeaders(),
        credentials: "same-origin",
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) throw httpError(res, data);
      closeModal(modal);
      toast(data.message || "Done.", "success");
      await refresh();
    } catch (err) {
      closeModal(modal);
      toast(errorMessage(err), "error");
    } finally {
      setLoading(ok, false);
      confirmConfig = null;
    }
  }

  /* ---------------- Fetch helpers ---------------- */
  function httpError(res, data) {
    const err = new Error((data && data.message) || "Request failed");
    err.status = res.status;
    return err;
  }

  function errorMessage(err) {
    if (err && err.status === 419)
      return "Your session has expired. Please reload the page and try again.";
    if (err instanceof TypeError)
      return "Network error. Please check your connection and try again.";
    return "Something went wrong. Please try again.";
  }

  async function submitForm(form) {
    const btn = $('[type="submit"]', form);
    setLoading(btn, true);
    clearErrors(form);

    const body = {};
    new FormData(form).forEach((value, key) => {
      body[key] = value;
    });

    try {
      const res = await fetch(form.dataset.url, {
        method: form.dataset.method || "POST",
        headers: jsonHeaders(),
        credentials: "same-origin",
        body: JSON.stringify(body),
      });
      const data = await res.json().catch(() => ({}));

      if (res.status === 422) {
        showErrors(form, data.errors || {});
        toast("Please fix the highlighted fields and try again.", "error");
        return;
      }
      if (!res.ok) throw httpError(res, data);

      closeModal(form.closest(".modal"));
      toast(data.message || "Saved successfully.", "success");
      await refresh();
    } catch (err) {
      toast(errorMessage(err), "error");
    } finally {
      setLoading(btn, false);
    }
  }

  /* ---------------- Partial page refresh (no full reload) ---------------- */
  let refreshController = null;

  async function refresh(url = location.href, options = {}) {
    if (!$("[data-refresh]")) {
      location.reload();
      return;
    }

    if (refreshController) refreshController.abort();
    refreshController = new AbortController();
    const targets = $$("[data-refresh]");
    targets.forEach((el) => el.classList.add("is-loading"));
    showProgress();

    try {
      const res = await fetch(url, {
        headers: { "X-Requested-With": "XMLHttpRequest", Accept: "text/html" },
        credentials: "same-origin",
        signal: refreshController.signal,
      });
      if (!res.ok) throw new Error("Failed to load");
      const html = await res.text();
      const doc = new DOMParser().parseFromString(html, "text/html");
      targets.forEach((el) => {
        const fresh = doc.getElementById(el.id);
        if (fresh) el.innerHTML = fresh.innerHTML;
      });
      if (options.push) history.pushState({}, "", url);
      enhance();
    } catch (err) {
      if (err.name === "AbortError") return;
      toast(
        "Could not refresh the page content. Please reload the page.",
        "error",
      );
    } finally {
      targets.forEach((el) => el.classList.remove("is-loading"));
      hideProgress();
    }
  }

  /* ---------------- Filters / live search ---------------- */
  function applyFilters() {
    const form = $("#filters");
    if (!form) return;
    const params = new URLSearchParams();
    new FormData(form).forEach((value, key) => {
      const v = String(value).trim();
      if (v !== "") params.set(key, v);
    });
    const query = params.toString();
    refresh(form.action + (query ? "?" + query : ""), { push: true });
  }

  function syncFiltersFromUrl() {
    const form = $("#filters");
    if (!form) return;
    const params = new URL(location.href).searchParams;
    Array.from(form.elements).forEach((el) => {
      if (el.name) el.value = params.get(el.name) || "";
    });
  }

  /* ---------------- Small UI helpers ---------------- */
  function enhance() {
    const hour = new Date().getHours();
    const greeting =
      hour < 12
        ? "Good morning"
        : hour < 17
          ? "Good afternoon"
          : "Good evening";
    $$("[data-greeting]").forEach((el) => {
      el.textContent = greeting;
    });
    $$("[data-today]").forEach((el) => {
      el.textContent = new Date().toLocaleDateString(undefined, {
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric",
      });
    });
    $$("[data-local-time]").forEach((el) => {
      const d = new Date(el.dataset.localTime);
      if (!isNaN(d))
        el.textContent = d.toLocaleTimeString([], {
          hour: "2-digit",
          minute: "2-digit",
          second: "2-digit",
        });
    });
  }

  /* ---------------- Event wiring ---------------- */
  let searchTimer = null;

  document.addEventListener("click", (e) => {
    // Close modal (backdrop, X, Cancel)
    const closer = e.target.closest("[data-close]");
    if (closer) {
      closeModal(closer.closest(".modal"));
      return;
    }

    // Mobile menu
    if (e.target.closest("#nav-toggle")) {
      $("#topbar").classList.toggle("nav-open");
      return;
    }

    // Pagination without full reload
    const pageLink = e.target.closest("[data-refresh] .pager a");
    if (pageLink) {
      e.preventDefault();
      refresh(pageLink.href, { push: true }).then(() => {
        const results = $("[data-refresh]");
        if (results)
          results.scrollIntoView({ behavior: "smooth", block: "start" });
      });
      return;
    }

    const trigger = e.target.closest("[data-action]");
    if (trigger) {
      const action = trigger.dataset.action;
      if (action === "new") {
        openFormModal(trigger.dataset.target, null);
      } else if (action === "edit") {
        let item = null;
        try {
          item = JSON.parse(trigger.dataset.item);
        } catch (err) {
          item = null;
        }
        if (item) openFormModal(trigger.dataset.target, item);
      } else if (action === "confirm") {
        openConfirm({
          url: trigger.dataset.url,
          method: trigger.dataset.method,
          title: trigger.dataset.title,
          message: trigger.dataset.message,
          confirm: trigger.dataset.confirm,
          variant: trigger.dataset.variant,
        });
      } else if (action === "reset-filters") {
        const form = $("#filters");
        if (form) {
          Array.from(form.elements).forEach((el) => {
            if (el.name) el.value = "";
          });
          applyFilters();
        }
      }
      return;
    }

    // Show the progress bar for normal page navigation
    const link = e.target.closest("a[href]");
    if (
      link &&
      !e.defaultPrevented &&
      !link.target &&
      link.origin === location.origin &&
      !e.ctrlKey &&
      !e.metaKey &&
      !e.shiftKey &&
      link.getAttribute("href").charAt(0) !== "#"
    ) {
      showProgress();
    }
  });

  document.addEventListener("submit", (e) => {
    if (e.target.matches("form[data-ajax]")) {
      e.preventDefault();
      submitForm(e.target);
    } else if (e.target.id === "filters") {
      e.preventDefault();
      clearTimeout(searchTimer);
      applyFilters();
    }
  });

  document.addEventListener("input", (e) => {
    if (e.target.matches("[data-live-search]")) {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(applyFilters, 350);
    }
    if (e.target.classList.contains("invalid")) {
      e.target.classList.remove("invalid");
      const msg =
        e.target.form &&
        $('[data-error-for="' + e.target.name + '"]', e.target.form);
      if (msg) msg.textContent = "";
    }
  });

  document.addEventListener("change", (e) => {
    if (e.target.closest("#filters") && e.target.tagName === "SELECT")
      applyFilters();
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      const open = $$(".modal.open");
      if (open.length) closeModal(open[open.length - 1]);
    }
  });

  window.addEventListener("popstate", () => {
    if ($("[data-refresh]")) {
      syncFiltersFromUrl();
      refresh(location.href);
    }
  });
  window.addEventListener("pageshow", hideProgress);

  document.addEventListener("DOMContentLoaded", () => {
    const ok = $("#confirm-ok");
    if (ok) ok.addEventListener("click", runConfirmed);

    enhance();

    // Messages stored in the session by normal (non-AJAX) requests
    const flash = $("#flash");
    if (flash) {
      try {
        const messages = JSON.parse(flash.dataset.flash || "{}");
        Object.keys(messages).forEach((type) => toast(messages[type], type));
      } catch (err) {
        /* ignore */
      }
    }
  });
})();
