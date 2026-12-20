<?php

namespace App\Console\Commands;

use App\Services\StudySessionService;
use Illuminate\Console\Command;

class AutoPauseSessionsCommand extends Command
{
    protected $signature = 'sessions:autopause';

    protected $description = 'Menjeda otomatis sesi belajar aktif yang berhenti mengirim heartbeat lebih dari 2 menit.';

    public function handle(StudySessionService $sessionService): int
    {
        $pausedCount = $sessionService->autoPauseStaleSessions();

        $this->info("Sesi dijeda otomatis: {$pausedCount}");

        return self::SUCCESS;
    }
}
