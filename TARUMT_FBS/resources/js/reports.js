// Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.11 Reports dashboard: revenue charts (Chart.js)
// Loaded only on payment/admin/reports.blade.php with @vite('resources/js/reports.js').
// The numbers come from the page: <canvas data-labels="[...]" data-values="[...]"> (revenue per day and per category).
import Chart from 'chart.js/auto';

// Night Court theme colours (same as resources/scss/theme.scss)
const lime = '#C8F031';
const border = '#262B33';
const muted = '#A9B0BA';

const canvas = document.getElementById('revenue-chart');

if (canvas) {
    const days = JSON.parse(canvas.dataset.labels);
    const revenue = JSON.parse(canvas.dataset.values);

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: days.map((day) => day + ' Nov'),
            datasets: [{
                label: 'Revenue (RM)',
                data: revenue,
                borderColor: lime,
                borderWidth: 2,
                backgroundColor: 'rgba(200, 240, 49, 0.08)', // lime, very faint fill under the line
                fill: true,
                pointRadius: 0,        // no dots, just the line
                pointHoverRadius: 4,
                tension: 0,            // straight lines like the Figma frame
            }],
        },
        options: {
            maintainAspectRatio: false, // fill the .ratio box around the canvas
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: { label: (item) => 'RM' + item.parsed.y.toFixed(2) },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { color: border },
                    ticks: {
                        color: muted,
                        font: { family: 'Geist Mono' },
                        maxRotation: 0,
                        autoSkip: false, // we pick the labels ourselves below
                        align: 'inner',  // keep the first and last label inside the chart on phones
                        // only label 1, 8, 15 and the last day so the axis stays readable
                        callback: (value, index) => ([0, 7, 14, days.length - 1].includes(index) ? days[index] + ' Nov' : ''),
                    },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: border },
                    border: { display: false },
                    ticks: { display: false, maxTicksLimit: 4 }, // no numbers (the key numbers row has totals), 4 grid lines
                },
            },
        },
    });
}

// ---- Revenue per category: horizontal bar chart ----
const categoryCanvas = document.getElementById('category-chart');

if (categoryCanvas) {
    const categories = JSON.parse(categoryCanvas.dataset.labels);
    const amounts = JSON.parse(categoryCanvas.dataset.values);

    // Wait for the web fonts first. Chart.js measures the category names once, and a late font made "Discussion Room" wider than its space.
    document.fonts.ready.then(() => new Chart(categoryCanvas, {
        type: 'bar',
        data: {
            labels: categories,
            datasets: [{
                label: 'Revenue (RM)',
                data: amounts,
                // the biggest category (first) is lime, the others a faint light grey
                backgroundColor: amounts.map((amount, index) => (index === 0 ? lime : 'rgba(243, 245, 247, 0.25)')),
                borderRadius: 4,
                barThickness: 20,
            }],
        },
        options: {
            indexAxis: 'y',             // bars go sideways
            maintainAspectRatio: false, // fill the .ratio box around the canvas
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: { label: (item) => 'RM' + item.parsed.x.toFixed(2) },
                },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { color: border },
                    border: { display: false },
                    ticks: { display: false, maxTicksLimit: 4 }, // no numbers (the table next to the chart has them)
                },
                y: {
                    grid: { display: false },
                    border: { color: border },
                    ticks: { color: muted, font: { family: 'Geist', size: 13 } },
                },
            },
        },
    }));
}
