<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ng_rack_logs', function (Blueprint $table) {
            $table->id();
            $table->integer('id_record');
            $table->integer('id_record_list');
            $table->integer('id_user');
            $table->string('expected_code_rack', 255);
            $table->string('scanned_code_rack', 255);
            $table->timestamps();

            $table->index('created_at', 'idx_ng_rack_logs_created_at');
            $table->index('id_user', 'idx_ng_rack_logs_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ng_rack_logs');
    }
};
