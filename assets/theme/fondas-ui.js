/* FONDAS UI  Mejoras de experiencia  */
(function () {
    'use strict';

    var FONDAS = {};

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn, { once: true });
        } else {
            fn();
        }
    }

    function each(selector, fn, ctx) {
        Array.prototype.forEach.call((ctx || document).querySelectorAll(selector), fn);
    }

    function toast(message, type) {
        var stack = document.getElementById('f-toast-stack');
        if (!stack) {
            stack = document.createElement('div');
            stack.id = 'f-toast-stack';
            stack.setAttribute('aria-live', 'polite');
            stack.style.cssText = 'position:fixed;right:18px;bottom:18px;z-index:4000;display:flex;flex-direction:column;gap:10px;max-width:min(360px,90vw)';
            document.body.appendChild(stack);
        }
        var box = document.createElement('div');
        box.className = 'f-alert f-alert--' + (type || 'info');
        box.setAttribute('role', 'status');
        box.style.margin = '0';
        box.innerHTML = '<i class="fas fa-circle-info" aria-hidden="true"></i><p></p>';
        box.querySelector('p').textContent = message;
        stack.appendChild(box);
        setTimeout(function () {
            box.classList.add('is-dismissing');
            setTimeout(function () { box.remove(); }, 260);
        }, 4200);
    }

    /* ---------- Alertas: cierre manual y automatico ---------- */
    FONDAS.flashAutoDismiss = function (root) {
        each('.f-alert', function (alert) {
            if (alert.dataset.fFlashReady === '1') return;
            alert.dataset.fFlashReady = '1';

            if (!alert.querySelector('.f-alert__close')) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'f-alert__close';
                btn.setAttribute('aria-label', 'Cerrar mensaje');
                btn.innerHTML = '&times;';
                btn.addEventListener('click', function () {
                    alert.classList.add('is-dismissing');
                    setTimeout(function () { alert.remove(); }, 240);
                });
                alert.appendChild(btn);
            }

            var type = alert.classList.contains('f-alert--danger') ? 'danger'
                : alert.classList.contains('f-alert--warning') ? 'warning'
                : alert.classList.contains('f-alert--success') ? 'success' : 'info';

            if (alert.hasAttribute('data-persist') || type === 'danger') return;

            var delay = type === 'warning' ? 11000 : 7000;
            var timer = null;

            function start() {
                if (timer) clearTimeout(timer);
                timer = setTimeout(function () {
                    alert.classList.add('is-dismissing');
                    setTimeout(function () { alert.remove(); }, 260);
                }, delay);
            }

            function stop() {
                if (timer) {
                    clearTimeout(timer);
                    timer = null;
                }
            }

            alert.addEventListener('mouseenter', stop);
            alert.addEventListener('focusin', stop);
            alert.addEventListener('mouseleave', start);
            alert.addEventListener('focusout', start);
            start();
        }, root || document);
    };

    /* ----------  Prevención de doble envio ---------- */
    FONDAS.loadingForms = function () {
        each('form', function (form) {
            var method = (form.getAttribute('method') || 'get').toLowerCase();
            if (method === 'get' || form.hasAttribute('data-no-loading')) return;

            form.addEventListener('submit', function (event) {
                if (event.defaultPrevented) return;

                if (form.dataset.fondasSubmitting === '1') {
                    event.preventDefault();
                    return;
                }

                var submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
                if (!submitButtons.length) return;

                form.dataset.fondasSubmitting = '1';

                Array.prototype.forEach.call(submitButtons, function (btn) {
                    btn.dataset.fondasOriginal = btn.innerHTML;
                    btn.classList.add('is-loading');
                    btn.disabled = true;

                    var spinner = document.createElement('span');
                    spinner.className = 'f-spinner';
                    spinner.setAttribute('aria-hidden', 'true');

                    if (btn.tagName === 'INPUT') {
                        btn.dataset.fondasValue = btn.value;
                        btn.value = 'Procesando…';
                    } else {
                        btn.innerHTML = '';
                        btn.appendChild(spinner);
                        var label = document.createElement('span');
                        label.textContent = 'Procesando…';
                        btn.appendChild(label);
                    }
                });
            });
        });
    };

    function restoreSubmittingForms() {
        each('form[data-fondas-submitting="1"]', function (form) {
            form.dataset.fondasSubmitting = '0';
            each('button[type="submit"], input[type="submit"]', function (btn) {
                btn.disabled = false;
                btn.classList.remove('is-loading');
                if (btn.tagName === 'INPUT') {
                    if (btn.dataset.fondasValue) btn.value = btn.dataset.fondasValue;
                } else if (btn.dataset.fondasOriginal !== undefined) {
                    btn.innerHTML = btn.dataset.fondasOriginal;
                }
            }, form);
        });
    }

    window.addEventListener('pageshow', restoreSubmittingForms);

    /* ---------- Atajos de teclado ---------- */
    FONDAS.keyboardSearch = function () {
        document.addEventListener('keydown', function (event) {
            var target = event.target;
            var typing = target && (
                /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName) ||
                target.isContentEditable
            );

            if (event.key === 'Escape' && typing) {
                if (target.matches('input[type="search"], [data-global-search]')) target.blur();
                return;
            }

            var isShortcut = event.key === '/' || ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k');
            if (!isShortcut || typing || event.altKey) return;

            var search = document.querySelector('#dt-custom-search')
                || document.querySelector('[data-global-search]')
                || document.querySelector('input[type="search"]')
                || document.querySelector('.f-search input');

            if (!search) return;
            event.preventDefault();
            search.focus();
            if (typeof search.select === 'function') search.select();
        });
    };

    /* ---------- Menu de usuario ---------- */
    FONDAS.userMenus = function () {
        each('.f-user-menu', function (menu) {
            var btn = menu.querySelector('.f-user-menu__btn');
            if (!btn) return;

            btn.setAttribute('aria-expanded', 'false');
            btn.addEventListener('click', function (event) {
                event.stopPropagation();
                var open = menu.classList.toggle('is-open');
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        });

        document.addEventListener('click', function () {
            each('.f-user-menu.is-open', function (menu) {
                menu.classList.remove('is-open');
                var btn = menu.querySelector('.f-user-menu__btn');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            each('.f-user-menu.is-open', function (menu) {
                menu.classList.remove('is-open');
                var btn = menu.querySelector('.f-user-menu__btn');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            });
        });
    };

    /* ---------- Contadores animados ---------- */
    FONDAS.countUp = function () {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        var nodes = document.querySelectorAll('[data-countup]');
        if (!nodes.length || typeof IntersectionObserver === 'undefined') return;

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                var el = entry.target;
                observer.unobserve(el);

                var target = parseInt(el.dataset.countup, 10);
                if (isNaN(target)) return;

                var start = null;
                var duration = 750;

                function step(ts) {
                    if (!start) start = ts;
                    var progress = Math.min((ts - start) / duration, 1);
                    var eased = 1 - Math.pow(1 - progress, 3);
                    el.textContent = Math.round(target * eased).toLocaleString('es-VE');
                    if (progress < 1) requestAnimationFrame(step);
                }
                requestAnimationFrame(step);
            });
        }, { threshold: 0.35 });

        Array.prototype.forEach.call(nodes, function (node) {
            var value = parseInt(node.textContent.replace(/[^\d-]/g, ''), 10);
            if (!isNaN(value) && !node.dataset.countup) node.dataset.countup = value;
            node.textContent = '0';
            observer.observe(node);
        });
    };

    /* ---------- Recordar tipo de documento ---------- */
    FONDAS.rememberDocType = function () {
        var select = document.querySelector('select[name="tipo_doc"]');
        if (!select) return;

        try {
            var stored = localStorage.getItem('fondas:tipo_doc');
            if (stored && select.querySelector('option[value="' + stored + '"]')) {
                select.value = stored;
            }
            select.addEventListener('change', function () {
                localStorage.setItem('fondas:tipo_doc', select.value);
            });
        } catch (err) { /* localStorage no disponible */ }
    };

    /* ---------- Reloj / fecha ---------- */
    FONDAS.clock = function () {
        var nodes = document.querySelectorAll('[data-clock]');
        if (!nodes.length) return;

        function update() {
            var now = new Date();
            var text = '';
            try {
                text = new Intl.DateTimeFormat('es-VE', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                }).format(now);
            } catch (err) {
                text = now.toLocaleDateString();
            }
            Array.prototype.forEach.call(nodes, function (node) {
                node.textContent = text.charAt(0).toUpperCase() + text.slice(1);
            });
        }

        update();
        setInterval(update, 60000);
    };

    /* ---------- Mostrar/ocultar contraseña ---------- */
    FONDAS.passwordToggles = function () {
        each('[data-password-toggle]', function (btn) {
            var selector = btn.getAttribute('data-password-toggle');
            var input = selector ? document.querySelector(selector) : null;
            if (!input) return;

            btn.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
                var icon = btn.querySelector('i');
                if (icon) icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
            });
        });
    };

    /* ---------- Fortaleza de contraseña ---------- */
    FONDAS.passwordStrength = function () {
        each('[data-password-strength]', function (input) {
            var targetSelector = input.getAttribute('data-password-strength');
            var wrap = targetSelector ? document.querySelector(targetSelector) : null;
            if (!wrap) return;

            var bar = wrap.querySelector('.f-strength__bar');
            var text = wrap.querySelector('.f-strength__text');
            if (!bar) return;

            function score(value) {
                var points = 0;
                if (value.length >= 8) points++;
                if (value.length >= 12) points++;
                if (/[a-z]/.test(value) && /[A-Z]/.test(value)) points++;
                if (/\d/.test(value)) points++;
                if (/[^A-Za-z0-9]/.test(value)) points++;
                return Math.min(points, 4);
            }

            var labels = ['Muy débil', 'Débil', 'Aceptable', 'Fuerte', 'Muy fuerte'];
            var colors = ['#c0392b', '#e67e22', '#d9a514', '#1f8a54', '#10502f'];

            input.addEventListener('input', function () {
                var points = score(input.value);
                var pct = input.value ? Math.max(12, (points / 4) * 100) : 0;
                bar.style.width = pct + '%';
                bar.style.background = colors[points];
                if (text) {
                    text.textContent = input.value ? labels[points] : 'Use al menos 8 caracteres, números y símbolos.';
                }
            });
        });
    };

    /* ---------- Autoguardado de borradores ---------- */
    FONDAS.formDrafts = function () {
        each('form[data-draft]', function (form) {
            var key = 'fondas:draft:' + (form.dataset.draft || location.pathname);
            var fields = Array.prototype.slice.call(
                form.querySelectorAll('input[name], select[name], textarea[name]')
            ).filter(function (field) {
                return !/^(hidden|password|file|submit|button|reset)$/i.test(field.type || '');
            });

            if (!fields.length) return;

            var status = form.querySelector('[data-draft-status]');
            var banner = null;

            function readDraft() {
                try {
                    var raw = localStorage.getItem(key);
                    return raw ? JSON.parse(raw) : null;
                } catch (err) { return null; }
            }

            function collect() {
                var data = { savedAt: Date.now(), values: {} };
                var hasValue = false;
                fields.forEach(function (field) {
                    var editable = !field.readOnly && !field.disabled;
                    if (field.type === 'checkbox' || field.type === 'radio') {
                        data.values[field.name] = field.checked;
                        if (field.checked && editable) hasValue = true;
                    } else {
                        data.values[field.name] = field.value;
                        if (String(field.value).trim() !== '' && editable) hasValue = true;
                    }
                });
                return hasValue ? data : null;
            }

            var saveTimer = null;
            function scheduleSave() {
                if (saveTimer) clearTimeout(saveTimer);
                saveTimer = setTimeout(function () {
                    var data = collect();
                    try {
                        if (data) {
                            localStorage.setItem(key, JSON.stringify(data));
                            if (status) {
                                status.textContent = 'Borrador guardado automáticamente';
                                status.classList.add('is-saved');
                            }
                        } else {
                            localStorage.removeItem(key);
                            if (status) status.textContent = '';
                        }
                    } catch (err) { /* sin localStorage */ }
                }, 650);
            }

            form.addEventListener('input', scheduleSave);
            form.addEventListener('change', scheduleSave);
            form.addEventListener('submit', function () {
                try { localStorage.removeItem(key); } catch (err) { /* noop */ }
            });

            var draft = readDraft();
            if (!draft || !draft.values) return;

            var current = collect();
            if (current) return;

            var date = draft.savedAt ? new Date(draft.savedAt) : null;
            var dateText = date ? ' del ' + date.toLocaleString('es-VE') : '';

            banner = document.createElement('div');
            banner.className = 'f-draft-banner';
            banner.innerHTML = '<span><i class="fas fa-clock-rotate-left"></i> Tienes un borrador guardado' + dateText + '.</span>' +
                '<span class="f-draft-banner__actions">' +
                '<button type="button" class="f-btn f-btn--primary f-btn--xs" data-draft-restore>Restaurar</button>' +
                '<button type="button" class="f-btn f-btn--light f-btn--xs" data-draft-discard>Descartar</button>' +
                '</span>';

            form.parentNode.insertBefore(banner, form);

            banner.querySelector('[data-draft-restore]').addEventListener('click', function () {
                fields.forEach(function (field) {
                    if (!(field.name in draft.values)) return;
                    if (field.type === 'checkbox' || field.type === 'radio') {
                        field.checked = !!draft.values[field.name];
                    } else {
                        field.value = draft.values[field.name];
                    }
                    field.dispatchEvent(new Event('input', { bubbles: true }));
                });
                banner.remove();
                toast('Borrador restaurado. Revísalo antes de enviar.', 'success');
            });

            banner.querySelector('[data-draft-discard]').addEventListener('click', function () {
                try { localStorage.removeItem(key); } catch (err) { /* noop */ }
                banner.remove();
                toast('Borrador descartado.', 'info');
            });
        });
    };

    /* ---------- API publica minima ---------- */
    window.FondasUI = FONDAS;

    ready(function () {
        FONDAS.flashAutoDismiss();
        FONDAS.loadingForms();
        FONDAS.keyboardSearch();
        FONDAS.userMenus();
        FONDAS.countUp();
        FONDAS.rememberDocType();
        FONDAS.clock();
        FONDAS.passwordToggles();
        FONDAS.passwordStrength();
        FONDAS.formDrafts();
    });
})();
