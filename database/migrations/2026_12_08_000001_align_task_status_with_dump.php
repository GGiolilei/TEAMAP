<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tasks', 'status')) {
            return;
        }

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `tasks` MODIFY `status` ENUM('todo', 'progress', 'in_progress', 'done') NOT NULL DEFAULT 'todo'");
        }

        DB::table('tasks')->where('status', 'progress')->update(['status' => 'in_progress']);

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `tasks` MODIFY `status` ENUM('todo', 'in_progress', 'done') NOT NULL DEFAULT 'todo'");
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('tasks', 'status')) {
            return;
        }

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `tasks` MODIFY `status` ENUM('todo', 'progress', 'in_progress', 'done') NOT NULL DEFAULT 'todo'");
        }

        DB::table('tasks')->where('status', 'in_progress')->update(['status' => 'progress']);

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `tasks` MODIFY `status` ENUM('todo', 'progress', 'done') NOT NULL DEFAULT 'todo'");
        }
    }
};
