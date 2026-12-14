<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `part_kurangs` MODIFY COLUMN `category` ENUM('kosong', 'kurang', 'salah', 'ng') NOT NULL DEFAULT 'kurang'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `part_kurangs` MODIFY COLUMN `category` ENUM('kosong', 'kurang', 'salah') NOT NULL DEFAULT 'kurang'");
    }
};
