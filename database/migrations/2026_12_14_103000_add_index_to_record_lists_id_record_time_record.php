<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('record_lists', function (Blueprint $table) {
            $table->index(['Id_Record', 'Time_Record'], 'idx_record_lists_id_time');
            $table->index('Time_Record', 'idx_record_lists_time');
        });
    }

    public function down(): void
    {
        Schema::table('record_lists', function (Blueprint $table) {
            $table->dropIndex('idx_record_lists_id_time');
            $table->dropIndex('idx_record_lists_time');
        });
    }
};
