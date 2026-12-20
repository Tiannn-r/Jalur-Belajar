<?php

namespace App\Http\Controllers;

use App\Services\StreakQueryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StreakController extends Controller
{
    public function __construct(
        private readonly StreakQueryService $streakQueryService,
    ) {}

    public function index(Request $request): View
    {
        return view('streak.index', $this->streakQueryService->streakPageData($request->user()));
    }
}
