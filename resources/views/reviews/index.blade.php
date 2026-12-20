<x-app-layout>
    <x-slot name="title">Ulasan Hari Ini</x-slot>

    <div x-data="{
            cards: @js($cards),
            index: 0,
            flipped: false,
            completed: {{ (int) $completed_today }},
            busy: false,
            errorMsg: '',
            createOpen: false,
            newQuestion: '',
            newAnswer: '',
            get currentCard() {
                return this.cards[this.index] ?? null;
            },
            csrf() {
                return document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
            },
            async rate(ratingKey, label) {
                if (!this.currentCard || this.busy) return;
                this.busy = true;
                this.errorMsg = '';
                try {
                    const res = await fetch(`/reviews/${this.currentCard.id}/rate`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrf(),
                        },
                        body: JSON.stringify({ rating: ratingKey }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(data.message || 'Gagal menyimpan penilaian ulasan.');

                    this.completed++;
                    this.flipped = false;
                    this.index++;
                    this.$dispatch('app-toast', { message: `${label} · Jadwal ulang ${data.interval_days} hari lagi.` });
                } catch (e) {
                    this.errorMsg = e.message;
                } finally {
                    this.busy = false;
                }
            },
            async createCard() {
                if (!this.newQuestion.trim() || !this.newAnswer.trim() || this.busy) return;
                this.busy = true;
                this.errorMsg = '';
                try {
                    const res = await fetch('/flashcards', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrf(),
                        },
                        body: JSON.stringify({
                            question: this.newQuestion.trim(),
                            answer: this.newAnswer.trim(),
                        }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(data.message || 'Gagal membuat kartu.');

                    this.cards.push({
                        id: data.id,
                        question: data.question,
                        answer: data.answer,
                        topic_title: 'Umum',
                        interval_days: data.interval_days,
                        next_review_at: data.next_review_at,
                    });
                    this.newQuestion = '';
                    this.newAnswer = '';
                    this.createOpen = false;
                    this.$dispatch('app-toast', { message: 'Kartu ulasan ditambahkan ke antrean hari ini.' });
                } catch (e) {
                    this.errorMsg = e.message;
                } finally {
                    this.busy = false;
                }
            }
        }"
         class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Ulasan Hari Ini</h1>
                <p class="mt-0.5 text-xs font-medium text-slate-600">Ulasan memperkuat ingatan dan tidak menyalakan streak.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 tabular-nums">
                    Selesai hari ini: <span x-text="completed"></span>
                </span>
                <button type="button"
                        @click="createOpen = true"
                        class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                    Buat Kartu
                </button>
            </div>
        </div>

        <div x-show="errorMsg" style="display: none;" role="alert"
             class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900"
             x-text="errorMsg"></div>

        <!-- Kartu Aktif -->
        <template x-if="currentCard">
            <section class="mx-auto max-w-xl rounded-2xl border border-slate-200/90 bg-white p-6 shadow-sm sm:p-8 space-y-6">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-600 tabular-nums">
                    <span x-text="currentCard.topic_title"></span>
                    <span x-text="(index + 1) + '/' + cards.length"></span>
                </div>

                <!-- Pertanyaan -->
                <div class="rounded-2xl bg-slate-50 p-6 text-center">
                    <p class="text-xs font-semibold text-slate-500">Pertanyaan</p>
                    <p class="mt-2 text-lg font-bold text-slate-900" x-text="currentCard.question"></p>
                </div>

                <!-- Tombol Balik Jawaban -->
                <div x-show="!flipped" class="text-center">
                    <button type="button"
                            @click="flipped = true"
                            class="w-full sm:w-auto inline-flex min-h-[48px] items-center justify-center rounded-xl bg-brand-600 px-6 py-3 text-sm font-semibold text-white hover:bg-brand-700 transition-colors">
                        Lihat Jawaban
                    </button>
                </div>

                <!-- Jawaban & 4 Tombol Penilaian -->
                <div x-show="flipped" x-transition class="space-y-5" style="display: none;">
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-5">
                        <p class="text-xs font-semibold text-emerald-900">Jawaban</p>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-900" x-text="currentCard.answer"></p>
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <button type="button" :disabled="busy" @click="rate('lupa', 'Lupa')"
                                class="min-h-[48px] rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-800 hover:bg-rose-100 disabled:opacity-50">
                            Lupa<span class="block font-medium">1 hari</span>
                        </button>
                        <button type="button" :disabled="busy" @click="rate('sulit', 'Sulit')"
                                class="min-h-[48px] rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-900 hover:bg-amber-100 disabled:opacity-50">
                            Sulit<span class="block font-medium">Ulang cepat</span>
                        </button>
                        <button type="button" :disabled="busy" @click="rate('baik', 'Baik')"
                                class="min-h-[48px] rounded-xl border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-bold text-blue-800 hover:bg-blue-100 disabled:opacity-50">
                            Baik<span class="block font-medium">Interval naik</span>
                        </button>
                        <button type="button" :disabled="busy" @click="rate('mudah', 'Mudah')"
                                class="min-h-[48px] rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800 hover:bg-emerald-100 disabled:opacity-50">
                            Mudah<span class="block font-medium">Lompat 2x</span>
                        </button>
                    </div>
                </div>
            </section>
        </template>

        <!-- Selesai / Kosong -->
        <template x-if="!currentCard">
            <x-empty-state title="Semua ulasan hari ini selesai" description="Buat kartu baru dari Mode Fokus atau catatan untuk sesi ulasan berikutnya.">
                <button type="button" @click="createOpen = true"
                        class="inline-flex min-h-[44px] items-center rounded-xl bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                    Buat Kartu
                </button>
                <a href="{{ route('dashboard') }}" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                    Dashboard
                </a>
            </x-empty-state>
        </template>

        <!-- Modal Buat Kartu Baru -->
        <div x-show="createOpen"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
             style="display: none;"
             role="dialog"
             aria-modal="true"
             aria-labelledby="review-create-card-title">
            <div @click.away="createOpen = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 id="review-create-card-title" class="text-lg font-bold text-slate-900">Buat Kartu Ulasan</h3>
                <form @submit.prevent="createCard()" class="mt-4 space-y-4">
                    <div>
                        <label for="rev-card-q" class="block text-sm font-semibold text-slate-800">Pertanyaan</label>
                        <textarea id="rev-card-q" rows="2" required x-model="newQuestion"
                                  class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600"></textarea>
                    </div>
                    <div>
                        <label for="rev-card-a" class="block text-sm font-semibold text-slate-800">Jawaban</label>
                        <textarea id="rev-card-a" rows="3" required x-model="newAnswer"
                                  class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="createOpen = false" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">Batal</button>
                        <x-primary-button ::disabled="busy">Simpan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
