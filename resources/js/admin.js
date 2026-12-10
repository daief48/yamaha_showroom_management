import './app';
import {
    Chart, LineController, BarController, DoughnutController, LineElement, BarElement, ArcElement,
    PointElement, CategoryScale, LinearScale, Tooltip, Legend, Filler,
} from 'chart.js';

Chart.register(LineController, BarController, DoughnutController, LineElement, BarElement, ArcElement,
    PointElement, CategoryScale, LinearScale, Tooltip, Legend, Filler);

const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const PALETTE = ['#e10600', '#f5f5f5', '#ff8a3d', '#4cc9f0', '#7c5cff', '#2dd4a0', '#facc15', '#9a9aa5'];

Chart.defaults.color = '#9a9aa5';
Chart.defaults.font.family = "'Inter Variable', system-ui, sans-serif";
Chart.defaults.borderColor = 'rgba(255,255,255,0.06)';
Chart.defaults.animation = reduced ? false : { duration: 1100, easing: 'easeOutQuart' };
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.legend.labels.boxWidth = 8;
Chart.defaults.plugins.tooltip.backgroundColor = '#18181c';
Chart.defaults.plugins.tooltip.borderColor = 'rgba(255,255,255,0.12)';
Chart.defaults.plugins.tooltip.borderWidth = 1;
Chart.defaults.plugins.tooltip.padding = 12;
Chart.defaults.plugins.tooltip.cornerRadius = 10;
Chart.defaults.maintainAspectRatio = false;

/**
 * window.buildChart(canvas, { type:'line'|'bar'|'doughnut', labels:[], datasets:[{label,data,color?}], options? })
 * Markup: <canvas data-chart='{"type":"line","labels":[...],"datasets":[{"label":"Revenue","data":[...]}]}'></canvas>
 * (wrap canvas in a div with a fixed height, e.g. h-72)
 */
export function buildChart(canvas, cfg) {
    const type = cfg.type || 'line';
    const ctx = canvas.getContext('2d');
    const datasets = (cfg.datasets || []).map((d, i) => {
        const color = d.color || PALETTE[i % PALETTE.length];
        if (type === 'doughnut') {
            return { ...d, backgroundColor: d.colors || cfg.labels.map((_, j) => PALETTE[j % PALETTE.length]), borderColor: '#111114', borderWidth: 3, hoverOffset: 6 };
        }
        if (type === 'bar') return { borderRadius: 6, maxBarThickness: 36, backgroundColor: color, ...d };
        const g = ctx.createLinearGradient(0, 0, 0, canvas.parentElement?.clientHeight || 280);
        g.addColorStop(0, color + '55'); g.addColorStop(1, color + '00');
        return { borderColor: color, backgroundColor: g, fill: true, tension: 0.38, borderWidth: 2.5, pointRadius: 0, pointHoverRadius: 5, pointBackgroundColor: color, ...d };
    });
    const scales = type === 'doughnut' ? {} : {
        x: { grid: { display: false }, border: { display: false } },
        y: { beginAtZero: true, border: { display: false }, grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { maxTicksLimit: 5 } },
    };
    return new Chart(ctx, {
        type,
        data: { labels: cfg.labels || [], datasets },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            cutout: type === 'doughnut' ? '72%' : undefined,
            plugins: { legend: { display: type === 'doughnut' || datasets.length > 1, position: type === 'doughnut' ? 'bottom' : 'top' } },
            scales,
            ...(cfg.options || {}),
        },
    });
}
window.buildChart = buildChart;
window.Chart = Chart;

function initCharts() {
    document.querySelectorAll('canvas[data-chart]').forEach((c) => {
        if (c.dataset.chartReady) return;
        let cfg; try { cfg = JSON.parse(c.dataset.chart); } catch (_) { return; }
        c.dataset.chartReady = '1';
        const start = () => buildChart(c, cfg);
        if ('IntersectionObserver' in window && !reduced) {
            const io = new IntersectionObserver((en) => { if (en[0].isIntersecting) { io.disconnect(); start(); } }, { threshold: 0.15 });
            io.observe(c);
        } else start();
    });
}
document.addEventListener('DOMContentLoaded', initCharts);
window.initCharts = initCharts;
