<?php

namespace App\Http\Controllers;

use App\Services\JournalQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function __construct(
        private readonly JournalQuery $journalQuery,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->query('q');
        $goalId = $request->filled('goal_id') ? (int) $request->query('goal_id') : null;

        return view('journal.index', $this->journalQuery->fetch(
            user: $request->user(),
            search: is_string($search) ? $search : null,
            goalId: $goalId,
        ));
    }
}
