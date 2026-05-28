<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risk_predictions', function (Blueprint $table): void {
            $table->decimal('dropout_probability', 5, 4)->default(0)->after('risk_level')->index();
            $table->decimal('confidence', 5, 4)->default(0)->after('dropout_probability');
            $table->string('model_version')->nullable()->after('confidence');
            $table->json('prediction_features')->nullable()->after('factors');
            $table->json('model_contributions')->nullable()->after('prediction_features');
        });
    }

    public function down(): void
    {
        Schema::table('risk_predictions', function (Blueprint $table): void {
            $table->dropColumn([
                'dropout_probability',
                'confidence',
                'model_version',
                'prediction_features',
                'model_contributions',
            ]);
        });
    }
};
