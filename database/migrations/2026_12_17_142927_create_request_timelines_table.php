<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_timelines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_request_id')->constrained('vendor_requests')->cascadeOnDelete();
            $table->enum('actor', ['internal', 'vendor', 'atasan'])->default('internal');
            $table->string('status_from')->nullable();
            $table->string('status_to');
            $table->text('note'); // Kronologi / update progress / hasil diskusi
            $table->string('attachment')->nullable(); // Path foto/screenshot bukti
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_timelines');
    }
};