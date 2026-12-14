<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $descriptions = [
        'Purified Water Refill (5 Gallons)' => [
            'Sample refill product for testing checkout and delivery tracking.',
            'Purified water refill for your reusable 5-gallon jug.',
        ],
        'Alkaline Water Refill (5 Gallons)' => [
            'Sample alkaline refill product for testing multi-item orders.',
            'Alkaline water refill for your reusable 5-gallon jug.',
        ],
        'Reusable Water Jug' => [
            'Sample container product for testing cart quantities and receipts.',
            'Reusable 5-gallon jug for your water refills. Sold as an empty container.',
        ],
    ];

    public function up(): void
    {
        foreach ($this->descriptions as $name => [$old, $new]) {
            DB::table('products')->where('name', $name)->where('description', $old)->update(['description' => $new]);
        }
    }

    public function down(): void
    {
        foreach ($this->descriptions as $name => [$old, $new]) {
            DB::table('products')->where('name', $name)->where('description', $new)->update(['description' => $old]);
        }
    }
};
