/* Mga helper para sa interactions at live updates ng AquaTrack pages. */
(function() {
    const root = document.documentElement;
    const authTabs = document.querySelectorAll('[data-auth-tab]');
    const authPanels = document.querySelectorAll('[data-auth-panel]');
    const authPanelContainer = document.querySelector('[data-auth-panel-container]');
    document.addEventListener('change', event => {
        const dutySwitch = event.target.closest('[data-duty-switch]');
        if (!dutySwitch) return;
        const form = dutySwitch.closest('form');
        if (!form) return;
        form.elements.duty_status.value = dutySwitch.checked ? 'on_duty' : 'off_duty';
        const label = form.querySelector('[data-duty-label]');
        if (label) {
            label.textContent = dutySwitch.checked ? 'On Duty' : 'Off Duty';
            label.classList.toggle('is-off-duty', !dutySwitch.checked);
        }
        form.requestSubmit();
    });
    const tiltCards = document.querySelectorAll('[data-tilt-card]');
    if (tiltCards.length && matchMedia('(pointer:fine)').matches && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        tiltCards.forEach(card => {
            const tiltStrength = Number(card.dataset.tiltStrength) || 5;
            card.addEventListener('pointermove', event => {
                const bounds = card.getBoundingClientRect();
                const x = (event.clientX - bounds.left) / bounds.width;
                const y = (event.clientY - bounds.top) / bounds.height;
                const rotateX = (0.5 - y) * tiltStrength + 3;
                const rotateY = (x - 0.5) * tiltStrength - 3;
                card.style.transform = `perspective(650px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-12px) scale(1.04)`;
                card.style.boxShadow = '0 32px 76px rgba(15, 118, 110, .42)';
                card.classList.add('is-tilting');
            }, { passive: true });
            const resetTilt = () => {
                card.style.removeProperty('transform');
                card.style.removeProperty('box-shadow');
                card.classList.remove('is-tilting');
            };
            card.addEventListener('pointerleave', resetTilt);
            card.addEventListener('pointercancel', resetTilt);
        });
    }

    const appMain = document.querySelector('.at-main');
    if (appMain && matchMedia('(pointer:fine)').matches) {
        let spotlightFrame = 0;
        window.addEventListener('pointermove', event => {
            if (root.dataset.theme !== 'dark' || spotlightFrame) return;
            spotlightFrame = requestAnimationFrame(() => {
                appMain.style.setProperty('--cursor-x', `${event.clientX}px`);
                appMain.style.setProperty('--cursor-y', `${event.clientY}px`);
                spotlightFrame = 0;
            });
        }, { passive: true });
    }

    const revealItems = document.querySelectorAll('[data-scroll-reveal]');
    if (revealItems.length && 'IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        revealItems.forEach(item => item.classList.add('aq-scroll-reveal'));
        const revealObserver = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-revealed');
                revealObserver.unobserve(entry.target);
            });
        }, { threshold: 0.12 });
        revealItems.forEach(item => revealObserver.observe(item));
    }

    const sampleButton = document.querySelector('[data-container-sample]');
    const containerForm = sampleButton?.closest('[data-container-form]');
    if (sampleButton && containerForm) {
        sampleButton.addEventListener('click', () => {
            const dateString = date => {
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            };
            const offsetDate = (days, months = 0) => {
                const date = new Date();
                date.setHours(12, 0, 0, 0);
                date.setDate(date.getDate() + days);
                date.setMonth(date.getMonth() + months);
                return dateString(date);
            };
            const sampleValues = {
                code: 'TEST-JUG-001',
                type: 'Slim gallon test container',
                capacity_liters: '18.9',
                date_acquired: offsetDate(-90),
                status: 'available',
                condition: 'good',
                inspection_frequency_days: '30',
                next_inspection_date: offsetDate(30),
                replacement_due_date: offsetDate(0, 18),
                notes: 'Sample container record for user testing; not connected to IoT.',
            };
            Object.entries(sampleValues).forEach(([name, value]) => {
                const field = containerForm.elements.namedItem(name);
                if (!(field instanceof HTMLElement)) return;
                field.value = value;
                field.dispatchEvent(new Event('input', { bubbles: true }));
                field.dispatchEvent(new Event('change', { bubbles: true }));
            });
            const assignedTo = containerForm.elements.namedItem('assigned_to');
            if (assignedTo instanceof HTMLSelectElement) {
                assignedTo.value = [...assignedTo.options].find(option => option.value)?.value || '';
                assignedTo.dispatchEvent(new Event('change', { bubbles: true }));
            }
            const status = containerForm.querySelector('[data-container-sample-status]');
            if (status) status.textContent = 'Sample values filled. Review them, then submit to save this test container.';
        });
    }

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
        document.title = `${mode === 'register' ? 'Register' : 'Sign in'} Â· AquaTrack`;
    };
    if (authTabs.length && authPanels.length) {
        authTabs.forEach(tab => tab.addEventListener('click', event => {
            event.preventDefault();
            const mode = tab.dataset.authTab;
            setAuthMode(mode, true);
            if (window.location.pathname !== new URL(tab.href).pathname) window.history.pushState({ authMode: mode }, '', tab.href);
        }));
        window.addEventListener('popstate', () => {
            const mode = window.location.pathname.replace(/\/+$/, '').endsWith('/register') ? 'register' : 'login';
            setAuthMode(mode, true);
        });
        setAuthMode(window.location.pathname.replace(/\/+$/, '').endsWith('/register') ? 'register' : 'login', false);
    }

    const cookieNotice = document.querySelector('[data-cookie-notice]');
    const cookieChoiceKey = 'aq-essential-cookie-notice-v1';
    const cookieChoiceCookie = 'aq_essential_notice=seen';
    const cookieNoticeSeen = () => {
        try { if (localStorage.getItem(cookieChoiceKey) === 'seen') return true; } catch (e) {}
        return document.cookie.split(';').some(cookie => cookie.trim() === cookieChoiceCookie);
    };
    document.addEventListener('click', event => {
        if (event.target instanceof Element && event.target.closest('[data-print]')) window.print();
    });
    const showCookieNotice = () => {
        if (cookieNotice) cookieNotice.hidden = false;
    };
    const dismissCookieNotice = () => {
        try { localStorage.setItem(cookieChoiceKey, 'seen'); } catch (e) {}
        document.cookie = `${cookieChoiceCookie}; max-age=31536000; path=/; samesite=lax${location.protocol === 'https:' ? '; secure' : ''}`;
        if (cookieNotice) cookieNotice.hidden = true;
    };
    if (cookieNotice && !cookieNoticeSeen()) showCookieNotice();
    document.querySelectorAll('[data-cookie-dismiss]').forEach(button => button.addEventListener('click', dismissCookieNotice));
    document.querySelectorAll('[data-cookie-reopen]').forEach(button => button.addEventListener('click', () => {
        try { localStorage.removeItem(cookieChoiceKey); } catch (e) {}
        document.cookie = `aq_essential_notice=; max-age=0; path=/; samesite=lax${location.protocol === 'https:' ? '; secure' : ''}`;
        showCookieNotice();
        cookieNotice?.querySelector('[data-cookie-dismiss]')?.focus();
    }));

    function setTheme(theme) {
        root.dataset.theme = theme;
        try { localStorage.setItem('aq-theme', theme); } catch (e) {}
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
    } catch (e) {}
    syncSidebarButton();
    sidebarButtons.forEach(button => button.addEventListener('click', () => {
        document.body.classList.toggle('sidebar-collapsed');
        try { localStorage.setItem('aq-sidebar', document.body.classList.contains('sidebar-collapsed') ? 'collapsed' : 'expanded'); } catch (e) {}
        syncSidebarButton();
    }));

    // Nagdadagdag ng show/hide button para madaling makita ang tina-type na password.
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
            setToggleIcon(reveal ? 'bi-eye-slash' : 'bi-eye');
            input.focus({ preventScroll: true });
        });
        field.appendChild(toggle);
    });

    // Tig-iisang digit ang OTP boxes; gumagana rin ang paste para mabilis sa mobile.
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
                if (event.key === 'ArrowLeft' && boxes[index - 1]) {
                    event.preventDefault();
                    boxes[index - 1].focus();
                }
                if (event.key === 'ArrowRight' && boxes[index + 1]) {
                    event.preventDefault();
                    boxes[index + 1].focus();
                }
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
    // Humihingi muna ng kumpirmasyon sa delete at iba pang importanteng action.
    let confirmForm = null;
    let confirmSubmitter = null;
    document.addEventListener('submit', function(e) {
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
        if (f.dataset.cancelConfirm) {
            const status = f.elements.namedItem('status');
            if (status instanceof HTMLSelectElement && status.value === 'cancelled' && f.dataset.confirmed !== '1') {
                e.preventDefault();
                confirmForm = f;
                confirmSubmitter = e.submitter;
                const message = document.getElementById('aqConfirmMessage');
                const modalEl = document.getElementById('aqConfirmModal');
                if (message && modalEl && window.bootstrap?.Modal) {
                    message.textContent = f.dataset.cancelConfirm;
                    const proceed = document.getElementById('aqConfirmProceed');
                    if (proceed) proceed.textContent = f.dataset.cancelLabel || 'Cancel order';
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                } else if (window.confirm(f.dataset.cancelConfirm)) {
                    f.dataset.confirmed = '1';
                    f.requestSubmit(e.submitter || undefined);
                }
                return;
            }
        }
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
        // Ipakita ang loading state habang sinasubmit ang form, maliban sa download buttons.
        const b = f.querySelector('button[type=submit]:not([data-no-loading])');
        if (b && !f.dataset.noLoading) {
            setTimeout(() => {
                b.disabled = true;
                b.classList.add('loading');
            }, 0);
        }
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

    // Kinokopya sa clipboard ang laman ng element na tinutukoy ng data-copy.
    document.addEventListener('click', function(e) {
        const b = e.target.closest('[data-copy]');
        if (!b) return;
        const el = document.querySelector(b.dataset.copy);
        if (el) navigator.clipboard.writeText(el.textContent.trim()).then(() => {
            const t = b.textContent;
            b.textContent = 'Copied';
            setTimeout(() => b.textContent = t, 1500);
        });
    });

    // Iniiwasan ang sabay-sabay na polling request; hihintayin munang matapos ang nauna.
    window.AQ = {
        poll(url, handler, ms, onError = () => {}) {
            let busy = false;
            const run = async() => {
                if (busy || document.hidden) return;
                busy = true;
                const controller = new AbortController();
                const timeout = setTimeout(() => controller.abort(), 8000);
                try {
                    const r = await fetch(typeof url === 'function' ? url() : url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', cache: 'no-store', signal: controller.signal });
                    if (r.status === 401 || r.status === 419) { location.reload(); return; }
                    if (!r.ok) throw new Error('Live request failed');
                    handler(await r.json());
                } catch (err) { onError(err); } finally {
                    clearTimeout(timeout);
                    busy = false;
                }
            };
            run();
            return setInterval(run, ms);
        },
        lineChart(canvas, cfg) {
            return new Chart(canvas, {
                type: 'line',
                data: { labels: [], datasets: [{ label: 'pH', data: [], borderColor: '#14998b', backgroundColor: 'rgba(43,196,180,.15)', fill: true, tension: .35, pointRadius: 0, pointHoverRadius: 4, pointHitRadius: 8, borderWidth: 2.5 }] },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 650, easing: 'easeOutQuart' },
                    interaction: { mode: 'index', intersect: false },
                    scales: { y: { suggestedMin: 5, suggestedMax: 10, grid: { color: 'rgba(20,50,58,.06)' } }, x: { grid: { display: false }, ticks: { maxTicksLimit: 8 } } },
                    plugins: { legend: { display: false }, tooltip: { filter: item => item.datasetIndex === 0 } }
                },
            });
        },
        setChart(chart, labels, values, min, max) {
            chart.data.labels = labels;
            chart.data.datasets[0].data = values;
            if (min !== undefined) {
                chart.data.datasets[1] = { label: 'Lower limit', data: labels.map(() => min), borderColor: 'rgba(190,139,40,.55)', borderDash: [5, 5], pointRadius: 0, pointHoverRadius: 0, pointHitRadius: 0, borderWidth: 1, tension: 0, fill: false };
                chart.data.datasets[2] = { label: 'Upper limit', data: labels.map(() => max), borderColor: 'rgba(196,91,91,.55)', borderDash: [5, 5], pointRadius: 0, pointHoverRadius: 0, pointHitRadius: 0, borderWidth: 1, tension: 0, fill: false };
            }
            // Gamitin ang 'none' para hindi magmukhang puro bilog ang bawat sample point.
            chart.update('none');
        },
    };

    const unreadBadge = document.getElementById('unreadBadge');
    if (unreadBadge) {
        unreadBadge.dataset.count = unreadBadge.hidden ? '0' : unreadBadge.textContent.replace(/\D/g, '');
        unreadBadge.closest('.at-bell')?.classList.toggle('has-unread', !unreadBadge.hidden);
        const refreshUnread = async() => {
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
            } catch (e) { /* Susubukan ulit sa susunod na interval. */ }
        };
        setInterval(refreshUnread, 10000);
    }

    // Isang shared marker ang ginagamit para malaman ng lahat ng page kapag may nabagong data.
    // Kung may ine-edit na form, refresh button muna para hindi mawala ang hindi pa nasasave.
    const liveVersionUrl = document.querySelector('meta[name="live-version-url"]')?.content;
    if (liveVersionUrl) {
        let knownVersion = null;
        let checking = false;
        let pendingRefresh = false;
        let editingForm = false;
        document.addEventListener('input', event => { if (event.target.closest('form')) editingForm = true; }, true);
        document.addEventListener('change', event => { if (event.target.closest('form')) editingForm = true; }, true);

        const showRefreshNotice = () => {
            if (document.getElementById('liveRefreshNotice')) return;
            const notice = document.createElement('button');
            notice.type = 'button';
            notice.id = 'liveRefreshNotice';
            notice.className = 'btn btn-primary live-refresh-notice';
            notice.textContent = 'New updates are ready · Refresh';
            notice.addEventListener('click', () => window.location.reload());
            document.body.append(notice);
        };

        const checkLiveVersion = async() => {
            if (document.hidden || checking) return;
            checking = true;
            try {
                const response = await fetch(liveVersionUrl, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin', cache: 'no-store'
                });
                if (!response.ok) return;
                const data = await response.json();
                if (knownVersion === null) { knownVersion = data.version; return; }
                if (data.version !== knownVersion) {
                    knownVersion = data.version;
                    pendingRefresh = true;
                }
                if (!pendingRefresh) return;
                if (editingForm) showRefreshNotice();
                else window.location.reload();
            } catch { /* Susubukan ulit sa susunod na poll. */ }
            finally { checking = false; }
        };

        checkLiveVersion();
        window.setInterval(checkLiveVersion, 5000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) checkLiveVersion(); });
    }

    // Maikling water transition lang ang ginagamit sa landing, login, at dashboard pages.
    const pageTransition = document.querySelector('.aq-page-transition');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (pageTransition && !reduceMotion) {
        const transitionKey = 'aq-page-transition';
        const transitionPercent = pageTransition.querySelector('.aq-transition-percent');
        const ocean = pageTransition.querySelector('.aq-ocean-canvas');
        const oceanContext = ocean?.getContext('2d', { alpha: true });
        if (ocean && oceanContext) {
            let oceanWidth = 0;
            let oceanHeight = 0;
            let pixelRatio = 1;
            let coverage = 0;
            let wasActive = false;
            let coverageStart = 0;
            let coverageFrom = 0;
            let coverageTo = 0;
            let coverageDuration = 700;
            let oceanFrame = 0;
            const scheduleOcean = () => {
                if (!oceanFrame) oceanFrame = window.requestAnimationFrame(drawOcean);
            };
            const resizeOcean = () => {
                pixelRatio = Math.min(window.devicePixelRatio || 1, 1.6);
                oceanWidth = Math.max(1, window.innerWidth);
                oceanHeight = Math.max(1, window.innerHeight);
                ocean.width = Math.round(oceanWidth * pixelRatio);
                ocean.height = Math.round(oceanHeight * pixelRatio);
                oceanContext.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
            };
            const circleWaveY = (x, centerX, surfaceY, radius, time, layer) => {
                const progress = (x - (centerX - radius)) / (radius * 2);
                const phase = time * layer.speed * layer.direction + layer.phase;
                const broad = Math.sin(progress * Math.PI * 2 * layer.cycles + phase) * .62;
                const small = Math.sin(progress * Math.PI * 4.1 - phase * .72 + .8) * .25;
                const ripple = Math.sin(progress * Math.PI * 7.3 + phase * 1.16 + 1.7) * .13;
                return surfaceY + radius * layer.amplitude * (broad + small + ripple);
            };
            const circleWavePath = (centerX, surfaceY, radius, time, layer, close) => {
                const step = Math.max(2, radius / 150);
                oceanContext.beginPath();
                for (let x = centerX - radius; x <= centerX + radius + step; x += step) {
                    const y = circleWaveY(x, centerX, surfaceY, radius, time, layer);
                    if (x <= centerX - radius) oceanContext.moveTo(x, y);
                    else oceanContext.lineTo(x, y);
                }
                if (close) {
                    oceanContext.lineTo(centerX + radius + step, oceanHeight + radius);
                    oceanContext.lineTo(centerX - radius - step, oceanHeight + radius);
                    oceanContext.closePath();
                }
            };
            const oceanLayers = [
                { cycles: 1.18, amplitude: .050, speed: .00056, direction: 1, phase: .25, offset: 13, colors: ['#075c70', '#087b91', '#0c8fa2'] },
                { cycles: 1.43, amplitude: .044, speed: .00078, direction: -1, phase: 2.0, offset: 8, colors: ['#087d91', '#079cb0', '#0cacc0'] },
                { cycles: 1.72, amplitude: .037, speed: .00094, direction: 1, phase: 4.1, offset: 3, colors: ['#079faf', '#14b7c4', '#26c9d1'] },
                { cycles: 2.02, amplitude: .029, speed: .00118, direction: -1, phase: 5.5, offset: 0, colors: ['#38cbd3', '#21b8c6', '#1195ab'] },
            ];
            const drawOcean = (now) => {
                oceanFrame = 0;
                const active = document.documentElement.classList.contains('aq-transition-active');
                if (active && !wasActive) {
                    coverageFrom = document.documentElement.classList.contains('aq-transition-arriving') ? 1 : coverage;
                    coverageTo = document.documentElement.classList.contains('aq-transition-arriving') ? 0 : 1;
                    coverage = coverageFrom;
                    coverageStart = now;
                    coverageDuration = coverageTo === 1 ? 620 : 820;
                } else if (active) {
                    const leaving = document.documentElement.classList.contains('aq-transition-leaving');
                    const target = leaving ? 1 : 0;
                    if (target !== coverageTo) {
                        coverageFrom = coverage;
                        coverageTo = target;
                        coverageStart = now;
                        coverageDuration = leaving ? 620 : 820;
                    }
                }
                wasActive = active;
                if (active) {
                    const raw = Math.min(1, (now - coverageStart) / coverageDuration);
                    const eased = raw < .5 ? 4 * raw * raw * raw : 1 - Math.pow(-2 * raw + 2, 3) / 2;
                    coverage = coverageFrom + (coverageTo - coverageFrom) * eased;
                    if (transitionPercent) transitionPercent.textContent = `${Math.round(coverage * 100)}%`;
                    document.documentElement.classList.toggle('aq-transition-details-visible', coverage >= .48);
                    oceanContext.clearRect(0, 0, oceanWidth, oceanHeight);
                    const cx = oceanWidth / 2;
                    const cy = oceanHeight / 2;
                    const maxRadius = Math.hypot(cx, cy) + 48;
                    const radius = 82 + coverage * (maxRadius - 82);
                    const time = now;

                    // Lumalaki ang bilog na parang glass reservoir hanggang matakpan ang screen.
                    oceanContext.save();
                    oceanContext.shadowColor = 'rgba(7,45,66,.32)';
                    oceanContext.shadowBlur = Math.max(18, radius * .12);
                    oceanContext.beginPath();
                    oceanContext.arc(cx, cy, radius, 0, Math.PI * 2);
                    const glass = oceanContext.createLinearGradient(cx - radius, cy - radius, cx + radius, cy + radius);
                    glass.addColorStop(0, '#1e334c');
                    glass.addColorStop(.52, '#12283b');
                    glass.addColorStop(1, '#0a1e31');
                    oceanContext.fillStyle = glass;
                    oceanContext.fill();
                    oceanContext.restore();

                    oceanContext.save();
                    oceanContext.beginPath();
                    oceanContext.arc(cx, cy, radius * .955, 0, Math.PI * 2);
                    oceanContext.clip();

                    // Mga maliliit na marka sa taas ng waterline para magmukhang gauge.
                    if (radius > 115) {
                        oceanContext.save();
                        oceanContext.strokeStyle = 'rgba(190,224,239,.24)';
                        oceanContext.lineWidth = Math.max(1, radius * .003);
                        for (let i = 1; i <= 5; i++) {
                            const y = cy - radius * (.12 + i * .105);
                            const tickWidth = radius * (i % 2 ? .18 : .12);
                            oceanContext.beginPath();
                            oceanContext.moveTo(cx - tickWidth / 2, y);
                            oceanContext.lineTo(cx + tickWidth / 2, y);
                            oceanContext.stroke();
                        }
                        oceanContext.restore();
                    }

                    const surfaceY = cy + radius * (.015 - coverage * .075);
                    oceanLayers.forEach((layer, index) => {
                        const level = surfaceY + layer.offset * Math.min(1, radius / 190);
                        circleWavePath(cx, level, radius * .955, time, layer, true);
                        const water = oceanContext.createLinearGradient(cx, level - radius * .08, cx, cy + radius);
                        water.addColorStop(0, layer.colors[0]);
                        water.addColorStop(.28, layer.colors[1]);
                        water.addColorStop(1, layer.colors[2]);
                        oceanContext.fillStyle = water;
                        oceanContext.fill();
                        if (index > 0) {
                            circleWavePath(cx, level + radius * .018, radius * .955, time + 260, layer, false);
                            oceanContext.strokeStyle = index === 3 ? 'rgba(194,255,252,.5)' : 'rgba(177,250,249,.2)';
                            oceanContext.lineWidth = Math.max(1, radius * (index === 3 ? .009 : .005));
                            oceanContext.stroke();
                        }
                    });

                    // Nasa loob lang ng glass shape ang light highlights.
                    oceanContext.save();
                    oceanContext.globalCompositeOperation = 'screen';
                    const glint = oceanContext.createRadialGradient(cx - radius * .3, cy - radius * .35, radius * .02, cx - radius * .3, cy - radius * .35, radius * .7);
                    glint.addColorStop(0, 'rgba(232,255,255,.12)');
                    glint.addColorStop(1, 'rgba(232,255,255,0)');
                    oceanContext.fillStyle = glint;
                    oceanContext.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);
                    oceanContext.restore();
                    oceanContext.restore();

                    // Manipis na liwanag sa gilid para litaw ang glass nang hindi natatakpan ang tubig.
                    oceanContext.beginPath();
                    oceanContext.arc(cx, cy, radius * .974, -.88, 2.72);
                    oceanContext.strokeStyle = 'rgba(235,255,255,.72)';
                    oceanContext.lineWidth = Math.max(1.5, radius * .012);
                    oceanContext.shadowColor = 'rgba(103,231,232,.55)';
                    oceanContext.shadowBlur = Math.max(8, radius * .045);
                    oceanContext.stroke();
                    oceanContext.shadowBlur = 0;
                    oceanContext.beginPath();
                    oceanContext.arc(cx, cy, radius * .974, 2.82, 6.12);
                    oceanContext.strokeStyle = 'rgba(169,224,235,.25)';
                    oceanContext.lineWidth = Math.max(1, radius * .006);
                    oceanContext.stroke();
                }
                if (active) scheduleOcean();
                else document.documentElement.classList.remove('aq-transition-details-visible');
            };
            resizeOcean();
            window.addEventListener('resize', () => { resizeOcean(); if (document.documentElement.classList.contains('aq-transition-active')) scheduleOcean(); }, { passive: true });
            new MutationObserver(scheduleOcean).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        }
        const isLandingOrLogin = path => {
            const normalized = path.replace(/\/+$/, '') || '/';
            return normalized === '/' || normalized === '/public' || normalized === '/login';
        };
        document.documentElement.classList.add('aq-transition-enabled');

        const html = document.documentElement;
        const showArrival = () => {
            html.classList.remove('aq-transition-active', 'aq-transition-leaving', 'aq-transition-arriving');
            void pageTransition.offsetWidth;
            html.classList.add('aq-transition-active', 'aq-transition-arriving');
            const path = window.location.pathname.replace(/\/+$/, '') || '/';
            if (/\/(?:login|register)$/.test(path)) html.classList.add('aq-auth-arriving');
            if (/(?:\/|\/public)$/.test(path)) html.classList.add('aq-landing-arriving');
            window.setTimeout(() => {
                html.classList.remove('aq-transition-active', 'aq-transition-arriving');
            }, 900);
            window.setTimeout(() => html.classList.remove('aq-auth-arriving', 'aq-landing-arriving'), 1500);
        };

        let arriving = false;
        try {
            arriving = sessionStorage.getItem(transitionKey) === '1';
            sessionStorage.removeItem(transitionKey);
        } catch (error) { /* Tuloy pa rin kahit naka-disable ang browser storage. */ }
        const navEntry = performance.getEntriesByType?.('navigation')?.[0];
        const referrer = (() => { try { return new URL(document.referrer); } catch (error) { return null; } })();
        const cameFromAquaTrack = referrer?.origin === window.location.origin && isLandingOrLogin(referrer.pathname);
        if (arriving && isLandingOrLogin(window.location.pathname) && (cameFromAquaTrack || navEntry?.type === 'back_forward')) showArrival();
        window.addEventListener('pageshow', event => {
            if (event.persisted) showArrival();
        });

        document.addEventListener('click', event => {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            const link = event.target.closest('a[href]');
            if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
            let destination;
            try { destination = new URL(link.href, window.location.href); } catch (error) { return; }
            if (destination.origin !== window.location.origin || !isLandingOrLogin(destination.pathname) || !isLandingOrLogin(window.location.pathname)) return;
            if (destination.pathname === window.location.pathname) return;

            event.preventDefault();
            try { sessionStorage.setItem(transitionKey, '1'); } catch (error) { /* Gumagana pa rin ang transition kahit walang arrival state. */ }
            document.documentElement.classList.add('aq-transition-active', 'aq-transition-leaving');
            window.setTimeout(() => { window.location.assign(destination.href); }, 680);
        });

    }
})();
