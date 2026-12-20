<?php

namespace Tests\Feature;

use App\Mail\StudyReminderMail;
use App\Models\DailyActivity;
use App\Models\Goal;
use App\Models\NotificationLog;
use App\Models\NotificationSetting;
use App\Models\PushSubscription;
use App\Models\RestDay;
use App\Models\User;
use App\Services\ReminderService;
use App\Services\WebPushSenderInterface;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReminderServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_pengingat_menghormati_zona_waktu_anti_ganda_mock_push_hapus_expired_dan_email_cadangan(): void
    {
        Mail::fake();

        $capturedPayloads = [];
        $fakeSender = new class($capturedPayloads) implements WebPushSenderInterface
        {
            /** @var array<int, array<string, mixed>> */
            public array $payloads;

            public function __construct(array &$payloads)
            {
                $this->payloads = &$payloads;
            }

            public function send(Collection $subscriptions, array $payload): array
            {
                $this->payloads[] = $payload;
                $sent = 0;
                $expired = 0;

                foreach ($subscriptions as $sub) {
                    if (str_contains($sub->endpoint, 'expired-device')) {
                        $sub->delete();
                        $expired++;
                    } else {
                        $sent++;
                    }
                }

                return ['sent' => $sent, 'expired' => $expired, 'failed' => 0];
            }
        };

        $this->app->instance(WebPushSenderInterface::class, $fakeSender);

        // User A di Asia/Jakarta (19:00 WIB), punya streak 1 dari kemarin, 1 sub aktif + 1 sub expired
        $userJakarta = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $goalA = Goal::factory()->for($userJakarta)->create();
        DailyActivity::create([
            'user_id' => $userJakarta->id,
            'goal_id' => $goalA->id,
            'activity_date' => '2026-12-19',
            'minutes' => 30,
            'tasks_completed' => 1,
            'sessions_count' => 1,
        ]);
        NotificationSetting::factory()->for($userJakarta)->create([
            'push_enabled' => true,
            'email_enabled' => true,
            'daily_reminder_time' => '19:00',
            'streak_risk_time' => '21:00',
        ]);
        $validSub = PushSubscription::factory()->for($userJakarta)->create([
            'endpoint' => 'https://push.example.com/valid-device',
            'endpoint_hash' => hash('sha256', 'https://push.example.com/valid-device'),
        ]);
        $expiredSub = PushSubscription::factory()->for($userJakarta)->create([
            'endpoint' => 'https://push.example.com/expired-device',
            'endpoint_hash' => hash('sha256', 'https://push.example.com/expired-device'),
        ]);

        // User B di Asia/Jayapura (saat 19:00 WIB, di Jayapura pukul 21:00 WIT -> cocok streak_risk_time 21:00)
        $userJayapura = User::factory()->create(['timezone' => 'Asia/Jayapura']);
        $goalB = Goal::factory()->for($userJayapura)->create();
        DailyActivity::create([
            'user_id' => $userJayapura->id,
            'goal_id' => $goalB->id,
            'activity_date' => '2026-12-19',
            'minutes' => 25,
            'tasks_completed' => 1,
            'sessions_count' => 1,
        ]);
        NotificationSetting::factory()->for($userJayapura)->create([
            'push_enabled' => false,
            'email_enabled' => true,
            'daily_reminder_time' => '19:00',
            'streak_risk_time' => '21:00',
        ]);

        // User C sudah menyala hari ini -> TIDAK boleh dikirimi pengingat
        $userLit = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $goalC = Goal::factory()->for($userLit)->create();
        DailyActivity::create([
            'user_id' => $userLit->id,
            'goal_id' => $goalC->id,
            'activity_date' => '2026-12-20',
            'minutes' => 30,
            'tasks_completed' => 1,
            'sessions_count' => 1,
        ]);
        NotificationSetting::factory()->for($userLit)->create([
            'push_enabled' => true,
            'email_enabled' => true,
            'daily_reminder_time' => '19:00',
            'streak_risk_time' => '21:00',
        ]);

        // User D sedang Hari Istirahat -> TIDAK boleh dikirimi pengingat
        $userRest = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        RestDay::create(['user_id' => $userRest->id, 'rest_date' => '2026-12-20', 'status' => RestDay::STATUS_ACTIVE]);
        NotificationSetting::factory()->for($userRest)->create([
            'push_enabled' => true,
            'email_enabled' => true,
            'daily_reminder_time' => '19:00',
            'streak_risk_time' => '21:00',
        ]);

        $nowWib = Carbon::create(2026, 12, 20, 19, 0, 0, 'Asia/Jakarta');
        $service = app(ReminderService::class);
        $res1 = $service->processDueReminders($nowWib);

        // User A dapat daily_reminder (push + email), User B dapat streak_risk (email, 21:00 WIT), User C & D dilewati
        $this->assertSame(1, $res1['daily_sent']);
        $this->assertSame(1, $res1['streak_risk_sent']);
        $this->assertDatabaseHas('push_subscriptions', ['id' => $validSub->id]);
        $this->assertDatabaseMissing('push_subscriptions', ['id' => $expiredSub->id]);
        Mail::assertSent(StudyReminderMail::class, 2);

        // Panggil lagi di menit yang sama -> anti ganda di notification_logs mencegah kirim ulang
        $res2 = $service->processDueReminders($nowWib);
        $this->assertSame(0, $res2['daily_sent']);
        $this->assertSame(0, $res2['streak_risk_sent']);
        $this->assertSame(3, NotificationLog::count()); // User A push + email, User B email
    }
}
