<x-app-layout>
    <x-slot name="title">Ulasan Hari Ini</x-slot>

    <div x-data="{
            cards: @js($cards),
            index: 0,
            flipped: false,
            completed: {{ (int) $completed_today }},
            get currentCard() {
                return this.cards[this.index] ?? null;
            },
            rate(label) {
                this.completed++;
                this.flipped = false;
                this.index++;
                this.$dispatch('mock-toast', { message: 'Dinilai ' + label + ' (pratinjau UI).' });
            }
        }"
         class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Ulasan Hari Ini</h1>
                <p class="mt-0.5 text-xs font-medium text-slate-600">Ulasan memperkuat ingatan dan tidak menyalakan streak.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 tabular-nums">
                Selesai hari ini: <span x-text="completed"></span>
            </span>
        </div>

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
                        <button type="button" @click="rate('Lupa (1 hari)')"
                                class="min-h-[48px] rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-800 hover:bg-rose-100">
                            Lupa<span class="block font-medium">1 hari</span>
                        </button>
                        <button type="button" @click="rate('Sulit')"
                                class="min-h-[48px] rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-900 hover:bg-amber-100">
                            Sulit<span class="block font-medium">Ulang cepat</span>
                        </button>
                        <button type="button" @click="rate('Baik')"
                                class="min-h-[48px] rounded-xl border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-bold text-blue-800 hover:bg-blue-100">
                            Baik<span class="block font-medium">Interval naik</span>
                        </button>
                        <button type="button" @click="rate('Mudah')"
                                class="min-h-[48px] rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800 hover:bg-emerald-100">
                            Mudah<span class="block font-medium">Lompat 2x</span>
                        </button>
                    </div>
                </div>
            </section>
        </template>

        <!-- Selesai / Kosong -->
        <template x-if="!currentCard">
            <x-empty-state title="Semua ulasan hari ini selesai" description="Buat kartu baru dari Mode Fokus atau catatan untuk sesi ulasan berikutnya.">
                <a href="{{ route('dashboard') }}" class="inline-flex min-h-[44px] items-center rounded-xl bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                    Dashboard
                </a>
            </x-empty-state>
        </template>
    </div>
</x-app-layout>
