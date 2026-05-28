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
        Schema::create('reward_tiers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('promotion_id');
            $table->unsignedInteger('referral_threshold');
            $table->decimal('reward_amount', 10, 2);
            $table->tinyInteger('is_incremental')->default(0);
            $table->unsignedInteger('increment_step')->default(10);
            $table->timestamps();

            $table->foreign('promotion_id')
                  ->references('id')
                  ->on('promotions')
                  ->onDelete('cascade');

            $table->index('promotion_id', 'reward_tiers_promotion_id_index');
            $table->unique(['promotion_id', 'referral_threshold', 'is_incremental'], 'reward_tiers_promotion_id_referral_threshold_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reward_tiers');
    }
};
