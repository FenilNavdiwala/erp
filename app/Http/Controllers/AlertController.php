<?php

namespace App\Http\Controllers;

use App\Models\WorkshopAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function index(): View
    {
        $alerts = WorkshopAlert::where('user_id', Auth::id())->orderByDesc('id')->paginate(30);
        return view('alerts.index', compact('alerts'));
    }

    public function read(WorkshopAlert $alert): RedirectResponse
    {
        $this->guard($alert);
        $alert->read_at = now();
        $alert->save();

        return $alert->link ? redirect($alert->link) : back();
    }

    public function readAll(): RedirectResponse
    {
        WorkshopAlert::where('user_id', Auth::id())->whereNull('read_at')->update(['read_at' => now()]);
        return back()->with('success', 'Alerts marked as read.');
    }

    private function guard(WorkshopAlert $alert): void
    {
        if ($alert->user_id !== Auth::id()) {
            abort(403);
        }
    }
}
