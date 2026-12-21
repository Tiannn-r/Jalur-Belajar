<?php

namespace Tests\Feature;

use App\Models\Flashcard;
use App\Models\Goal;
use App\Models\Note;
use App\Models\Stage;
use App\Models\StudySession;
use App\Models\Target;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use App\Services\BadgeAwarder;
use App\Services\FlashcardService;
use App\Services\RestDayService;
use App\Services\RoadmapImportParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateAuditFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_config_jalurbelajar_memusatkan_seluruh_nilai_sistem(): void
    {
        $this->assertSame(30, config('jalurbelajar.session.heartbeat_interval_seconds'));
        $this->assertSame(2, config('jalurbelajar.session.autopause_minutes'));
        $this->assertSame(2, config('jalurbelajar.rest_days.weekly_limit'));
        $this->assertSame([3, 7, 14, 30, 60, 100, 200, 365], config('jalurbelajar.badges.thresholds'));
        $this->assertSame('19:00', config('jalurbelajar.reminders.default_daily_time'));
        $this->assertSame('21:00', config('jalurbelajar.reminders.default_streak_risk_time'));
        $this->assertSame(20, config('jalurbelajar.import.max_stages'));
        $this->assertSame(300, config('jalurbelajar.import.max_topics'));
        $this->assertSame(1000, config('jalurbelajar.import.max_tasks'));
        $this->assertSame([1, 3, 7, 14, 30], config('jalurbelajar.flashcards.intervals'));

        // Pastikan service membaca perubahan nilai dari config/jalurbelajar.php
        config(['jalurbelajar.rest_days.weekly_limit' => 3]);
        $this->assertSame(3, app(RestDayService::class)->weeklyLimit());

        config(['jalurbelajar.badges.thresholds' => [5, 10]]);
        $this->assertSame([5, 10], app(BadgeAwarder::class)->thresholds());

        config(['jalurbelajar.import.max_stages' => 1]);
        $parsed = app(RoadmapImportParser::class)->parse("## S1\n- T1\n## S2\n- T2\n", 'markdown', 'text');
        $this->assertGreaterThan(0, $parsed['summary']['errors']);

        config(['jalurbelajar.flashcards.intervals' => [2, 6, 12]]);
        $this->assertSame([2, 6, 12], app(FlashcardService::class)->intervals());
    }

    public function test_satu_halaman_pengaturan_terpadu_tanpa_submenu_dan_saklar_notifikasi(): void
    {
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);

        // Rute lama /settings/notifications otomatis mengalihkan ke /profile#notifikasi
        $this->actingAs($user)
            ->get('/settings/notifications')
            ->assertRedirect(route('profile.edit').'#notifikasi');

        // Halaman Pengaturan memuat seluruh bagian: Profil/Zona Waktu, Notifikasi (saklar + panduan diblokir + iPhone), Kata Sandi, Hapus Akun
        $res = $this->actingAs($user)->get('/profile')->assertOk();
        $res->assertSee('Informasi Profil &amp; Zona Waktu', false);
        $res->assertSee('Notifikasi &amp; Jadwal Pengingat', false);
        $res->assertSee('Saklar notifikasi Web Push');
        $res->assertSee('Izin notifikasi sedang diblokir browser');
        $res->assertSee('Add to Home Screen');
        $res->assertSee('Kirim Notifikasi Uji');
        $res->assertSee('Email ringkasan mingguan');
        // Sidebar tidak lagi menampilkan tautan menu terpisah ke /settings/notifications
        $res->assertDontSee('href="'.route('notifications.edit').'"', false);

        // Simpan jadwal dari halaman Pengaturan tetap tersimpan & kembali ke /profile#notifikasi
        $this->actingAs($user)
            ->patch('/settings/notifications', [
                'push_enabled' => '0',
                'email_enabled' => '1',
                'daily_reminder_time' => '20:15',
                'streak_risk_time' => '21:45',
                'weekly_summary_email' => '1',
                'review_reminder_enabled' => '1',
            ])
            ->assertRedirect(route('profile.edit').'#notifikasi');

        $this->assertDatabaseHas('notification_settings', [
            'user_id' => $user->id,
            'daily_reminder_time' => '20:15',
            'streak_risk_time' => '21:45',
            'weekly_summary_email' => 1,
        ]);
    }

    public function test_ubah_target_dan_buat_kartu_ulasan_langsung_dari_catatan(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->for($user)->create();
        $stage = Stage::factory()->for($goal)->create(['position' => 1]);
        $topic = Topic::factory()->for($stage)->create(['status' => Topic::STATUS_SELESAI, 'position' => 1]);
        $task = Task::factory()->for($topic)->create(['status' => Task::STATUS_SELESAI, 'is_done' => true]);
        $session = StudySession::factory()->create([
            'user_id' => $user->id,
            'goal_id' => $goal->id,
            'topic_id' => $topic->id,
            'task_id' => $task->id,
            'status' => StudySession::STATUS_COMPLETED,
        ]);
        $note = Note::factory()->for($topic)->create([
            'task_id' => $task->id,
            'study_session_id' => $session->id,
            'body' => 'Gunakan eager loading with() agar bebas N+1.',
        ]);

        // Stage otomatis tampil badge Selesai di halaman roadmap
        $this->actingAs($user)
            ->get("/goals/{$goal->id}")
            ->assertOk()
            ->assertSee('Selesai');

        // Halaman History menampilkan tombol Buat Kartu pada catatan
        $this->actingAs($user)
            ->get("/tasks/{$task->id}/history")
            ->assertOk()
            ->assertSee('Buat Kartu')
            ->assertSee('Gunakan eager loading with()');

        // Buat kartu ulasan dari catatan (menyimpan note_id)
        $this->actingAs($user)
            ->postJson('/flashcards', [
                'question' => 'Bagaimana mencegah N+1 di Eloquent?',
                'answer' => $note->body,
                'goal_id' => $goal->id,
                'topic_id' => $topic->id,
                'task_id' => $task->id,
                'note_id' => $note->id,
            ])
            ->assertStatus(201);

        $this->assertDatabaseHas('flashcards', [
            'user_id' => $user->id,
            'note_id' => $note->id,
            'question' => 'Bagaimana mencegah N+1 di Eloquent?',
        ]);

        // Ubah target via PATCH /targets/{target}
        $target = Target::factory()->for($user)->create([
            'title' => 'Target Lama',
            'period_type' => Target::PERIOD_WEEKLY,
            'metric_type' => Target::METRIC_MINUTES,
            'target_value' => 120,
        ]);

        $this->actingAs($user)
            ->patch("/targets/{$target->id}", [
                'title' => 'Target Baru',
                'period_type' => Target::PERIOD_MONTHLY,
                'metric_type' => Target::METRIC_TASKS,
                'target_value' => 25,
                'is_recurring' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('targets', [
            'id' => $target->id,
            'title' => 'Target Baru',
            'period_type' => Target::PERIOD_MONTHLY,
            'metric_type' => Target::METRIC_TASKS,
            'target_value' => 25,
        ]);
    }
}
