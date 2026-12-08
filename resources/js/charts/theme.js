/**
 * UniTrack Dark Cozy Academic Chart.js Defaults & 75% Threshold Line Plugin.
 *
 * Centralizes colors, gridlines, typography, tooltips, and the dashed rose
 * shortage-threshold reference line so Admin, Teacher, and Student analytics
 * share one consistent, low-eye-strain visual system.
 */
export const UNITRACK_CHART_COLORS = Object.freeze({
    brandBlue: '#3B82F6',
    brandBlueFillStart: 'rgba(59, 130, 246, 0.28)',
    brandBlueFillEnd: 'rgba(59, 130, 246, 0.01)',
    skyBlue: '#38BDF8',
    present: '#10B981',
    late: '#F59E0B',
    absent: '#F43F5E',
    thresholdLine: 'rgba(244, 63, 94, 0.85)',
    thresholdPillBg: 'rgba(136, 19, 55, 0.90)',
    thresholdPillText: '#FFE4E6',
    gridLine: 'rgba(148, 163, 184, 0.10)',
    tickLabel: '#94A3B8',
    tooltipBg: '#0F172A',
    tooltipBorder: '#334155',
    tooltipTitle: '#F8FAFC',
    tooltipBody: '#CBD5E1',
});

/**
 * Custom lightweight Chart.js plugin rendering UniTrack's 75% minimum attendance
 * threshold as a crisp dashed horizontal guideline on percentage charts.
 */
export const thresholdReferenceLinePlugin = {
    id: 'unitrackThresholdLine',
    afterDatasetsDraw(chart, _args, pluginOptions) {
        if (!pluginOptions || pluginOptions.enabled !== true) {
            return;
        }

        const threshold = Number(pluginOptions.value ?? 75);
        const yScale = chart.scales?.y;
        const chartArea = chart.chartArea;

        if (!yScale || !chartArea || Number.isNaN(threshold)) {
            return;
        }

        const yPos = yScale.getPixelForValue(threshold);
        if (yPos < chartArea.top || yPos > chartArea.bottom) {
            return;
        }

        const ctx = chart.ctx;
        ctx.save();

        // Dashed rose reference line
        ctx.beginPath();
        ctx.setLineDash([6, 4]);
        ctx.lineWidth = 1.5;
        ctx.strokeStyle = UNITRACK_CHART_COLORS.thresholdLine;
        ctx.moveTo(chartArea.left, yPos);
        ctx.lineTo(chartArea.right, yPos);
        ctx.stroke();

        // Compact pill label anchored cleanly to the right inside the chart area
        const label = pluginOptions.label || `${threshold}% Min`;
        ctx.setLineDash([]);
        ctx.font = "600 10px 'JetBrains Mono', ui-monospace, monospace";
        const textWidth = ctx.measureText(label).width;
        const padX = 6;
        const boxWidth = textWidth + padX * 2;
        const boxHeight = 18;
        const boxX = Math.max(chartArea.left + 4, chartArea.right - boxWidth - 4);
        const boxY = Math.max(chartArea.top + 2, yPos - boxHeight - 4);

        ctx.fillStyle = UNITRACK_CHART_COLORS.thresholdPillBg;
        ctx.beginPath();
        ctx.roundRect(boxX, boxY, boxWidth, boxHeight, 5);
        ctx.fill();

        ctx.fillStyle = UNITRACK_CHART_COLORS.thresholdPillText;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(label, boxX + boxWidth / 2, boxY + boxHeight / 2 + 0.5);

        ctx.restore();
    },
};

/**
 * Apply UniTrack global dark-theme defaults to a Chart.js constructor.
 *
 * @param {import('chart.js').Chart} Chart
 */
export function applyUniTrackChartTheme(Chart) {
    Chart.defaults.color = UNITRACK_CHART_COLORS.tickLabel;
    Chart.defaults.borderColor = UNITRACK_CHART_COLORS.gridLine;
    Chart.defaults.font.family = "'Inter', ui-sans-serif, system-ui, sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.responsive = true;
    Chart.defaults.maintainAspectRatio = false;

    Chart.defaults.plugins.legend.labels.color = UNITRACK_CHART_COLORS.tickLabel;
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.boxWidth = 8;

    Chart.defaults.plugins.tooltip.backgroundColor = UNITRACK_CHART_COLORS.tooltipBg;
    Chart.defaults.plugins.tooltip.borderColor = UNITRACK_CHART_COLORS.tooltipBorder;
    Chart.defaults.plugins.tooltip.borderWidth = 1;
    Chart.defaults.plugins.tooltip.titleColor = UNITRACK_CHART_COLORS.tooltipTitle;
    Chart.defaults.plugins.tooltip.bodyColor = UNITRACK_CHART_COLORS.tooltipBody;
    Chart.defaults.plugins.tooltip.padding = 12;
    Chart.defaults.plugins.tooltip.cornerRadius = 10;
}
