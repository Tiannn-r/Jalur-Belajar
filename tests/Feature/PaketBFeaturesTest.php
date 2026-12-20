<?php

namespace Tests\Feature;

use App\Mail\WeeklySummaryMail;
use App\Models\DailyActivity;
use App\Models\Goal;
use App\Models\NotificationSetting;
use App\Models\Stage;
use App\Models\StudySession;
use App\Models\Target;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use App\Services\FlashcardService;
use App\Services\JournalQuery;
use App\Services\StreakQueryService;
use App\Services\SummaryService;
use App\Services\TargetService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaketBFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_target_semua_periode_berulang_dan_satu_periode(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 14, 0, 0, 'Asia/Jakarta'));

        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $goal1 = Goal::factory()->for($user)->create(['title' => 'Laravel']);
        $goal2 = Goal::factory()->for($user)->create(['title' => 'CSS']);

        DailyActivity::create(['user_id' => $user->id, 'goal_id' => $goal1->id, 'activity_date' => '2026-12-20', 'minutes' => 45, 'tasks_completed' => 2, 'sessions_count' => 2]);
        DailyActivity::create(['user_id' => $user->id, 'goal_id' => $goal2->id, 'activity_date' => '2026-12-20', 'minutes' => 15, 'tasks_completed' => 1, 'sessions_count' => 1]);
        DailyActivity::create(['user_id' => $user->id, 'goal_id' => $goal1->id, 'activity_date' => '2026-12-10', 'minutes' => 60, 'tasks_completed' => 2, 'sessions_count' => 2]);

        $svc = app(TargetService::class);
        $tDaily = $svc->create($user, ['period_type' => Target::PERIOD_DAILY, 'metric_type' => Target::METRIC_MINUTES, 'target_value' => 60, 'is_recurring' => true]);
        $tWeeklyGoal = $svc->create($user, ['goal_id' => $goal1->id, 'period_type' => Target::PERIOD_WEEKLY, 'metric_type' => Target::METRIC_TASKS, 'target_value' => 4, 'is_recurring' => true]);
        $tMonthlyOnce = $svc->create($user, ['period_type' => Target::PERIOD_MONTHLY, 'metric_type' => Target::METRIC_MINUTES, 'target_value' => 200, 'is_recurring' => false, 'period_start' => '2026-12-01', 'period_end' => '2026-12-31']);
        $tYearly = $svc->create($user, ['period_type' => Target::PERIOD_YEARLY, 'metric_type' => Target::METRIC_TASKS, 'target_value' => 50, 'is_recurring' => true]);

        $list = collect($svc->listForUser($user))->keyBy('id');

        $this->assertSame(60, $list[$tDaily->id]['current_value']);
        $this->assertSame(100, $list[$tDaily->id]['percent']);
        $this->assertSame(2, $list[$tWeeklyGoal->id]['current_value']);
        $this->assertSame(50, $list[$tWeeklyGoal->id]['percent']);
        $this->assertSame(120, $list[$tMonthlyOnce->id]['current_value']);
        $this->assertSame(60, $list[$tMonthlyOnce->id]['percent']);
        $this->assertSame(5, $list[$tYearly->id]['current_value']);
    }

    public function test_ringkasan_empat_tab_perbandingan_dan_email_ringkasan_mingguan(): void
    {
        Mail::fake();
        // Senin 21 Des 2026 pukul 07:00 WIB
        Carbon::setTestNow(Carbon::create(2026, 12, 21, 7, 0, 0, 'Asia/Jakarta'));

        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $goal = Goal::factory()->for($user)->create(['title' => 'Backend PHP']);
        NotificationSetting::factory()->for($user)->create(['weekly_summary_email' => true]);

        // Pekan lalu (14–20 Des)
        DailyActivity::create(['user_id' => $user->id, 'goal_id' => $goal->id, 'activity_date' => '2026-12-18', 'minutes' => 50, 'tasks_completed' => 2, 'sessions_count' => 2]);
        DailyActivity::create(['user_id' => $user->id, 'goal_id' => $goal->id, 'activity_date' => '2026-12-20', 'minutes' => 70, 'tasks_completed' => 2, 'sessions_count' => 2]);
        // Pekan sebelumnya lagi (7–13 Des)
        DailyActivity::create(['user_id' => $user->id, 'goal_id' => $goal->id, 'activity_date' => '2026-12-10', 'minutes' => 60, 'tasks_completed' => 2, 'sessions_count' => 2]);

        $summarySvc = app(SummaryService::class);
        $lastWeekSummary = $summarySvc->forTab($user, SummaryService::TAB_WEEK, Carbon::create(2026, 12, 20, 12, 0, 0, 'Asia/Jakarta'));

        $this->assertSame(120, $lastWeekSummary['metrics']['total_minutes']);
        $this->assertSame(4, $lastWeekSummary['metrics']['tasks_completed']);
        $this->assertSame(2, $lastWeekSummary['metrics']['lit_days']);
        $this->assertSame(100, $lastWeekSummary['comparison']['minutes_diff_percent']); // 120 vs 60 = +100%
        $this->assertSame(2, $lastWeekSummary['comparison']['tasks_diff']);
        $this->assertSame('Backend PHP', $lastWeekSummary['metrics']['top_goal']['title']);
        $this->assertSame(70, $lastWeekSummary['metrics']['best_day']['minutes']);

        // Email ringkasan mingguan terkirim sekali dan tidak ganda
        $this->artisan('summaries:send-weekly')->assertExitCode(0);
        $this->artisan('summaries:send-weekly')->assertExitCode(0);
        Mail::assertSent(WeeklySummaryMail::class, 1);
    }

    public function test_jurnal_pencarian_filter_tujuan_dan_ulasan_interval_tanpa_menyalakan_streak(): void
    {
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $goal1 = Goal::factory()->for($user)->create(['title' => 'Laravel']);
        $goal2 = Goal::factory()->for($user)->create(['title' => 'Docker']);
        $stage1 = Stage::factory()->for($goal1)->create();
        $topic1 = Topic::factory()->for($stage1)->create();
        $task1 = Task::factory()->for($topic1)->create(['title' => 'Belajar Policy']);

        StudySession::create([
            'user_id' => $user->id,
            'goal_id' => $goal1->id,
            'topic_id' => $topic1->id,
            'task_id' => $task1->id,
            'status' => StudySession::STATUS_COMPLETED,
            'previous_task_status' => Task::STATUS_BELUM,
            'started_at' => now()->subMinutes(25),
            'ended_at' => now(),
            'active_seconds' => 1500,
            'paused_seconds' => 0,
            'reflection' => 'Policy menjaga isolasi data per user_id.',
        ]);

        $journal = app(JournalQuery::class);
        $this->assertCount(1, $journal->fetch($user, 'isolasi')['days']);
        $this->assertCount(0, $journal->fetch($user, null, $goal2->id)['days']);

        // Flashcard jadwal ulang: 1, 3, 7, 14, 30
        $flashSvc = app(FlashcardService::class);
        $card = $flashSvc->create($user, ['question' => 'Apa itu Policy?', 'answer' => 'Aturan otorisasi model.']);
        $this->assertSame(1, $card->interval_days);

        $card = $flashSvc->rate($user, $card, FlashcardService::RATING_BAIK);
        $this->assertSame(3, $card->interval_days);

        $card = $flashSvc->rate($user, $card, FlashcardService::RATING_MUDAH);
        $this->assertSame(14, $card->interval_days);

        $card = $flashSvc->rate($user, $card, FlashcardService::RATING_BAIK);
        $this->assertSame(30, $card->interval_days);

        $card = $flashSvc->rate($user, $card, FlashcardService::RATING_SULIT);
        $this->assertSame(30, $card->interval_days);

        $card = $flashSvc->rate($user, $card, FlashcardService::RATING_LUPA);
        $this->assertSame(1, $card->interval_days);

        // Ulasan tidak menyalakan streak
        $streak = app(StreakQueryService::class)->forUser($user);
        $this->assertFalse($streak['is_lit_today']);
        $this->assertSame(0, $streak['current']);
    }
}
