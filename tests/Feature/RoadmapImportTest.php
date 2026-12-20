<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\ImportBatch;
use App\Models\Stage;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use App\Services\RoadmapImportParser;
use App\Services\RoadmapImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Tests\TestCase;

class RoadmapImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_parser_markdown_membaca_tujuan_tahap_topik_jam_link_dan_sub_tugas(): void
    {
        $markdown = <<<'MD'
# Belajar Web Development
## Tahap 1: Dasar
- HTML (10 jam)
- CSS (15 jam) [Panduan CSS](https://example.com/css)
  - Latihan layout flexbox
## Tahap 2: Backend
- PHP dasar (20 jam)
MD;

        $parser = app(RoadmapImportParser::class);
        $parsed = $parser->parse($markdown, 'markdown', 'text');

        $this->assertSame('Belajar Web Development', $parsed['goal_title']);
        $this->assertSame(0, $parsed['summary']['errors']);
        $this->assertSame(2, $parsed['summary']['stages']);
        $this->assertSame(3, $parsed['summary']['topics']);
        // 2 topik tanpa sub-tugas mendapat 1 sub-tugas default + 1 sub-tugas eksplisit = 3
        $this->assertSame(3, $parsed['summary']['tasks']);
        $this->assertSame('https://example.com/css', $parsed['items'][0]['topics'][1]['link']);
    }

    public function test_parser_csv_menetralkan_formula_berbahaya_dan_menolak_url_non_http(): void
    {
        $csv = "tahap,topik,deskripsi,estimasi_jam,tanggal_target,status,sub_tugas,link\n"
            ."Tahap 1,=SUM(A1:A5),Deskripsi aman,5,2027-01-10,belum mulai,Tugas 1;Tugas 2,https://example.com\n"
            ."Tahap 1,Link Buruk,,2,,belum mulai,,javascript:alert(1)\n";

        $parser = app(RoadmapImportParser::class);
        $parsed = $parser->parse($csv, 'csv', 'file');

        $this->assertStringStartsWith("'", $parsed['items'][0]['topics'][0]['title']);
        $this->assertGreaterThanOrEqual(1, $parsed['summary']['warnings']);
        $this->assertSame(1, $parsed['summary']['errors']);
    }

    public function test_parser_json_berjalan_dan_commit_gagal_jika_ada_error(): void
    {
        $json = json_encode([
            'title' => 'Belajar Go',
            'stages' => [
                [
                    'title' => 'Dasar Go',
                    'topics' => [
                        ['title' => 'Syntax Dasar', 'estimated_hours' => 5, 'tasks' => ['Install Go']],
                    ],
                ],
            ],
        ]);

        $parser = app(RoadmapImportParser::class);
        $parsed = $parser->parse($json, 'json', 'file');

        $this->assertSame(0, $parsed['summary']['errors']);
        $this->assertSame(1, $parsed['summary']['stages']);
        $this->assertSame(1, $parsed['summary']['topics']);

        // Pastikan commit menolak data yang memiliki error dan tidak menyimpan setengah data
        $user = User::factory()->create();
        $parsedWithError = $parsed;
        $parsedWithError['errors'] = ['Baris 2: URL tidak valid'];

        $this->expectException(InvalidArgumentException::class);
        app(RoadmapImportService::class)->commit($user, $parsedWithError, ['target_mode' => 'new']);
    }

    public function test_alur_import_teks_pratinjau_simpan_dan_urungkan_berfungsi_penuh(): void
    {
        $user = User::factory()->create();

        $markdown = "# Belajar Testing\n## Tahap 1\n- Unit Test (3 jam)\n  - Tulis test pertama\n";

        // 1. Pratinjau
        $this->actingAs($user)
            ->post('/import/preview', [
                'source_type' => 'text',
                'text' => $markdown,
            ])
            ->assertRedirect(route('import.preview'));

        // 2. Commit
        $this->actingAs($user)
            ->post('/import/commit', [
                'target_mode' => 'new',
                'goal_title' => 'Belajar Testing Laravel',
                'start_date' => '2026-12-18',
            ])
            ->assertRedirect();

        $batch = ImportBatch::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(ImportBatch::STATUS_COMPLETED, $batch->status);
        $this->assertSame(1, $batch->stages_count);
        $this->assertSame(1, $batch->topics_count);
        $this->assertSame(1, $batch->tasks_count);
        $this->assertDatabaseHas('goals', ['id' => $batch->goal_id, 'title' => 'Belajar Testing Laravel']);

        // 3. Urungkan Import
        $this->actingAs($user)
            ->post("/import/{$batch->id}/undo")
            ->assertRedirect(route('goals.index'));

        $this->assertSame(ImportBatch::STATUS_UNDONE, $batch->fresh()->status);
        $this->assertSame(0, Stage::where('import_batch_id', $batch->id)->count());
        $this->assertSame(0, Topic::withTrashed()->where('import_batch_id', $batch->id)->count());
        $this->assertSame(0, Task::where('import_batch_id', $batch->id)->count());
        $this->assertSoftDeleted('goals', ['id' => $batch->goal_id]);
    }

    public function test_import_file_csv_ke_tujuan_yang_sudah_ada_tidak_menimpa_tahap_lama(): void
    {
        $user = User::factory()->create();
        $existingGoal = Goal::factory()->for($user)->create(['title' => 'Tujuan Lama']);
        Stage::factory()->for($existingGoal)->create(['title' => 'Tahap Lama', 'position' => 1]);

        $csvContent = "tahap,topik,estimasi_jam\nTahap Baru,Topik Baru,4\n";
        $file = UploadedFile::fake()->createWithContent('roadmap.csv', $csvContent);

        $this->actingAs($user)
            ->post('/import/preview', [
                'source_type' => 'file',
                'file' => $file,
            ])
            ->assertRedirect(route('import.preview'));

        $this->actingAs($user)
            ->post('/import/commit', [
                'target_mode' => 'existing',
                'target_goal_id' => $existingGoal->id,
            ])
            ->assertRedirect(route('goals.show', $existingGoal));

        $stages = $existingGoal->stages()->orderBy('position')->get();
        $this->assertCount(2, $stages);
        $this->assertSame('Tahap Lama', $stages[0]->title);
        $this->assertSame('Tahap Baru', $stages[1]->title);
        $this->assertSame(2, $stages[1]->position);
    }

    public function test_unduh_template_import_mengembalikan_file_untuk_csv_json_dan_markdown(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/import/template/csv')->assertOk()->assertSee('tahap,topik');
        $this->actingAs($user)->get('/import/template/json')->assertOk()->assertSee('stages');
        $this->actingAs($user)->get('/import/template/markdown')->assertOk()->assertSee('# Belajar Web Development');
    }
}
