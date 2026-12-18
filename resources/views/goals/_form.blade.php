@php
    $goal = $goal ?? null;
    $startDateValue = $goal?->start_date instanceof \DateTimeInterface
        ? $goal->start_date->format('Y-m-d')
        : ($goal->start_date ?? '');
    $targetDateValue = $goal?->target_date instanceof \DateTimeInterface
        ? $goal->target_date->format('Y-m-d')
        : ($goal->target_date ?? '');
@endphp

<div class="space-y-5">
    <div>
        <label for="title" class="block text-sm font-semibold text-slate-800">
            Judul <span class="text-rose-600">*</span>
        </label>
        <input id="title"
               name="title"
               type="text"
               required
               value="{{ old('title', $goal->title ?? '') }}"
               class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
        <x-input-error :messages="$errors->get('title')" class="mt-1.5" />
    </div>

    <div>
        <label for="description" class="block text-sm font-semibold text-slate-800">Deskripsi</label>
        <textarea id="description"
                  name="description"
                  rows="3"
                  class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">{{ old('description', $goal->description ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
    </div>

    <div>
        <label for="motivation" class="block text-sm font-semibold text-slate-800">Motivasi</label>
        <textarea id="motivation"
                  name="motivation"
                  rows="2"
                  class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">{{ old('motivation', $goal->motivation ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('motivation')" class="mt-1.5" />
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="start_level" class="block text-sm font-semibold text-slate-800">Level awal</label>
            <input id="start_level"
                   name="start_level"
                   type="text"
                   value="{{ old('start_level', $goal->start_level ?? '') }}"
                   class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
            <x-input-error :messages="$errors->get('start_level')" class="mt-1.5" />
        </div>

        <div>
            <label for="target_level" class="block text-sm font-semibold text-slate-800">Level target</label>
            <input id="target_level"
                   name="target_level"
                   type="text"
                   value="{{ old('target_level', $goal->target_level ?? '') }}"
                   class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
            <x-input-error :messages="$errors->get('target_level')" class="mt-1.5" />
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="start_date" class="block text-sm font-semibold text-slate-800">Tanggal mulai</label>
            <input id="start_date"
                   name="start_date"
                   type="date"
                   value="{{ old('start_date', $startDateValue) }}"
                   class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
            <x-input-error :messages="$errors->get('start_date')" class="mt-1.5" />
        </div>

        <div>
            <label for="target_date" class="block text-sm font-semibold text-slate-800">Target selesai</label>
            <input id="target_date"
                   name="target_date"
                   type="date"
                   value="{{ old('target_date', $targetDateValue) }}"
                   class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
            <x-input-error :messages="$errors->get('target_date')" class="mt-1.5" />
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="priority" class="block text-sm font-semibold text-slate-800">Prioritas</label>
            @php $selectedPriority = old('priority', $goal->priority ?? 'sedang'); @endphp
            <select id="priority"
                    name="priority"
                    class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                <option value="rendah" @selected($selectedPriority === 'rendah')>Rendah</option>
                <option value="sedang" @selected($selectedPriority === 'sedang')>Sedang</option>
                <option value="tinggi" @selected($selectedPriority === 'tinggi')>Tinggi</option>
            </select>
            <x-input-error :messages="$errors->get('priority')" class="mt-1.5" />
        </div>

        <div>
            <label for="status" class="block text-sm font-semibold text-slate-800">Status</label>
            @php $selectedStatus = old('status', $goal->status ?? 'aktif'); @endphp
            <select id="status"
                    name="status"
                    class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                <option value="aktif" @selected($selectedStatus === 'aktif')>Aktif</option>
                <option value="ditunda" @selected($selectedStatus === 'ditunda')>Ditunda</option>
                <option value="selesai" @selected($selectedStatus === 'selesai')>Selesai</option>
                <option value="diarsipkan" @selected($selectedStatus === 'diarsipkan')>Diarsipkan</option>
            </select>
            <x-input-error :messages="$errors->get('status')" class="mt-1.5" />
        </div>
    </div>
</div>
