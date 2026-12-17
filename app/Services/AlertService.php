<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Container;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Setting;

class AlertService
{
    /** Gumagawa ng alert kung wala pang kaparehong bukas; kung meron na, dinadagdagan lang ang bilang. */
    public static function raise(string $type, string $severity, string $title, ?string $description, string $key, array $ctx = []): Alert
    {
        // Isang open alert lang kada kondisyon; ina-update ang oras nito para hindi mapuno ng duplicate alerts.
        $open = Alert::where('dedupe_key', $key)->open()->first();
        if ($open) {
            $open->update(['occurrences' => $open->occurrences + 1, 'last_seen_at' => now(), 'description' => $description ?? $open->description]);
            return $open;
        }
        $alert = Alert::create(array_merge([
            'type' => $type, 'severity' => $severity, 'title' => $title, 'description' => $description,
            'dedupe_key' => $key, 'last_seen_at' => now(),
        ], $ctx));
        self::notify($alert);
        return $alert;
    }

    /** Isinasara ang mga bukas na alert kapag nawala na ang sanhi nito. */
    public static function recover(array|string $keys, string $note = 'Auto-resolved: the condition returned to normal.'): void
    {
        Alert::whereIn('dedupe_key', (array) $keys)->open()
            ->update(['status' => 'resolved', 'resolved_at' => now(), 'resolution_notes' => $note]);
    }

    private static function notify(Alert $alert): void
    {
        // Tinitingnan muna ang notification setting bago ipadala ang alert sa mga active na user.
        $pref = match (true) {
            str_starts_with($alert->type, 'ph_'), str_starts_with($alert->type, 'sensor_') => 'notify_ph_alerts',
            default => 'notify_container_alerts',
        };
        if (!Setting::get($pref)) return;

        $roles = config("aquatrack.alert_roles.{$alert->type}", ['owner']);
        foreach (User::where('is_active', true)->whereIn('role', $roles)->get() as $user) {
            UserNotification::create([
                'user_id' => $user->id, 'alert_id' => $alert->id, 'title' => $alert->title,
                'body' => $alert->description, 'url' => route('alerts.index', ['status' => 'new']),
            ]);
        }
    }

    public static function syncContainer(Container $c): void
    {
        $insp = "insp:{$c->id}";
        $repl = "repl:{$c->id}";
        $ctx = ['related_type' => 'container', 'related_id' => $c->id, 'related_label' => $c->code];
        if ($c->status === 'retired') {
            self::recover([$insp, $repl], 'Container retired.');
            return;
        }
        if ($c->is_inspection_overdue) {
            self::raise('inspection_overdue', 'warning', "Inspection overdue: {$c->code}",
                "Inspection was due on ".$c->next_inspection_date->format('M d, Y').'.', $insp, $ctx);
        } else {
            self::recover($insp, 'Inspection recorded or rescheduled.');
        }
        if ($c->is_replacement_due) {
            self::raise('replacement_due', 'warning', "Replacement due: {$c->code}",
                "Replacement was due on ".$c->replacement_due_date->format('M d, Y').'.', $repl, $ctx);
        } else {
            self::recover($repl, 'Replacement handled or rescheduled.');
        }
    }
}
