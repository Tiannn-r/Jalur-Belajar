<x-app-layout>
    <x-slot name="title">Pengaturan Notifikasi</x-slot>

    <div x-data="{
            vapidPublicKey: @js($vapid_public_key),
            subscriptionsCount: {{ (int) $subscriptions_count }},
            permissionState: (typeof Notification !== 'undefined') ? Notification.permission : 'unsupported',
            pushSupported: ('serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window),
            isSecure: (window.isSecureContext || location.hostname === 'localhost' || location.hostname === '127.0.0.1'),
            pushStatusMsg: '',
            pushErrorMsg: '',
            testingPush: false,
            subscribing: false,

            csrf() {
                return document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
            },

            urlBase64ToUint8Array(base64String) {
                const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
                const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                const rawData = window.atob(base64);
                return Uint8Array.from([...rawData].map((c) => c.charCodeAt(0)));
            },

            async enablePush() {
                this.pushErrorMsg = '';
                this.pushStatusMsg = '';

                if (!this.pushSupported) {
                    this.pushErrorMsg = 'Browser ini belum mendukung Web Push Notification.';
                    return;
                }
                if (!this.isSecure) {
                    this.pushErrorMsg = 'Web Push memerlukan koneksi HTTPS (kecuali di localhost).';
                    return;
                }

                this.subscribing = true;
                try {
                    const perm = await Notification.requestPermission();
                    this.permissionState = perm;
                    if (perm !== 'granted') {
                        this.pushErrorMsg = 'Izin notifikasi ditolak. Aktifkan lewat pengaturan izin situs di browser Anda.';
                        return;
                    }

                    const reg = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
                    await navigator.serviceWorker.ready;

                    if (!this.vapidPublicKey) {
                        this.pushStatusMsg = 'Service worker aktif, tetapi VAPID_PUBLIC_KEY belum diisi di .env server.';
                        return;
                    }

                    let sub = await reg.pushManager.getSubscription();
                    if (!sub) {
                        sub = await reg.pushManager.subscribe({
                            userVisibleOnly: true,
                            applicationServerKey: this.urlBase64ToUint8Array(this.vapidPublicKey),
                        });
                    }

                    const json = sub.toJSON();
                    const res = await fetch('/push/subscriptions', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrf(),
                        },
                        body: JSON.stringify({
                            endpoint: json.endpoint,
                            keys: json.keys,
                            content_encoding: (PushManager.supportedContentEncodings || ['aesgcm'])[0],
                        }),
                    });

                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(data.message || 'Gagal menyimpan subscription.');

                    this.subscriptionsCount = data.subscriptions_count ?? this.subscriptionsCount + 1;
                    this.pushStatusMsg = data.message || 'Perangkat terdaftar untuk Web Push.';
                    this.$dispatch('app-toast', { message: this.pushStatusMsg });
                } catch (e) {
                    this.pushErrorMsg = e.message || 'Gagal mendaftarkan Web Push.';
                } finally {
                    this.subscribing = false;
                }
            },

            async disablePush() {
                this.pushErrorMsg = '';
                this.pushStatusMsg = '';
                try {
                    const reg = await navigator.serviceWorker.getRegistration('/');
                    const sub = reg ? await reg.pushManager.getSubscription() : null;
                    if (sub) {
                        const endpoint = sub.endpoint;
                        await sub.unsubscribe();
                        const res = await fetch('/push/subscriptions', {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrf(),
                            },
                            body: JSON.stringify({ endpoint }),
                        });
                        const data = await res.json().catch(() => ({}));
                        this.subscriptionsCount = data.subscriptions_count ?? 0;
                    }
                    this.pushStatusMsg = 'Langganan push pada perangkat ini dinonaktifkan.';
                } catch (e) {
                    this.pushErrorMsg = e.message || 'Gagal menonaktifkan push.';
                }
            },

            async sendTest() {
                this.testingPush = true;
                this.pushErrorMsg = '';
                this.pushStatusMsg = '';
                try {
                    const res = await fetch('/settings/notifications/test', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrf(),
                        },
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(data.message || 'Gagal mengirim notifikasi uji.');
                    this.pushStatusMsg = data.message || 'Notifikasi uji terkirim.';
                    this.$dispatch('app-toast', { message: this.pushStatusMsg });
                } catch (e) {
                    this.pushErrorMsg = e.message;
                } finally {
                    this.testingPush = false;
                }
            }
        }"
         class="space-y-6">
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Pengaturan Notifikasi</h1>

        <!-- Web Push & Uji Notifikasi -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-7 space-y-5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Notifikasi Perangkat (Web Push &amp; PWA)</h2>
                    <p class="mt-0.5 text-xs text-slate-600">
                        Perangkat terdaftar: <strong class="tabular-nums" x-text="subscriptionsCount"></strong>
                        · Zona waktu: <strong>{{ $timezone }}</strong>
                        · Izin browser: <strong x-text="permissionState"></strong>
                    </p>
                </div>
            </div>

            <div x-show="pushStatusMsg" style="display: none;" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-900" x-text="pushStatusMsg"></div>
            <div x-show="pushErrorMsg" style="display: none;" role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-900" x-text="pushErrorMsg"></div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        :disabled="subscribing"
                        @click="enablePush()"
                        class="inline-flex min-h-[44px] items-center rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50 transition-colors">
                    <span x-text="subscribing ? 'Mendaftarkan...' : 'Aktifkan Notifikasi Perangkat'"></span>
                </button>
                <button type="button"
                        x-show="subscriptionsCount > 0"
                        @click="disablePush()"
                        class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                    Nonaktifkan Perangkat Ini
                </button>
                <button type="button"
                        :disabled="testingPush"
                        @click="sendTest()"
                        class="inline-flex min-h-[44px] items-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50 transition-colors">
                    <span x-text="testingPush ? 'Mengirim...' : 'Kirim Notifikasi Uji'"></span>
                </button>
            </div>

            <!-- Panduan Singkat iPhone (PWA) & Keterbatasan Localhost -->
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs leading-relaxed text-slate-700 space-y-1.5">
                <p class="font-bold text-slate-900">Panduan iPhone (iOS Safari) &amp; HP</p>
                <p>
                    Di <strong>iPhone</strong>: buka JalurBelajar di Safari → ketuk <strong>Bagikan (Share)</strong> → pilih <strong>Tambah ke Layar Utama (Add to Home Screen)</strong>, lalu buka dari ikon aplikasi agar izin notifikasi muncul.
                </p>
                <p>
                    Di <strong>localhost laptop</strong>, notifikasi dapat diuji tanpa HTTPS. Saat diakses dari <strong>HP</strong>, Web Push mewajibkan alamat <strong>HTTPS</strong> dengan sertifikat valid dan kunci VAPID terpasang di server.
                </p>
            </div>
        </section>

        <!-- Jadwal Pengingat & Email Cadangan -->
        <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-7">
            <form method="POST" action="{{ route('notifications.update') }}" class="space-y-5">
                @csrf
                @method('PATCH')

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="daily-time" class="block text-sm font-semibold text-slate-800">Pengingat belajar harian</label>
                        <input id="daily-time"
                               name="daily_reminder_time"
                               type="time"
                               value="{{ old('daily_reminder_time', $settings['daily_reminder_time']) }}"
                               required
                               class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                        <x-input-error :messages="$errors->get('daily_reminder_time')" class="mt-1" />
                    </div>

                    <div>
                        <label for="risk-time" class="block text-sm font-semibold text-slate-800">Pengingat streak terancam</label>
                        <input id="risk-time"
                               name="streak_risk_time"
                               type="time"
                               value="{{ old('streak_risk_time', $settings['streak_risk_time']) }}"
                               required
                               class="mt-1.5 block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                        <x-input-error :messages="$errors->get('streak_risk_time')" class="mt-1" />
                        <p class="mt-1 text-xs text-slate-600">Hanya dikirim bila streak &gt; 0, belum menyala, dan bukan hari istirahat.</p>
                    </div>
                </div>

                <div class="space-y-3 border-t border-slate-100 pt-4">
                    <label class="flex min-h-[44px] cursor-pointer items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Aktifkan pengingat Web Push</p>
                            <p class="text-xs text-slate-600">Kirim pengingat ke perangkat yang terdaftar.</p>
                        </div>
                        <input type="hidden" name="push_enabled" value="0" />
                        <input type="checkbox" name="push_enabled" value="1" @checked(old('push_enabled', $settings['push_enabled'])) class="h-5 w-5 rounded border-slate-300 text-brand-600 focus:ring-brand-600" />
                    </label>

                    <label class="flex min-h-[44px] cursor-pointer items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Email cadangan</p>
                            <p class="text-xs text-slate-600">Kirim pengingat lewat email bila push tidak aktif.</p>
                        </div>
                        <input type="hidden" name="email_enabled" value="0" />
                        <input type="checkbox" name="email_enabled" value="1" @checked(old('email_enabled', $settings['email_enabled'])) class="h-5 w-5 rounded border-slate-300 text-brand-600 focus:ring-brand-600" />
                    </label>

                    <label class="flex min-h-[44px] cursor-pointer items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Email ringkasan mingguan</p>
                            <p class="text-xs text-slate-600">Kirim rangkuman belajar tiap Senin pagi.</p>
                        </div>
                        <input type="hidden" name="weekly_summary_email" value="0" />
                        <input type="checkbox" name="weekly_summary_email" value="1" @checked(old('weekly_summary_email', $settings['weekly_summary_email'])) class="h-5 w-5 rounded border-slate-300 text-brand-600 focus:ring-brand-600" />
                    </label>

                    <label class="flex min-h-[44px] cursor-pointer items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Pengingat ulasan</p>
                            <p class="text-xs text-slate-600">Ingatkan jika ada kartu ulasan jatuh tempo hari ini.</p>
                        </div>
                        <input type="hidden" name="review_reminder_enabled" value="0" />
                        <input type="checkbox" name="review_reminder_enabled" value="1" @checked(old('review_reminder_enabled', $settings['review_reminder_enabled'])) class="h-5 w-5 rounded border-slate-300 text-brand-600 focus:ring-brand-600" />
                    </label>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4">
                    <x-primary-button>Simpan</x-primary-button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
