<x-layouts.dashboard>
    <div class="max-w-7xl mx-auto p-6 space-y-10">
        <!-- Dashboard Header -->
        <div class="flex flex-wrap justify-between items-end gap-4">
            <div>
                <h1 class="text-5xl font-bold text-black font-inter tracking-tight">Dashboard</h1>
                <p class="text-[#0c4010] font-semibold text-lg font-inter">Overview and Monitoring</p>
            </div>
            <x-term-picker :terms="$terms" :term="$term" />
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <x-stat-card label="Active Projects" :value="$activeProjectsCount" :new="$activeProjectsNew" icon="projects" />
            <x-stat-card label="Surveys Conducted" :value="$surveysCount" :new="$surveysNew" icon="surveys" />
            <x-stat-card label="Survey Respondents" :value="$respondentsCount" :new="$respondentsNew" icon="volunteers" />
            <x-stat-card label="Adopted Communities" :value="$communitiesCount" :new="$communitiesNew" icon="communities" />
        </div>

        <x-dashboard-charts :charts="$charts" />

        <!-- Middle Section -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Institutional Growth Trends -->
            <div class="lg:col-span-8 bg-white border border-[#15803d] rounded-lg shadow-sm overflow-hidden flex flex-col">
                <div class="bg-[#15803d] p-4 text-white shadow-md">
                    <h3 class="font-bold text-sm">Institutional Growth Trends</h3>
                    <p class="text-[10px] opacity-80">Consolidated survey and project metrics</p>
                </div>
                <div class="flex-grow flex items-center justify-center p-6 text-center">
                    <div class="w-full h-[300px]">
                        <canvas id="growthChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Right Side Tools & Logs -->
            <div class="lg:col-span-4 space-y-8">
                <!-- Quick Access Tools -->
                <div class="bg-white border border-[#15803d] rounded-lg shadow-sm overflow-hidden">
                    <div class="bg-[#15803d] p-4 text-white shadow-md">
                        <h3 class="font-bold text-sm">Quick Access Tools</h3>
                    </div>
                    <div class="p-6 space-y-4">
                        @if(auth()->user()->isSuperAdmin())
                        <a href="{{ route('users.index', ['create' => 1]) }}" class="w-full bg-[#f7f9ec] p-3 rounded-lg shadow-sm flex items-center gap-3 hover:bg-[#eef2d8] transition-colors border border-transparent hover:border-[#15803d]">
                            <img src="{{ asset('images/icons/plus-circle.png') }}" class="w-6 h-6" alt="" onerror="this.onerror=null; this.src='/images/icons/plus-circle.png';">
                            <span class="font-semibold text-sm">Add System User</span>
                        </a>
                        @endif
                        <a href="{{ route('surveys.create') }}" class="w-full bg-[#f7f9ec] p-3 rounded-lg shadow-sm flex items-center gap-3 hover:bg-[#eef2d8] transition-colors border border-transparent hover:border-[#15803d]">
                            <img src="{{ asset('images/icons/plus-circle.png') }}" class="w-6 h-6" alt="" onerror="this.onerror=null; this.src='/images/icons/plus-circle.png';">
                            <span class="font-semibold text-sm">Create New Survey</span>
                        </a>
                        @if(auth()->user()->isSuperAdmin())
                        <a href="{{ route('audit-logs.index') }}" class="w-full bg-[#f7f9ec] p-3 rounded-lg shadow-sm flex items-center gap-3 hover:bg-[#eef2d8] transition-colors border border-transparent hover:border-[#15803d]">
                            <img src="{{ asset('images/icons/audit.png') }}" class="w-5 h-5 ml-0.5" alt="" onerror="this.onerror=null; this.src='/images/icons/plus-circle.png';">
                            <span class="font-semibold text-sm">Audit Logs</span>
                        </a>
                        @endif
                        <a href="{{ route('reports.index') }}" class="w-full bg-[#f7f9ec] p-3 rounded-lg shadow-sm flex items-center gap-3 hover:bg-[#eef2d8] transition-colors border border-transparent hover:border-[#15803d]">
                            <img src="{{ asset('images/icons/reports.png') }}" class="w-6 h-6" alt="" onerror="this.onerror=null; this.src='/images/icons/plus-circle.png';">
                            <span class="font-semibold text-sm">Generate Summary Report</span>
                        </a>
                    </div>
                </div>

                @if(auth()->user()->isSuperAdmin())
                <!-- Audit Log -->
                <div class="bg-white border border-[#15803d] rounded-lg shadow-sm overflow-hidden">
                    <div class="bg-[#15803d] p-4 text-white shadow-md flex justify-between items-center">
                        <h3 class="font-bold text-sm">Audit Log</h3>
                        <a href="{{ route('audit-logs.index') }}" class="text-[10px] font-medium hover:underline">View All</a>
                    </div>
                    <div class="p-4 space-y-6">
                        @forelse($auditLogs ?? [] as $log)
                        <div class="flex gap-4">
                            <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center flex-shrink-0 text-gray-500 font-bold text-xs">
                                {{ strtoupper(substr($log->user->name ?? 'U', 0, 1)) }}{{ strtoupper(substr(explode(' ', $log->user->name ?? ' ')[1] ?? '', 0, 1)) }}
                            </div>
                            <div class="flex-grow">
                                <p class="text-[11px] leading-tight">
                                    <span class="font-semibold">{{ $log->user->name ?? 'System' }}</span>
                                    <span class="font-light">{{ $log->action }}</span>
                                </p>
                                <p class="text-[11px] text-[#15803d] font-semibold leading-tight mt-0.5">{{ $log->description }}</p>
                                <p class="text-[8px] text-gray-400 mt-1">{{ $log->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                        @empty
                            <div class="py-10 text-center">
                                <p class="text-xs text-gray-400 italic">No recent activity</p>
                            </div>
                        @endforelse
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Latest Institutional Projects -->
        <div class="bg-white border border-[#15803d] rounded-lg shadow-sm overflow-hidden">
            <div class="bg-[#15803d] p-4 text-white shadow-md">
                <h3 class="font-bold text-sm">Latest Institutional Projects</h3>
                <p class="text-[10px] opacity-80">Newly registered or updated service-learning initiatives</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-white border-b shadow-sm">
                        <tr>
                            <th class="px-6 py-4 font-semibold text-xs uppercase tracking-wider">Project Title/Name</th>
                            <th class="px-6 py-4 font-semibold text-xs uppercase tracking-wider">Lead Organizer</th>
                            <th class="px-6 py-4 font-semibold text-xs uppercase tracking-wider">Community Partner</th>
                            <th class="px-6 py-4 font-semibold text-xs uppercase tracking-wider">Status</th>
                            <th class="px-6 py-4 font-semibold text-xs uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($projects as $project)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4">
                                    <p class="text-[#0c4010] font-bold text-sm tracking-tight">{{ $project->project_name }}</p>
                                    <p class="text-[10px] text-[#0c4010] font-medium opacity-60">Project Date: {{ $project->created_at->format('m-d-Y') }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        @php
                                            $organizerName = $project->user->name ?? 'N/A';
                                            $organizerInitials = strtoupper(substr($organizerName, 0, 1));
                                        @endphp
                                        <div class="w-8 h-8 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-700 font-bold text-xs shadow-inner">
                                            {{ $organizerInitials }}
                                        </div>
                                        <span class="text-xs font-bold text-gray-700">{{ $organizerName }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-xs font-bold text-gray-900">{{ $project->adoptedCommunity?->name ?? 'N/A' }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest
                                        @switch($project->status)
                                            @case('Completed') bg-green-100 text-green-700 @break
                                            @case('In Progress') bg-yellow-100 text-yellow-700 @break
                                            @default bg-gray-100 text-gray-700
                                        @endswitch">
                                        {{ $project->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-4">
                                        <a href="{{ route('projects.index', ['view' => $project->id]) }}" class="text-emerald-900 font-bold text-xs flex items-center gap-1 whitespace-nowrap hover:underline group">
                                            See Details
                                            <svg class="w-4 h-4 transform group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                                        </a>
                                        <a href="{{ route('projects.report', $project) }}" target="_blank" rel="noopener" title="Print report" aria-label="Print report for {{ $project->project_name }}" class="text-gray-400 hover:text-emerald-800 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const data = @json($growthChart);
            const canvas = document.getElementById('growthChart');
            if (!canvas || typeof Chart === 'undefined') return;

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Projects',
                            data: data.projects,
                            borderColor: '#15803d',
                            backgroundColor: 'rgba(21, 128, 61, 0.12)',
                            fill: true,
                            tension: 0.35,
                            pointRadius: 4,
                            pointBackgroundColor: '#15803d',
                        },
                        {
                            label: 'Surveys',
                            data: data.surveys,
                            borderColor: '#84cc16',
                            backgroundColor: 'rgba(132, 204, 22, 0.08)',
                            fill: true,
                            tension: 0.35,
                            pointRadius: 4,
                            pointBackgroundColor: '#84cc16',
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f0f3f5' } },
                    },
                },
            });
        })();
    </script>
</x-layouts.dashboard>
