{{-- Modal hapus tujuan wajib ketik nama tujuan persis (Aturan A3) --}}
<div x-data="{ open: false, goalId: null, goalTitle: '', confirmText: '' }"
     @open-delete-goal.window="open = true; goalId = $event.detail.id; goalTitle = $event.detail.title; confirmText = ''"
     x-show="open"
     x-transition.opacity
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
     style="display: none;"
     role="dialog"
     aria-modal="true"
     aria-labelledby="delete-goal-title">
    <div @click.away="open = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <h3 id="delete-goal-title" class="text-lg font-bold text-slate-900">Hapus tujuan permanen?</h3>
        <p class="mt-2 text-sm text-slate-600">
            Seluruh tahap, topik, dan sub-tugas terkunci di dalam tujuan ini akan ikut terhapus.
        </p>

        <div class="mt-4">
            <label for="confirm-goal-name" class="block text-xs font-semibold text-slate-700">
                Ketik nama tujuan: <span x-text="goalTitle" class="text-slate-900"></span>
            </label>
            <input id="confirm-goal-name"
                   type="text"
                   x-model="confirmText"
                   class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-rose-600 focus:ring-rose-600" />
        </div>

        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="button"
                    @click="open = false"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                Batal
            </button>

            <button type="button"
                    @click="open = false; $dispatch('mock-toast', { message: 'Tujuan diarsipkan (pratinjau UI).' })"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-900 hover:bg-amber-100">
                Arsipkan
            </button>

            <button type="button"
                    :disabled="confirmText.trim() !== goalTitle"
                    @click="open = false; $dispatch('mock-toast', { message: 'Tujuan dihapus (pratinjau UI).' })"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800 disabled:cursor-not-allowed disabled:opacity-40">
                Hapus
            </button>
        </div>
    </div>
</div>
