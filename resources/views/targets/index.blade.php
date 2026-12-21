<x-app-layout>
    <x-slot name="title">Target</x-slot>

    <div x-data="{
            createOpen: false,
            editOpen: false,
            filterPeriod: 'all',
            isRecurring: true,
            editTarget: {
                id: null,
                title: '',
                period_type: 'weekly',
                metric_type: 'minutes',
                target_value: 60,
                goal_id: '',
                is_recurring: true,
                period_start: '',
                period_end: ''
            },
            openEdit(t) {
                this.editTarget = {
                    id: t.id,
                    title: t.title || '',
                    period_type: t.period_type,
                    metric_type: t.metric_type,
                    target_value: t.target_value,
                    goal_id: t.goal_id ? String(t.goal_id) : '',
                    is_recurring: Boolean(t.is_recurring),
                    period_start: t.period_start || '',
                    period_end: t.period_end || ''
                };
                this.editOpen = true;
            }
        }"
         class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Target</h1>
            <button type="button"
                    @click="createOpen = true"
                    class="w-full sm:w-auto inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                Tambah Target
            </button>
        </div>

        <!-- Filter Periode -->
        <div class="flex flex-wrap gap-2">
            @foreach (['all' => 'Semua', 'daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'yearly' => 'Tahunan'] as $key => $label)
                <button type="button"
                        @click="filterPeriod = '{{ $key }}'"
                        :class="filterPeriod === '{{ $key }}' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50'"
                        class="inline-flex min-h-[40px] items-center rounded-xl px-3.5 py-2 text-xs font-semibold transition-colors">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <!-- Daftar Target -->
        @if (empty($targets))
            <x-empty-state title="Belum ada target belajar" description="Buat target harian, mingguan, bulanan, atau tahunan.">
                <button type="button" @click="createOpen = true"
                        class="inline-flex min-h-[44px] items-center rounded-xl bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                    Tambah Target
                </button>
            </x-empty-state>
        @else
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @foreach ($targets as $target)
                    <article x-show="filterPeriod === 'all' || filterPeriod === '{{ $target['period_type'] }}'"
                             class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm space-y-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700">{{ $target['period_label'] }}</span>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                        {{ $target['is_recurring'] ? 'Berulang' : 'Satu periode' }}
                                    </span>
                                </div>
                                <h2 class="mt-2 text-base font-bold text-slate-900">
                                    {{ $target['title'] ?: 'Target '.$target['period_label'] }}
                                </h2>
                                <p class="text-xs font-medium text-slate-600">{{ $target['goal_title'] }}</p>
                            </div>

                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button"
                                        @click="openEdit(@js($target))"
                                        class="inline-flex h-10 items-center justify-center rounded-xl px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                                        aria-label="Ubah target">Ubah</button>

                                <form method="POST" action="{{ route('targets.destroy', $target['id']) }}" onsubmit="return confirm('Hapus target ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-500 hover:bg-rose-50 hover:text-rose-700"
                                            aria-label="Hapus target">&times;</button>
                                </form>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between text-xs font-semibold tabular-nums">
                                <span class="text-slate-700">{{ $target['current_value'] }}/{{ $target['target_value'] }} {{ $target['metric_label'] }}</span>
                                <span class="text-emerald-700">{{ $target['percent'] }}%</span>
                            </div>
                            <x-progress-bar :percent="$target['percent']" class="mt-2" />
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        <!-- Modal Tambah Target -->
        <div x-show="createOpen"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
             style="display: none;"
             role="dialog"
             aria-modal="true"
             aria-labelledby="new-target-title">
            <div @click.away="createOpen = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 id="new-target-title" class="text-lg font-bold text-slate-900">Tambah Target</h3>
                <form method="POST" action="{{ route('targets.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="target-title" class="block text-sm font-semibold text-slate-800">Judul (opsional)</label>
                        <input id="target-title" name="title" type="text" value="{{ old('title') }}" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="target-period" class="block text-sm font-semibold text-slate-800">Periode</label>
                            <select id="target-period" name="period_type" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm">
                                <option value="daily">Harian</option>
                                <option value="weekly" selected>Mingguan</option>
                                <option value="monthly">Bulanan</option>
                                <option value="yearly">Tahunan</option>
                            </select>
                        </div>
                        <div>
                            <label for="target-metric" class="block text-sm font-semibold text-slate-800">Metrik</label>
                            <select id="target-metric" name="metric_type" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm">
                                <option value="minutes">Menit belajar</option>
                                <option value="tasks">Sub-tugas selesai</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="target-val" class="block text-sm font-semibold text-slate-800">Nilai target</label>
                            <input id="target-val" name="target_value" type="number" min="1" required value="{{ old('target_value', 60) }}" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label for="target-goal" class="block text-sm font-semibold text-slate-800">Cakupan</label>
                            <select id="target-goal" name="goal_id" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm">
                                <option value="">Semua tujuan</option>
                                @foreach ($goals as $goal)
                                    <option value="{{ $goal['id'] }}">{{ $goal['title'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <label class="flex min-h-[40px] cursor-pointer items-center gap-2 text-sm font-medium text-slate-800">
                        <input type="hidden" name="is_recurring" value="0" />
                        <input type="checkbox" name="is_recurring" value="1" x-model="isRecurring" class="h-4 w-4 rounded border-slate-300 text-brand-600" />
                        <span>Berulang tiap periode</span>
                    </label>
                    <div x-show="!isRecurring" class="grid grid-cols-2 gap-3" style="display: none;">
                        <div>
                            <label for="period-start" class="block text-xs font-semibold text-slate-700">Mulai</label>
                            <input id="period-start" name="period_start" type="date" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label for="period-end" class="block text-xs font-semibold text-slate-700">Sampai</label>
                            <input id="period-end" name="period_end" type="date" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="createOpen = false" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">Batal</button>
                        <x-primary-button>Simpan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Ubah Target -->
        <div x-show="editOpen"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
             style="display: none;"
             role="dialog"
             aria-modal="true"
             aria-labelledby="edit-target-title">
            <div @click.away="editOpen = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 id="edit-target-title" class="text-lg font-bold text-slate-900">Ubah Target</h3>
                <form method="POST" :action="'/targets/' + editTarget.id" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="edit-t-title" class="block text-sm font-semibold text-slate-800">Judul (opsional)</label>
                        <input id="edit-t-title" name="title" type="text" x-model="editTarget.title" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="edit-t-period" class="block text-sm font-semibold text-slate-800">Periode</label>
                            <select id="edit-t-period" name="period_type" x-model="editTarget.period_type" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm">
                                <option value="daily">Harian</option>
                                <option value="weekly">Mingguan</option>
                                <option value="monthly">Bulanan</option>
                                <option value="yearly">Tahunan</option>
                            </select>
                        </div>
                        <div>
                            <label for="edit-t-metric" class="block text-sm font-semibold text-slate-800">Metrik</label>
                            <select id="edit-t-metric" name="metric_type" x-model="editTarget.metric_type" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm">
                                <option value="minutes">Menit belajar</option>
                                <option value="tasks">Sub-tugas selesai</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="edit-t-val" class="block text-sm font-semibold text-slate-800">Nilai target</label>
                            <input id="edit-t-val" name="target_value" type="number" min="1" required x-model="editTarget.target_value" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label for="edit-t-goal" class="block text-sm font-semibold text-slate-800">Cakupan</label>
                            <select id="edit-t-goal" name="goal_id" x-model="editTarget.goal_id" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm">
                                <option value="">Semua tujuan</option>
                                @foreach ($goals as $goal)
                                    <option value="{{ $goal['id'] }}">{{ $goal['title'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <label class="flex min-h-[40px] cursor-pointer items-center gap-2 text-sm font-medium text-slate-800">
                        <input type="hidden" name="is_recurring" value="0" />
                        <input type="checkbox" name="is_recurring" value="1" x-model="editTarget.is_recurring" class="h-4 w-4 rounded border-slate-300 text-brand-600" />
                        <span>Berulang tiap periode</span>
                    </label>
                    <div x-show="!editTarget.is_recurring" class="grid grid-cols-2 gap-3" style="display: none;">
                        <div>
                            <label for="edit-p-start" class="block text-xs font-semibold text-slate-700">Mulai</label>
                            <input id="edit-p-start" name="period_start" type="date" x-model="editTarget.period_start" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label for="edit-p-end" class="block text-xs font-semibold text-slate-700">Sampai</label>
                            <input id="edit-p-end" name="period_end" type="date" x-model="editTarget.period_end" class="mt-1 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editOpen = false" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">Batal</button>
                        <x-primary-button>Simpan Perubahan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
