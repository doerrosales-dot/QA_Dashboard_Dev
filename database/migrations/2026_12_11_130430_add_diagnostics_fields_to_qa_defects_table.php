<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qa_defects', function (Blueprint $table) {
            $table->text('recommended_fix')->nullable()->after('root_cause');
            $table->string('screenshot_path', 255)->nullable()->after('recommended_fix');
        });
    }

    public function down(): void
    {
        Schema::table('qa_defects', function (Blueprint $table) {
            $table->dropColumn(['recommended_fix', 'screenshot_path']);
        });
    }
};
