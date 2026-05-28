<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('institution_id')->index();
            $table->unsignedBigInteger('course_id')->index();
            $table->unsignedBigInteger('student_id')->index();
            $table->unsignedTinyInteger('risk_score')->index();
            $table->string('risk_level')->index();
            $table->json('factors')->nullable();
            $table->json('metrics_snapshot')->nullable();
            $table->json('alert')->nullable();
            $table->timestamps();
        });

        Schema::create('report_exports', function (Blueprint $table): void {
            $table->id();
            $table->string('report_type')->index();
            $table->string('format');
            $table->json('filters')->nullable();
            $table->unsignedInteger('rows_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_exports');
        Schema::dropIfExists('dashboard_snapshots');
    }
};
