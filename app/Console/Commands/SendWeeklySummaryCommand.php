<?php

namespace App\Console\Commands;

use App\Mail\WeeklySummaryMail;
use App\Models\NotificationLog;
use App\Models\NotificationSetting;
use App\Services\SummaryService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendWeeklySummaryCommand extends Command
{
    protected $signature = 'summaries:send-weekly';

    protected $description = 'Mengirim email ringkasan belajar mingguan kepada pengguna yang mengaktifkannya (Senin pukul 07:00 waktu pengguna).';

    public function handle(SummaryService $summaryService): int
    {
        $nowUtc = now()->utc();
        $sentCount = 0;

        $settings = NotificationSetting::query()
            ->where('weekly_summary_email', true)
            ->with('user')
            ->get();

        foreach ($settings as $setting) {
            $user = $setting->user;
            if (! $user) {
                continue;
            }

            $tz = $user->effectiveTimezone();
            $localNow = $nowUtc->copy()->timezone($tz);

            // Kirim pada hari Senin mulai pukul 07:00 waktu pengguna (anti-ganda lewat notification_logs)
            if ($localNow->dayOfWeekIso !== Carbon::MONDAY || $localNow->hour < 7) {
                continue;
            }

            $logDate = $localNow->toDateString();
            $alreadySent = NotificationLog::query()
                ->where('user_id', $user->id)
                ->where('type', NotificationLog::TYPE_WEEKLY_SUMMARY)
                ->where('channel', NotificationLog::CHANNEL_EMAIL)
                ->whereDate('log_date', $logDate)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            // Ringkasan pekan yang baru saja selesai (Senin–Minggu kemarin)
            $lastWeekRef = $localNow->copy()->subWeek();
            $summary = $summaryService->forTab($user, SummaryService::TAB_WEEK, $lastWeekRef);

            try {
                Mail::to($user->email)->send(new WeeklySummaryMail(
                    userName: $user->name,
                    summary: $summary,
                    summaryUrl: url('/summary?tab=week'),
                ));

                NotificationLog::create([
                    'user_id' => $user->id,
                    'type' => NotificationLog::TYPE_WEEKLY_SUMMARY,
                    'channel' => NotificationLog::CHANNEL_EMAIL,
                    'log_date' => $logDate,
                    'sent_at' => now(),
                    'status' => 'sent',
                ]);
                $sentCount++;
            } catch (QueryException) {
                // Abaikan bila race condition unique log
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim email ringkasan mingguan.', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Email ringkasan mingguan terkirim: {$sentCount}");

        return self::SUCCESS;
    }
}
