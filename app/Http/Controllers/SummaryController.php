<?php

namespace App\Http\Controllers;

use App\Services\SummaryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SummaryController extends Controller
{
    public function __construct(
        private readonly SummaryService $summaryService,
    ) {}

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', SummaryService::TAB_WEEK);

        return view('summary.index', $this->summaryService->forTab($request->user(), $tab));
    }
}
