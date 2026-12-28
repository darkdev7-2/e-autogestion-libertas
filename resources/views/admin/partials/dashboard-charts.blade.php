<script src="{{ asset('vendor/chartjs/chart.min.js') }}"></script>
<script>
(async function () {
    await document.fonts?.ready;
    if (typeof Chart === 'undefined') return;

    const stats = @js($charts);
    const documentSegments = @js($documentSegments);
    const locale = document.documentElement.lang;
    const formatAmount = new Intl.NumberFormat(locale);
    const grid = { color: '#edf0f5', drawTicks: false };
    const animation = matchMedia('(prefers-reduced-motion: reduce)').matches ? false : undefined;
    const layout = { responsive: true, maintainAspectRatio: false, animation };
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#667085';

    const activityChart = document.getElementById('chartActivity');
    if (activityChart) new Chart(activityChart, {
        type: 'bar',
        data: {
            labels: stats.labels,
            datasets: [
                { label: @js(__('admin_dashboard.chart_requests')), data: stats.new_requests, backgroundColor: '#465fff', borderRadius: 4, maxBarThickness: 28 },
                { label: @js(__('Clients')), data: stats.new_clients, backgroundColor: '#178779', borderRadius: 4, maxBarThickness: 28 },
                { label: @js(__('Véhicules')), data: stats.new_vehicles, backgroundColor: '#7692c3', borderRadius: 4, maxBarThickness: 28 },
            ],
        },
        options: {
            ...layout,
            plugins: { legend: { labels: { usePointStyle: true, boxWidth: 8 } }, tooltip: { mode: 'index', intersect: false } },
            scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid, ticks: { precision: 0 } } },
        },
    });

    const documentChart = document.getElementById('chartDocStatus');
    if (documentChart) {
        new Chart(documentChart, {
            type: 'doughnut',
            data: {
                datasets: [{
                    data: documentSegments.map(segment => segment.count),
                    backgroundColor: documentSegments.map(segment => segment.color),
                    borderWidth: 0,
                }],
            },
            options: { ...layout, cutout: '76%', plugins: { legend: { display: false }, tooltip: { enabled: false } } },
        });
    }

    const paymentsChart = document.getElementById('chartPayments');
    if (paymentsChart) new Chart(paymentsChart, {
        type: 'line',
        data: {
            labels: stats.labels,
            datasets: [{
                data: stats.gross_payments,
                borderColor: '#465fff',
                backgroundColor: 'rgba(70, 95, 255, 0.10)',
                pointBackgroundColor: '#465fff',
                borderWidth: 2,
                pointRadius: 3,
                fill: true,
                tension: 0.35,
            }],
        },
        options: {
            ...layout,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: item => `${formatAmount.format(item.parsed.y)} FCFA` } },
            },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, grid, ticks: { maxTicksLimit: 6, callback: value => formatAmount.format(value) } },
            },
        },
    });
})();
</script>
