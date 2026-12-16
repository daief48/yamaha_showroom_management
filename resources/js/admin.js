import './app';
import {
    Chart, LineController, BarController, DoughnutController, LineElement, BarElement, ArcElement,
    PointElement, CategoryScale, LinearScale, Tooltip, Legend, Filler,
} from 'chart.js';

Chart.register(LineController, BarController, DoughnutController, LineElement, BarElement, ArcElement,
    PointElement, CategoryScale, LinearScale, Tooltip, Legend, Filler);

const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const isLight = () => document.documentElement.getAttribute('data-admin-theme') === 'light';

/** Colours that adapt to the current admin theme (light / dark). */
function themeColors() {
    const light = isLight();
    return {
        // the 2nd & last slots are the only ones that need to flip for contrast
        palette: ['#e10600', light ? '#334155' : '#f5f5f5', '#ff8a3d', '#0ea5e9', '#7c5cff', '#2dd4a0', '#f59e0b', light ? '#64748b' : '#9a9aa5'],
        tick: light ? '#64748b' : '#9a9aa5',
        grid: light ? 'rgba(15,23,42,0.08)' : 'rgba(255,255,255,0.05)',
        border: light ? 'rgba(15,23,42,0.10)' : 'rgba(255,255,255,0.06)',
        segmentBorder: light ? '#ffffff' : '#111114',
        tooltipBg: light ? '#ffffff' : '#18181c',
        tooltipFg: light ? '#0f172a' : '#f5f5f5',
        tooltipBorder: light ? 'rgba(15,23,42,0.12)' : 'rgba(255,255,255,0.12)',
    };
}

function applyChartDefaults() {
    const c = themeColors();
    Chart.defaults.color = c.tick;
    Chart.defaults.font.family = "'Inter Variable', system-ui, sans-serif";
    Chart.defaults.borderColor = c.border;
    Chart.defaults.animation = reduced ? false : { duration: 1100, easing: 'easeOutQuart' };
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.boxWidth = 8;
    Chart.defaults.plugins.tooltip.backgroundColor = c.tooltipBg;
    Chart.defaults.plugins.tooltip.titleColor = c.tooltipFg;
    Chart.defaults.plugins.tooltip.bodyColor = c.tooltipFg;
    Chart.defaults.plugins.tooltip.borderColor = c.tooltipBorder;
    Chart.defaults.plugins.tooltip.borderWidth = 1;
    Chart.defaults.plugins.tooltip.padding = 12;
    Chart.defaults.plugins.tooltip.cornerRadius = 10;
    Chart.defaults.maintainAspectRatio = false;
}
applyChartDefaults();

/**
 * window.buildChart(canvas, { type:'line'|'bar'|'doughnut', labels:[], datasets:[{label,data,color?}], options? })
 * Markup: <canvas data-chart='{"type":"line","labels":[...],"datasets":[{"label":"Revenue","data":[...]}]}'></canvas>
 * (wrap canvas in a div with a fixed height, e.g. h-72)
 */
export function buildChart(canvas, cfg) {
    const type = cfg.type || 'line';
    const T = themeColors();
    const PALETTE = T.palette;
    const ctx = canvas.getContext('2d');
    const datasets = (cfg.datasets || []).map((d, i) => {
        const color = d.color || PALETTE[i % PALETTE.length];
        if (type === 'doughnut') {
            return { ...d, backgroundColor: d.colors || cfg.labels.map((_, j) => PALETTE[j % PALETTE.length]), borderColor: T.segmentBorder, borderWidth: 3, hoverOffset: 6 };
        }
        if (type === 'bar') return { borderRadius: 6, maxBarThickness: 36, backgroundColor: color, ...d };
        const g = ctx.createLinearGradient(0, 0, 0, canvas.parentElement?.clientHeight || 280);
        g.addColorStop(0, color + '55'); g.addColorStop(1, color + '00');
        return { borderColor: color, backgroundColor: g, fill: true, tension: 0.38, borderWidth: 2.5, pointRadius: 0, pointHoverRadius: 5, pointBackgroundColor: color, ...d };
    });
    const scales = type === 'doughnut' ? {} : {
        x: { grid: { display: false }, border: { display: false } },
        y: { beginAtZero: true, border: { display: false }, grid: { color: T.grid }, ticks: { maxTicksLimit: 5 } },
    };
    const instance = new Chart(ctx, {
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
    canvas.__chart = instance;
    canvas.__chartCfg = cfg;
    return instance;
}
window.buildChart = buildChart;
window.Chart = Chart;

/** Rebuild every live chart with the current theme's colours (called on theme toggle). */
function rethemeCharts() {
    applyChartDefaults();
    document.querySelectorAll('canvas[data-chart]').forEach((c) => {
        if (c.__chart && c.__chartCfg) {
            const cfg = c.__chartCfg;
            c.__chart.destroy();
            buildChart(c, cfg);
        }
    });
}
window.addEventListener('admin-theme-change', rethemeCharts);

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
