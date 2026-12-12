<section class="mb-6 rounded bg-white p-4 shadow" aria-labelledby="daily-sales-heading">
    <h2 id="daily-sales-heading" class="font-semibold">Daily sales</h2>
    <p id="daily-sales-range" class="mb-4 text-sm text-gray-500">Last 30 days, including today</p>

    <div id="daily-sales-plot" class="relative h-64" hidden>
        <canvas id="daily-sales-chart" role="img" aria-labelledby="daily-sales-heading" aria-describedby="daily-sales-range"></canvas>
    </div>

    <details class="mt-3 text-sm">
        <summary class="cursor-pointer text-blue-700">View daily sales data</summary>
        <table class="mt-2 w-full text-left">
            <thead><tr><th scope="col">Date</th><th scope="col">Sales</th></tr></thead>
            <tbody>
                @foreach ($dailySales as $date => $sales)
                    <tr class="border-t"><th scope="row" class="py-1 font-normal">{{ $date }}</th><td>₱{{ number_format($sales, 2) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </details>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>
<script>
    (() => {
        if (!window.Chart) {
            return;
        }

        const dailySales = {{ Illuminate\Support\Js::from($dailySales) }};
        const currency = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });

        document.getElementById('daily-sales-plot').hidden = false;
        new Chart(document.getElementById('daily-sales-chart'), {
            type: 'line',
            data: {
                labels: Object.keys(dailySales),
                datasets: [{
                    label: 'Sales',
                    data: Object.values(dailySales),
                    borderColor: '#1d4ed8',
                    backgroundColor: '#1d4ed8',
                    pointRadius: 2,
                }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: { label: (item) => currency.format(item.parsed.y) },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: (value) => currency.format(value) },
                    },
                },
            },
        });
    })();
</script>
