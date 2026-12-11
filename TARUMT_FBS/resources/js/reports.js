// Author: Koh Kai Minn (M4 Payment & Reporting)
import Chart from 'chart.js/auto';

Chart.defaults.font.family = 'Geist';
Chart.defaults.font.size = 13;

function themeColours() {
    const styles = getComputedStyle(document.documentElement);
    const read = (name) => styles.getPropertyValue(name).trim();

    return {
        accent: read('--fbs-accent'),
        danger: read('--fbs-danger'),
        border: read('--fbs-border'),
        muted: read('--fbs-muted'),
    };
}

function byDescending(values) {
    return values.map((value, index) => index).sort((a, b) => values[b] - values[a]);
}

function pick(list, order) {
    return order.map((index) => list[index]);
}

const specs = {
    category(data, colours) {
        return {
            labels: data.labels,
            datasets: [{ label: 'Net revenue (RM)', data: data.values, backgroundColor: colours.accent }],
            axisTitle: 'Net revenue (RM)',
            tick: (value) => value,
            tooltip: (item) => 'RM' + item.parsed.x.toFixed(2),
        };
    },
    usage(data, colours) {
        const order = byDescending(data.hours);

        return {
            labels: pick(data.labels, order),
            datasets: [
                { label: 'Bookings', data: pick(data.bookings, order), backgroundColor: colours.accent },
                { label: 'Booked hours', data: pick(data.hours, order), backgroundColor: colours.muted },
            ],
            axisTitle: 'Bookings and booked hours',
            tick: (value) => value,
            tooltip: (item) => item.dataset.label + ': ' + item.parsed.x,
        };
    },
    noshow(data, colours) {
        const order = byDescending(data.rates);

        return {
            labels: pick(data.labels, order),
            datasets: [{ label: 'No-show rate (%)', data: pick(data.rates, order), backgroundColor: colours.danger }],
            axisTitle: 'No-show rate (%)',
            tick: (value) => value + '%',
            tooltip: (item) => item.parsed.x.toFixed(1) + '%',
        };
    },
};

function draw(canvas, colours) {
    const spec = specs[canvas.dataset.reportChart](JSON.parse(canvas.dataset.chart), colours);
    const text = { color: colours.muted };

    return new Chart(canvas, {
        type: 'bar',
        data: { labels: spec.labels, datasets: spec.datasets },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            datasets: { bar: { borderRadius: 4, maxBarThickness: 22 } },
            plugins: {
                legend: {
                    display: spec.datasets.length > 1,
                    align: 'start',
                    labels: { ...text, boxWidth: 10, boxHeight: 10, useBorderRadius: true, borderRadius: 2 },
                },
                tooltip: { callbacks: { label: spec.tooltip } },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    title: { display: true, text: spec.axisTitle, ...text },
                    grid: { color: colours.border },
                    border: { display: false },
                    ticks: { ...text, maxTicksLimit: 6, callback: spec.tick },
                },
                y: {
                    grid: { display: false },
                    border: { color: colours.border },
                    ticks: { ...text, autoSkip: false },
                },
            },
        },
    });
}

const canvases = document.querySelectorAll('canvas[data-report-chart]');
let charts = [];

function drawAll() {
    const colours = themeColours();
    charts.forEach((chart) => chart.destroy());
    charts = Array.from(canvases, (canvas) => draw(canvas, colours));
}

if (canvases.length) {
    document.fonts.ready.then(drawAll);
}

let drawnTheme = document.documentElement.getAttribute('data-bs-theme');

new MutationObserver(() => {
    const theme = document.documentElement.getAttribute('data-bs-theme');
    if (theme === drawnTheme) {
        return;
    }
    drawnTheme = theme;
    if (charts.length) {
        drawAll();
    }
}).observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme'] });
