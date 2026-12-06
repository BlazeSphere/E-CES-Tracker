<x-layouts.dashboard>
    <div class="max-w-4xl mx-auto p-6 space-y-8">
        <!-- Header -->
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-4xl font-bold text-black font-inter tracking-tight">Edit Survey</h1>
                <p class="text-emerald-900 font-semibold text-base font-inter">{{ $survey->title }}</p>
            </div>
            <a href="{{ route('surveys.show', $survey) }}" class="text-gray-500 hover:text-gray-700 font-bold text-sm flex items-center gap-2 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                Back to Survey
            </a>
        </div>

        <form action="{{ route('surveys.update', $survey) }}" method="POST" class="bg-white border-2 border-emerald-100 rounded-2xl p-8 shadow-sm space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
                <div class="md:col-span-8 space-y-2">
                    <label for="title" class="block text-xs font-bold text-gray-400 uppercase tracking-widest">Survey Title</label>
                    <input type="text" name="title" id="title" required maxlength="255" value="{{ old('title', $survey->title) }}"
                           class="w-full bg-gray-50 border-emerald-100 rounded-xl px-4 py-3 text-sm focus:ring-emerald-500 focus:border-emerald-500 transition-all font-medium border-2">
                    @error('title') <p class="text-red-500 text-[10px] mt-1 font-bold">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-4 space-y-2">
                    <label for="status" class="block text-xs font-bold text-gray-400 uppercase tracking-widest">Status</label>
                    <select name="status" id="status" class="w-full bg-gray-50 border-emerald-100 rounded-xl px-4 py-3 text-sm font-bold text-gray-700 border-2">
                        @foreach(['draft' => 'Draft (Private)', 'active' => 'Active (Public)', 'closed' => 'Closed (Finished)'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $survey->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status') <p class="text-red-500 text-[10px] mt-1 font-bold">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="space-y-2">
                <label for="description" class="block text-xs font-bold text-gray-400 uppercase tracking-widest">Description</label>
                <textarea name="description" id="description" rows="4"
                          class="w-full bg-gray-50 border-emerald-100 rounded-xl px-4 py-3 text-sm focus:ring-emerald-500 focus:border-emerald-500 transition-all font-medium border-2">{{ old('description', $survey->description) }}</textarea>
                @error('description') <p class="text-red-500 text-[10px] mt-1 font-bold">{{ $message }}</p> @enderror
            </div>

            <p class="text-xs text-gray-400">Questions can't be edited here yet.</p>

            <div class="flex gap-4 pt-2">
                <a href="{{ route('surveys.show', $survey) }}" class="flex-1 py-3 border border-gray-200 text-gray-700 font-bold rounded-xl hover:bg-gray-50 transition-colors text-center">Cancel</a>
                <button type="submit" class="flex-1 py-3 bg-emerald-800 text-white font-bold rounded-xl hover:bg-emerald-900 shadow-md transition-all">Save Changes</button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
