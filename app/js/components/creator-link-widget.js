(function () {
    'use strict';

    const locale = document.documentElement.lang === 'ro' ? 'ro' : 'ru';
    const copy = locale === 'ro' ? {
        loading: 'Se încarcă…', empty: 'Nu există încă date.', unavailable: 'Datele nu sunt disponibile momentan.',
        linksUnavailable: 'Linkurile nu sunt disponibile momentan.',
        created: 'Linkul a fost creat.',
        createFailed: 'Linkul nu a putut fi creat.', copied: 'Copiat', open: 'Deschide', copyLink: 'Copiază',
        qrTitle: 'Codul QR al linkului', downloadPng: 'Descarcă codul QR', qrCopy: 'Copiază linkul', qrAction: 'Arată codul QR', close: 'Închide', destination: 'Pagina țintă',
        linkErrors: { INVALID_LINK_INPUT: 'Verificați adresa: folosiți o pagină Vizaje-Nica în limba română sau rusă.', LINK_CREATE_FAILED: 'Linkul nu a putut fi salvat. Verificați baza de date și încercați din nou.', LINK_STORAGE_UNAVAILABLE: 'Stocarea linkurilor nu este disponibilă.', CSRF_INVALID: 'Sesiunea a expirat. Reîncărcați pagina.', CREATOR_ACCESS_REQUIRED: 'Este necesar accesul activ de creator.' },
        deleteLink: 'Șterge', deleteConfirm: 'Ștergeți linkul? Nu va mai funcționa, iar istoricul comenzilor și accesărilor va fi păstrat.',
        actionFailed: 'Acțiunea nu a putut fi finalizată.',
        types: { product: 'Produs', category: 'Categorie', brand: 'Brand', homepage: 'Pagina principală' },
        statuses: { active: 'Activ', revoked: 'Revocat', inactive: 'Inactiv' },
    } : {
        loading: 'Загружаем…', empty: 'Данных пока нет.', unavailable: 'Данные сейчас недоступны.',
        linksUnavailable: 'Ссылки сейчас недоступны.',
        created: 'Ссылка создана.',
        createFailed: 'Не удалось создать ссылку.', copied: 'Скопировано', open: 'Открыть', copyLink: 'Копировать',
        qrTitle: 'QR-код ссылки', downloadPng: 'Скачать QR-код', qrCopy: 'Скопировать ссылку', qrAction: 'Показать QR-код', close: 'Закрыть', destination: 'Целевая страница',
        linkErrors: { INVALID_LINK_INPUT: 'Проверьте адрес: укажите страницу Vizaje-Nica на русском или румынском языке.', LINK_CREATE_FAILED: 'Не удалось сохранить ссылку. Проверьте базу данных и попробуйте ещё раз.', LINK_STORAGE_UNAVAILABLE: 'Хранилище ссылок недоступно.', CSRF_INVALID: 'Сессия истекла. Обновите страницу.', CREATOR_ACCESS_REQUIRED: 'Нужен активный доступ к кабинету креатора.' },
        deleteLink: 'Удалить', deleteConfirm: 'Удалить ссылку? Она перестанет работать, а история переходов и заказов сохранится.',
        actionFailed: 'Не удалось выполнить действие.',
        types: { product: 'Товар', category: 'Категория', brand: 'Бренд', homepage: 'Главная' },
        statuses: { active: 'Активна', revoked: 'Отозвана', inactive: 'Неактивна' },
    };

    const widget = document.querySelector('[data-creator-link-widget]');
    const dialog = widget && widget.querySelector('[data-creator-widget-dialog]');
    const backdrop = widget && widget.querySelector('[data-creator-widget-backdrop]');
    const closeButton = widget && widget.querySelector('[data-creator-widget-close]');
    const accountRoot = document.querySelector('[data-creator-dashboard-root]');
    const roots = [accountRoot, widget].filter(Boolean);
    let qrModal;
    let qrTrigger;
    let widgetCloseTimer;

    function setMessage(node, text, error) {
        if (!node) return;
        node.textContent = text || '';
        node.classList.toggle('creator-account__state--error', Boolean(error));
    }

    function csrf(root) {
        return root ? (root.getAttribute('data-csrf-token') || '') : '';
    }

    async function postForm(url, fields, token) {
        const body = new URLSearchParams(fields);
        body.set('csrfToken', token || '');
        const response = await fetch(url, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'Accept': 'application/json' },
            body,
        });
        const result = await response.json();
        if (!response.ok || !result || result.ok !== true) throw new Error((result && result.code) || 'request_failed');
        return result;
    }

    function bindSheetSwipe(sheet, handle, onClose) {
        let drag = null;
        let dragged = false;
        handle.addEventListener('click', event => {
            if (!dragged || event.detail === 0) return;
            event.stopImmediatePropagation();
        }, true);
        handle.addEventListener('pointerdown', event => {
            if (!event.isPrimary || event.button !== 0) return;
            dragged = false;
            drag = { id: event.pointerId, startY: event.clientY, distance: 0 };
            handle.setPointerCapture(event.pointerId);
            sheet.classList.add('is-dragging');
        });
        handle.addEventListener('pointermove', event => {
            if (!drag || drag.id !== event.pointerId) return;
            drag.distance = Math.max(0, event.clientY - drag.startY);
            if (drag.distance > 8) dragged = true;
            sheet.style.setProperty('--creator-sheet-drag-y', drag.distance + 'px');
        });
        const finishDrag = event => {
            if (!drag || drag.id !== event.pointerId) return;
            const distance = drag.distance;
            drag = null;
            sheet.classList.remove('is-dragging');
            if (event.type === 'pointerup' && distance >= 80) {
                sheet.classList.add('is-swipe-closing');
                onClose();
            }
            sheet.style.removeProperty('--creator-sheet-drag-y');
        };
        handle.addEventListener('pointerup', finishDrag);
        handle.addEventListener('pointercancel', finishDrag);
        handle.addEventListener('lostpointercapture', finishDrag);
    }

    function ensureQrModal() {
        if (qrModal) return qrModal;
        qrModal = document.createElement('div');
        qrModal.className = 'creator-qr-modal';
        qrModal.hidden = true;
        qrModal.innerHTML = '<div class="creator-qr-modal__backdrop" data-qr-close aria-hidden="true"></div>'
            + '<section class="creator-qr-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="creator-qr-title" tabindex="-1">'
            + '<button class="creator-qr-modal__handle" type="button" data-qr-close></button>'
            + '<button class="creator-qr-modal__close" type="button" data-qr-close><img src="/app/img/account/creator-qr-close.svg" width="20" height="20" alt=""></button>'
            + '<header class="creator-qr-modal__header"><h2 id="creator-qr-title"></h2><p data-qr-name></p><a class="creator-qr-modal__url" data-qr-url target="_blank" rel="noopener noreferrer"></a></header>'
            + '<div class="creator-qr-modal__image" data-qr-image role="img"></div>'
            + '<footer class="creator-qr-modal__actions"><button type="button" data-qr-download></button>'
            + '<button type="button" data-qr-copy data-creator-copy></button></footer></section>';
        document.body.appendChild(qrModal);
        qrModal.querySelectorAll('[data-qr-close]').forEach((button) => {
            button.setAttribute('aria-label', copy.close);
            button.addEventListener('click', hideQrModal);
        });
        bindSheetSwipe(qrModal.querySelector('.creator-qr-modal__dialog'), qrModal.querySelector('.creator-qr-modal__handle'), hideQrModal);
        qrModal.querySelector('[data-qr-download]').addEventListener('click', () => {
            const image = qrModal.querySelector('[data-qr-image] canvas, [data-qr-image] img');
            if (!image) return;
            const size = image.tagName === 'CANVAS' ? image.width : image.naturalWidth;
            if (!size) return;
            const padding = Math.ceil(size / 5);
            const png = document.createElement('canvas');
            png.width = png.height = size + padding * 2;
            const context = png.getContext('2d');
            if (!context) return;
            context.fillStyle = '#fff';
            context.fillRect(0, 0, png.width, png.height);
            context.drawImage(image, padding, padding, size, size);
            const anchor = document.createElement('a');
            anchor.href = png.toDataURL('image/png');
            anchor.download = 'vizaje-creator-link-qr.png';
            document.body.appendChild(anchor);
            anchor.click();
            anchor.remove();
        });
        document.addEventListener('keydown', event => {
            if (!qrModal.classList.contains('is-open')) return;
            if (event.key === 'Escape') {
                hideQrModal();
                return;
            }
            if (event.key !== 'Tab') return;
            const focusable = Array.from(qrModal.querySelectorAll('button, a[href]')).filter(node => node.getClientRects().length);
            if (!focusable.length) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && (document.activeElement === first || !focusable.includes(document.activeElement))) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && (document.activeElement === last || !focusable.includes(document.activeElement))) {
                event.preventDefault();
                first.focus();
            }
        });
        return qrModal;
    }

    function hideQrModal() {
        if (!qrModal || !qrTrigger) return;
        qrModal.classList.remove('is-open');
        document.documentElement.classList.remove('creator-qr-open');
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const mobileSheet = window.matchMedia('(max-width: 767px)').matches;
        const closeDuration = reducedMotion ? 0 : (mobileSheet ? 620 : 180);
        window.setTimeout(() => {
            if (!qrTrigger) qrModal.hidden = true;
        }, closeDuration);
        if (qrTrigger?.isConnected) qrTrigger.focus();
        qrTrigger = null;
    }

    function closeCreatorWidget() {
        if (!widget || !dialog || dialog.hidden) return;
        dialog.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        document.documentElement.classList.remove('creator-widget-open');
        const trigger = widget.querySelector('[data-creator-widget-open]');
        const duration = getComputedStyle(dialog).transitionDuration;
        const closeDuration = parseFloat(duration) * (duration.endsWith('ms') ? 1 : 1000);
        window.clearTimeout(widgetCloseTimer);
        widgetCloseTimer = window.setTimeout(() => {
            if (dialog.classList.contains('is-open')) return;
            dialog.hidden = true;
            backdrop.hidden = true;
            if (trigger && !widget.hidden) trigger.focus();
        }, closeDuration);
    }

    function showQrModal(link) {
        if (!window.QRCode || !link || !allowedStoreUrl(link.short_url)) return;
        const modal = ensureQrModal();
        const url = new URL(link.short_url, window.location.origin).href;
        modal.querySelector('#creator-qr-title').textContent = copy.qrTitle;
        const name = modal.querySelector('[data-qr-name]');
        name.textContent = link.title || '';
        name.hidden = !name.textContent;
        modal.querySelector('[data-qr-download]').textContent = copy.downloadPng;
        const copyButton = modal.querySelector('[data-qr-copy]');
        copyButton.textContent = copy.qrCopy;
        copyButton.dataset.creatorCopy = url;
        const urlNode = modal.querySelector('[data-qr-url]');
        urlNode.href = url;
        urlNode.textContent = url;
        const image = modal.querySelector('[data-qr-image]');
        image.setAttribute('aria-label', copy.qrTitle);
        image.replaceChildren();
        new window.QRCode(image, { text: url, width: 280, height: 280, colorDark: '#111111', colorLight: '#ffffff', correctLevel: window.QRCode.CorrectLevel.M });
        qrTrigger = document.activeElement;
        modal.querySelector('.creator-qr-modal__dialog').classList.remove('is-swipe-closing');
        modal.hidden = false;
        document.documentElement.classList.add('creator-qr-open');
        requestAnimationFrame(() => {
            if (!qrTrigger) return;
            modal.classList.add('is-open');
            modal.querySelector('.creator-qr-modal__dialog').focus();
        });
    }

    function linkErrorMessage(error) {
        return copy.linkErrors[error && error.message] || copy.createFailed;
    }

    function allowedStoreUrl(value) {
        if (typeof value === 'string' && /^\/r\/[A-Za-z0-9_-]{12}$/.test(value)) return true;
        try {
            const url = new URL(value);
            if (url.origin === window.location.origin && (/^\/(ru|ro)(\/|$)/.test(url.pathname)
                || /^\/r\/[A-Za-z0-9_-]{12}$/.test(url.pathname))
                && !url.username && !url.password && !url.hash) return true;
            const hosts = ['vizaje-nica.com', 'www.vizaje-nica.com', 'dev.vizaje-nica.com'];
            const local = url.hostname === 'vizaje-nica.local' || url.hostname === 'localhost';
            return (url.protocol === 'https:' && hosts.includes(url.hostname) && !url.port)
                || (url.protocol === 'http:' && local && (!url.port || url.port === '80'));
        } catch (_) { return false; }
    }

    function fullShortUrl(shortUrl) {
        return new URL(shortUrl, window.location.origin).href;
    }

    function appendDestination(container, targetUrl) {
        if (!targetUrl || !allowedStoreUrl(targetUrl)) return;
        const line = document.createElement('small');
        line.className = 'creator-account__link-destination';
        line.append(document.createTextNode(copy.destination + ': '));
        const destination = document.createElement('a');
        destination.href = targetUrl;
        destination.target = '_blank';
        destination.rel = 'noopener noreferrer';
        destination.textContent = targetUrl;
        line.appendChild(destination);
        container.appendChild(line);
    }

    function makeUuid() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') return window.crypto.randomUUID();
        const bytes = new Uint8Array(16);
        window.crypto.getRandomValues(bytes);
        bytes[6] = (bytes[6] & 15) | 64;
        bytes[8] = (bytes[8] & 63) | 128;
        const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
        return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
    }

    function setLinkPane(root, state) {
        const table = root.querySelector('[data-creator-links-table]');
        if (table) table.hidden = state !== 'available';
        root.querySelectorAll('[data-creator-links-pane]').forEach((pane) => {
            pane.hidden = pane.getAttribute('data-creator-links-pane') !== state;
        });
        const widgetState = root.querySelector('[data-widget-links-state]');
        if (widgetState) {
            widgetState.hidden = state !== 'error';
            widgetState.textContent = copy.linksUnavailable;
        }
    }

    function renderSafeLinkList(container, links) {
        if (!container) return;
        container.replaceChildren();
        links.forEach((link) => {
            if (!link || !allowedStoreUrl(link.short_url)) return;
            const absoluteShortUrl = fullShortUrl(link.short_url);
            const row = document.createElement('article');
            row.className = 'creator-account__link-card';
            const heading = document.createElement('div'); heading.className = 'creator-account__link-card-heading';
            const identity = document.createElement('div'); identity.className = 'creator-account__link-card-identity';
            const type = document.createElement('span'); type.className = 'creator-account__link-type'; type.textContent = copy.types[link.type] || link.type;
            const title = document.createElement('strong'); title.textContent = link.title || copy.types[link.type] || link.type;
            const status = document.createElement('span'); status.className = 'creator-account__link-status'; status.textContent = copy.statuses[link.status] || link.status || '—';
            identity.append(title, type);
            heading.append(identity, status);
            const destination = document.createElement('div'); destination.className = 'creator-account__link-card-destination';
            const urlLabel = document.createElement('span'); urlLabel.textContent = locale === 'ro' ? 'Link scurt' : 'Короткая ссылка';
            const anchor = document.createElement('a');
            anchor.href = absoluteShortUrl;
            anchor.target = '_blank';
            anchor.rel = 'noopener noreferrer';
            anchor.textContent = absoluteShortUrl;
            destination.append(urlLabel, anchor);
            appendDestination(destination, link.target_url);
            const metrics = document.createElement('div'); metrics.className = 'creator-account__link-card-metrics';
            const addMetric = (label, value) => {
                const item = document.createElement('div'); item.className = 'creator-account__link-metric';
                const caption = document.createElement('span'); caption.textContent = label;
                const amount = document.createElement('strong'); amount.textContent = String(value);
                item.append(caption, amount); metrics.appendChild(item);
            };
            addMetric(locale === 'ro' ? 'Accesări' : 'Переходы', Number.isFinite(Number(link.clicks)) ? Number(link.clicks) : 0);
            addMetric(locale === 'ro' ? 'Cumpărături' : 'Покупки', Number.isFinite(Number(link.orders)) ? Number(link.orders) : 0);
            const created = document.createElement('span'); created.className = 'creator-account__link-created';
            created.textContent = `${link.locale === 'ro' ? 'RO' : 'RU'} · ${link.created_at || '—'}`;
            const actions = document.createElement('div'); actions.className = 'creator-account__link-actions';
            const open = document.createElement('a'); open.href = absoluteShortUrl; open.target = '_blank'; open.rel = 'noopener noreferrer'; open.textContent = copy.open;
            const copyButton = document.createElement('button'); copyButton.type = 'button'; copyButton.textContent = copy.copyLink; copyButton.setAttribute('data-creator-copy', absoluteShortUrl);
            const qrButton = makeQrButton(absoluteShortUrl);
            qrButton.textContent = locale === 'ro' ? 'Cod QR' : 'QR-код';
            qrButton.dataset.creatorQrTitle = title.textContent;
            actions.append(open, document.createTextNode(' '), copyButton, document.createTextNode(' '), qrButton);
            if (link.id && link.status !== 'revoked' && !link.is_global) {
                const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'creator-account__link-delete'; remove.textContent = copy.deleteLink;
                remove.setAttribute('data-creator-delete', link.id);
                actions.appendChild(remove);
            }
            row.append(heading, destination, metrics, created, actions);
            container.appendChild(row);
        });
    }

    function makeQrButton(shortUrl) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'creator-account__qr-button';
        button.setAttribute('data-creator-qr', shortUrl);
        button.setAttribute('aria-label', copy.qrAction);
        button.title = copy.qrAction;
        button.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h3v3h-3zM19 14h2v2h-2zM19 19h2v2h-2zM14 19h2v2h-2zM17 17h2v2h-2z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M5.5 5.5h2v2h-2zM16.5 5.5h2v2h-2zM5.5 16.5h2v2h-2z" fill="currentColor"/></svg>';
        return button;
    }

    function updateDashboardUi(root, result) {
        root.setAttribute('data-can-create-links', result.canCreateLinks ? '1' : '0');
        root.querySelectorAll('[data-creator-link-submit]').forEach((button) => {
            button.disabled = !result.canCreateLinks;
        });
        showGlobalLink(root, result.globalLink, result.canCreateGlobalLink);
    }

    function showGlobalLink(root, link, canCreate) {
        const create = root.querySelector('[data-creator-create-global]');
        if (!create) return;
        const anchor = root.querySelector('[data-creator-global-url]');
        const copyButton = root.querySelector('[data-creator-global-copy]');
        const url = link && allowedStoreUrl(link.short_url) ? fullShortUrl(link.short_url) : '';
        create.hidden = Boolean(url);
        create.disabled = !canCreate;
        anchor.hidden = !url;
        copyButton.hidden = !url;
        if (url) {
            anchor.href = url;
            anchor.textContent = url;
            copyButton.dataset.creatorCopy = url;
        }
    }

    async function loadDashboard(root) {
        if (!root || root.getAttribute('data-dashboard-loading') === '1') return;
        root.setAttribute('data-dashboard-loading', '1');
        setLinkPane(root, 'loading');
        try {
            const response = await fetch(root.getAttribute('data-dashboard-url') || '/account/creator-link/dashboard', {
                credentials: 'same-origin', headers: { 'Accept': 'application/json' }, cache: 'no-store',
            });
            const result = await response.json();
            if (!response.ok || !result || result.ok !== true) throw new Error('dashboard_unavailable');
            updateDashboardUi(root, result);
            if (result.linksAvailable && Array.isArray(result.links)) {
                const rows = root.querySelector('[data-creator-links]');
                if (rows) {
                    renderSafeLinkList(rows, result.links);
                    setLinkPane(root, result.links.length ? 'available' : 'empty');
                }
            } else {
                setLinkPane(root, 'error');
            }
        } catch (_) {
            updateDashboardUi(root, { canCreateLinks: false });
            setLinkPane(root, 'error');
        } finally {
            root.removeAttribute('data-dashboard-loading');
        }
    }

    roots.forEach((root) => {
        const createGlobal = root.querySelector('[data-creator-create-global]');
        createGlobal?.addEventListener('click', async () => {
            const message = root.querySelector('[data-creator-global-status]');
            createGlobal.disabled = true;
            setMessage(message, copy.loading, false);
            try {
                const result = await postForm('/account/creator-link/global', { locale }, csrf(root));
                showGlobalLink(root, result.link, true);
                setMessage(message, copy.created, false);
                await loadDashboard(root);
            } catch (error) {
                createGlobal.disabled = false;
                setMessage(message, linkErrorMessage(error), true);
            }
        });
        root.querySelectorAll('[data-creator-link-form]').forEach((form) => {
            const targetInput = form.querySelector('[data-creator-link-target]');
            const preview = form.querySelector('[data-creator-link-preview]');
            if (targetInput && preview) {
                const updatePreview = () => { preview.textContent = targetInput.value || '—'; };
                targetInput.addEventListener('input', updatePreview);
                updatePreview();
            }
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const submit = form.querySelector('[data-creator-link-submit]');
                const message = form.querySelector('[data-creator-create-message]');
                if (!submit || submit.disabled) return;
                submit.disabled = true;
                setMessage(message, copy.loading, false);
                const linkFields = {
                    targetUrl: form.querySelector('[data-creator-link-target]')?.value || '',
                    label: form.querySelector('[data-creator-link-title]')?.value || '',
                };
                const payloadFingerprint = JSON.stringify(linkFields);
                if (form.dataset.idempotencyPayload !== payloadFingerprint || !form.dataset.idempotencyKey) {
                    form.dataset.idempotencyKey = makeUuid();
                    form.dataset.idempotencyPayload = payloadFingerprint;
                }
                const editableFields = Array.from(form.querySelectorAll('input, select'));
                editableFields.forEach((field) => { field.disabled = true; });
                try {
                    const result = await postForm(form.getAttribute('data-create-url') || root.getAttribute('data-create-url') || '/account/creator-link/create', {
                        idempotencyKey: form.dataset.idempotencyKey,
                        ...linkFields,
                    }, form.getAttribute('data-csrf-token') || csrf(root));
                    setMessage(message, copy.created, false);
                    const link = result.link;
                    if (link && allowedStoreUrl(link.short_url)) {
                        const absoluteShortUrl = fullShortUrl(link.short_url);
                        const target = document.createElement('a');
                        target.href = absoluteShortUrl; target.target = '_blank'; target.rel = 'noopener noreferrer'; target.textContent = absoluteShortUrl;
                        message.replaceChildren(document.createTextNode(copy.created + ' '), target);
                        appendDestination(message, link.target_url);
                        showQrModal(link);
                    }
                    const title = form.querySelector('[data-creator-link-title]'); if (title) title.value = '';
                    delete form.dataset.idempotencyKey;
                    delete form.dataset.idempotencyPayload;
                    await loadDashboard(root);
                } catch (error) {
                    setMessage(message, linkErrorMessage(error), true);
                } finally {
                    editableFields.forEach((field) => { field.disabled = false; });
                    const canCreate = root.getAttribute('data-can-create-links') === '1';
                    submit.disabled = !canCreate;
                }
            });
        });


        root.addEventListener('click', async (event) => {
            const qrButton = event.target.closest('[data-creator-qr]');
            if (qrButton && root.contains(qrButton)) {
                showQrModal({ short_url: qrButton.dataset.creatorQr, title: qrButton.dataset.creatorQrTitle });
                return;
            }
            const button = event.target.closest('[data-creator-delete]');
            if (button && root.contains(button)) {
                if (!window.confirm(copy.deleteConfirm)) return;
                button.disabled = true;
                try {
                    const prefix = root.getAttribute('data-revoke-prefix') || '/account/creator-link/revoke/';
                    await postForm(prefix + encodeURIComponent(button.getAttribute('data-creator-delete')), {}, csrf(root));
                    await loadDashboard(root);
                } catch (_) { button.disabled = false; setMessage(root.querySelector('[data-creator-action-message]'), copy.actionFailed, true); }
            }
        });
    });

    document.querySelectorAll('[data-payout-dialog]').forEach(payout => {
        const opener = payout.parentElement.querySelector('[data-payout-open]');
        const fullAmount = payout.querySelector('[value="all"][data-payout-mode]');
        const partialAmount = payout.querySelector('[value="custom"][data-payout-mode]');
        const amount = payout.querySelector('[data-payout-amount]');
        const range = payout.querySelector('[data-payout-range]');
        const selected = payout.querySelector('[data-payout-selected]');
        const slider = payout.querySelector('[data-payout-slider]');
        const title = payout.querySelector('h2');
        const formatter = new Intl.NumberFormat(locale === 'ro' ? 'ro-MD' : 'ru-MD', {
            minimumFractionDigits: 2, maximumFractionDigits: 2,
        });

        const syncAmount = () => {
            slider.hidden = !partialAmount.checked;
            amount.value = partialAmount.checked ? range.value : range.max;
            selected.value = formatter.format(Number(amount.value)) + ' MDL';
        };

        const close = () => payout.close();
        opener.addEventListener('click', () => {
            payout.classList.remove('is-swipe-closing');
            fullAmount.checked = true;
            range.value = range.max;
            syncAmount();
            payout.showModal();
            document.documentElement.classList.add('creator-payout-open');
            title.focus();
        });
        payout.addEventListener('close', () => {
            document.documentElement.classList.remove('creator-payout-open');
            opener.focus();
        });
        payout.addEventListener('click', event => {
            if (event.target === payout) {
                const bounds = payout.getBoundingClientRect();
                if (event.clientX < bounds.left || event.clientX > bounds.right
                    || event.clientY < bounds.top || event.clientY > bounds.bottom) close();
            }
        });
        payout.querySelectorAll('[data-payout-close]').forEach(button => button.addEventListener('click', close));
        bindSheetSwipe(payout, payout.querySelector('.creator-payout__handle'), close);
        fullAmount.addEventListener('change', syncAmount);
        partialAmount.addEventListener('change', syncAmount);
        range.addEventListener('input', syncAmount);
    });

    if (widget && dialog && backdrop && closeButton) {
        const closeWidget = closeCreatorWidget;
        const handle = dialog.querySelector('[data-creator-widget-handle]');
        if (handle) {
            handle.addEventListener('click', closeWidget);
            bindSheetSwipe(dialog, handle, closeWidget);
        }
        document.querySelectorAll('[data-creator-widget-open]').forEach((button) => button.addEventListener('click', (event) => {
            event.preventDefault();
            if (widget.hidden) return;
            window.clearTimeout(widgetCloseTimer);
            dialog.classList.remove('is-swipe-closing');
            dialog.hidden = false; backdrop.hidden = false;
            document.documentElement.classList.add('creator-widget-open');
            // Resolve the offscreen position before applying the open transition.
            dialog.getBoundingClientRect();
            requestAnimationFrame(() => {
                if (!document.documentElement.classList.contains('creator-widget-open')) return;
                dialog.classList.add('is-open');
                backdrop.classList.add('is-open');
            });
            dialog.focus({ preventScroll: true });
            loadDashboard(widget);
        }));
        closeButton.addEventListener('click', closeWidget);
        backdrop.addEventListener('click', closeWidget);
        document.addEventListener('keydown', (event) => {
            if (dialog.hidden || (qrModal && !qrModal.hidden)) return;
            if (event.key === 'Escape') closeWidget();
            if (event.key === 'Tab') {
                const focusable = Array.from(dialog.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled])')).filter((element) => element.offsetParent !== null);
                if (!focusable.length) return;
                const first = focusable[0], last = focusable[focusable.length - 1];
                const outsideControls = !focusable.includes(document.activeElement);
                if (event.shiftKey && (document.activeElement === first || outsideControls)) { event.preventDefault(); last.focus(); }
                else if (!event.shiftKey && (document.activeElement === last || outsideControls)) { event.preventDefault(); first.focus(); }
            }
        });
    }

    const preferenceInputs = Array.from(document.querySelectorAll('[data-creator-preference-toggle]'));
    const preferenceGroups = Array.from(document.querySelectorAll('[data-creator-preferences]'));
    const preferenceText = locale === 'ro'
        ? { saving: 'Se salvează…', saved: 'Setarea a fost salvată.', sessionSaved: 'Setarea este păstrată până la ieșire.', failed: 'Setarea nu a putut fi salvată.' }
        : { saving: 'Сохраняем…', saved: 'Настройка сохранена.', sessionSaved: 'Настройка действует до выхода из аккаунта.', failed: 'Не удалось сохранить настройку.' };
    preferenceInputs.forEach((input) => input.addEventListener('change', async () => {
        const setting = input.getAttribute('data-setting'); if (!setting) return;
        const desired = input.checked;
        const related = preferenceInputs.filter((item) => item.getAttribute('data-setting') === setting);
        const endpoint = preferenceGroups[0] && preferenceGroups[0].getAttribute('data-endpoint') || '/creator/preferences';
        related.forEach((item) => { item.disabled = true; });
        document.querySelectorAll('[data-creator-preferences-status]').forEach((node) => { node.textContent = preferenceText.saving; });
        try {
            const response = await fetch(endpoint, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body: new URLSearchParams({ setting, value: desired ? '1' : '0' }) });
            const result = await response.json();
            if (!response.ok || result.status !== 'ok' || result.setting !== setting || Boolean(result.value) !== desired) throw new Error('preference_failed');
            related.forEach((item) => { item.checked = desired; });
            if (setting === 'widget_enabled' && widget) widget.hidden = !desired;
            const message = result.persistent ? preferenceText.saved : preferenceText.sessionSaved;
            document.querySelectorAll('[data-creator-preferences-status]').forEach((node) => { node.textContent = message; });
        } catch (_) {
            related.forEach((item) => { item.checked = !desired; });
            document.querySelectorAll('[data-creator-preferences-status]').forEach((node) => { node.textContent = preferenceText.failed; });
        } finally { related.forEach((item) => { item.disabled = false; }); }
    }));

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-creator-copy]');
        if (!button) return;
        const value = button.getAttribute('data-creator-copy') || '';
        try {
            if (navigator.clipboard && window.isSecureContext) await navigator.clipboard.writeText(value);
            else {
                const temporary = document.createElement('textarea'); temporary.value = value; temporary.setAttribute('readonly', 'readonly'); temporary.style.position = 'fixed'; temporary.style.opacity = '0'; document.body.appendChild(temporary); temporary.select();
                const copied = document.execCommand('copy'); temporary.remove(); if (!copied) throw new Error('copy_failed');
            }
            const old = button.textContent; button.textContent = copy.copied; window.setTimeout(() => { button.textContent = old; }, 1400);
        } catch (_) { button.textContent = value; }
    });

    if (accountRoot) loadDashboard(accountRoot);
})();
