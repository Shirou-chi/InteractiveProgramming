import Chart from 'chart.js/auto';

function themeColours() {
    const styles = getComputedStyle(document.documentElement);
    const read = (name) => styles.getPropertyValue(name).trim();

    return {
        accent: read('--fbs-accent'),
        border: read('--fbs-border'),
        muted: read('--fbs-muted'),
        accentFill: 'rgba(' + read('--bs-primary-rgb') + ', 0.08)',
        otherBars: 'rgba(' + read('--bs-body-color-rgb') + ', 0.25)',
    };
}

const canvas = document.getElementById('revenue-chart');

function drawRevenueChart(colours) {
    const days = JSON.parse(canvas.dataset.labels);
    const revenue = JSON.parse(canvas.dataset.values);

    return new Chart(canvas, {
        type: 'line',
        data: {
            labels: days.map((day) => day + ' Nov'),
            datasets: [{
                label: 'Revenue (RM)',
                data: revenue,
                borderColor: colours.accent,
                borderWidth: 2,
                backgroundColor: colours.accentFill,
                fill: true,
                pointRadius: 0,
                pointHoverRadius: 4,
                tension: 0,
            }],
        },
        options: {
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: { label: (item) => 'RM' + item.parsed.y.toFixed(2) },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { color: colours.border },
                    ticks: {
                        color: colours.muted,
                        font: { family: 'Geist Mono' },
                        maxRotation: 0,
                        autoSkip: false,
                        align: 'inner',
                        callback: (value, index) => ([0, 7, 14, days.length - 1].includes(index) ? days[index] + ' Nov' : ''),
                    },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: colours.border },
                    border: { display: false },
                    ticks: { display: false, maxTicksLimit: 4 },
                },
            },
        },
    });
}

const categoryCanvas = document.getElementById('category-chart');

function drawCategoryChart(colours) {
    const categories = JSON.parse(categoryCanvas.dataset.labels);
    const amounts = JSON.parse(categoryCanvas.dataset.values);

    return new Chart(categoryCanvas, {
        type: 'bar',
        data: {
            labels: categories,
            datasets: [{
                label: 'Revenue (RM)',
                data: amounts,
                backgroundColor: amounts.map((amount, index) => (index === 0 ? colours.accent : colours.otherBars)),
                borderRadius: 4,
                barThickness: 20,
            }],
        },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: { label: (item) => 'RM' + item.parsed.x.toFixed(2) },
                },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { color: colours.border },
                    border: { display: false },
                    ticks: { display: false, maxTicksLimit: 4 },
                },
                y: {
                    grid: { display: false },
                    border: { color: colours.border },
                    ticks: { color: colours.muted, font: { family: 'Geist', size: 13 } },
                },
            },
        },
    });
}

let revenueChart = null;
let categoryChart = null;

if (canvas) {
    revenueChart = drawRevenueChart(themeColours());
}

if (categoryCanvas) {
    document.fonts.ready.then(() => {
        categoryChart = drawCategoryChart(themeColours());
    });
}

let drawnTheme = document.documentElement.getAttribute('data-bs-theme');

new MutationObserver(() => {
    const theme = document.documentElement.getAttribute('data-bs-theme');
    if (theme === drawnTheme) {
        return;
    }
    drawnTheme = theme;
    const colours = themeColours();
    if (revenueChart) {
        revenueChart.destroy();
        revenueChart = drawRevenueChart(colours);
    }
    if (categoryChart) {
        categoryChart.destroy();
        categoryChart = drawCategoryChart(colours);
    }
}).observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme'] });
