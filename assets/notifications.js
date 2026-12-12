document.addEventListener('DOMContentLoaded', function () {

    const toggle = document.getElementById(
        'notificationToggle'
    );

    const dropdown = document.getElementById(
        'notificationDropdown'
    );

    const count = document.getElementById(
        'notificationCount'
    );

    const list = document.getElementById(
        'notificationList'
    );

    const markAll = document.getElementById(
        'markAllRead'
    );

    if (!toggle || !dropdown || !count ||
        !list || !markAll) return;

    const api = 'api/notification_api.php';

    let csrfToken = '';
    let loading = false;
    let updating = false;

    // FETCH NOTIFICATIONS

    async function loadNotifications() {

        if (loading || updating) return;

        loading = true;

        try {

            const response = await fetch(api, {
                cache: 'no-store',
                credentials: 'same-origin'
            });

            const data = await response.json();

            if (!response.ok ||
                data.status !== 'success') {
                throw new Error('Unable to load notifications.');
            }

            csrfToken = data.csrf_token;

            count.textContent =
                data.unread > 99 ? '99+' : data.unread;

            count.hidden = data.unread === 0;

            renderNotifications(data.notifications);

        } catch (error) {

            console.error(error);

            list.textContent =
                'Unable to load notifications.';

        } finally {

            loading = false;

        }
    }

    // NOTIFICATION ICONS

    function getIcon(type) {

        const icons = {
            approved: 'file-check',
            processing: 'clock',
            scheduled: 'calendar-days',
            released: 'package-check',
            claimed: 'circle-check',
            general: 'bell-ring'
        };

        return icons[type] || 'bell';
    }

    // DISPLAY NOTIFICATIONS

    function renderNotifications(notifications) {

        list.replaceChildren();

        if (notifications.length === 0) {

            const empty = document.createElement('p');

            empty.className = 'notification-empty';
            empty.textContent = 'No notifications yet.';

            list.appendChild(empty);

            return;
        }

        notifications.forEach(function (item) {

            const row = document.createElement('button');

            row.type = 'button';
            row.className = 'notification-item';

            if (Number(item.is_read) === 0) {
                row.classList.add('unread');
            }

            const iconBox = document.createElement('div');

            iconBox.className = 'notification-icon';

            const icon = document.createElement('i');

            icon.setAttribute(
                'data-lucide',
                getIcon(item.notification_type)
            );

            iconBox.appendChild(icon);

            const content = document.createElement('div');

            content.className = 'notification-content';

            const title = document.createElement('h4');
            title.textContent = item.title;

            const message = document.createElement('p');
            message.textContent = item.message;

            const date = document.createElement('small');
            date.textContent = item.datecreated;

            content.append(title, message, date);

            row.append(iconBox, content);

            if (Number(item.is_read) === 0) {

                const dot = document.createElement('span');

                dot.className = 'notification-dot';

                row.appendChild(dot);

            }

            row.addEventListener('click', function () {

                updateNotification(
                    'mark_read',
                    item.notificationid
                );

            });

            list.appendChild(row);

        });

        if (window.lucide) {
            lucide.createIcons();
        }
    }

    // UPDATE READ STATUS

    async function updateNotification(action, id = '') {

        if (updating || loading || !csrfToken) return;

        updating = true;

        try {

            const response = await fetch(api, {

                method: 'POST',

                credentials: 'same-origin',

                body: new URLSearchParams({
                    action: action,
                    notificationid: id,
                    csrf_token: csrfToken
                })

            });

            const data = await response.json();

            if (!response.ok ||
                data.status !== 'success') {
                throw new Error('Unable to update notification.');
            }

        } catch (error) {

            console.error(error);
            alert('Unable to update notifications.');

        } finally {

            updating = false;
            loadNotifications();

        }
    }

    // OPEN AND CLOSE DROPDOWN

    toggle.addEventListener('click', function () {

        dropdown.hidden = !dropdown.hidden;

        toggle.setAttribute(
            'aria-expanded',
            String(!dropdown.hidden)
        );

        if (!dropdown.hidden) {
            loadNotifications();
        }

    });

    // MARK ALL AS READ

    markAll.addEventListener('click', function () {

        updateNotification('mark_all_read');

    });

    // CLOSE WHEN CLICKING OUTSIDE

    document.addEventListener('click', function (e) {

        if (!e.target.closest('.notification-wrapper')) {

            dropdown.hidden = true;

            toggle.setAttribute('aria-expanded', 'false');

        }

    });

    document.addEventListener('keydown', function (e) {

        if (e.key === 'Escape' && !dropdown.hidden) {

            dropdown.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
            toggle.focus();

        }

    });

    // INITIAL LOAD

    loadNotifications();

    // AUTOMATIC REFRESH EVERY 10 SECONDS

    setInterval(loadNotifications, 10000);

});