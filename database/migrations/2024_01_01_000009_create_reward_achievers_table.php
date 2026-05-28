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
        Schema::create('reward_achievers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('member_id');
            $table->unsignedBigInteger('promotion_id');
            $table->unsignedBigInteger('reward_tier_id');
            $table->unsignedInteger('tier_increment_index')->default(0);
            $table->decimal('reward_amount', 10, 2);
            $table->date('recorded_date');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('member_id')
                  ->references('id')->on('members')
                  ->onDelete('restrict');

            $table->foreign('promotion_id')
                  ->references('id')->on('promotions')
                  ->onDelete('restrict');

            $table->foreign('reward_tier_id')
                  ->references('id')->on('reward_tiers')
                  ->onDelete('restrict');

            $table->index('member_id', 'reward_achievers_member_id_index');
            $table->index('promotion_id', 'reward_achievers_promotion_id_index');
            $table->index('recorded_date', 'reward_achievers_recorded_date_index');

            $table->unique(
                ['member_id', 'promotion_id', 'reward_tier_id', 'tier_increment_index'],
                'reward_achievers_member_promotion_tier_increment_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reward_achievers');
    }
};
