<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('admin_command_presets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('command');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });
        Schema::create('admin_command_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('command');
            $table->string('display_name');
            $table->longText('output')->nullable();
            $table->unsignedSmallInteger('exit_code');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_command_runs');
        Schema::dropIfExists('admin_command_presets');
    }
};
