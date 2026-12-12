
document.addEventListener("DOMContentLoaded", () => {

    const dataElement = document.getElementById("calendarData");

    if (!dataElement) return;

    const data = JSON.parse(dataElement.textContent);

    const schedules = data.schedules;

    const today = data.today;

    const todayDate = new Date(today + "T00:00:00");

    let currentYear = todayDate.getFullYear();

    let currentMonth = todayDate.getMonth();

    let selectedDate = today;


    const calendarGrid = document.getElementById("calendarGrid");

    const calendarMonth = document.getElementById("calendarMonth");

    const appointmentList = document.getElementById("appointmentList");

    const appointmentCount = document.getElementById("appointmentCount");

    const selectedDateLabel = document.getElementById("selectedDate");


    // GROUP APPOINTMENTS BY DATE

    const scheduleMap = new Map();

    schedules.forEach(schedule => {

        if (!scheduleMap.has(schedule.date)) {

            scheduleMap.set(schedule.date, []);

        }

        scheduleMap.get(schedule.date).push(schedule);

    });


    // FORMAT DATE

    function formatDate(year, month, day) {

        return `${year}-${String(month + 1).padStart(2, "0")}-${String(day).padStart(2, "0")}`;

    }


    // CREATE HTML ELEMENT SAFELY

    function createElement(tag, className, content) {

        const element = document.createElement(tag);

        if (className) {
            element.className = className;
        }

        if (content !== undefined) {
            element.textContent = content;
        }

        return element;

    }


    // RENDER MONTHLY CALENDAR

    function renderCalendar() {

        calendarGrid.replaceChildren();

        const firstDay = new Date(
            currentYear,
            currentMonth,
            1
        ).getDay();

        const daysInMonth = new Date(
            currentYear,
            currentMonth + 1,
            0
        ).getDate();

        calendarMonth.textContent = new Date(
            currentYear,
            currentMonth,
            1
        ).toLocaleDateString("en-US", {

            month: "long",

            year: "numeric"

        });


        // EMPTY CELLS BEFORE FIRST DAY

        for (let i = 0; i < firstDay; i++) {

            const empty = createElement(
                "div",
                "calendar-day calendar-blank"
            );

            calendarGrid.appendChild(empty);

        }


        // CALENDAR DAYS

        for (let day = 1; day <= daysInMonth; day++) {

            const date = formatDate(
                currentYear,
                currentMonth,
                day
            );

            const appointments = scheduleMap.get(date) || [];

            const cell = createElement(
                "button",
                "calendar-day"
            );

            cell.type = "button";

            cell.setAttribute(
                "aria-pressed",
                String(date === selectedDate)
            );

            cell.setAttribute(
                "aria-label",
                `${date}, ${appointments.length} appointments`
            );


            if (date === today) {

                cell.classList.add("calendar-today");

            }

            if (date === selectedDate) {

                cell.classList.add("calendar-selected");

            }


            const number = createElement(
                "span",
                "calendar-day-number",
                day
            );

            cell.appendChild(number);


            if (appointments.length > 0) {

                cell.classList.add("has-appointments");

                const indicators = createElement(
                    "div",
                    "day-indicators"
                );

                const scheduledCount = appointments.filter(
                    item => !item.claimed && !item.overdue
                ).length;

                const claimedCount = appointments.filter(
                    item => item.claimed
                ).length;

                const overdueCount = appointments.filter(
                    item => item.overdue
                ).length;


                if (scheduledCount > 0) {

                    indicators.appendChild(
                        createElement(
                            "span",
                            "day-count scheduled",
                            scheduledCount
                        )
                    );

                }

                if (claimedCount > 0) {

                    indicators.appendChild(
                        createElement(
                            "span",
                            "day-count claimed",
                            claimedCount
                        )
                    );

                }

                if (overdueCount > 0) {

                    indicators.appendChild(
                        createElement(
                            "span",
                            "day-count overdue",
                            overdueCount
                        )
                    );

                }

                cell.appendChild(indicators);

            }


            cell.addEventListener("click", () => {

                selectedDate = date;

                renderCalendar();

                renderAppointments();

                calendarGrid.querySelector(
                    ".calendar-selected"
                )?.focus();

            });

            calendarGrid.appendChild(cell);

        }

    }


    // RENDER SELECTED DATE APPOINTMENTS

    function renderAppointments() {

        appointmentList.replaceChildren();

        const appointments = scheduleMap.get(selectedDate) || [];

        selectedDateLabel.textContent = new Date(
            selectedDate + "T00:00:00"
        ).toLocaleDateString("en-US", {

            weekday: "long",

            month: "long",

            day: "numeric",

            year: "numeric"

        });

        appointmentCount.textContent =
            `${appointments.length} appointment${appointments.length === 1 ? "" : "s"}`;


        // EMPTY STATE

        if (appointments.length === 0) {

            const empty = createElement(
                "div",
                "calendar-empty"
            );

            const icon = createElement("i");

            icon.setAttribute("data-lucide", "calendar-x");

            empty.appendChild(icon);

            empty.appendChild(
                createElement(
                    "h3",
                    "",
                    "No scheduled appointments"
                )
            );

            empty.appendChild(
                createElement(
                    "p",
                    "",
                    "There are no claiming schedules for this date."
                )
            );

            appointmentList.appendChild(empty);

        }


        // APPOINTMENT CARDS

        appointments.forEach(item => {

            const card = createElement(
                "div",
                "appointment-card"
            );

            const header = createElement(
                "div",
                "appointment-card-header"
            );

            const avatar = createElement(
                "div",
                "appointment-avatar"
            );

            const userIcon = createElement("i");

            userIcon.setAttribute(
                "data-lucide",
                "user-round"
            );

            avatar.appendChild(userIcon);

            const details = createElement(
                "div",
                "appointment-details"
            );

            details.appendChild(
                createElement(
                    "h4",
                    "",
                    item.fullname || "Unknown Applicant"
                )
            );

            details.appendChild(
                createElement(
                    "p",
                    "",
                    item.program || "Unspecified Program"
                )
            );

            header.appendChild(avatar);

            header.appendChild(details);

            card.appendChild(header);


            const metadata = createElement(
                "div",
                "appointment-metadata"
            );

            metadata.appendChild(
                createElement(
                    "span",
                    "",
                    `Request #${String(item.id).padStart(4, "0")}`
                )
            );

            let badgeClass = "appointment-status scheduled";

            let badgeText = "Scheduled";

            if (item.claimed) {

                badgeClass = "appointment-status claimed";

                badgeText = "Claimed";

            } else if (item.overdue) {

                badgeClass = "appointment-status overdue";

                badgeText = "Overdue";

            }

            metadata.appendChild(
                createElement(
                    "span",
                    badgeClass,
                    badgeText
                )
            );

            card.appendChild(metadata);


            const status = createElement(
                "p",
                "actual-request-status",
                `Request Status: ${item.status || "Unknown"}`
            );

            card.appendChild(status);


            const manage = createElement(
                "a",
                "appointment-manage",
                "Manage Request"
            );

            manage.href =
                `manage_request.php?id=${encodeURIComponent(item.id)}`;

            const arrow = createElement("i");

            arrow.setAttribute(
                "data-lucide",
                "arrow-right"
            );

            manage.appendChild(arrow);

            card.appendChild(manage);

            appointmentList.appendChild(card);

        });


        if (window.lucide) {

            lucide.createIcons();

        }

    }


    // MONTH NAVIGATION

    function changeMonth(direction) {

        const nextDate = new Date(
            currentYear,
            currentMonth + direction,
            1
        );

        currentYear = nextDate.getFullYear();

        currentMonth = nextDate.getMonth();

        selectedDate = formatDate(
            currentYear,
            currentMonth,
            1
        );

        renderCalendar();

        renderAppointments();

    }


    document.getElementById("prevMonth")
        .addEventListener("click", () => {

            changeMonth(-1);

        });


    document.getElementById("nextMonth")
        .addEventListener("click", () => {

            changeMonth(1);

        });


    document.getElementById("todayButton")
        .addEventListener("click", () => {

            currentYear = todayDate.getFullYear();

            currentMonth = todayDate.getMonth();

            selectedDate = today;

            renderCalendar();

            renderAppointments();

        });


    // INITIAL DISPLAY

    renderCalendar();

    renderAppointments();

});
