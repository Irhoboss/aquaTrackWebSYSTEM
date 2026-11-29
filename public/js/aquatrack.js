/* AquaTrack helpers */
(function () {
  const root = document.documentElement;
  const authTabs = document.querySelectorAll('[data-auth-tab]');
  const authPanels = document.querySelectorAll('[data-auth-panel]');
  const authPanelContainer = document.querySelector('[data-auth-panel-container]');
  const setAuthMode = (mode, animate) => {
    authTabs.forEach(tab => {
      const active = tab.dataset.authTab === mode;
      tab.setAttribute('aria-selected', String(active));
      if (active) tab.setAttribute('aria-current', 'page');
      else tab.removeAttribute('aria-current');
    });
    authPanels.forEach(panel => {
      const active = panel.dataset.authPanel === mode;
      panel.hidden = !active;
      panel.classList.remove('auth-panel-enter');
      if (active && animate) {
        void panel.offsetWidth;
        panel.classList.add('auth-panel-enter');
      }
    });
    document.querySelectorAll('[data-auth-heading]').forEach(heading => {
      heading.hidden = heading.dataset.authHeading !== mode;
    });
    authPanelContainer?.classList.toggle('login-panel-register', mode === 'register');
    document.title = `${mode === 'register' ? 'Register' : 'Sign in'} · AquaTrack`;
  };
  if (authTabs.length && authPanels.length) {
    authTabs.forEach(tab => tab.addEventListener('click', event => {
      event.preventDefault();
      const mode = tab.dataset.authTab;
      setAuthMode(mode, true);
      if (window.location.pathname !== new URL(tab.href).pathname) {
        window.history.pushState({ authMode: mode }, '', tab.href);
      }
    }));
    window.addEventListener('popstate', () => {
      setAuthMode(window.location.pathname.replace(/\/+$/, '').endsWith('/register') ? 'register' : 'login', true);
    });
    setAuthMode(window.location.pathname.replace(/\/+$/, '').endsWith('/register') ? 'register' : 'login', false);
  }

  const cookieNotice = document.querySelector('[data-cookie-notice]');
  const cookieChoiceKey = 'aq-essential-cookie-notice-v1';
  document.addEventListener('click', event => {
    if (event.target instanceof Element && event.target.closest('[data-print]')) window.print();
  });
  const showCookieNotice = () => {
    if (cookieNotice) cookieNotice.hidden = false;
  };
  const dismissCookieNotice = () => {
    try { localStorage.setItem(cookieChoiceKey, 'seen'); } catch (e) { }
    if (cookieNotice) cookieNotice.hidden = true;
  };
  try {
    if (cookieNotice && localStorage.getItem(cookieChoiceKey) !== 'seen') showCookieNotice();
  } catch (e) {
    showCookieNotice();
  }
  document.querySelectorAll('[data-cookie-dismiss]').forEach(button => button.addEventListener('click', dismissCookieNotice));
  document.querySelectorAll('[data-cookie-reopen]').forEach(button => button.addEventListener('click', () => {
    try { localStorage.removeItem(cookieChoiceKey); } catch (e) { }
    showCookieNotice();
    cookieNotice?.querySelector('[data-cookie-dismiss]')?.focus();
  }));

  function setTheme(theme) {
    root.dataset.theme = theme;
    try { localStorage.setItem('aq-theme', theme); } catch (e) { }
    document.querySelectorAll('[data-theme-toggle]').forEach(button => {
      const dark = theme === 'dark';
      button.setAttribute('aria-pressed', String(dark));
      const icon = button.querySelector('i');
      if (icon) icon.className = `bi ${dark ? 'bi-sun-fill' : 'bi-moon-stars-fill'}`;
      button.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
      button.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
    });
  }
  setTheme(root.dataset.theme || 'light');
  document.addEventListener('click', e => {
    if (e.target.closest('[data-theme-toggle]')) setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark');
  });

  const sidebarButtons = document.querySelectorAll('[data-sidebar-toggle]');
  const syncSidebarButton = () => sidebarButtons.forEach(button => {
    const collapsed = document.body.classList.contains('sidebar-collapsed');
    button.setAttribute('aria-pressed', String(collapsed));
    button.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
    button.title = collapsed ? 'Expand sidebar' : 'Collapse sidebar';
    const icon = button.querySelector('i');
    if (icon) icon.className = `bi ${collapsed ? 'bi-layout-sidebar' : 'bi-layout-sidebar-inset'}`;
  });
  try {
    const sidebarState = localStorage.getItem('aq-sidebar');
    if (sidebarState === 'collapsed' || sidebarState === 'off') document.body.classList.add('sidebar-collapsed');
  } catch (e) { }
  syncSidebarButton();
  sidebarButtons.forEach(button => button.addEventListener('click', () => {
    document.body.classList.toggle('sidebar-collapsed');
    try { localStorage.setItem('aq-sidebar', document.body.classList.contains('sidebar-collapsed') ? 'collapsed' : 'expanded'); } catch (e) { }
    syncSidebarButton();
  }));

  // Add an accessible show/hide control to every password field.
  document.querySelectorAll('input[type="password"]:not([data-no-password-toggle])').forEach(input => {
    if (input.dataset.passwordToggleReady) return;
    input.dataset.passwordToggleReady = '1';
    const field = document.createElement('span');
    field.className = 'password-field';
    input.parentNode.insertBefore(field, input);
    field.appendChild(input);

    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'password-toggle';
    toggle.setAttribute('aria-label', 'Show password');
    toggle.setAttribute('aria-pressed', 'false');
    const setToggleIcon = name => {
      const icon = document.createElement('i');
      icon.className = `bi ${name}`;
      icon.setAttribute('aria-hidden', 'true');
      toggle.replaceChildren(icon);
    };
    setToggleIcon('bi-eye');
    toggle.addEventListener('click', () => {
      const reveal = input.type === 'password';
      input.type = reveal ? 'text' : 'password';
      toggle.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
      toggle.setAttribute('aria-pressed', String(reveal));
      setToggleIcon('bi-eye');
      input.focus({ preventScroll: true });
    });
    field.appendChild(toggle);
  });

  // Six one-character OTP boxes keep verification quick on mobile and paste-friendly.
  document.querySelectorAll('[data-otp-input]').forEach(field => {
    const hidden = field.querySelector('input[type="hidden"]');
    const boxes = [...field.querySelectorAll('.otp-box')];
    if (!hidden || !boxes.length) return;
    const sync = () => { hidden.value = boxes.map(box => box.value).join(''); };
    boxes.forEach((box, index) => {
      box.addEventListener('input', () => {
        box.value = box.value.replace(/\D/g, '').slice(-1);
        sync();
        if (box.value && boxes[index + 1]) boxes[index + 1].focus();
      });
      box.addEventListener('keydown', event => {
        if (event.key === 'Backspace' && !box.value && boxes[index - 1]) boxes[index - 1].focus();
        if (event.key === 'ArrowLeft' && boxes[index - 1]) { event.preventDefault(); boxes[index - 1].focus(); }
        if (event.key === 'ArrowRight' && boxes[index + 1]) { event.preventDefault(); boxes[index + 1].focus(); }
      });
      box.addEventListener('paste', event => {
        const digits = (event.clipboardData?.getData('text') || '').replace(/\D/g, '').slice(0, boxes.length - index);
        if (!digits) return;
        event.preventDefault();
        [...digits].forEach((digit, offset) => { boxes[index + offset].value = digit; });
        sync();
        (boxes[Math.min(index + digits.length, boxes.length - 1)]).focus();
      });
    });
    sync();
  });
  // Confirm destructive / important actions with a focused app modal.
  let confirmForm = null;
  let confirmSubmitter = null;
  document.addEventListener('submit', function (e) {
    const f = e.target;
    if (f.dataset.logoutConfirm && f.dataset.logoutConfirmed !== '1') {
      e.preventDefault();
      confirmForm = f;
      confirmSubmitter = e.submitter;
      const modalEl = document.getElementById('aqLogoutConfirmModal');
      if (modalEl && window.bootstrap?.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      } else if (window.confirm('Sign out of AquaTrack?')) {
        f.dataset.logoutConfirmed = '1';
        f.requestSubmit(e.submitter || undefined);
      } else {
        confirmForm = null;
        confirmSubmitter = null;
      }
      return;
    }
    if (f.dataset.logoutConfirmed === '1') delete f.dataset.logoutConfirmed;
    if (f.dataset.confirm && f.dataset.confirmed !== '1') {
      e.preventDefault();
      confirmForm = f;
      confirmSubmitter = e.submitter;
      const message = document.getElementById('aqConfirmMessage');
      const modalEl = document.getElementById('aqConfirmModal');
      if (message && modalEl && window.bootstrap?.Modal) {
        message.textContent = f.dataset.confirm;
        const proceed = document.getElementById('aqConfirmProceed');
        if (proceed) proceed.textContent = f.dataset.confirmLabel || 'Continue';
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      } else if (window.confirm(f.dataset.confirm)) {
        f.dataset.confirmed = '1';
        f.requestSubmit(e.submitter || undefined);
      } else {
        confirmForm = null;
        confirmSubmitter = null;
      }
      return;
    }
    if (f.dataset.confirmed === '1') delete f.dataset.confirmed;
    // loading indicator on submit buttons (not for downloads)
    const b = f.querySelector('button[type=submit]:not([data-no-loading])');
    if (b && !f.dataset.noLoading) { setTimeout(() => { b.disabled = true; b.classList.add('loading'); }, 0); }
  });

  document.getElementById('aqConfirmProceed')?.addEventListener('click', () => {
    const form = confirmForm;
    const submitter = confirmSubmitter;
    confirmForm = null;
    confirmSubmitter = null;
    if (!form) return;
    form.dataset.confirmed = '1';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('aqConfirmModal')).hide();
    form.requestSubmit(submitter || undefined);
  });
  document.getElementById('aqConfirmModal')?.addEventListener('hidden.bs.modal', () => {
    confirmForm = null;
    confirmSubmitter = null;
    const proceed = document.getElementById('aqConfirmProceed');
    if (proceed) proceed.textContent = 'Continue';
  });
  document.getElementById('aqLogoutProceed')?.addEventListener('click', () => {
    const form = confirmForm;
    const submitter = confirmSubmitter;
    confirmForm = null;
    confirmSubmitter = null;
    if (!form) return;
    form.dataset.logoutConfirmed = '1';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('aqLogoutConfirmModal')).hide();
    form.requestSubmit(submitter || undefined);
  });
  document.getElementById('aqLogoutConfirmModal')?.addEventListener('hidden.bs.modal', () => {
    confirmForm = null;
    confirmSubmitter = null;
  });

  const signedOutModal = document.getElementById('aqSignedOutModal');
  if (signedOutModal && window.bootstrap?.Modal) {
    bootstrap.Modal.getOrCreateInstance(signedOutModal).show();
  }
  const signedInModal = document.getElementById('aqSignedInModal');
  if (signedInModal && window.bootstrap?.Modal) {
    bootstrap.Modal.getOrCreateInstance(signedInModal).show();
  }

  // Copy-to-clipboard buttons: <button data-copy="#selector">
  document.addEventListener('click', function (e) {
    const b = e.target.closest('[data-copy]');
    if (!b) return;
    const el = document.querySelector(b.dataset.copy);
    if (el) navigator.clipboard.writeText(el.textContent.trim()).then(() => { const t = b.textContent; b.textContent = 'Copied'; setTimeout(() => b.textContent = t, 1500); });
  });

  // Poll without overlapping requests.
  window.AQ = {
    poll(url, handler, ms) {
      let busy = false;
      const run = async () => {
        if (busy || document.hidden) return;
        busy = true;
        try {
          const r = await fetch(typeof url === 'function' ? url() : url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
          if (r.status === 401 || r.status === 419) { location.reload(); return; }
          if (r.ok) handler(await r.json());
        } catch (err) { /* network hiccup: try again next tick */ }
        finally { busy = false; }
      };
      run();
      return setInterval(run, ms);
    },
    lineChart(canvas, cfg) {
      return new Chart(canvas, {
        type: 'line',
        data: { labels: [], datasets: [{ label: 'pH', data: [], borderColor: '#14998b', backgroundColor: 'rgba(43,196,180,.15)', fill: true, tension: .35, pointRadius: 0, borderWidth: 2.5 }] },
        options: { responsive: true, maintainAspectRatio: false, animation: { duration: 650, easing: 'easeOutQuart' }, interaction: { mode: 'index', intersect: false },
          scales: { y: { suggestedMin: 5, suggestedMax: 10, grid: { color: 'rgba(20,50,58,.06)' } }, x: { grid: { display: false }, ticks: { maxTicksLimit: 8 } } },
          plugins: { legend: { display: false } } },
      });
    },
    setChart(chart, labels, values, min, max) {
      chart.data.labels = labels; chart.data.datasets[0].data = values;
      if (min !== undefined) {
        chart.data.datasets[1] = { label: 'Min', data: labels.map(() => min), borderColor: 'rgba(217,138,18,.6)', borderDash: [6, 6], pointRadius: 0, borderWidth: 1.5, fill: false };
        chart.data.datasets[2] = { label: 'Max', data: labels.map(() => max), borderColor: 'rgba(214,69,69,.6)', borderDash: [6, 6], pointRadius: 0, borderWidth: 1.5, fill: false };
      }
      chart.update('active');
    },
  };

  const unreadBadge = document.getElementById('unreadBadge');
  if (unreadBadge) {
    unreadBadge.dataset.count = unreadBadge.hidden ? '0' : unreadBadge.textContent.replace(/\D/g, '');
    unreadBadge.closest('.at-bell')?.classList.toggle('has-unread', !unreadBadge.hidden);
    const refreshUnread = async () => {
      try {
        const response = await fetch(unreadBadge.dataset.summaryUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
        if (!response.ok) return;
        const data = await response.json();
        unreadBadge.textContent = data.unread_count > 99 ? '99+' : data.unread_count;
        const previous = Number(unreadBadge.dataset.count || 0);
        unreadBadge.hidden = data.unread_count < 1;
        unreadBadge.dataset.count = String(data.unread_count);
        unreadBadge.closest('.at-bell')?.classList.toggle('has-unread', data.unread_count > 0);
        if (data.unread_count > previous) {
          unreadBadge.closest('.at-bell')?.classList.remove('notification-arrived');
          requestAnimationFrame(() => unreadBadge.closest('.at-bell')?.classList.add('notification-arrived'));
        }
      } catch (e) { /* retry on the next interval */ }
    };
    setInterval(refreshUnread, 30000);
  }
})();
