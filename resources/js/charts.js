import Chart from 'chart.js/auto';
import { applyUniTrackChartTheme, UNITRACK_CHART_COLORS } from './charts/theme';

/**
 * Dedicated analytics entrypoint loaded exclusively on dashboard and report
 * views via `@vite(['resources/js/charts.js'])`.
 */
applyUniTrackChartTheme(Chart);

window.Chart = Chart;
window.UniTrackChartColors = UNITRACK_CHART_COLORS;
