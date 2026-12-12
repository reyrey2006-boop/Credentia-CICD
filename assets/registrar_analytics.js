
document.addEventListener("DOMContentLoaded", () => {

    const dataElement = document.getElementById(
        "registrarAnalyticsData"
    );

    if (!dataElement) return;

    function showEmpty(canvas, message) {

        if (!canvas) return;

        canvas.hidden = true;

        const empty = document.createElement("div");

        empty.className = "chart-empty";

        empty.textContent = message;

        canvas.parentElement.appendChild(empty);

    }

    if (typeof Chart === "undefined") {

        document.querySelectorAll(
            ".registrar-analytics-grid canvas"
        ).forEach(canvas => {

            showEmpty(
                canvas,
                "Charts unavailable. Check your internet connection."
            );

        });

        return;

    }

    const data = JSON.parse(dataElement.textContent);

    const colors = {

        purple: "#a855f7",
        lightPurple: "#c084fc",
        yellow: "#fbbf24",
        blue: "#60a5fa",
        green: "#4ade80",
        muted: "#a99bb9",
        grid: "rgba(168, 85, 247, 0.12)"

    };

    Chart.defaults.color = colors.muted;

    Chart.defaults.font.family =
        "'Segoe UI', Arial, sans-serif";

    Chart.defaults.font.size = 12;


    function createBarChart(id, chartData, color) {

        const canvas = document.getElementById(id);

        if (!canvas) return;

        if (!chartData.values.length) {

            showEmpty(canvas, "No records available.");

            return;

        }

        new Chart(canvas, {

            type: "bar",

            data: {

                labels: chartData.labels,

                datasets: [{

                    label: "Requests",

                    data: chartData.values,

                    backgroundColor: color,

                    borderRadius: 6,

                    maxBarThickness: 28

                }]

            },

            options: {

                indexAxis: "y",

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        display: false
                    }

                },

                scales: {

                    x: {

                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        },

                        grid: {
                            color: colors.grid
                        }

                    },

                    y: {

                        grid: {
                            display: false
                        }

                    }

                }

            }

        });

    }


    // MONTHLY REQUEST TREND

    const monthlyCanvas = document.getElementById(
        "monthlyChart"
    );

    if (monthlyCanvas) {

        new Chart(monthlyCanvas, {

            type: "line",

            data: {

                labels: data.monthly.labels,

                datasets: [{

                    label: "Document Requests",

                    data: data.monthly.values,

                    borderColor: colors.lightPurple,

                    backgroundColor:
                        "rgba(168, 85, 247, 0.12)",

                    fill: true,

                    tension: 0.35,

                    borderWidth: 3,

                    pointRadius: 4,

                    pointHoverRadius: 7,

                    pointBackgroundColor:
                        colors.lightPurple

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                interaction: {
                    intersect: false,
                    mode: "index"
                },

                plugins: {

                    legend: {
                        display: false
                    }

                },

                scales: {

                    y: {

                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        },

                        grid: {
                            color: colors.grid
                        }

                    },

                    x: {

                        grid: {
                            display: false
                        }

                    }

                }

            }

        });

    }


    // MOST REQUESTED DOCUMENTS

    createBarChart(

        "documentsChart",

        data.documents,

        colors.purple

    );


    // REQUESTS BY ACADEMIC PROGRAM

    createBarChart(

        "programsChart",

        data.programs,

        colors.lightPurple

    );


    // STATUS DISTRIBUTION

    const statusCanvas = document.getElementById(
        "statusChart"
    );

    if (statusCanvas) {

        const total = data.statuses.values.reduce(
            (sum, value) => sum + value,
            0
        );

        if (total === 0) {

            showEmpty(statusCanvas, "No requests yet.");

        } else {

            new Chart(statusCanvas, {

                type: "doughnut",

                data: {

                    labels: data.statuses.labels,

                    datasets: [{

                        data: data.statuses.values,

                        backgroundColor: [

                            colors.yellow,

                            colors.blue,

                            colors.purple,

                            "#64748b"

                        ],

                        borderWidth: 0,

                        hoverOffset: 8

                    }]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    cutout: "72%",

                    plugins: {

                        legend: {

                            position: "bottom",

                            labels: {

                                usePointStyle: true,

                                padding: 18,

                                boxWidth: 10

                            }

                        }

                    }

                }

            });

        }

    }

});
