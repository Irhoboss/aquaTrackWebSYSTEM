<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_messages', function (Blueprint $table) {
            $table->boolean('is_direct')->default(false)->after('is_staff_reply');
            $table->index(['is_direct', 'user_id', 'sender_id'], 'support_messages_direct_pair_index');
        });
    }

    public function down(): void
    {
        Schema::table('support_messages', function (Blueprint $table) {
            $table->dropIndex('support_messages_direct_pair_index');
            $table->dropColumn('is_direct');
        });
    }
};
