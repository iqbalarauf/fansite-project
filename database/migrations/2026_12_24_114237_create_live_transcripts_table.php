<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('live_transcripts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('live_streaming_id')->unique()->constrained('live_streaming')->cascadeOnDelete();
            $table->foreignId('live_recording_id')->nullable()->constrained('live_recordings')->nullOnDelete();
            $table->string('source', 32)->default('upload');
            $table->string('format', 8)->default('txt');
            $table->string('language', 16)->default('id');
            $table->longText('content')->nullable();
            $table->json('segments')->nullable();
            $table->string('original_filename')->nullable();
            $table->string('status', 24)->default('completed')->index();
            $table->text('error_message')->nullable();
            $table->unsignedInteger('word_count')->default(0);
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('live_transcripts');
    }
};
