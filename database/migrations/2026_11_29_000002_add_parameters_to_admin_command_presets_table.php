<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('admin_command_presets', function (Blueprint $table) {
            $table->json('parameters')->nullable()->after('command');
        });
    }

    public function down(): void
    {
        Schema::table('admin_command_presets', function (Blueprint $table) {
            $table->dropColumn('parameters');
        });
    }
};
