<x-app-layout>
    <x-slot name="title">Mode Fokus — {{ $task['title'] }}</x-slot>

    {{-- Mode Fokus tersambung penuh ke StudySessionService via AJAX (CSRF + server clock sync) --}}
    <div x-data="{
            sessionId: {{ (int) $session['id'] }},
            activeSeconds: {{ (int) $session['computed_active_seconds'] }},
            pausedSeconds: {{ (int) $session['paused_seconds'] }},
            priorSeconds: {{ (int) $session['prior_active_seconds'] }},
            isOnBreak: @js($session['status'] === 'on_break'),
            isFinished: false,
            busy: false,
            errorBanner: '',

            showStreakAnim: false,
            streakCurrent: {{ (int) ($streak_current ?? 0) }},
            streakLongest: {{ (int) ($streak_longest ?? 0) }},
            petStage: 'remaja',
            petLabel: 'Pet ceria dengan api streak menyala',
            newBadges: [],

            reflection: '',
            reflectionSaved: false,
            lastHeartbeatLabel: 'Tersambung',
            heartbeatFailed: false,
            exitModalOpen: false,
            pendingExitUrl: @js(route('topics.show', $task['topic']['id'])),

            resources: @js($resources),
            newResTitle: '',
            newResType: 'link',
            newResUrl: '',
            resError: '',

            notes: @js($notes),
            newNoteBody: '',

            cardModalOpen: false,
            cardQuestion: '',
            cardAnswer: '',
            cardNoteId: null,
            cardSaving: false,
            heartbeatIntervalMs: {{ max(5, (int) config('jalurbelajar.session.heartbeat_interval_seconds', 30)) * 1000 }},

            tickInterval: null,
            heartbeatInterval: null,

            csrf() {
                return document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
            },

            async postJson(url, payload = {}, method = 'POST') {
                const res = await fetch(url, {
                    method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf(),
                    },
                    body: method === 'DELETE' ? null : JSON.stringify(payload),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(data.message || 'Permintaan gagal diproses oleh server.');
                }
                return data;
            },

            init() {
                this.tickInterval = setInterval(() => {
                    if (this.isFinished) return;
                    if (this.isOnBreak) {
                        this.pausedSeconds++;
                    } else {
                        this.activeSeconds++;
                    }
                }, 1000);

                // Heartbeat nyata ke server sesuai config/jalurbelajar.php (default 30 detik)
                this.heartbeatInterval = setInterval(() => this.sendHeartbeat(), this.heartbeatIntervalMs);

                // Peringatan bawaan browser saat tutup tab / muat ulang
                window.addEventListener('beforeunload', this.handleBeforeUnload);

                // Cegat klik tautan internal untuk menampilkan modal keluar 3 pilihan
                document.addEventListener('click', (e) => {
                    if (this.isFinished) return;
                    const link = e.target.closest('a[href]');
                    if (!link) return;
                    const href = link.getAttribute('href');
                    if (!href || href.startsWith('#') || link.target === '_blank') return;
                    e.preventDefault();
                    this.pendingExitUrl = href;
                    this.exitModalOpen = true;
                });
            },

            handleBeforeUnload(e) {
                if (!this.isFinished) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            },

            formatClock(total) {
                const safe = Math.max(0, Math.floor(total));
                const h = Math.floor(safe / 3600).toString().padStart(2, '0');
                const m = Math.floor((safe % 3600) / 60).toString().padStart(2, '0');
                const s = (safe % 60).toString().padStart(2, '0');
                return `${h}:${m}:${s}`;
            },

            async sendHeartbeat() {
                if (this.isFinished) return;
                try {
                    const data = await this.postJson(`/sessions/${this.sessionId}/heartbeat`);
                    this.activeSeconds = data.computed_active_seconds ?? this.activeSeconds;
                    this.pausedSeconds = data.paused_seconds ?? this.pausedSeconds;
                    this.heartbeatFailed = false;
                    const now = new Date();
                    this.lastHeartbeatLabel = 'Tersimpan ' + now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                } catch (e) {
                    this.heartbeatFailed = true;
                    this.lastHeartbeatLabel = 'Koneksi terganggu, mencoba ulang...';
                }
            },

            async toggleBreak() {
                if (this.busy || this.isFinished) return;
                this.busy = true;
                this.errorBanner = '';
                try {
                    const endpoint = this.isOnBreak
                        ? `/sessions/${this.sessionId}/resume`
                        : `/sessions/${this.sessionId}/break`;
                    const data = await this.postJson(endpoint);
                    this.isOnBreak = data.status === 'on_break';
                    this.activeSeconds = data.computed_active_seconds ?? this.activeSeconds;
                    this.pausedSeconds = data.paused_seconds ?? this.pausedSeconds;
                    this.$dispatch('app-toast', { message: this.isOnBreak ? 'Timer dijeda untuk istirahat.' : 'Kembali fokus belajar.' });
                } catch (e) {
                    this.errorBanner = e.message;
                } finally {
                    this.busy = false;
                }
            },

            async finishSession() {
                if (this.busy || this.isFinished) return;
                this.busy = true;
                this.errorBanner = '';
                try {
                    const data = await this.postJson(`/sessions/${this.sessionId}/finish`);
                    this.activeSeconds = data.active_seconds ?? this.activeSeconds;
                    this.pausedSeconds = data.paused_seconds ?? this.pausedSeconds;
                    this.priorSeconds = Math.max(0, (data.total_task_seconds ?? this.activeSeconds) - this.activeSeconds);
                    this.isFinished = true;
                    this.isOnBreak = false;
                    clearInterval(this.tickInterval);
                    clearInterval(this.heartbeatInterval);
                    window.removeEventListener('beforeunload', this.handleBeforeUnload);

                    if (data.streak) {
                        this.streakCurrent = data.streak.current;
                        this.streakLongest = data.streak.longest;
                        if (data.streak.pet) {
                            this.petStage = data.streak.pet.stage;
                            this.petLabel = data.streak.pet.label || this.petLabel;
                        }
                    }

                    if (data.streak_lit_now) {
                        this.showStreakAnim = true;
                    }

                    this.newBadges = data.new_badges || [];
                    if (this.newBadges.length > 0) {
                        this.$dispatch('app-toast', { message: 'Lencana diraih: ' + this.newBadges.map(b => b.label).join(', ') + '!' });
                    }
                } catch (e) {
                    this.errorBanner = e.message;
                } finally {
                    this.busy = false;
                }
            },

            async saveReflection() {
                if (this.busy) return;
                this.busy = true;
                this.errorBanner = '';
                try {
                    await this.postJson(`/sessions/${this.sessionId}/reflection`, { reflection: this.reflection }, 'PATCH');
                    this.reflectionSaved = true;
                    this.$dispatch('app-toast', { message: 'Refleksi berhasil disimpan.' });
                } catch (e) {
                    this.errorBanner = e.message;
                } finally {
                    this.busy = false;
                }
            },

            async saveAndExit() {
                if (this.busy) return;
                this.busy = true;
                try {
                    await this.postJson(`/sessions/${this.sessionId}/save-exit`);
                    this.isFinished = true;
                    clearInterval(this.tickInterval);
                    clearInterval(this.heartbeatInterval);
                    window.removeEventListener('beforeunload', this.handleBeforeUnload);
                    window.location.href = this.pendingExitUrl;
                } catch (e) {
                    this.errorBanner = e.message;
                    this.exitModalOpen = false;
                } finally {
                    this.busy = false;
                }
            },

            async discardAndExit() {
                if (this.busy) return;
                this.busy = true;
                try {
                    await this.postJson(`/sessions/${this.sessionId}/discard-exit`);
                    this.isFinished = true;
                    clearInterval(this.tickInterval);
                    clearInterval(this.heartbeatInterval);
                    window.removeEventListener('beforeunload', this.handleBeforeUnload);
                    window.location.href = this.pendingExitUrl;
                } catch (e) {
                    this.errorBanner = e.message;
                    this.exitModalOpen = false;
                } finally {
                    this.busy = false;
                }
            },

            async addResource() {
                this.resError = '';
                if (!this.newResTitle.trim()) return;
                if (this.newResUrl.trim() && !/^https?:\/\//i.test(this.newResUrl.trim())) {
                    this.resError = 'URL harus diawali http:// atau https://';
                    return;
                }
                try {
                    const created = await this.postJson(`/sessions/${this.sessionId}/resources`, {
                        title: this.newResTitle.trim(),
                        type: this.newResType,
                        url: this.newResUrl.trim() || null,
                    });
                    this.resources.unshift(created);
                    this.newResTitle = '';
                    this.newResUrl = '';
                } catch (e) {
                    this.resError = e.message;
                }
            },

            async deleteResource(id) {
                try {
                    await this.postJson(`/resources/${id}`, {}, 'DELETE');
                    this.resources = this.resources.filter(r => r.id !== id);
                } catch (e) {
                    this.errorBanner = e.message;
                }
            },

            async addNote() {
                if (!this.newNoteBody.trim()) return;
                try {
                    const created = await this.postJson(`/sessions/${this.sessionId}/notes`, {
                        body: this.newNoteBody.trim(),
                    });
                    this.notes.unshift(created);
                    this.newNoteBody = '';
                } catch (e) {
                    this.errorBanner = e.message;
                }
            },

            async deleteNote(id) {
                try {
                    await this.postJson(`/notes/${id}`, {}, 'DELETE');
                    this.notes = this.notes.filter(n => n.id !== id);
                } catch (e) {
                    this.errorBanner = e.message;
                }
            },

            openCardFromNote(note) {
                this.cardNoteId = note.id;
                this.cardQuestion = '';
                this.cardAnswer = note.body || '';
                this.cardModalOpen = true;
            },

            async saveFlashcard() {
                if (!this.cardQuestion.trim() || !this.cardAnswer.trim() || this.cardSaving) return;
                this.cardSaving = true;
                try {
                    await this.postJson('/flashcards', {
                        question: this.cardQuestion.trim(),
                        answer: this.cardAnswer.trim(),
                        goal_id: {{ (int) $task['goal']['id'] }},
                        topic_id: {{ (int) $task['topic']['id'] }},
                        task_id: {{ (int) $task['id'] }},
                        note_id: this.cardNoteId,
                    });
                    this.cardQuestion = '';
                    this.cardAnswer = '';
                    this.cardNoteId = null;
                    this.cardModalOpen = false;
                    this.$dispatch('app-toast', { message: 'Kartu ulasan berhasil dibuat.' });
                } catch (e) {
                    this.errorBanner = e.message;
                } finally {
                    this.cardSaving = false;
                }
            }
        }"
         class="space-y-6">
        <!-- Baris Atas Mode Fokus -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('topics.show', $task['topic']['id']) }}"
               class="inline-flex min-h-[44px] items-center text-sm font-semibold text-slate-700 hover:text-slate-900">
                Kembali
            </a>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        @click="cardNoteId = null; cardQuestion = ''; cardAnswer = ''; cardModalOpen = true"
                        class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-50 transition-colors">
                    Buat Kartu
                </button>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                    {{ $task['goal']['title'] }} · {{ $task['topic']['title'] }}
                </span>
            </div>
        </div>

        <div x-show="errorBanner" style="display: none;" role="alert"
             class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900"
             x-text="errorBanner"></div>

        <!-- Panel Utama: Timer Fokus vs Ringkasan Setelah Selesai -->
        <template x-if="!isFinished">
            <section class="rounded-2xl border border-slate-200/90 bg-white p-6 text-center shadow-sm sm:p-10">
                <div class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold"
                     :class="isOnBreak ? 'bg-sky-50 text-sky-800 ring-1 ring-sky-200' : 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200'">
                    <span class="h-2 w-2 rounded-full" :class="isOnBreak ? 'bg-sky-500' : 'bg-emerald-600 animate-pulse'"></span>
                    <span x-text="isOnBreak ? 'Sedang istirahat' : 'Mode Fokus berjalan'"></span>
                </div>

                <h1 class="mt-3 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $task['title'] }}</h1>

                <!-- Timer Besar -->
                <p class="mt-6 text-5xl font-bold tracking-tight text-slate-900 tabular-nums sm:text-6xl"
                   x-text="formatClock(activeSeconds)"
                   aria-live="off"></p>

                <div class="mt-3 flex flex-wrap items-center justify-center gap-3 text-xs font-medium text-slate-600 tabular-nums">
                    <span>Istirahat: <strong class="text-slate-800" x-text="formatClock(pausedSeconds)"></strong></span>
                    <span :class="heartbeatFailed ? 'text-rose-700' : 'text-slate-600'">
                        Heartbeat: <strong x-text="lastHeartbeatLabel"></strong>
                    </span>
                </div>

                <!-- Kontrol Utama -->
                <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <button type="button"
                            :disabled="busy"
                            @click="toggleBreak()"
                            class="w-full sm:w-auto inline-flex min-h-[48px] min-w-[140px] items-center justify-center rounded-xl border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-900 hover:bg-slate-50 disabled:opacity-50 transition-colors"
                            x-text="isOnBreak ? 'Lanjut' : 'Istirahat'"></button>

                    <button type="button"
                            :disabled="busy"
                            @click="finishSession()"
                            class="w-full sm:w-auto inline-flex min-h-[48px] min-w-[140px] items-center justify-center rounded-xl bg-brand-600 px-6 py-3 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50 transition-colors">
                        <span x-text="busy ? 'Memproses...' : 'Selesai'"></span>
                    </button>
                </div>
            </section>
        </template>

        <!-- Tampilan Setelah Klik Selesai: Animasi Streak + Refleksi Opsional + Ringkasan Sesi -->
        <template x-if="isFinished">
            <section class="rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm sm:p-8 space-y-6">
                <!-- Animasi Streak Menyala -->
                <div x-show="showStreakAnim"
                     x-transition
                     class="flex flex-col items-center gap-3 rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50 to-brand-50 p-5 text-center sm:flex-row sm:text-left">
                    <x-pet-avatar stage="remaja" mood="ceria" label="Pet ceria dengan api streak menyala" size="sm" />
                    <div class="space-y-0.5">
                        <p class="text-base font-bold text-slate-900">
                            Streak menyala! <span x-text="streakCurrent"></span> hari beruntun
                        </p>
                        <p class="text-xs font-medium text-amber-900">
                            Rekor <span x-text="streakLongest"></span> hari
                            <template x-if="newBadges.length > 0">
                                <span> · Lencana baru terbuka!</span>
                            </template>
                        </p>
                    </div>
                </div>

                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-status-badge status="selesai" />
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Terkunci permanen</span>
                    </div>
                    <h1 class="mt-2 text-xl font-bold text-slate-900">{{ $task['title'] }}</h1>
                </div>

                <!-- Ringkasan Sesi -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 tabular-nums">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-medium text-slate-600">Durasi belajar sesi ini</p>
                        <p class="mt-1 text-xl font-bold text-slate-900" x-text="formatClock(activeSeconds)"></p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-medium text-slate-600">Durasi istirahat</p>
                        <p class="mt-1 text-xl font-bold text-slate-900" x-text="formatClock(pausedSeconds)"></p>
                    </div>
                    <div class="rounded-xl bg-emerald-50 p-4">
                        <p class="text-xs font-medium text-emerald-800">Total waktu sub-tugas</p>
                        <p class="mt-1 text-xl font-bold text-emerald-900" x-text="formatClock(activeSeconds + priorSeconds)"></p>
                    </div>
                </div>

                <!-- Isian Refleksi Opsional -->
                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5">
                    <label for="session-reflection" class="block text-sm font-bold text-slate-900">
                        Apa yang kamu pelajari?
                    </label>
                    <textarea id="session-reflection"
                              rows="2"
                              x-model="reflection"
                              :disabled="reflectionSaved"
                              placeholder="Tulis 1–2 kalimat refleksi (opsional)..."
                              class="mt-2 block w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600"></textarea>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                        <span x-show="reflectionSaved" class="text-xs font-semibold text-emerald-700" style="display: none;">Refleksi tersimpan.</span>
                        <div class="ml-auto flex flex-wrap gap-2">
                            <button type="button"
                                    x-show="!reflectionSaved"
                                    :disabled="busy"
                                    @click="saveReflection()"
                                    class="inline-flex min-h-[44px] items-center rounded-xl bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                                Simpan Refleksi
                            </button>
                            <a href="{{ route('tasks.history', $task['id']) }}"
                               class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                                History
                            </a>
                            <a href="{{ route('topics.show', $task['topic']['id']) }}"
                               class="inline-flex min-h-[44px] items-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                                Kembali ke Topik
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        </template>

        <!-- Sumber Belajar & Catatan di Halaman yang Sama -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Sumber Belajar -->
            <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="border-b border-slate-100 pb-3 text-base font-bold text-slate-900">Sumber Belajar</h2>

                <ul class="mt-4 space-y-2">
                    <template x-for="res in resources" :key="res.id">
                        <li class="flex items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-slate-50/70 px-3.5 py-2.5 text-sm">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900" x-text="res.title"></p>
                                <div class="mt-0.5 flex items-center gap-2 text-xs">
                                    <span class="rounded bg-white px-1.5 py-0.5 font-medium text-slate-700 ring-1 ring-slate-200" x-text="res.type"></span>
                                    <template x-if="res.url">
                                        <a :href="res.url" target="_blank" rel="noopener noreferrer" class="font-semibold text-brand-700 hover:underline">Buka tautan</a>
                                    </template>
                                </div>
                            </div>
                            <button type="button"
                                    x-show="!isFinished"
                                    @click="deleteResource(res.id)"
                                    class="text-xs font-semibold text-rose-700 hover:underline">
                                Hapus
                            </button>
                        </li>
                    </template>
                </ul>

                <form x-show="!isFinished" @submit.prevent="addResource()" class="mt-4 space-y-2.5 border-t border-slate-100 pt-4">
                    <input type="text" x-model="newResTitle" required aria-label="Judul sumber" placeholder="Judul sumber"
                           class="block min-h-[44px] w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <select x-model="newResType" aria-label="Jenis sumber" class="min-h-[44px] rounded-xl border-slate-300 text-sm sm:w-28">
                            <option value="link">Link</option>
                            <option value="video">Video</option>
                            <option value="buku">Buku</option>
                            <option value="artikel">Artikel</option>
                        </select>
                        <input type="url" x-model="newResUrl" aria-label="URL" placeholder="https://..."
                               class="block min-h-[44px] flex-1 rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600" />
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                            Tambah
                        </button>
                    </div>
                    <p x-show="resError" x-text="resError" class="text-xs font-medium text-rose-700" style="display: none;"></p>
                </form>
            </section>

            <!-- Catatan -->
            <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="border-b border-slate-100 pb-3 text-base font-bold text-slate-900">Catatan</h2>

                <form x-show="!isFinished" @submit.prevent="addNote()" class="mt-4 space-y-2.5">
                    <label for="focus-note" class="sr-only">Catatan</label>
                    <textarea id="focus-note" x-model="newNoteBody" rows="3" required placeholder="Tulis catatan sesi ini..."
                              class="block w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600"></textarea>
                    <div class="flex justify-end">
                        <button type="submit" class="inline-flex min-h-[44px] items-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                            Simpan
                        </button>
                    </div>
                </form>

                <div class="mt-4 space-y-2.5">
                    <template x-for="note in notes" :key="note.id">
                        <article class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                            <p class="whitespace-pre-line text-sm text-slate-800" x-text="note.body"></p>
                            <div class="mt-1.5 flex items-center justify-between gap-2 text-xs font-medium text-slate-600">
                                <span x-text="note.created_at_human"></span>
                                <div class="flex items-center gap-3">
                                    <button type="button"
                                            @click="openCardFromNote(note)"
                                            class="font-semibold text-brand-700 hover:underline">
                                        Buat Kartu
                                    </button>
                                    <button type="button"
                                            x-show="!isFinished"
                                            @click="deleteNote(note.id)"
                                            class="font-semibold text-rose-700 hover:underline">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </article>
                    </template>
                </div>
            </section>
        </div>

        <!-- Modal Keluar 3 Pilihan Saat Sesi Berjalan (Aturan A5) -->
        <div x-show="exitModalOpen"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
             style="display: none;"
             role="dialog"
             aria-modal="true"
             aria-labelledby="exit-session-title">
            <div @click.away="exitModalOpen = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 id="exit-session-title" class="text-lg font-bold text-slate-900">Simpan progres ini?</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Sesi belajar masih berjalan. Pilih apakah waktu, catatan, dan sumber sesi ini ingin disimpan.
                </p>

                <div class="mt-6 flex flex-col gap-2">
                    <button type="button"
                            :disabled="busy"
                            @click="saveAndExit()"
                            class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                        Simpan dan keluar
                    </button>
                    <button type="button"
                            :disabled="busy"
                            @click="discardAndExit()"
                            class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm font-semibold text-rose-800 hover:bg-rose-100 disabled:opacity-50">
                        Keluar tanpa menyimpan
                    </button>
                    <button type="button"
                            @click="exitModalOpen = false"
                            class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                        Batal
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Buat Kartu Ulasan (Paket B) -->
        <div x-show="cardModalOpen"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
             style="display: none;"
             role="dialog"
             aria-modal="true"
             aria-labelledby="create-card-title">
            <div @click.away="cardModalOpen = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 id="create-card-title" class="text-lg font-bold text-slate-900">Buat Kartu Ulasan</h3>
                <form @submit.prevent="saveFlashcard()" class="mt-4 space-y-4">
                    <div>
                        <label for="card-question" class="block text-sm font-semibold text-slate-800">Pertanyaan</label>
                        <textarea id="card-question" rows="2" required x-model="cardQuestion"
                                  class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600"></textarea>
                    </div>
                    <div>
                        <label for="card-answer" class="block text-sm font-semibold text-slate-800">Jawaban</label>
                        <textarea id="card-answer" rows="3" required x-model="cardAnswer"
                                  class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="cardModalOpen = false" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">Batal</button>
                        <x-primary-button ::disabled="cardSaving">
                            <span x-text="cardSaving ? 'Menyimpan...' : 'Simpan'"></span>
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
