<?php

namespace Tests\Feature;

use App\Models\Cafe;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\PromotionCampaign;
use App\Models\User;
use App\Services\OrderService;
use App\Services\SendPromotionCampaign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DiscountsAndPromotionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_product_discount_is_applied_and_saved_as_order_price_snapshot(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('payment-qr.png', 'test');
        $owner = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $cafe = Cafe::factory()->create([
            'owner_id' => $owner->id,
            'status' => 'published',
            'payment_qr_path' => 'payment-qr.png',
            'accepts_cash' => true,
        ]);
        $item = MenuItem::create([
            'cafe_id' => $cafe->id,
            'name' => 'Kopi Diskon',
            'category' => 'Kopi',
            'price' => '25000.00',
            'discount_percent' => '20.00',
            'stock' => 5,
            'reserved_stock' => 0,
            'is_active' => true,
        ]);

        $this->assertTrue($item->has_active_discount);
        $this->assertSame('20000.00', $item->current_price);

        $order = app(OrderService::class)->placeOrder(
            shop: $cafe,
            quantities: [$item->id => 2],
            customerName: 'Pembeli',
            customerWhatsapp: null,
            userId: $customer->id,
            paymentMethod: 'cash',
        );

        $this->assertSame('40000.00', $order->subtotal);
        $this->assertSame('40000.00', $order->total);
        $this->assertSame('20000.00', $order->items->first()->unit_price);
    }

    public function test_product_discount_is_inactive_outside_its_schedule(): void
    {
        $item = new MenuItem([
            'price' => '10000.00',
            'discount_percent' => '25.00',
            'discount_starts_at' => now()->addDay(),
            'discount_ends_at' => now()->addDays(2),
        ]);

        $this->assertFalse($item->has_active_discount);
        $this->assertSame('10000.00', $item->current_price);
    }

    public function test_promotion_campaign_sends_an_in_app_notification_to_customers_only_once(): void
    {
        $developer = User::factory()->create(['role' => 'developer']);
        $customer = User::factory()->create(['role' => 'user']);
        User::factory()->create(['role' => 'admin']);
        $campaign = PromotionCampaign::create([
            'title' => 'Promo kopi',
            'message' => 'Nikmati diskon minggu ini.',
        ]);

        $recipients = app(SendPromotionCampaign::class)->send($campaign, $developer->id);

        $this->assertSame(1, $recipients);
        $this->assertNotNull($campaign->fresh()->sent_at);
        $this->assertSame($developer->id, $campaign->fresh()->sent_by);
        $this->assertSame('promo', $customer->notifications()->firstOrFail()->data['kind']);
        $this->assertSame('Promo kopi', $customer->notifications()->firstOrFail()->data['title']);
        $this->assertDatabaseCount('notifications', 1);

        $this->expectException(ValidationException::class);
        app(SendPromotionCampaign::class)->send($campaign->fresh(), $developer->id);
    }
}
