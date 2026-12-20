<x-app-layout>
    <x-slot name="title">Pengaturan Notifikasi</x-slot>

    <div x-data="{
            pushEnabled: @js($settings['push_enabled']),
            emailEnabled: @js($settings['email_enabled']),
            weeklySummaryEmail: @js($settings['weekly_summary_email']),
            reviewReminderEnabled: @js($settings['review_reminder_enabled']),
            dailyTime: @js($settings['daily_reminder_time']),
            streakRiskTime: @js($settings['streak_risk_time']),
            permissionState: 'default',
            testingPush: false,
            saving: false,
            requestPermission() {
                this.permissionState = 'granted';
                this.pushEnabled = true;
                this.$dispatch('mock-toast', { message: 'Izin notifikasi browser diberikan (pratinjau UI).' });
            },
            sendTest() {
                this.testingPush = true;
                setTimeout(() => {
                    this.testingPush = false;
                    this.$dispatch('mock-toast', { message: 'Notifikasi uji terkirim: Waktunya jaga streak belajar Anda!' });
                }, 600);
            }
        }"
         class="space-y-6">
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Pengaturan Notifikasi</h1>

        @if (! empty($mockError))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900" role="alert">
                {{ $mockError }}
            </div>
        @endif

        <!-- Web Push & Uji Notifikasi -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-7 space-y-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Notifikasi Perangkat (Web Push)</h2>
                    <p class="mt-0.5 text-xs text-slate-600">
                        Perangkat terdaftar: <strong class="tabular-nums">{{ $subscriptions_count }}</strong> · Zona waktu: <strong>{{ $timezone }}</strong>
                    </p>
                </div>

                <label class="inline-flex min-h-[44px] cursor-pointer items-center gap-2.5">
                    <input type="checkbox" x-model="pushEnabled" class="h-5 w-5 rounded border-slate-300 text-brand-600 focus:ring-brand-600" />
                    <span class="text-sm font-semibold text-slate-800">Aktifkan</span>
                </label>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        @click="requestPermission()"
                        class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                    Minta Izin Browser
                </button>
                <button type="button"
                        :disabled="testingPush"
                        @click="sendTest()"
                        class="inline-flex min-h-[44px] items-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50 transition-colors">
                    <span x-text="testingPush ? 'Mengirim...' : 'Kirim Notifikasi Uji'"></span>
                </button>
            </div>

            <!-- Panduan Singkat iPhone (PWA) -->
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs leading-relaxed text-slate-700">
                <p class="font-bold text-slate-900">Panduan iPhone (iOS Safari)</p>
                <p class="mt-1">
                    Buka JalurBelajar di Safari → ketuk tombol <strong>Bagikan (Share)</strong> → pilih <strong>Tambah ke Layar Utama (Add to Home Screen)</strong>, lalu buka dari ikon layar utama untuk mengaktifkan notifikasi.
                </p>
            </div>
        </section>

        <!-- Jadwal Pengingat & Email Cadangan -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-7">
            <form @submit.prevent="saving = true; setTimeout(() => { saving = false; $dispatch('mock-toast', { message: 'Pengaturan notifikasi disimpan (pratinjau UI).' }); }, 500)"
                  class="space-y-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="daily-time" class="block text-sm font-semibold text-slate-800">Pengingat belajar harian</label>
                        <input id="daily-time"
                               type="time"
                               x-model="dailyTime"
                               class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                    </div>

                    <div>
                        <label for="risk-time" class="block text-sm font-semibold text-slate-800">Pengingat streak terancam</label>
                        <input id="risk-time"
                               type="time"
                               x-model="streakRiskTime"
                               class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                        <p class="mt-1 text-xs text-slate-600">Hanya dikirim bila streak &gt; 0, belum menyala, dan bukan hari istirahat.</p>
                    </div>
                </div>

                <div class="space-y-3 border-t border-slate-100 pt-4">
                    <label class="flex min-h-[44px] cursor-pointer items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Email cadangan</p>
                            <p class="text-xs text-slate-600">Kirim pengingat lewat email bila push tidak aktif.</p>
                        </div>
                        <input type="checkbox" x-model="emailEnabled" class="h-5 w-5 rounded border-slate-300 text-brand-600 focus:ring-brand-600" />
                    </label>

                    <label class="flex min-h-[44px] cursor-pointer items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Email ringkasan mingguan</p>
                            <p class="text-xs text-slate-600">Kirim rangkuman belajar tiap akhir pekan.</p>
                        </div>
                        <input type="checkbox" x-model="weeklySummaryEmail" class="h-5 w-5 rounded border-slate-300 text-brand-600 focus:ring-brand-600" />
                    </label>

                    <label class="flex min-h-[44px] cursor-pointer items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Pengingat ulasan</p>
                            <p class="text-xs text-slate-600">Ingatkan jika ada kartu ulasan jatuh tempo hari ini.</p>
                        </div>
                        <input type="checkbox" x-model="reviewReminderEnabled" class="h-5 w-5 rounded border-slate-300 text-brand-600 focus:ring-brand-600" />
                    </label>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4">
                    <x-primary-button ::disabled="saving">
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan'"></span>
                    </x-primary-button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
