<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_picks', function (Blueprint $table) {
            $table->id();
            $table->string('area', 50)->index();
            $table->string('sequence_no', 100)->index();
            $table->string('production_date', 50)->nullable();
            $table->string('type_tractor', 100)->index();
            $table->text('qr_raw');
            $table->unsignedBigInteger('id_admin')->nullable()->index();
            $table->dateTime('picked_at')->index();
            $table->text('sync_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_picks');
    }
};
