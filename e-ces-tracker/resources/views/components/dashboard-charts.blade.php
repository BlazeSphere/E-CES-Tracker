{{-- Progress charts shared by both dashboards. $charts comes from DashboardController and is
     already scoped to the user's departments. --}}
@props(['charts'])

@php
    $statusTotal = array_sum($charts['status']['counts']);
    $completed = $charts['status']['counts'][array_search(\App\Models\Project::STATUS_COMPLETED, $charts['status']['labels'])] ?? 0;
    $progressBy = $charts['progress']['by'];
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
    {{-- Project status --}}
    <section class="lg:col-span-4 bg-white border border-[#15803d] rounded-lg shadow-sm overflow-hidden flex flex-col">
        <div class="bg-[#15803d] p-4 text-white shadow-md">
            <h3 class="font-bold text-sm">Project Status</h3>
            <p class="text-[10px] opacity-80">{{ $statusTotal }} projects · {{ $statusTotal ? round($completed / $statusTotal * 100) : 0 }}% completed</p>
        </div>
        <div class="p-6 flex-grow flex items-center justify-center">
            @if($statusTotal)
                <div class="w-full h-[260px]"><canvas id="statusChart" aria-label="Projects by status"></canvas></div>
            @else
                <p class="text-xs text-gray-400 italic">No projects yet</p>
            @endif
        </div>
    </section>

    {{-- Average completion --}}
    <section class="lg:col-span-8 bg-white border border-[#15803d] rounded-lg shadow-sm overflow-hidden flex flex-col">
        <div class="bg-[#15803d] p-4 text-white shadow-md">
            <h3 class="font-bold text-sm">Progress by {{ ucfirst($progressBy) }}</h3>
            <p class="text-[10px] opacity-80">Average completion of each {{ $progressBy }}'s projects, lowest first</p>
        </div>
        <div class="p-6 flex-grow flex items-center justify-center">
            @if(count($charts['progress']['labels']))
                <div class="w-full" style="height: {{ max(220, count($charts['progress']['labels']) * 36) }}px"><canvas id="progressChart" aria-label="Average completion by {{ $progressBy }}"></canvas></div>
            @else
                <p class="text-xs text-gray-400 italic">No projects yet</p>
            @endif
        </div>
    </section>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    {{-- Survey responses --}}
    <section class="bg-white border border-[#15803d] rounded-lg shadow-sm overflow-hidden flex flex-col">
        <div class="bg-[#15803d] p-4 text-white shadow-md flex justify-between items-start gap-4">
            <div>
                <h3 class="font-bold text-sm">Survey Responses</h3>
                <p class="text-[10px] opacity-80">{{ number_format($charts['responses']['total']) }} responses received in {{ $charts['period'] }}</p>
            </div>
            <div class="text-right">
                <p class="text-lg font-bold leading-none">{{ $charts['responses']['satisfaction'] !== null ? number_format($charts['responses']['satisfaction'], 1).' / 5' : '—' }}</p>
                <p class="text-[10px] opacity-80">avg. satisfaction</p>
            </div>
        </div>
        <div class="p-6"><div class="w-full h-[260px]"><canvas id="responsesChart" aria-label="Survey responses per month"></canvas></div></div>
    </section>

    {{-- Reach --}}
    <section class="bg-white border border-[#15803d] rounded-lg shadow-sm overflow-hidden flex flex-col">
        <div class="bg-[#15803d] p-4 text-white shadow-md">
            <h3 class="font-bold text-sm">Community Reach</h3>
            <p class="text-[10px] opacity-80">Beneficiaries and volunteers of projects starting each month of {{ $charts['period'] }}</p>
        </div>
        <div class="p-6"><div class="w-full h-[260px]"><canvas id="reachChart" aria-label="Beneficiaries and volunteers per month"></canvas></div></div>
    </section>
</div>

<script>
    (() => {
        if (typeof Chart === 'undefined') return;
        const charts = @json($charts);
        const green = '#15803d', lime = '#84cc16', grid = '#f0f3f5';
        const draw = (id, config) => { const el = document.getElementById(id); if (el) new Chart(el, config); };
        const legend = { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } };

        draw('statusChart', {
            type: 'doughnut',
            data: {
                labels: charts.status.labels,
                datasets: [{ data: charts.status.counts, backgroundColor: ['#d1d5db', '#facc15', green], borderWidth: 2 }],
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend } },
        });

        draw('progressChart', {
            type: 'bar',
            data: {
                labels: charts.progress.labels,
                datasets: [{
                    label: 'Average completion',
                    data: charts.progress.averages,
                    backgroundColor: charts.progress.colors ?? green,
                    borderRadius: 4,
                    maxBarThickness: 22,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => ` ${c.parsed.x}% complete` } } },
                scales: {
                    x: { min: 0, max: 100, ticks: { callback: (v) => v + '%' }, grid: { color: grid } },
                    y: { grid: { display: false } },
                },
            },
        });

        draw('responsesChart', {
            type: 'bar',
            data: {
                labels: charts.responses.labels,
                datasets: [{ label: 'Responses', data: charts.responses.counts, backgroundColor: green, borderRadius: 4, maxBarThickness: 28 }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: grid } } },
            },
        });

        draw('reachChart', {
            type: 'line',
            data: {
                labels: charts.reach.labels,
                datasets: [
                    { label: 'Beneficiaries', data: charts.reach.beneficiaries, borderColor: green, backgroundColor: 'rgba(21, 128, 61, 0.12)', fill: true, tension: 0.35, pointRadius: 3 },
                    { label: 'Volunteers', data: charts.reach.volunteers, borderColor: lime, backgroundColor: 'rgba(132, 204, 22, 0.08)', fill: true, tension: 0.35, pointRadius: 3 },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend },
                scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: grid } } },
            },
        });
    })();
</script>
