<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risk_predictions', function (Blueprint $table): void {
            $table->json('dropout_patterns')->nullable();
            $table->unsignedTinyInteger('dropout_pattern_score')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('risk_predictions', function (Blueprint $table): void {
            $table->dropColumn([
                'dropout_patterns',
                'dropout_pattern_score',
            ]);
        });
    }
};
