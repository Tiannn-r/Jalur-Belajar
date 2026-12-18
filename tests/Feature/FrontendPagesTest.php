<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Note;
use App\Models\Stage;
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
            ->assertSee('Susun roadmap, pantau progres belajar.');

        $this->get('/syarat-ketentuan')
            ->assertOk()
            ->assertSee('Syarat &amp; Ketentuan', false);
    }

    public function test_tamu_diarahkan_ke_login_pada_semua_halaman_aplikasi(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->for($user)->create();
        $stage = Stage::factory()->for($goal)->create();
        $topic = Topic::factory()->for($stage)->create();

        $protectedUrls = [
            '/dashboard',
            '/learning',
            '/goals',
            '/goals/create',
            "/goals/{$goal->id}",
            "/goals/{$goal->id}/edit",
            "/topics/{$topic->id}",
            '/notes',
            '/import',
            '/import/preview',
            '/profile',
        ];

        foreach ($protectedUrls as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_semua_halaman_mvp_merender_data_database_nyata_untuk_pengguna_login(): void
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
        Note::factory()->for($topic)->create(['body' => 'Catatan nyata tersimpan di database.']);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Roadmap Nyata Laravel')
            ->assertSee('Routing dan Controller');

        $this->actingAs($user)
            ->get('/learning')
            ->assertRedirect(route('topics.show', $topic));

        $this->actingAs($user)
            ->get('/goals')
            ->assertOk()
            ->assertSee('Roadmap Nyata Laravel');

        $this->actingAs($user)->get('/goals/create')->assertOk()->assertSee('Buat Tujuan');
        $this->actingAs($user)->get("/goals/{$goal->id}")->assertOk()->assertSee('Tahap Fondasi');
        $this->actingAs($user)->get("/goals/{$goal->id}/edit")->assertOk()->assertSee('Ubah Tujuan');
        $this->actingAs($user)->get("/topics/{$topic->id}")->assertOk()->assertSee('Catatan nyata tersimpan di database.');
        $this->actingAs($user)->get('/notes')->assertOk()->assertSee('Catatan nyata tersimpan di database.');
        $this->actingAs($user)->get('/import')->assertOk()->assertSee('Import Roadmap');
        $this->actingAs($user)->get('/import/preview')->assertRedirect(route('import.index'));
        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('Pengaturan');
    }
}
