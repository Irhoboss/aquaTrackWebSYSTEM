<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX = 'readings_device_time_unique';

    public function up(): void
    {
        if (! Schema::hasTable('readings')) {
            return;
        }

        foreach (Schema::getIndexes('readings') as $index) {
            if ($index['unique'] && $index['columns'] === ['device_id', 'measured_at']) {
                return;
            }
        }

        $hasDuplicate = DB::table('readings')
            ->whereNotNull('device_id')
            ->whereNotNull('measured_at')
            ->select('device_id', 'measured_at')
            ->groupBy('device_id', 'measured_at')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicate) {
            throw new RuntimeException(
                'Cannot add the readings device/time unique index while duplicate readings exist.'
            );
        }

        Schema::table('readings', function (Blueprint $table) {
            $table->unique(['device_id', 'measured_at'], self::INDEX);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('readings')) {
            return;
        }

        $hasIndex = collect(Schema::getIndexes('readings'))
            ->contains(fn (array $index) => $index['name'] === self::INDEX);

        if ($hasIndex) {
            Schema::table('readings', function (Blueprint $table) {
                $table->dropUnique(self::INDEX);
            });
        }
    }
};
