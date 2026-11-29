<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('ai_base_url')->nullable()->after('payday_weekend_adjust');
            $table->text('ai_api_key')->nullable()->after('ai_base_url');
            $table->string('ai_model', 120)->nullable()->after('ai_api_key');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['ai_base_url', 'ai_api_key', 'ai_model']);
        });
    }
};
