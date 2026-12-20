<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRestDayRequest;
use App\Models\RestDay;
use App\Services\RestDayService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RestDayController extends Controller
{
    public function __construct(
        private readonly RestDayService $restDayService,
    ) {}

    public function store(StoreRestDayRequest $request): RedirectResponse
    {
        try {
            $this->restDayService->schedule($request->user(), (string) $request->validated('rest_date'));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Hari istirahat berhasil dijadwalkan.');
    }

    public function destroy(Request $request, RestDay $restDay): RedirectResponse
    {
        Gate::authorize('delete', $restDay);

        try {
            $this->restDayService->cancel($request->user(), $restDay);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Hari istirahat berhasil dibatalkan dan kuota dikembalikan.');
    }
}
