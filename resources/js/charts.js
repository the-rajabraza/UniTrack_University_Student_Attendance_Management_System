import Chart from 'chart.js/auto';
import {
    applyUniTrackChartTheme,
    thresholdReferenceLinePlugin,
    UNITRACK_CHART_COLORS,
} from './charts/theme';

/**
 * Dedicated analytics entrypoint loaded exclusively on dashboard and report
 * views via `@vite(['resources/js/charts.js'])`.
 */
applyUniTrackChartTheme(Chart);
Chart.register(thresholdReferenceLinePlugin);

window.Chart = Chart;
window.UniTrackChartColors = UNITRACK_CHART_COLORS;
window.UniTrackCharts = window.UniTrackCharts || {};

/**
 * Build a Chart.js configuration object from a declarative UniTrack payload.
 *
 * @param {HTMLCanvasElement} canvas
 * @param {Record<string, any>} payload
 */
function buildChartConfig(canvas, payload) {
    const kind = payload.kind || 'bar';
    const labels = Array.isArray(payload.labels) ? payload.labels : [];
    const values = Array.isArray(payload.values) ? payload.values : [];
    const threshold = Number(payload.threshold ?? 75);

    if (kind === 'line') {
        const ctx = canvas.getContext('2d');
        const gradient = ctx ? ctx.createLinearGradient(0, 0, 0, 260) : UNITRACK_CHART_COLORS.brandBlueFillStart;
        if (gradient && typeof gradient.addColorStop === 'function') {
            gradient.addColorStop(0, UNITRACK_CHART_COLORS.brandBlueFillStart);
            gradient.addColorStop(1, UNITRACK_CHART_COLORS.brandBlueFillEnd);
        }

        return {
            type: 'line',
            data: {
                labels,
                datasets: [
                    {
                        label: payload.datasetLabel || 'Attendance %',
                        data: values,
                        borderColor: UNITRACK_CHART_COLORS.brandBlue,
                        backgroundColor: gradient,
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: UNITRACK_CHART_COLORS.skyBlue,
                        pointBorderColor: '#0B1120',
                        pointBorderWidth: 1.5,
                    },
                ],
            },
            options: {
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    unitrackThresholdLine: { enabled: true, value: threshold, label: `${threshold}% Min` },
                    tooltip: {
                        callbacks: {
                            label: (ctxItem) => ` ${ctxItem.dataset.label}: ${Number(ctxItem.parsed.y).toFixed(2)}%`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: UNITRACK_CHART_COLORS.tickLabel, maxRotation: 0, autoSkip: true },
                    },
                    y: {
                        min: 0,
                        max: 100,
                        grid: { color: UNITRACK_CHART_COLORS.gridLine },
                        ticks: {
                            color: UNITRACK_CHART_COLORS.tickLabel,
                            stepSize: 25,
                            callback: (val) => `${val}%`,
                        },
                    },
                },
            },
        };
    }

    if (kind === 'doughnut') {
        const colors = Array.isArray(payload.colors)
            ? payload.colors
            : [
                UNITRACK_CHART_COLORS.present,
                UNITRACK_CHART_COLORS.late,
                UNITRACK_CHART_COLORS.skyBlue,
                UNITRACK_CHART_COLORS.absent,
            ];

        return {
            type: 'doughnut',
            data: {
                labels,
                datasets: [
                    {
                        data: values,
                        backgroundColor: colors,
                        borderColor: '#151F32',
                        borderWidth: 3,
                        hoverOffset: 6,
                    },
                ],
            },
            options: {
                cutout: '66%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { padding: 14, color: '#CBD5E1', font: { size: 12 } },
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctxItem) => {
                                const total = values.reduce((acc, num) => acc + Number(num || 0), 0);
                                const val = Number(ctxItem.parsed || 0);
                                const share = total > 0 ? ((val / total) * 100).toFixed(1) : '0.0';
                                return ` ${ctxItem.label}: ${val} (${share}%)`;
                            },
                        },
                    },
                },
            },
        };
    }

    // Default: Vertical Bar Chart with semantic threshold coloring & 75% guideline
    const barColors = Array.isArray(payload.colors) ? payload.colors : UNITRACK_CHART_COLORS.brandBlue;

    return {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: payload.datasetLabel || 'Attendance %',
                    data: values,
                    backgroundColor: barColors,
                    borderRadius: 8,
                    borderSkipped: false,
                    maxBarThickness: 44,
                },
            ],
        },
        options: {
            plugins: {
                legend: { display: false },
                unitrackThresholdLine: { enabled: true, value: threshold, label: `${threshold}% Min` },
                tooltip: {
                    callbacks: {
                        label: (ctxItem) => ` ${ctxItem.dataset.label}: ${Number(ctxItem.parsed.y).toFixed(2)}%`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: UNITRACK_CHART_COLORS.tickLabel },
                },
                y: {
                    min: 0,
                    max: 100,
                    grid: { color: UNITRACK_CHART_COLORS.gridLine },
                    ticks: {
                        color: UNITRACK_CHART_COLORS.tickLabel,
                        stepSize: 25,
                        callback: (val) => `${val}%`,
                    },
                },
            },
        },
    };
}

function hydrateUniTrackCharts() {
    document.querySelectorAll('canvas[data-unitrack-chart]').forEach((canvas) => {
        const key = canvas.getAttribute('data-unitrack-chart');
        if (!key) {
            return;
        }

        const payloadEl = document.querySelector(`script[type="application/json"][data-chart-payload="${key}"]`);
        if (!payloadEl) {
            return;
        }

        try {
            const payload = JSON.parse(payloadEl.textContent || '{}');
            if (window.UniTrackCharts[key]) {
                window.UniTrackCharts[key].destroy();
            }
            window.UniTrackCharts[key] = new Chart(canvas, buildChartConfig(canvas, payload));
        } catch (error) {
            console.error(`Failed to initialize UniTrack chart "${key}":`, error);
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', hydrateUniTrackCharts);
} else {
    hydrateUniTrackCharts();
}
