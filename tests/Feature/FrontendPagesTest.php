<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Stage;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_publik_dapat_diakses_tamu(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('JalurBelajar');

        $this->get('/syarat-ketentuan')
            ->assertOk()
            ->assertSee('Syarat');

        $this->get('/kebijakan-privasi')
            ->assertOk()
            ->assertSee('Privasi');
    }

    public function test_tamu_diarahkan_ke_login_pada_semua_halaman_aplikasi(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->for($user)->create();
        $stage = Stage::factory()->for($goal)->create();
        $topic = Topic::factory()->for($stage)->create();
        $task = Task::factory()->for($topic)->create();

        $protectedUrls = [
            '/dashboard',
            '/goals',
            '/goals/create',
            "/goals/{$goal->id}",
            "/goals/{$goal->id}/edit",
            "/topics/{$topic->id}",
            "/tasks/{$task->id}/focus",
            "/tasks/{$task->id}/history",
            '/streak',
            '/settings/notifications',
            '/import',
            '/import/preview',
            '/targets',
            '/summary',
            '/journal',
            '/reviews',
            '/profile',
        ];

        foreach ($protectedUrls as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_semua_halaman_paket_a_dan_b_merender_data_database_nyata_untuk_pengguna_login(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->for($user)->create([
            'title' => 'Roadmap Nyata Laravel',
            'status' => Goal::STATUS_AKTIF,
        ]);
        $stage = Stage::factory()->for($goal)->create(['title' => 'Tahap Fondasi', 'position' => 1]);
        $topic = Topic::factory()->for($stage)->create([
            'title' => 'Routing dan Controller',
            'status' => Topic::STATUS_SEDANG,
            'position' => 1,
        ]);
        $task = Task::factory()->for($topic)->create(['title' => 'Sub-tugas Routing', 'status' => Task::STATUS_BELUM]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Roadmap Nyata Laravel')
            ->assertSee('Routing dan Controller');

        $this->actingAs($user)->get('/goals')->assertOk()->assertSee('Roadmap Nyata Laravel');
        $this->actingAs($user)->get('/goals/create')->assertOk()->assertSee('Buat Tujuan');
        $this->actingAs($user)->get("/goals/{$goal->id}")->assertOk()->assertSee('Tahap Fondasi');
        $this->actingAs($user)->get("/goals/{$goal->id}/edit")->assertOk()->assertSee('Ubah Tujuan');
        $this->actingAs($user)->get("/topics/{$topic->id}")->assertOk()->assertSee('Sub-tugas Routing');
        $this->actingAs($user)->get("/tasks/{$task->id}/history")->assertOk()->assertSee('Sub-tugas Routing');
        $this->actingAs($user)->get('/streak')->assertOk()->assertSee('Lencana Streak');
        $this->actingAs($user)->get('/settings/notifications')->assertRedirect(route('profile.edit').'#notifikasi');
        $this->actingAs($user)->get('/import')->assertOk()->assertSee('Import Roadmap');
        $this->actingAs($user)->get('/import/preview')->assertRedirect(route('import.index'));
        $this->actingAs($user)->get('/targets')->assertOk()->assertSee('Target');
        $this->actingAs($user)->get('/summary')->assertOk()->assertSee('Ringkasan');
        $this->actingAs($user)->get('/journal')->assertOk()->assertSee('Jurnal');
        $this->actingAs($user)->get('/reviews')->assertOk()->assertSee('Ulasan Hari Ini');
        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('Zona Waktu')->assertSee('Notifikasi &amp; Jadwal Pengingat', false);
    }
}
