<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->longText('description')->nullable()->change();
        });

        Schema::table('task_checklists', function (Blueprint $table): void {
            $table->longText('title')->change();
        });
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        // TEXT is limited to 65,535 bytes on MySQL. Refuse to narrow a column
        // when doing so would truncate content that was saved after this migration.
        if (in_array($driver, ['mysql', 'mariadb'], true)
            && DB::table('tasks')->whereRaw('OCTET_LENGTH(description) > 65535')->exists()) {
            throw new RuntimeException('Cannot reverse task text migration: a description exceeds the MySQL TEXT limit.');
        }

        // PostgreSQL enforces VARCHAR length; MySQL and SQLite do not. Check
        // everywhere so rollback behavior is explicit and never loses text.
        $checklistLengthFunction = $driver === 'sqlite' ? 'LENGTH' : 'CHAR_LENGTH';

        if (DB::table('task_checklists')->whereRaw($checklistLengthFunction.'(title) > 255')->exists()) {
            throw new RuntimeException('Cannot reverse task text migration: a checklist item exceeds 255 characters.');
        }

        Schema::table('task_checklists', function (Blueprint $table): void {
            $table->string('title', 255)->change();
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->text('description')->nullable()->change();
        });
    }
};
