import Alpine from 'alpinejs';

const THEME_KEY = 'dayflow-theme';
const THEMES = ['light', 'dark', 'system'];
const colorSchemeQuery = window.matchMedia('(prefers-color-scheme: dark)');

const readPreference = () => {
    try {
        const stored = window.localStorage.getItem(THEME_KEY);

        return THEMES.includes(stored) ? stored : 'system';
    } catch {
        return 'system';
    }
};

const resolvesToDark = (preference) => preference === 'dark' || (preference === 'system' && colorSchemeQuery.matches);

const applyTheme = (preference = readPreference()) => {
    const dark = resolvesToDark(preference);
    const root = document.documentElement;

    root.classList.toggle('dark', dark);
    root.style.colorScheme = dark ? 'dark' : 'light';
    window.dispatchEvent(new CustomEvent('dayflow:theme-changed', { detail: { preference, dark } }));

    return dark;
};

const setTheme = (preference) => {
    const next = THEMES.includes(preference) ? preference : 'system';

    try {
        window.localStorage.setItem(THEME_KEY, next);
    } catch {
        // Storage may be unavailable (private mode); the theme still applies for this page view.
    }

    return applyTheme(next);
};

window.DayflowTheme = {
    getPreference: readPreference,
    resolve: resolvesToDark,
    apply: applyTheme,
    set: setTheme,
};

colorSchemeQuery.addEventListener('change', () => {
    if (readPreference() === 'system') {
        applyTheme('system');
    }
});

// Keep the class in sync with the inline head script on pages restored from cache (bfcache).
window.addEventListener('pageshow', () => applyTheme());

Alpine.data('themeToggle', () => ({
    dark: document.documentElement.classList.contains('dark'),

    init() {
        this.dark = document.documentElement.classList.contains('dark');
        window.addEventListener('dayflow:theme-changed', (event) => {
            this.dark = event.detail.dark;
        });
    },

    toggle() {
        this.dark = window.DayflowTheme.set(this.dark ? 'light' : 'dark');
    },
}));

Alpine.data('themePicker', () => ({
    preference: window.DayflowTheme.getPreference(),

    init() {
        window.addEventListener('dayflow:theme-changed', (event) => {
            this.preference = event.detail.preference;
        });
    },

    choose(value) {
        window.DayflowTheme.set(value);
    },
}));

Alpine.data('submitForm', (confirmMessage = null) => ({
    submitting: false,

    submit(event) {
        if (this.submitting) {
            event.preventDefault();

            return;
        }

        if (confirmMessage && !window.confirm(confirmMessage)) {
            event.preventDefault();

            return;
        }

        this.submitting = true;
    },
}));

window.Alpine = Alpine;
Alpine.start();

const chartRegistry = new Map();
let chartModulePromise;
const readToken = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

const createFinanceChart = (Chart, canvas) => {
    const labels = JSON.parse(canvas.dataset.labels ?? '[]');
    const income = JSON.parse(canvas.dataset.income ?? '[]').map(Number);
    const expense = JSON.parse(canvas.dataset.expense ?? '[]').map(Number);
    const maxValue = Math.max(0, ...income, ...expense);
    const currency = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
    const compact = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });

    const tokens = () => ({
        income: readToken('--df-chart-income'),
        expense: readToken('--df-chart-expense'),
        grid: readToken('--df-chart-grid'),
        text: readToken('--df-chart-text'),
        tooltipBg: readToken('--df-chart-tooltip-bg'),
        tooltipText: readToken('--df-chart-tooltip-text'),
    });

    let colors = tokens();

    const applyColors = (chart) => {
        colors = tokens();
        chart.data.datasets[0].backgroundColor = colors.income;
        chart.data.datasets[1].backgroundColor = colors.expense;
        chart.options.plugins.legend.labels.color = colors.text;
        chart.options.plugins.tooltip.backgroundColor = colors.tooltipBg;
        chart.options.plugins.tooltip.titleColor = colors.tooltipText;
        chart.options.plugins.tooltip.bodyColor = colors.tooltipText;
        chart.options.scales.x.ticks.color = colors.text;
        chart.options.scales.y.ticks.color = colors.text;
        chart.options.scales.y.grid.color = colors.grid;
        chart.update('none');
    };

    const chart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Income',
                    data: income,
                    backgroundColor: colors.income,
                    hoverBackgroundColor: colors.income,
                    borderRadius: 6,
                    maxBarThickness: 22,
                },
                {
                    label: 'Expense',
                    data: expense,
                    backgroundColor: colors.expense,
                    hoverBackgroundColor: colors.expense,
                    borderRadius: 6,
                    maxBarThickness: 22,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 200 },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: colors.text,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        boxWidth: 8,
                        boxHeight: 8,
                        padding: 16,
                        font: { size: 12 },
                    },
                },
                tooltip: {
                    backgroundColor: colors.tooltipBg,
                    titleColor: colors.tooltipText,
                    bodyColor: colors.tooltipText,
                    padding: 10,
                    cornerRadius: 8,
                    callbacks: {
                        label: (context) => ` ${context.dataset.label}: ${currency.format(context.parsed.y)}`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: { color: colors.text, font: { size: 11 } },
                },
                y: {
                    beginAtZero: true,
                    ...(maxValue === 0 ? { max: 0 } : {}),
                    grid: { color: colors.grid },
                    border: { display: false },
                    ticks: {
                        color: colors.text,
                        font: { size: 11 },
                        callback: (value) => `Rp ${compact.format(value)}`,
                    },
                },
            },
        },
    });

    chartRegistry.set(canvas, { chart, applyColors });

    return chart;
};

const loadChart = async (canvas) => {
    try {
        chartModulePromise ??= import('chart.js').then(({ Chart, BarController, BarElement, CategoryScale, LinearScale, Legend, Tooltip }) => {
            Chart.register(BarController, BarElement, CategoryScale, LinearScale, Legend, Tooltip);

            return Chart;
        });
        const Chart = await chartModulePromise;

        createFinanceChart(Chart, canvas);
    } catch {
        // The text/table equivalent remains available if the chart bundle cannot load.
        canvas.closest('div')?.classList.add('hidden');
    }
};

const initCharts = () => {
    const canvases = Array.from(document.querySelectorAll('canvas[data-chart="finance-months"]'));

    if (canvases.length === 0) {
        return;
    }

    if (!('IntersectionObserver' in window)) {
        canvases.forEach((canvas) => void loadChart(canvas));

        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            observer.unobserve(entry.target);
            void loadChart(entry.target);
        });
    }, { rootMargin: '240px 0px' });

    canvases.forEach((canvas) => observer.observe(canvas));
};

window.addEventListener('dayflow:theme-changed', () => {
    chartRegistry.forEach(({ chart, applyColors }) => applyColors(chart));
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCharts);
} else {
    initCharts();
}
