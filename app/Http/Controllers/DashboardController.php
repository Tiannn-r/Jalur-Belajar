<?php

namespace App\Http\Controllers;

use App\Services\ProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ProgressService $progressService)
    {
    }

    /**
     * Tampilkan halaman Dashboard dengan data progres nyata milik pengguna.
     */
    public function index(Request $request): View
    {
        $data = $this->progressService->getDashboardData($request->user());

        return view('dashboard', $data);
    }

    /**
     * Arahkan pengguna langsung ke topik yang sedang dipelajari (atau daftar tujuan jika belum ada).
     */
    public function currentLearning(Request $request): RedirectResponse
    {
        $topic = $this->progressService->findCurrentTopic($request->user());

        if (! $topic) {
            return redirect()
                ->route('goals.index')
                ->with('info', 'Belum ada topik aktif. Buat atau pilih tujuan terlebih dahulu.');
        }

        return redirect()->route('topics.show', $topic);
    }
}
