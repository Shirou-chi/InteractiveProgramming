import Chart from 'chart.js/auto';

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
                backgroundColor: 'rgba(200, 240, 49, 0.08)',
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
                    border: { color: border },
                    ticks: {
                        color: muted,
                        font: { family: 'Geist Mono' },
                        maxRotation: 0,
                        autoSkip: false,
                        align: 'inner',
                        callback: (value, index) => ([0, 7, 14, days.length - 1].includes(index) ? days[index] + ' Nov' : ''),
                    },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: border },
                    border: { display: false },
                    ticks: { display: false, maxTicksLimit: 4 },
                },
            },
        },
    });
}

const categoryCanvas = document.getElementById('category-chart');

if (categoryCanvas) {
    const categories = JSON.parse(categoryCanvas.dataset.labels);
    const amounts = JSON.parse(categoryCanvas.dataset.values);

    document.fonts.ready.then(() => new Chart(categoryCanvas, {
        type: 'bar',
        data: {
            labels: categories,
            datasets: [{
                label: 'Revenue (RM)',
                data: amounts,
                backgroundColor: amounts.map((amount, index) => (index === 0 ? lime : 'rgba(243, 245, 247, 0.25)')),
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
                    grid: { color: border },
                    border: { display: false },
                    ticks: { display: false, maxTicksLimit: 4 },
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
