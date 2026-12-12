<div class="notification-wrapper">

    <button type="button"
            class="notification-toggle"
            id="notificationToggle"
            aria-label="Notifications"
            aria-expanded="false">

        <i data-lucide="bell"></i>

        <span id="notificationCount"
              class="notification-count"
              hidden>0</span>

    </button>

    <div class="notification-dropdown"
         id="notificationDropdown"
         hidden>

        <div class="notification-header">

            <div>
                <h3>Notifications</h3>
                <p>Stay updated with your requests.</p>
            </div>

            <button type="button"
                    id="markAllRead">
                Mark all as read
            </button>

        </div>

        <div id="notificationList"
             class="notification-list"
             aria-live="polite">

            <p class="notification-empty">
                Loading notifications...
            </p>

        </div>

    </div>

</div>