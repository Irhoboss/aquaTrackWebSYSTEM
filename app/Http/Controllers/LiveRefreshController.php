<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Container;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LiveRefreshController extends Controller
{
    public function systemVersion(): JsonResponse
    {
        try {
            $version = (string) Cache::get('aquatrack:global-live-version', 0);
        } catch (\Throwable) {
            $version = '0';
        }

        return response()->json(['version' => $version])
            ->header('Cache-Control', 'no-store, private');
    }

    public function version(Request $request, string $section): JsonResponse
    {
        $user = $request->user();
        // Nagbibigay lang ng update marker para sa page na puwedeng makita ng role na ito.
        abort_unless(match ($section) {
            'orders' => $user->can('orders.manage') || $user->can('driver.access') || $user->can('shop.view'),
            'alerts' => $user->can('alerts.view'),
            'containers' => $user->can('containers.view'),
            default => false,
        }, 403);

        $query = match ($section) {
            'orders' => $this->ordersFor($user),
            'alerts' => Alert::query()->visibleTo($user),
            'containers' => Container::query(),
        };
        $state = $query->selectRaw("COUNT(*) as row_count, COALESCE(MAX(id), 0) as newest_id, COALESCE(MAX(updated_at), '1970-01-01 00:00:00') as latest_update")->first();

        return response()->json(['version' => implode(':', [$state->row_count, $state->newest_id, $state->latest_update])])
            ->header('Cache-Control', 'no-store, private');
    }

    private function ordersFor($user)
    {
        // Sarili lang nilang orders ang nakikita ng driver at customer; full list naman sa may manage access.
        $query = Order::query();
        if ($user->can('orders.manage')) return $query;
        if ($user->can('driver.access')) return $query->where('assigned_driver_id', $user->id);
        return $query->where('user_id', $user->id);
    }
}
