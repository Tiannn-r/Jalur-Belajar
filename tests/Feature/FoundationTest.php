<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Note;
use App\Models\Resource;
use App\Models\Stage;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_konfigurasi_zona_waktu_dan_lokal_sesuai_aturan(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('id', config('app.locale'));
    }

    public function test_relasi_model_utama_berjalan_dengan_benar(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->for($user)->create();
        $stage = Stage::factory()->for($goal)->create(['position' => 1]);
        $topic = Topic::factory()->for($stage)->create(['position' => 1]);
        $task = Task::factory()->for($topic)->create(['position' => 1]);
        $resource = Resource::factory()->for($topic)->create();
        $note = Note::factory()->for($topic)->create();

        $this->assertTrue($user->goals->contains($goal));
        $this->assertTrue($goal->stages->contains($stage));
        $this->assertTrue($goal->topics->contains($topic));
        $this->assertTrue($stage->topics->contains($topic));
        $this->assertTrue($topic->tasks->contains($task));
        $this->assertTrue($topic->resources->contains($resource));
        $this->assertTrue($topic->notes->contains($note));
    }

    public function test_soft_delete_berfungsi_pada_goals_dan_topics(): void
    {
        $goal = Goal::factory()->create();
        $stage = Stage::factory()->for($goal)->create();
        $topic = Topic::factory()->for($stage)->create();

        $topic->delete();
        $goal->delete();

        $this->assertSoftDeleted('topics', ['id' => $topic->id]);
        $this->assertSoftDeleted('goals', ['id' => $goal->id]);
        $this->assertNotNull(Topic::withTrashed()->find($topic->id));
        $this->assertNotNull(Goal::withTrashed()->find($goal->id));
    }

    public function test_demo_seeder_membuat_data_contoh_dan_aman_dijalankan_ulang(): void
    {
        $this->seed(DemoSeeder::class);
        // Jalankan ulang untuk memastikan seeder idempoten (tidak menggandakan data)
        $this->seed(DemoSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('goals', 1);
        $this->assertDatabaseCount('stages', 2);
        $this->assertSame(6, Topic::count());
        $this->assertGreaterThanOrEqual(2, Task::count());
        $this->assertGreaterThanOrEqual(2, Resource::count());
        $this->assertGreaterThanOrEqual(1, Note::count());
    }

    public function test_tamu_diarahkan_ke_login_pada_rute_aplikasi(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/goals')->assertRedirect('/login');
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_pengguna_terautentikasi_dapat_melihat_dashboard_dan_navbar_bahasa_indonesia(): void
    {
        $user = User::factory()->create();

        // Dashboard kosong untuk pengguna baru
        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('JalurBelajar')
            ->assertSee('Dashboard')
            ->assertSee('Roadmap')
            ->assertSee('Belum ada tujuan aktif');

        // Setelah memiliki tujuan aktif, dashboard menampilkan ringkasan
        Goal::factory()->for($user)->create(['title' => 'Belajar Laravel', 'status' => Goal::STATUS_AKTIF]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Mau belajar apa hari ini?')
            ->assertSee('Belajar Laravel');

        $this->actingAs($user)
            ->get('/goals')
            ->assertOk()
            ->assertSee('Tujuan Belajar')
            ->assertSee('Belajar Laravel');
    }
}
