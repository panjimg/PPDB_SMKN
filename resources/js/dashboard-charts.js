import Chart from 'chart.js/auto';

const source = document.querySelector('[data-staff-charts]');
if (source) {
    const read = id => JSON.parse(document.getElementById(id).textContent);
    const charts = [
        ['chart-status', read('staff-status-data'), '#1E2A9A'],
        ['chart-majors', read('staff-major-data'), '#D5161D'],
        ['chart-paths', read('staff-path-data'), '#285B42'],
    ];
    charts.forEach(([id, entries, color]) => {
        const canvas = document.getElementById(id);
        if (!canvas) return;
        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: entries.map(entry => entry.label),
                datasets: [{ data: entries.map(entry => entry.total), backgroundColor: color, borderRadius: 0 }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
            },
        });
    });
}
