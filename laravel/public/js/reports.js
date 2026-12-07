(() => {
    document.querySelectorAll('[data-report-chart]').forEach(canvas => {
        if (!window.Chart) return;

        const labels = JSON.parse(canvas.dataset.chartLabels || '[]');
        const values = JSON.parse(canvas.dataset.chartValues || '[]').map(value => Number(value) || 0);
        const colors = JSON.parse(canvas.dataset.chartColors || '[]');
        const type = canvas.dataset.chartType;
        const amount = canvas.dataset.chartLabel.includes('PEN');
        const palette = labels.map((_, index) => colors[index % colors.length]);
        const text = getComputedStyle(document.documentElement).getPropertyValue('--text').trim() || '#26364b';
        const grid = getComputedStyle(document.documentElement).getPropertyValue('--line').trim() || '#d5deea';

        new Chart(canvas, {
            type,
            data: {
                labels,
                datasets: [{
                    label: canvas.dataset.chartLabel,
                    data: values,
                    backgroundColor: type === 'bar' ? palette.map(color => color + 'd9') : palette,
                    borderColor: type === 'bar' ? palette : '#ffffff',
                    borderWidth: type === 'bar' ? 1 : 2,
                    borderRadius: type === 'bar' ? 7 : 0,
                    hoverOffset: type === 'doughnut' ? 8 : 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                indexAxis: type === 'bar' ? 'y' : 'x',
                cutout: type === 'doughnut' ? '64%' : undefined,
                plugins: {
                    legend: {
                        display: type !== 'bar',
                        position: 'bottom',
                        labels: {color: text, padding: 18, usePointStyle: true, pointStyle: 'circle'},
                    },
                    tooltip: {
                        callbacks: {
                            label: context => {
                                const number = Number(context.raw).toLocaleString('es-PE', {
                                    minimumFractionDigits: amount ? 2 : 0,
                                    maximumFractionDigits: amount ? 2 : 0,
                                });
                                return context.dataset.label + ': ' + (amount ? 'S/ ' : '') + number;
                            },
                        },
                    },
                },
                ...(type === 'bar' ? {
                    scales: {
                        x: {
                            beginAtZero: true,
                            grid: {color: grid},
                            ticks: {
                                color: text,
                                callback: value => amount ? 'S/ ' + Number(value).toLocaleString('es-PE') : value,
                            },
                        },
                        y: {
                            grid: {display: false},
                            ticks: {color: text, autoSkip: false},
                        },
                    },
                } : {}),
            },
        });
    });
})();
