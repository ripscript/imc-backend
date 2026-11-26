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
        Schema::create('user_akademisi_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('universitas_id')->nullable()->constrained('ms_universitas')->nullOnDelete();
            $table->foreignId('kategori_id')->nullable()->constrained('ms_kategori_perusahaan')->nullOnDelete();
            $table->text('address')->nullable();
            $table->string('phone_number', 50)->nullable();
            $table->text('description')->nullable();
            $table->string('license_no', 255)->nullable();
            $table->string('created_by', 255)->nullable();
            $table->string('updated_by', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_akademisi_profiles');
    }
};
