<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\AuditLog;
use App\Models\Container;
use App\Services\DashboardService;
use Illuminate\Http\Request;

// Pinagsasama ang summary data na ipinapakita sa dashboard ng admin at staff.
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->role === 'customer') {
            return redirect()->route('store.index');
        }
        abort_unless($user->can('dashboard.view'), 403);

        return view('dashboard.index', [
            'stats' => DashboardService::stats($user),
            'alerts' => Alert::open()->visibleTo($user)->latest()->limit(5)->get(),
            'inspections' => Container::where('status', '!=', 'retired')->whereNotNull('next_inspection_date')->orderBy('next_inspection_date')->limit(6)->get(),
            'activity' => AuditLog::with('user')
                ->when(!$user->can('audit.view'), fn ($q) => $q->where('user_id', $user->id))
                ->latest('created_at')->limit(8)->get(),
        ]);
    }

    /** JSON na kinukuha ng dashboard para mag-update ang data nang hindi nire-reload ang buong page. */
    public function stats(Request $request)
    {
        return response()->json(DashboardService::stats($request->user()));
    }
}
