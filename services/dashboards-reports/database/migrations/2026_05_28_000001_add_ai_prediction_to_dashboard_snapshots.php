<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashboard_snapshots', function (Blueprint $table): void {
            $table->json('ai_prediction')->nullable()->after('metrics_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('dashboard_snapshots', function (Blueprint $table): void {
            $table->dropColumn('ai_prediction');
        });
    }
};
