<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('devices')) Schema::create('devices', function (Blueprint $t) {
            $t->id();
            $t->string('device_id', 64)->unique();          // Halimbawa: AQUATRACK-ESP32-001.
            $t->string('name');
            $t->string('location')->nullable();
            $t->string('token_hash', 64)->nullable()->unique(); // Hash lang ang naka-save; hindi iniimbak ang mismong token.
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_seen_at')->nullable();
            $t->string('last_ip', 45)->nullable();
            $t->string('firmware', 32)->nullable();
            $t->timestamps();
        });

        if (!Schema::hasTable('readings')) Schema::create('readings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('device_id')->constrained()->cascadeOnDelete();
            $t->decimal('ph_value', 5, 2)->nullable();
            $t->decimal('temperature', 5, 2)->nullable();
            $t->unsignedSmallInteger('raw_voltage_mv')->nullable();
            $t->string('sensor_status', 20)->default('ok');  // Kalagayan ng sensor: ok, disconnected, o error.
            $t->string('status', 20)->index();               // Resulta ng pH check: low, normal, high, invalid, o sensor_error.
            $t->dateTime('measured_at');
            $t->dateTime('received_at');
            $t->timestamps();
            $t->unique(['device_id', 'measured_at']);        // Iniiwasan ang duplicate upload ng parehong reading.
            $t->index('measured_at');
        });

        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('contact_person')->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('email')->nullable();
            $t->string('address')->nullable();
            $t->text('supplied_items')->nullable();
            $t->string('status', 20)->default('active');
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('containers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('type', 60);
            $t->decimal('capacity_liters', 8, 2)->nullable();
            $t->date('date_acquired')->nullable();
            $t->string('status', 30)->default('available');
            $t->string('condition', 20)->default('good');
            $t->date('last_inspection_date')->nullable();
            $t->date('next_inspection_date')->nullable();
            $t->unsignedSmallInteger('inspection_frequency_days')->default(30);
            $t->date('replacement_due_date')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('container_inspections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('container_id')->constrained()->restrictOnDelete();
            $t->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $t->date('inspected_at');
            $t->string('result', 20);                        // Resulta ng inspection: pass, needs_attention, o fail.
            $t->string('condition', 20);
            $t->text('findings')->nullable();
            $t->text('corrective_action')->nullable();
            $t->date('next_inspection_date')->nullable();
            $t->timestamps();
        });

        Schema::create('container_maintenance_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('container_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 20);                          // Uri ng ginawa: maintenance, repair, o replacement.
            $t->date('performed_at');
            $t->text('description')->nullable();
            $t->decimal('cost', 12, 2)->nullable();
            $t->timestamps();
        });

        Schema::create('alerts', function (Blueprint $t) {
            $t->id();
            $t->string('type', 30)->index();
            $t->string('severity', 10);                      // Bigat ng alert: info, warning, o critical.
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('dedupe_key')->index();
            $t->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $t->string('related_type', 30)->nullable();      // Uri ng record na tinutukoy: item, container, o device.
            $t->unsignedBigInteger('related_id')->nullable();
            $t->string('related_label')->nullable();
            $t->string('status', 20)->default('new')->index(); // Status ng alert: new, acknowledged, o resolved.
            $t->unsignedInteger('occurrences')->default(1);
            $t->timestamp('last_seen_at')->nullable();
            $t->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('acknowledged_at')->nullable();
            $t->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('resolved_at')->nullable();
            $t->text('resolution_notes')->nullable();
            $t->timestamps();
        });

        Schema::create('user_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('alert_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('url')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'read_at']);
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 60)->index();
            $t->string('subject_type', 40)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('subject_label')->nullable();
            $t->json('details')->nullable();                 // Hindi dapat maglaman ng password o token ang audit details.
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['system_settings', 'audit_logs', 'user_notifications', 'alerts', 'container_maintenance_records',
            'container_inspections', 'containers',
            'suppliers', 'readings', 'devices'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
