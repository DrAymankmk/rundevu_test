<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clinic_offer_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id');
            $table->unsignedBigInteger('clinic_offer_id');
            $table->unsignedBigInteger('user_id');
            $table->string('offer_title');
            $table->string('patient_name');
            $table->string('patient_phone')->nullable();
            $table->string('whatsapp_status')->default('pending');
            $table->timestamps();
            $table->index(['clinic_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_offer_requests');
    }
};
