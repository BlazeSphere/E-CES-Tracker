<x-layouts.dashboard>
    <div x-data="{ 
        activeTab: @js(request('tab', 'schools')),
        showSchoolModal: false,
        showCommunityModal: false,
        showCategoryModal: false,
        categoryForm: { id: '', name: '' },
        showTermModal: false,
        termForm: { id: '', start_year: '', semester: 'A', starts_on: '', ends_on: '' },
        termCode() {
            const y = parseInt(this.termForm.start_year, 10);
            if (!y) return '—';
            const pad = (n) => String(n % 100).padStart(2, '0');
            return pad(y) + pad(y + 1) + '-' + this.termForm.semester;
        },
        openTermModal(term = null) {
            this.termForm = term ? { ...term } : { id: '', start_year: new Date().getFullYear(), semester: 'A', starts_on: '', ends_on: '' };
            this.showTermModal = true;
        },

        openCategoryModal(category = null) {
            this.categoryForm = category ? { ...category } : { id: '', name: '' };
            this.showCategoryModal = true;
        },
        schoolForm: { id: '', name: '', code: '', description: '' },
        communityForm: { id: '', name: '', code: '', address: '' },
        
        openSchoolModal(school = null) {
            if (school) {
                this.schoolForm = { ...school };
            } else {
                this.schoolForm = { id: '', name: '', code: '', description: '' };
            }
            this.showSchoolModal = true;
        },
        
        openCommunityModal(community = null) {
            if (community) {
                this.communityForm = { ...community };
            } else {
                this.communityForm = { id: '', name: '', code: '', address: '' };
            }
            this.showCommunityModal = true;
        }
    }" class="max-w-7xl mx-auto p-6 space-y-8">
        
        <!-- Header Section -->
        <div>
            <nav class="flex text-sm text-gray-500 mb-2 font-inter">
                <span>System</span>
                <span class="mx-2 text-gray-400">
                    <svg class="w-4 h-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </span>
                <span class="text-[#1b8c00] font-semibold">Settings</span>
            </nav>
            <h1 class="text-4xl md:text-5xl font-bold text-black font-inter">System Settings</h1>
            <p class="text-gray-500 mt-2">Manage organizational entities and community partners.</p>
        </div>

        <!-- Success Message -->
        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
                 class="bg-[#1b8c00] text-white px-6 py-4 rounded-xl shadow-lg flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span class="font-bold">{{ session('success') }}</span>
                </div>
                <button @click="show = false" class="text-white/80 hover:text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endif

        <!-- Error Message -->
        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-xl font-bold">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Tab System -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="flex border-b border-gray-100">
                <button @click="activeTab = 'schools'" 
                        :class="activeTab === 'schools' ? 'border-b-2 border-[#1b8c00] text-[#1b8c00] font-bold' : 'text-gray-400 font-medium'"
                        class="px-8 py-4 text-sm transition-all hover:bg-gray-50">
                    School Management
                </button>
                <button @click="activeTab = 'communities'" 
                        :class="activeTab === 'communities' ? 'border-b-2 border-[#1b8c00] text-[#1b8c00] font-bold' : 'text-gray-400 font-medium'"
                        class="px-8 py-4 text-sm transition-all hover:bg-gray-50">
                    Adopted Communities
                </button>
                <button @click="activeTab = 'categories'" 
                        :class="activeTab === 'categories' ? 'border-b-2 border-[#1b8c00] text-[#1b8c00] font-bold' : 'text-gray-400 font-medium'"
                        class="px-8 py-4 text-sm transition-all hover:bg-gray-50">
                    Project Categories
                </button>
                <button @click="activeTab = 'terms'"
                        :class="activeTab === 'terms' ? 'border-b-2 border-[#1b8c00] text-[#1b8c00] font-bold' : 'text-gray-400 font-medium'"
                        class="px-8 py-4 text-sm transition-all hover:bg-gray-50">
                    School Terms
                </button>
            </div>

            <!-- School Management Tab -->
            <div x-show="activeTab === 'schools'" class="p-6 space-y-6">
                <div class="flex justify-between items-center">
                    <h3 class="text-lg font-bold text-gray-900 font-inter">Registered Schools</h3>
                    <button @click="openSchoolModal()" class="bg-[#1b8c00] text-white px-4 py-2 rounded-lg text-sm font-bold flex items-center gap-2 hover:bg-[#167000] transition-colors shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Add School
                    </button>
                </div>

                <div class="overflow-x-auto border border-gray-100 rounded-xl">
                    <table class="w-full text-left font-inter">
                        <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-bold tracking-wider">
                            <tr>
                                <th class="px-6 py-4">Name</th>
                                <th class="px-6 py-4">Code</th>
                                <th class="px-6 py-4">Description</th>
                                <th class="px-6 py-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 text-sm">
                            @forelse($schools as $school)
                            <tr class="hover:bg-gray-50/50">
                                <td class="px-6 py-4 font-semibold text-gray-900">{{ $school->name }}</td>
                                <td class="px-6 py-4 text-gray-600">{{ $school->code }}</td>
                                <td class="px-6 py-4 text-gray-500 max-w-xs truncate">{{ $school->description ?? 'N/A' }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-4">
                                        <button @click="openSchoolModal({ id: {{ $school->id }}, name: '{{ addslashes($school->name) }}', code: '{{ $school->code }}', description: '{{ addslashes($school->description ?? '') }}' })" 
                                                class="text-[#1b8c00] font-bold hover:underline">
                                            Modify
                                        </button>
                                        <form action="{{ route('settings.school.destroy', $school->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this school?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 font-bold hover:underline">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="px-6 py-8 text-center text-gray-400 italic">No schools registered yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Adopted Communities Tab -->
            <div x-show="activeTab === 'communities'" class="p-6 space-y-6" x-cloak>
                <div class="flex justify-between items-center">
                    <h3 class="text-lg font-bold text-gray-900 font-inter">Partner Communities</h3>
                    <button @click="openCommunityModal()" class="bg-[#1b8c00] text-white px-4 py-2 rounded-lg text-sm font-bold flex items-center gap-2 hover:bg-[#167000] transition-colors shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Add Community
                    </button>
                </div>

                <div class="overflow-x-auto border border-gray-100 rounded-xl">
                    <table class="w-full text-left font-inter">
                        <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-bold tracking-wider">
                            <tr>
                                <th class="px-6 py-4">Name</th>
                                <th class="px-6 py-4">Code</th>
                                <th class="px-6 py-4">Address</th>
                                <th class="px-6 py-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 text-sm">
                            @forelse($communities as $community)
                            <tr class="hover:bg-gray-50/50">
                                <td class="px-6 py-4 font-semibold text-gray-900">{{ $community->name }}</td>
                                <td class="px-6 py-4 text-gray-600">{{ $community->code }}</td>
                                <td class="px-6 py-4 text-gray-500 max-w-xs truncate">{{ $community->address }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-4">
                                        <button @click="openCommunityModal({ id: {{ $community->id }}, name: '{{ addslashes($community->name) }}', code: '{{ $community->code }}', address: '{{ addslashes($community->address) }}' })"
                                                class="text-[#1b8c00] font-bold hover:underline">
                                            Modify
                                        </button>
                                        <form action="{{ route('settings.community.destroy', $community->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this community?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 font-bold hover:underline">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="px-6 py-8 text-center text-gray-400 italic">No communities registered yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Project Categories Tab -->
            <div x-show="activeTab === 'categories'" class="p-6 space-y-6" x-cloak>
                <div class="flex justify-between items-center">
                    <h3 class="text-lg font-bold text-gray-900 font-inter">Project Categories</h3>
                    <button @click="openCategoryModal()" class="bg-[#1b8c00] text-white px-4 py-2 rounded-lg text-sm font-bold flex items-center gap-2 hover:bg-[#167000] transition-colors shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Add Category
                    </button>
                </div>

                <div class="overflow-x-auto border border-gray-100 rounded-xl">
                    <table class="w-full text-left font-inter">
                        <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-bold tracking-wider">
                            <tr>
                                <th class="px-6 py-4">Name</th>
                                <th class="px-6 py-4">Projects</th>
                                <th class="px-6 py-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 text-sm">
                            @forelse($categories as $category)
                            <tr class="hover:bg-gray-50/50">
                                <td class="px-6 py-4 font-semibold text-gray-900">{{ $category->name }}</td>
                                <td class="px-6 py-4 text-gray-600">{{ $category->projects_count }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-4">
                                        <button @click="openCategoryModal(@js(['id' => $category->id, 'name' => $category->name]))"
                                                class="text-[#1b8c00] font-bold hover:underline">
                                            Modify
                                        </button>
                                        @if($category->projects_count === 0)
                                            <form action="{{ route('settings.category.destroy', $category) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this category?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 font-bold hover:underline">Delete</button>
                                            </form>
                                        @else
                                            <span class="text-gray-400 text-xs" title="Reassign or archive its projects first">In use</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="px-6 py-8 text-center text-gray-400 italic">No categories yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- School Terms Tab -->
            <div x-show="activeTab === 'terms'" class="p-6 space-y-6" x-cloak>
                <div class="flex justify-between items-center gap-4">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 font-inter">School Terms</h3>
                        <p class="text-xs text-gray-500 mt-1">New projects default to the current term. Setting a newer term as current archives the Completed projects of earlier terms.</p>
                    </div>
                    <button @click="openTermModal()" class="bg-[#1b8c00] text-white px-4 py-2 rounded-lg text-sm font-bold flex items-center gap-2 hover:bg-[#167000] transition-colors shadow-sm shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        Add Term
                    </button>
                </div>

                <div class="overflow-x-auto border border-gray-100 rounded-xl">
                    <table class="w-full text-left font-inter">
                        <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-bold tracking-wider">
                            <tr>
                                <th class="px-6 py-4">Term</th>
                                <th class="px-6 py-4">School Year</th>
                                <th class="px-6 py-4">Dates</th>
                                <th class="px-6 py-4">Projects</th>
                                <th class="px-6 py-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 text-sm">
                            @forelse($terms as $term)
                            <tr class="hover:bg-gray-50/50">
                                <td class="px-6 py-4 font-semibold text-gray-900 whitespace-nowrap">
                                    {{ $term->label }}
                                    @if($term->is_current)
                                        <span class="ml-2 inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#d9f99d] text-[#1b8c00]">Current</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-600 whitespace-nowrap">{{ $term->school_year }}</td>
                                <td class="px-6 py-4 text-gray-600 whitespace-nowrap">{{ $term->starts_on->format('M j, Y') }} – {{ $term->ends_on->format('M j, Y') }}</td>
                                <td class="px-6 py-4 text-gray-600">{{ $term->projects_count }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 whitespace-nowrap">
                                        <button @click="openTermModal(@js(['id' => $term->id, 'start_year' => $term->start_year, 'semester' => $term->semester, 'starts_on' => $term->starts_on->toDateString(), 'ends_on' => $term->ends_on->toDateString()]))"
                                                class="text-[#1b8c00] font-bold hover:underline">
                                            Modify
                                        </button>
                                        @unless($term->is_current)
                                            <form action="{{ route('settings.term.current', $term) }}" method="POST"
                                                  onsubmit="return confirm(@js('Make '.$term->code.' the current term? New projects will default to it.'.($term->archivable_count ? ' '.$term->archivable_count.' completed '.str('project')->plural($term->archivable_count).' of earlier terms will be archived.' : '')))">
                                                @csrf
                                                <button type="submit" class="text-gray-700 font-bold hover:underline">Set as current</button>
                                            </form>
                                            @if($term->projects_count === 0)
                                                <form action="{{ route('settings.term.destroy', $term) }}" method="POST" onsubmit="return confirm('Delete this term?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-600 font-bold hover:underline">Delete</button>
                                                </form>
                                            @else
                                                <span class="text-gray-400 text-xs" title="Projects belong to this term">In use</span>
                                            @endif
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="px-6 py-8 text-center text-gray-400 italic">No school terms yet. Add one, e.g. 2526-A (First Sem).</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Term Modal -->
        <template x-if="showTermModal">
            <div class="fixed inset-0 z-[100] overflow-y-auto flex items-center justify-center p-4">
                <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="showTermModal = false"></div>
                <div class="relative bg-white rounded-2xl shadow-2xl max-w-lg w-full p-8">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-2xl font-bold text-gray-900 font-inter" x-text="termForm.id ? 'Modify Term' : 'Add School Term'"></h3>
                        <button @click="showTermModal = false" class="text-gray-400 hover:text-gray-600" aria-label="Close"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                    </div>
                    <form action="{{ route('settings.term.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="id" x-model="termForm.id">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-1">
                                <label for="term-year" class="text-xs font-bold text-gray-400 uppercase tracking-wider font-inter">School Year Starts</label>
                                <input id="term-year" type="number" name="start_year" x-model="termForm.start_year" required min="2000" max="2098" class="w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-[#1b8c00] focus:border-[#1b8c00]">
                                <p class="text-xs text-gray-400" x-text="termForm.start_year ? 'School year ' + termForm.start_year + '-' + (parseInt(termForm.start_year, 10) + 1) : ''"></p>
                            </div>
                            <div class="space-y-1">
                                <label for="term-semester" class="text-xs font-bold text-gray-400 uppercase tracking-wider font-inter">Semester</label>
                                <select id="term-semester" name="semester" x-model="termForm.semester" required class="w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-[#1b8c00] focus:border-[#1b8c00]">
                                    @foreach(\App\Models\SchoolTerm::SEMESTERS as $letter => $name)
                                        <option value="{{ $letter }}">{{ $letter }} – {{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-1">
                                <label for="term-start" class="text-xs font-bold text-gray-400 uppercase tracking-wider font-inter">Starts On</label>
                                <input id="term-start" type="date" name="starts_on" x-model="termForm.starts_on" required class="w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-[#1b8c00] focus:border-[#1b8c00]">
                            </div>
                            <div class="space-y-1">
                                <label for="term-end" class="text-xs font-bold text-gray-400 uppercase tracking-wider font-inter">Ends On</label>
                                <input id="term-end" type="date" name="ends_on" x-model="termForm.ends_on" required class="w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-[#1b8c00] focus:border-[#1b8c00]">
                            </div>
                        </div>
                        <p class="text-sm text-gray-600">Term code: <span class="font-bold text-gray-900" x-text="termCode()"></span></p>
                        <p class="text-xs text-gray-400">Projects with no term whose start date falls in these dates are added to this term.</p>
                        <div class="flex gap-4 pt-4">
                            <button type="button" @click="showTermModal = false" class="flex-1 py-3 border border-gray-200 text-gray-700 font-bold rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
                            <button type="submit" class="flex-1 py-3 bg-[#1b8c00] text-white font-bold rounded-xl hover:bg-[#167000] shadow-md transition-all">Save Term</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- Category Modal -->
        <template x-if="showCategoryModal">
            <div class="fixed inset-0 z-[100] overflow-y-auto flex items-center justify-center p-4">
                <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="showCategoryModal = false"></div>
                <div class="relative bg-white rounded-2xl shadow-2xl max-w-lg w-full p-8">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-2xl font-bold text-gray-900 font-inter" x-text="categoryForm.id ? 'Rename Category' : 'Add New Category'"></h3>
                        <button @click="showCategoryModal = false" class="text-gray-400 hover:text-gray-600"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                    </div>
                    <form action="{{ route('settings.category.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="id" x-model="categoryForm.id">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-gray-400 uppercase tracking-wider font-inter">Category Name</label>
                            <input type="text" name="name" x-model="categoryForm.name" required maxlength="255" class="w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-[#1b8c00] focus:border-[#1b8c00]">
                            <p x-show="categoryForm.id" class="text-xs text-gray-400">Renaming also updates every project in this category.</p>
                        </div>
                        <div class="flex gap-4 pt-4">
                            <button type="button" @click="showCategoryModal = false" class="flex-1 py-3 border border-gray-200 text-gray-700 font-bold rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
                            <button type="submit" class="flex-1 py-3 bg-[#1b8c00] text-white font-bold rounded-xl hover:bg-[#167000] shadow-md transition-all">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- School Modal -->
        <template x-if="showSchoolModal">
            <div class="fixed inset-0 z-[100] overflow-y-auto flex items-center justify-center p-4">
                <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="showSchoolModal = false"></div>
                <div class="relative bg-white rounded-2xl shadow-2xl max-w-lg w-full p-8">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-2xl font-bold text-gray-900 font-inter" x-text="schoolForm.id ? 'Modify School' : 'Add New School'"></h3>
                        <button @click="showSchoolModal = false" class="text-gray-400 hover:text-gray-600"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                    </div>
                    <form action="{{ route('settings.school.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="id" x-model="schoolForm.id">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-gray-400 uppercase tracking-wider font-inter">School Name</label>
                            <input type="text" name="name" x-model="schoolForm.name" required class="w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-[#1b8c00] focus:border-[#1b8c00]">
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-gray-400 uppercase tracking-wider font-inter">Code</label>
                            <input type="text" name="code" x-model="schoolForm.code" required class="w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-[#1b8c00] focus:border-[#1b8c00]">
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-gray-400 uppercase tracking-wider font-inter">Description</label>
                            <textarea name="description" x-model="schoolForm.description" rows="3" class="w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-[#1b8c00] focus:border-[#1b8c00]"></textarea>
                        </div>
                        <div class="flex gap-4 pt-4">
                            <button type="button" @click="showSchoolModal = false" class="flex-1 py-3 border border-gray-200 text-gray-700 font-bold rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
                            <button type="submit" class="flex-1 py-3 bg-[#1b8c00] text-white font-bold rounded-xl hover:bg-[#167000] shadow-md transition-all">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- Community Modal -->
        <template x-if="showCommunityModal">
            <div class="fixed inset-0 z-[100] overflow-y-auto flex items-center justify-center p-4">
                <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="showCommunityModal = false"></div>
                <div class="relative bg-white rounded-2xl shadow-2xl max-w-lg w-full p-8">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-2xl font-bold text-gray-900 font-inter" x-text="communityForm.id ? 'Modify Community' : 'Add New Community'"></h3>
                        <button @click="showCommunityModal = false" class="text-gray-400 hover:text-gray-600"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                    </div>
                    <form action="{{ route('settings.community.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="id" x-model="communityForm.id">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-gray-400 uppercase tracking-wider font-inter">Community Name</label>
                            <input type="text" name="name" x-model="communityForm.name" required class="w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-[#1b8c00] focus:border-[#1b8c00]">
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-gray-400 uppercase tracking-wider font-inter">Code</label>
                            <input type="text" name="code" x-model="communityForm.code" required class="w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-[#1b8c00] focus:border-[#1b8c00]">
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-gray-400 uppercase tracking-wider font-inter">Address</label>
                            <input type="text" name="address" x-model="communityForm.address" required class="w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-[#1b8c00] focus:border-[#1b8c00]">
                        </div>
                        <div class="flex gap-4 pt-4">
                            <button type="button" @click="showCommunityModal = false" class="flex-1 py-3 border border-gray-200 text-gray-700 font-bold rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
                            <button type="submit" class="flex-1 py-3 bg-[#1b8c00] text-white font-bold rounded-xl hover:bg-[#167000] shadow-md transition-all">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

    </div>
</x-layouts.dashboard>
