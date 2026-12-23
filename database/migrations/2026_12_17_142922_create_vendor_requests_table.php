<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_requests', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code')->unique(); // Contoh: REQ-001
            $table->string('title');
            $table->enum('type', ['bug', 'feature'])->default('bug');
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->string('module')->nullable(); // Nama menu/modul aplikasi
            $table->text('field_issue'); // Kondisi real di lapangan
            $table->text('expected_result')->nullable(); // Hasil yang diharapkan
            $table->enum('status', [
                'draft',
                'waiting_vendor',
                'in_progress',
                'uat_testing',
                'revision_needed',
                'done'
            ])->default('draft');
            $table->date('requested_at');
            $table->date('target_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_requests');
    }
};