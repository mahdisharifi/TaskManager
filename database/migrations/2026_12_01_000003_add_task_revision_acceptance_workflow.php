<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            if (! Schema::hasColumn('tasks', 'revision')) {
                $table->unsignedInteger('revision')->default(1);
            }

            if (! Schema::hasColumn('tasks', 'accepted_revision')) {
                $table->unsignedInteger('accepted_revision')->nullable();
            }
        });

        Schema::table('task_checklists', function (Blueprint $table): void {
            if (! Schema::hasColumn('task_checklists', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });

        Schema::table('task_attachments', function (Blueprint $table): void {
            if (! Schema::hasColumn('task_attachments', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });

        if (! Schema::hasTable('task_revisions')) {
            Schema::create('task_revisions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('task_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('revision');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('before_snapshot');
                $table->json('after_snapshot');
                $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamps();
                $table->unique(['task_id', 'revision']);
            });
        }

        // Existing assigned tasks were already accepted in the old workflow.
        // New assignments keep accepted_revision null until the developer acts.
        DB::table('tasks')
            ->whereNotNull('assignee_id')
            ->whereNull('accepted_revision')
            ->update(['accepted_revision' => DB::raw('revision')]);
    }

    public function down(): void
    {
        if (Schema::hasTable('task_revisions') && DB::table('task_revisions')->exists()) {
            throw new RuntimeException('Cannot reverse task revision workflow while revision history exists.');
        }

        if (Schema::hasColumn('task_checklists', 'is_active')
            && DB::table('task_checklists')->where('is_active', false)->exists()) {
            throw new RuntimeException('Cannot reverse task revision workflow while checklist history is archived.');
        }

        if (Schema::hasColumn('task_attachments', 'is_active')
            && DB::table('task_attachments')->where('is_active', false)->exists()) {
            throw new RuntimeException('Cannot reverse task revision workflow while attachment history is archived.');
        }

        if (Schema::hasColumn('tasks', 'revision') && DB::table('tasks')->where('revision', '>', 1)->exists()) {
            throw new RuntimeException('Cannot reverse task revision workflow while edited task revisions exist.');
        }

        Schema::dropIfExists('task_revisions');

        Schema::table('task_attachments', function (Blueprint $table): void {
            if (Schema::hasColumn('task_attachments', 'is_active')) {
                $table->dropColumn('is_active');
            }
        });

        Schema::table('task_checklists', function (Blueprint $table): void {
            if (Schema::hasColumn('task_checklists', 'is_active')) {
                $table->dropColumn('is_active');
            }
        });

        Schema::table('tasks', function (Blueprint $table): void {
            if (Schema::hasColumn('tasks', 'accepted_revision')) {
                $table->dropColumn('accepted_revision');
            }

            if (Schema::hasColumn('tasks', 'revision')) {
                $table->dropColumn('revision');
            }
        });
    }
};
