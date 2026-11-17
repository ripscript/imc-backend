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
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->foreignId('kategori_id')->nullable()->after('user_id')->constrained('ms_kategori_perusahaan')->nullOnDelete();
            $table->string('phone_number', 50)->nullable()->after('kategori_id');
            $table->text('description')->nullable()->after('phone_number');
            $table->string('license_no', 255)->nullable()->after('description');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kategori_id');
            $table->dropColumn(['phone_number', 'description', 'license_no']);
        });
    }
};
