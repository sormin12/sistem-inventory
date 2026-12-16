import './bootstrap';

import Alpine from 'alpinejs';
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

window.Alpine = Alpine;
window.Chart = Chart;

const prefersReducedMotion = () =>
    typeof window !== 'undefined' &&
    window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

window.InventoryCharts = {
    renderTrend(canvasEl, labels, inboundSeries, outboundSeries) {
        if (! canvasEl) {
            return;
        }
        const existing = Chart.getChart(canvasEl);
        if (existing) {
            existing.destroy();
        }

        new Chart(canvasEl, {
            type: 'line',
            data: {
                labels,
                datasets: [
                    {
                        label: 'Stok Masuk (IN)',
                        data: inboundSeries,
                        borderColor: '#1D4ED8',
                        backgroundColor: 'rgba(29, 78, 216, 0.08)',
                        borderWidth: 2,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        tension: 0.2,
                        fill: true,
                    },
                    {
                        label: 'Stok Keluar (OUT)',
                        data: outboundSeries,
                        borderColor: '#B45309',
                        backgroundColor: 'rgba(180, 83, 9, 0.08)',
                        borderWidth: 2,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        tension: 0.2,
                        fill: true,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: prefersReducedMotion() ? false : { duration: 200 },
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#334155',
                            usePointStyle: true,
                            boxWidth: 8,
                            padding: 16,
                            font: { family: "'IBM Plex Sans', sans-serif", size: 12 },
                        },
                    },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        titleFont: { family: "'IBM Plex Sans', sans-serif", size: 12 },
                        bodyFont: { family: "'IBM Plex Mono', monospace", size: 12 },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            color: '#475569',
                            maxRotation: 0,
                            autoSkipPadding: 12,
                            font: { family: "'IBM Plex Mono', monospace", size: 11 },
                        },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#E2E8F0' },
                        ticks: {
                            color: '#475569',
                            font: { family: "'IBM Plex Mono', monospace", size: 11 },
                        },
                    },
                },
            },
        });
    },

    renderCategoryDistribution(canvasEl, labels, quantities) {
        if (! canvasEl) {
            return;
        }
        const existing = Chart.getChart(canvasEl);
        if (existing) {
            existing.destroy();
        }

        new Chart(canvasEl, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    {
                        label: 'Total Kuantitas Stok',
                        data: quantities,
                        backgroundColor: '#1E293B',
                        hoverBackgroundColor: '#1D4ED8',
                        borderRadius: 4,
                        maxBarThickness: 28,
                    },
                ],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                animation: prefersReducedMotion() ? false : { duration: 200 },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        bodyFont: { family: "'IBM Plex Mono', monospace", size: 12 },
                    },
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: { color: '#E2E8F0' },
                        ticks: {
                            color: '#475569',
                            font: { family: "'IBM Plex Mono', monospace", size: 11 },
                        },
                    },
                    y: {
                        grid: { display: false },
                        ticks: {
                            color: '#0F172A',
                            font: { family: "'IBM Plex Sans', sans-serif", size: 12 },
                        },
                    },
                },
            },
        });
    },
};

Alpine.start();
