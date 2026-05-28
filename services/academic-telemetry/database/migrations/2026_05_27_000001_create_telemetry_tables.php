<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('processed_events', function (Blueprint $table): void {
            $table->id();
            $table->uuid('event_uuid')->unique();
            $table->string('source')->index();
            $table->string('event_type')->index();
            $table->unsignedBigInteger('institution_id')->index();
            $table->unsignedBigInteger('course_id')->index();
            $table->unsignedBigInteger('student_id')->index();
            $table->timestamp('occurred_at')->nullable()->index();
            $table->json('payload')->nullable();
            $table->timestamps();
        });

        Schema::create('student_metrics', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('institution_id')->index();
            $table->unsignedBigInteger('course_id')->index();
            $table->unsignedBigInteger('student_id')->index();
            $table->unsignedInteger('total_events')->default(0);
            $table->unsignedInteger('access_count')->default(0);
            $table->unsignedInteger('submission_count')->default(0);
            $table->unsignedInteger('late_submission_count')->default(0);
            $table->unsignedInteger('repository_commit_count')->default(0);
            $table->unsignedInteger('pair_session_count')->default(0);
            $table->unsignedInteger('graded_count')->default(0);
            $table->decimal('score_total', 8, 2)->default(0);
            $table->decimal('avg_score', 5, 2)->default(0);
            $table->timestamp('last_activity_at')->nullable();
            $table->unsignedInteger('inactivity_days')->default(0);
            $table->timestamps();
            $table->unique(['student_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_metrics');
        Schema::dropIfExists('processed_events');
    }
};
