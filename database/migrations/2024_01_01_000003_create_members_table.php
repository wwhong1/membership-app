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
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('referral_code', 20)->unique();
            $table->foreignId('referrer_id')->nullable()->constrained('members')->nullOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected', 'terminated'])->default('pending');
            $table->timestamps();
            $table->softDeletes();

            // Additional indexes
            $table->index('referrer_id', 'members_referrer_id_index');
            $table->index('status', 'members_status_index');
            $table->index('deleted_at', 'members_deleted_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
