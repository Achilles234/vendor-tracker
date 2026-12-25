<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('operational_logs', function (Blueprint $table) {
            $table->id();
            $table->date('occurred_at')->index();
            $table->string('stage', 40); // order_input, po_approved, surat_jalan, correction_bs, invoice_printed
            $table->string('reference_code', 60)->nullable();
            $table->string('actor_name', 100)->nullable();
            $table->string('actor_role', 30)->default('admin'); // admin, sales
            $table->string('summary', 255);
            $table->foreignId('vendor_request_id')
                ->nullable()
                ->constrained('vendor_requests')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operational_logs');
    }
};