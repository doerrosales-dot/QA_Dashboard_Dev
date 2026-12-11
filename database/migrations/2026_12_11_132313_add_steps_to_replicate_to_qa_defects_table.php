<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qa_defects', function (Blueprint $table): void {
            $table->text('steps_to_replicate')->nullable()->after('actual');
        });
    }

    public function down(): void
    {
        Schema::table('qa_defects', function (Blueprint $table): void {
            $table->dropColumn('steps_to_replicate');
        });
    }
};
