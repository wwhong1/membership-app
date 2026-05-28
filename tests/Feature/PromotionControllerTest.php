<?php

namespace Tests\Feature;

use App\Models\Promotion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests for PromotionController.
 *
 * Validates: Requirements 6.1, 6.2
 */
class PromotionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_promotion_with_end_date_before_start_date_returns_validation_error(): void
    {
        $response = $this->post(route('promotions.store'), [
            'name'       => 'Invalid Promotion',
            'start_date' => '2025-06-15',
            'end_date'   => '2025-06-01', // before start_date
            'status'     => 'active',
        ]);

        $response->assertSessionHasErrors('end_date');
    }

    public function test_creating_valid_promotion_persists_record(): void
    {
        $response = $this->post(route('promotions.store'), [
            'name'       => 'Summer Promotion',
            'start_date' => '2025-06-01',
            'end_date'   => '2025-08-31',
            'status'     => 'active',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $promotion = Promotion::where('name', 'Summer Promotion')->first();
        $this->assertNotNull($promotion);
        $this->assertEquals('active', $promotion->status);
        $this->assertEquals('2025-06-01', $promotion->start_date->format('Y-m-d'));
        $this->assertEquals('2025-08-31', $promotion->end_date->format('Y-m-d'));
    }
}
