<x-layouts.dashboard>
    <div class="max-w-7xl mx-auto p-6 space-y-8"
         x-data="{ deleting: null, typed: '', askDelete(project) { this.deleting = project; this.typed = ''; } }">
        <!-- Header -->
        <div>
            <h1 class="text-4xl font-bold text-black font-inter tracking-tight">Archive</h1>
            <p class="text-emerald-900 font-semibold text-base font-inter">Archived projects. Restore one to make it active again.</p>
        </div>

        @if(session('success'))
            <div class="bg-[#1b8c00] text-white px-6 py-4 rounded-xl shadow-lg font-bold flex flex-wrap items-center justify-between gap-4">
                <span>{{ session('success') }}</span>
                @if(session('restored_id'))
                    <a href="{{ route('projects.index', ['view' => session('restored_id')]) }}" class="text-xs font-black uppercase tracking-widest underline opacity-90 hover:opacity-100">Open project</a>
                @endif
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-xl font-semibold text-sm">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Filters -->
        <form action="{{ route('archive.index') }}" method="GET" class="bg-white border border-emerald-100 rounded-2xl p-4 shadow-sm flex flex-wrap gap-4 items-center">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search archived projects..."
                   class="flex-grow max-w-md bg-gray-50 border-2 border-emerald-50 rounded-xl px-4 py-2.5 text-sm text-gray-700 focus:ring-emerald-500 focus:border-emerald-500">

            <select name="term" onchange="this.form.submit()" aria-label="School term" class="bg-gray-50 border-emerald-50 rounded-xl px-4 py-2.5 text-sm font-bold text-gray-700 focus:ring-emerald-500 focus:border-emerald-500 border-2">
                <option value="">All Terms</option>
                @foreach($terms as $term)
                    <option value="{{ $term->id }}" @selected((string) $termId === (string) $term->id)>{{ $term->code }}</option>
                @endforeach
            </select>

            @if(auth()->user()->seesAllDepartments())
                <select name="department" onchange="this.form.submit()" class="bg-gray-50 border-emerald-50 rounded-xl px-4 py-2.5 text-sm font-bold text-gray-700 focus:ring-emerald-500 focus:border-emerald-500 border-2">
                    <option value="">All Schools</option>
                    @foreach($schools as $school)
                        <option value="{{ $school->code }}" @selected($department === $school->code)>{{ $school->code }}</option>
                    @endforeach
                </select>
            @endif

            <select name="category" onchange="this.form.submit()" class="bg-gray-50 border-emerald-50 rounded-xl px-4 py-2.5 text-sm font-bold text-gray-700 focus:ring-emerald-500 focus:border-emerald-500 border-2">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->name }}" @selected($category === $cat->name)>{{ $cat->name }}</option>
                @endforeach
            </select>

            <button type="submit" class="bg-emerald-800 text-white px-5 py-2.5 rounded-xl text-sm font-bold hover:bg-emerald-900 transition-colors shadow-sm">Search</button>
        </form>

        <!-- Table -->
        <div class="bg-white border border-emerald-100 rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left font-inter">
                    <thead class="bg-white border-b border-gray-100">
                        <tr>
                            <th class="px-6 py-4 font-bold text-[10px] text-gray-400 uppercase tracking-widest">Project</th>
                            <th class="px-6 py-4 font-bold text-[10px] text-gray-400 uppercase tracking-widest">School</th>
                            <th class="px-6 py-4 font-bold text-[10px] text-gray-400 uppercase tracking-widest">Category</th>
                            <th class="px-6 py-4 font-bold text-[10px] text-gray-400 uppercase tracking-widest">Person in Charge</th>
                            <th class="px-6 py-4 font-bold text-[10px] text-gray-400 uppercase tracking-widest">Surveys / Responses</th>
                            <th class="px-6 py-4 font-bold text-[10px] text-gray-400 uppercase tracking-widest">Archived On</th>
                            <th class="px-6 py-4 font-bold text-[10px] text-gray-400 uppercase tracking-widest text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($projects as $project)
                            <tr class="hover:bg-emerald-50/30 transition-colors">
                                <td class="px-6 py-5">
                                    <p class="text-sm font-bold text-gray-900">{{ $project->project_name }}</p>
                                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mt-0.5">CES-Project #{{ str_pad($project->id, 3, '0', STR_PAD_LEFT) }}{{ $project->schoolTerm ? ' · '.$project->schoolTerm->code : '' }}</p>
                                </td>
                                <td class="px-6 py-5"><x-school-tag :code="$project->department" /></td>
                                <td class="px-6 py-5 text-sm text-gray-700">{{ $project->category ?? '—' }}</td>
                                <td class="px-6 py-5 text-sm text-gray-700">{{ $project->user->name ?? 'Unassigned' }}</td>
                                <td class="px-6 py-5 text-sm text-gray-700">{{ $project->surveys_count }} / {{ (int) $project->surveys_sum_respondents_count }}</td>
                                <td class="px-6 py-5 text-sm text-gray-700 whitespace-nowrap">{{ $project->deleted_at->format('M d, Y') }}</td>
                                <td class="px-6 py-5">
                                    <div class="flex justify-end items-center gap-3">
                                        <form action="{{ route('archive.projects.restore', $project->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="bg-emerald-800 text-white px-4 py-2 rounded-lg text-xs font-black uppercase tracking-widest hover:bg-emerald-900 transition-colors shadow-sm">
                                                Restore
                                            </button>
                                        </form>
                                        @if(auth()->user()->isSuperAdmin())
                                            <button type="button"
                                                    @click="askDelete(@js(['id' => $project->id, 'name' => $project->project_name, 'surveys' => $project->surveys_count, 'responses' => (int) $project->surveys_sum_respondents_count]))"
                                                    class="text-xs font-black uppercase tracking-widest text-red-600 hover:text-red-800 transition-colors">
                                                Delete permanently
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-20 text-center">
                                    <h3 class="text-lg font-bold text-gray-900">Nothing archived</h3>
                                    <p class="text-sm text-gray-500 mt-1">Projects you archive show up here.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($projects->hasPages())
            <div>{{ $projects->links() }}</div>
        @endif

        @if(auth()->user()->isSuperAdmin())
        <!-- Permanent delete confirmation -->
        <div x-show="deleting" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="delete-title" @keydown.escape.window="deleting = null">
            <div class="absolute inset-0 bg-gray-900/60" @click="deleting = null"></div>
            <form x-show="deleting" :action="deleting ? '{{ url('archive/projects') }}/' + deleting.id : ''" method="POST"
                  class="relative bg-white rounded-2xl shadow-2xl max-w-lg w-full p-8 space-y-5">
                @csrf
                @method('DELETE')
                <h2 id="delete-title" class="text-xl font-bold text-gray-900">Delete project permanently?</h2>
                <p class="text-sm text-gray-700" x-show="deleting">
                    This deletes <strong x-text="deleting?.name"></strong> and its
                    <strong x-text="(deleting?.surveys ?? 0) + ((deleting?.surveys === 1) ? ' survey' : ' surveys')"></strong> and
                    <strong x-text="(deleting?.responses ?? 0) + ((deleting?.responses === 1) ? ' response' : ' responses')"></strong>.
                    <span class="text-red-700 font-bold">This cannot be undone.</span>
                </p>
                <div class="space-y-2">
                    <label for="confirm_name" class="text-xs font-bold text-gray-500 uppercase tracking-widest">Type the project name to confirm</label>
                    <input id="confirm_name" type="text" name="confirm_name" x-model="typed" autocomplete="off"
                           class="w-full bg-gray-50 border-2 border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-red-500 focus:border-red-500">
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="deleting = null" class="px-5 py-2.5 text-sm font-bold text-gray-500 uppercase tracking-widest hover:text-gray-700">Cancel</button>
                    <button type="submit" :disabled="!deleting || typed !== deleting.name"
                            class="bg-red-600 text-white px-6 py-2.5 rounded-xl text-sm font-black uppercase tracking-widest shadow-md hover:bg-red-700 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
                        Delete permanently
                    </button>
                </div>
            </form>
        </div>
        @endif
    </div>
</x-layouts.dashboard>
