<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use App\Services\RoadmapImportParser;
use App\Services\RoadmapImportService;
use App\Services\StudySessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Tests\TestCase;

class RoadmapImportV2Test extends TestCase
{
    use RefreshDatabase;

    public function test_parser_fixtures_markdown_csv_json_dan_netralisasi_sel_csv_berbahaya(): void
    {
        $parser = app(RoadmapImportParser::class);

        // Fixture Markdown
        $md = file_get_contents(base_path('tests/Fixtures/import/sample.md'));
        $parsedMd = $parser->parse($md, 'markdown', 'file');
        $this->assertSame(0, $parsedMd['summary']['errors']);
        $this->assertSame(2, $parsedMd['summary']['stages']);
        $this->assertSame(3, $parsedMd['summary']['topics']);
        $this->assertSame(4, $parsedMd['summary']['tasks']); // 2 eksplisit + 2 default

        // Fixture CSV dengan 4 awalan formula berbahaya (=, +, -, @)
        $csv = file_get_contents(base_path('tests/Fixtures/import/sample.csv'));
        $parsedCsv = $parser->parse($csv, 'csv', 'file');
        $this->assertSame(0, $parsedCsv['summary']['errors']);
        $this->assertStringStartsWith("'", $parsedCsv['items'][0]['topics'][0]['title']);
        $this->assertStringStartsWith("'", $parsedCsv['items'][0]['topics'][0]['description']);
        $this->assertStringStartsWith("'", $parsedCsv['items'][0]['topics'][0]['tasks'][0]);
        $this->assertStringStartsWith("'", $parsedCsv['items'][0]['topics'][0]['tasks'][1]);

        // Fixture JSON
        $json = file_get_contents(base_path('tests/Fixtures/import/sample.json'));
        $parsedJson = $parser->parse($json, 'json', 'file');
        $this->assertSame('Belajar TypeScript', $parsedJson['goal_title']);
        $this->assertSame(0, $parsedJson['summary']['errors']);
        $this->assertSame(2, $parsedJson['summary']['topics']);
        $this->assertSame(3, $parsedJson['summary']['tasks']); // 2 eksplisit + 1 default
    }

    public function test_batas_maksimal_tahap_ditolak_dan_urungkan_import_melindungi_item_terkunci(): void
    {
        $parser = app(RoadmapImportParser::class);
        $importer = app(RoadmapImportService::class);
        $user = User::factory()->create();

        // Uji melebihi batas 20 tahap
        $tooManyStages = "# Terlalu Banyak\n";
        for ($i = 1; $i <= 21; $i++) {
            $tooManyStages .= "## Tahap {$i}\n- Topik {$i}\n";
        }
        $parsedLimit = $parser->parse($tooManyStages, 'markdown', 'text');
        $this->assertGreaterThan(0, $parsedLimit['summary']['errors']);

        $thrown = false;
        try {
            $importer->commit($user, $parsedLimit, ['target_mode' => 'new']);
        } catch (InvalidArgumentException) {
            $thrown = true;
        }
        $this->assertTrue($thrown);
        $this->assertDatabaseCount('goals', 0);

        // Import fixture JSON -> selesaikan 1 sub-tugas (terkunci) -> urungkan import
        $json = file_get_contents(base_path('tests/Fixtures/import/sample.json'));
        $parsedJson = $parser->parse($json, 'json', 'file');
        $batch = $importer->commit($user, $parsedJson, ['target_mode' => 'new', 'goal_title' => 'TypeScript Uji']);

        $this->assertSame(3, $batch->tasks_count);
        $firstTask = Task::where('import_batch_id', $batch->id)->orderBy('id')->firstOrFail();

        $sessionSvc = app(StudySessionService::class);
        $session = $sessionSvc->start($user, $firstTask);
        $sessionSvc->finish($session);

        $undo = $importer->undo($batch);
        $this->assertGreaterThan(0, $undo['skipped_locked_count']);
        $this->assertSame(2, $undo['deleted_tasks']); // 2 sub-tugas belum selesai terhapus
        $this->assertDatabaseHas('tasks', ['id' => $firstTask->id, 'status' => Task::STATUS_SELESAI]);
    }

    public function test_rate_limit_import_memblokir_permintaan_berlebih(): void
    {
        $user = User::factory()->create();
        RateLimiter::clear('import:'.$user->id);

        $hit429 = false;
        for ($i = 0; $i < 12; $i++) {
            $res = $this->actingAs($user)->post('/import/preview', [
                'source_type' => 'text',
                'text' => "# Uji\n## Tahap 1\n- Topik A",
            ]);
            if ($res->getStatusCode() === 429) {
                $hit429 = true;
                break;
            }
        }

        $this->assertTrue($hit429, 'Rate limiter import harus mengembalikan 429 setelah batas 10/menit terlewati.');
    }
}
