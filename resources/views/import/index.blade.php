<x-app-layout>
    <x-slot name="title">Import Roadmap</x-slot>

    <div x-data="{
            sourceType: @js(old('source_type', 'file')),
            fileName: '',
            fileSize: '',
            handleFile(event) {
                const file = event.target.files[0];
                if (!file) return;
                this.fileName = file.name;
                this.fileSize = (file.size / 1024).toFixed(1) + ' KB';
            }
        }"
         class="space-y-6">
        <a href="{{ route('goals.index') }}" class="inline-flex min-h-[44px] items-center text-sm font-semibold text-slate-700 hover:text-slate-900">
            Roadmap
        </a>

        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-8">
            <ol class="grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
                <li class="rounded-xl bg-brand-50 px-3 py-2 font-semibold text-brand-700 ring-1 ring-brand-200">1. Sumber</li>
                <li class="rounded-xl bg-brand-50 px-3 py-2 font-semibold text-brand-700 ring-1 ring-brand-200">2. Data</li>
                <li class="rounded-xl bg-slate-100 px-3 py-2 font-medium text-slate-600">3. Pratinjau</li>
                <li class="rounded-xl bg-slate-100 px-3 py-2 font-medium text-slate-600">4. Simpan</li>
            </ol>

            <h1 class="mt-6 text-xl font-bold tracking-tight text-slate-900">Import Roadmap</h1>

            <!-- Langkah 1: Pilih Sumber -->
            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <button type="button"
                        @click="sourceType = 'file'"
                        :class="sourceType === 'file' ? 'border-brand-600 bg-brand-50/40 ring-1 ring-brand-600' : 'border-slate-200 bg-white hover:border-slate-300'"
                        class="min-h-[84px] rounded-2xl border p-4 text-left transition-colors">
                    <p class="text-sm font-bold text-slate-900">Unggah File</p>
                    <p class="mt-1 text-xs text-slate-600">.csv, .json, .md, .txt (maks 2 MB)</p>
                </button>

                <button type="button"
                        @click="sourceType = 'text'"
                        :class="sourceType === 'text' ? 'border-brand-600 bg-brand-50/40 ring-1 ring-brand-600' : 'border-slate-200 bg-white hover:border-slate-300'"
                        class="min-h-[84px] rounded-2xl border p-4 text-left transition-colors">
                    <p class="text-sm font-bold text-slate-900">Tempel Teks</p>
                    <p class="mt-1 text-xs text-slate-600">Markdown atau daftar bertingkat</p>
                </button>
            </div>

            <!-- Unduh Template Nyata -->
            <div class="mt-4 flex flex-wrap items-center gap-3 text-xs font-medium text-slate-600">
                <span>Template:</span>
                <a href="{{ route('import.template', 'csv') }}" class="inline-flex min-h-[36px] items-center font-semibold text-brand-700 hover:underline">CSV</a>
                <a href="{{ route('import.template', 'json') }}" class="inline-flex min-h-[36px] items-center font-semibold text-brand-700 hover:underline">JSON</a>
                <a href="{{ route('import.template', 'markdown') }}" class="inline-flex min-h-[36px] items-center font-semibold text-brand-700 hover:underline">Markdown</a>
            </div>

            <!-- Langkah 2: Form Kirim ke Parser Backend -->
            <form method="POST" action="{{ route('import.preview.store') }}" enctype="multipart/form-data" class="mt-6 space-y-5 border-t border-slate-100 pt-6">
                @csrf
                <input type="hidden" name="source_type" :value="sourceType" />

                <div x-show="sourceType === 'file'">
                    <label for="roadmap-file"
                           class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center hover:border-brand-400 transition-colors">
                        <svg class="h-8 w-8 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                        </svg>
                        <p class="mt-3 text-sm font-semibold text-slate-800">Pilih atau tarik file</p>
                        <p class="mt-1 text-xs text-slate-600">UTF-8, maks 2 MB</p>
                        <input id="roadmap-file"
                               name="file"
                               type="file"
                               accept=".csv,.json,.md,.txt"
                               @change="handleFile($event)"
                               class="sr-only" />
                    </label>

                    <div x-show="fileName" class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-medium text-emerald-900" style="display: none;">
                        <strong x-text="fileName"></strong> (<span x-text="fileSize"></span>)
                    </div>
                    <x-input-error :messages="$errors->get('file')" class="mt-2" />
                </div>

                <div x-show="sourceType === 'text'" style="display: none;">
                    <label for="roadmap-text" class="block text-sm font-semibold text-slate-800">Teks Roadmap</label>
                    <textarea id="roadmap-text"
                              name="text"
                              rows="9"
                              placeholder="# Judul Tujuan&#10;## Tahap 1&#10;- Topik 1 (5 jam)"
                              class="mt-2 block w-full rounded-xl border-slate-300 font-mono text-xs leading-relaxed focus:border-brand-600 focus:ring-brand-600">{{ old('text') }}</textarea>
                    <x-input-error :messages="$errors->get('text')" class="mt-2" />
                </div>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <a href="{{ route('goals.index') }}"
                       class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                        Batal
                    </a>
                    <x-primary-button>Pratinjau</x-primary-button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
