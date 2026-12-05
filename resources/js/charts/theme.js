/**
 * UniTrack Dark Cozy Academic Chart.js Defaults.
 *
 * Centralizes colors, gridlines, typography, and tooltip styling so all
 * Admin, Teacher, and Student analytics charts share a cohesive dark UI.
 */
export const UNITRACK_CHART_COLORS = Object.freeze({
    brandBlue: '#3B82F6',
    skyBlue: '#38BDF8',
    present: '#10B981',
    late: '#F59E0B',
    absent: '#F43F5E',
    gridLine: 'rgba(148, 163, 184, 0.10)',
    tickLabel: '#94A3B8',
    tooltipBg: '#0F172A',
    tooltipBorder: '#334155',
    tooltipTitle: '#F8FAFC',
    tooltipBody: '#CBD5E1',
});

/**
 * Apply UniTrack global dark-theme defaults to a Chart.js constructor.
 *
 * @param {import('chart.js').Chart} Chart
 */
export function applyUniTrackChartTheme(Chart) {
    Chart.defaults.color = UNITRACK_CHART_COLORS.tickLabel;
    Chart.defaults.borderColor = UNITRACK_CHART_COLORS.gridLine;
    Chart.defaults.font.family = "'Inter', ui-sans-serif, system-ui, sans-serif";
    Chart.defaults.responsive = true;
    Chart.defaults.maintainAspectRatio = false;

    Chart.defaults.plugins.tooltip.backgroundColor = UNITRACK_CHART_COLORS.tooltipBg;
    Chart.defaults.plugins.tooltip.borderColor = UNITRACK_CHART_COLORS.tooltipBorder;
    Chart.defaults.plugins.tooltip.borderWidth = 1;
    Chart.defaults.plugins.tooltip.titleColor = UNITRACK_CHART_COLORS.tooltipTitle;
    Chart.defaults.plugins.tooltip.bodyColor = UNITRACK_CHART_COLORS.tooltipBody;
    Chart.defaults.plugins.tooltip.padding = 12;
    Chart.defaults.plugins.tooltip.cornerRadius = 10;
}
