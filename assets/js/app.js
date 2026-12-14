document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm');
            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Списки-фильтры, которые сразу отправляют форму при выборе (inline onchange запрещён CSP).
    document.querySelectorAll('select[data-autosubmit]').forEach((select) => {
        select.addEventListener('change', () => {
            if (select.form) {
                select.form.submit();
            }
        });
    });

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const baseMeta = document.querySelector('meta[name="base-url"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') || '' : '';
    const baseUrl = baseMeta ? (baseMeta.getAttribute('content') || '').replace(/\/+$/, '') : '';
    const navBadge = document.getElementById('nav-unread-count');

    const updateNavBadge = (count) => {
        if (!navBadge) {
            return;
        }
        const n = Number(count) || 0;
        navBadge.textContent = String(n);
        if (n <= 0) {
            navBadge.classList.add('hidden');
        } else {
            navBadge.classList.remove('hidden');
        }
    };

    document.querySelectorAll('form[data-ajax-action]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            if (!window.fetch || !csrfToken) {
                return;
            }
            event.preventDefault();

            const action = form.getAttribute('data-ajax-action') || '';
            const id = form.getAttribute('data-id') || '';
            const body = new URLSearchParams();
            body.set('action', action);
            if (id) {
                body.set('id', id);
            }

            try {
                const res = await fetch(`${baseUrl}/api/notifications.php`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: body.toString(),
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    form.submit();
                    return;
                }

                updateNavBadge(data.unread_count);

                if (action === 'mark_read') {
                    const card = form.closest('[data-notification-id]');
                    if (card) {
                        card.classList.remove('notification-unread');
                        const badge = card.querySelector('.notif-badge');
                        if (badge) {
                            badge.remove();
                        }
                        form.remove();
                    }
                } else if (action === 'mark_all_read') {
                    document.querySelectorAll('[data-notification-id]').forEach((card) => {
                        card.classList.remove('notification-unread');
                        const badge = card.querySelector('.notif-badge');
                        if (badge) {
                            badge.remove();
                        }
                        const readForm = card.querySelector('form[data-ajax-action="mark_read"]');
                        if (readForm) {
                            readForm.remove();
                        }
                    });
                } else if (action === 'delete') {
                    const card = form.closest('[data-notification-id]');
                    if (card) {
                        card.remove();
                    }
                }
            } catch (_err) {
                form.submit();
            }
        });
    });
});
