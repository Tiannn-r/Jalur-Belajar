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

        <form method="POST" :action="'/goals/' + goalId" class="mt-4 space-y-4">
            @csrf
            @method('DELETE')

            <div>
                <label for="confirm-goal-name" class="block text-xs font-semibold text-slate-700">
                    Ketik nama tujuan: <span x-text="goalTitle" class="text-slate-900"></span>
                </label>
                <input id="confirm-goal-name"
                       name="confirm_title"
                       type="text"
                       x-model="confirmText"
                       required
                       class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-rose-600 focus:ring-rose-600" />
            </div>

            <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                <button type="button"
                        @click="open = false"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                    Batal
                </button>

                <button type="submit"
                        form="archive-goal-form"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-900 hover:bg-amber-100">
                    Arsipkan
                </button>

                <button type="submit"
                        :disabled="confirmText.trim() !== goalTitle"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800 disabled:cursor-not-allowed disabled:opacity-40">
                    Hapus
                </button>
            </div>
        </form>

        <form id="archive-goal-form" method="POST" :action="'/goals/' + goalId + '/status'" class="hidden">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="diarsipkan" />
        </form>
    </div>
</div>
