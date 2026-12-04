<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmQuotation;
use App\Models\License;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Role;
use App\Models\SoftwareProduct;
use App\Models\SoftwareRelease;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class Phase1SecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_unsigned_or_disabled_sandbox_webhook_is_rejected(): void
    {
        Queue::fake();

        $product = Product::factory()->create(['is_active' => true]);
        $plan = Plan::factory()->create(['product_id' => $product->getKey()]);
        $sandbox = PaymentGateway::factory()->create([
            'driver' => 'sandbox',
            'is_enabled' => true,
        ]);
        $order = Order::factory()->create([
            'product_id' => $product->getKey(),
            'plan_id' => $plan->getKey(),
            'payment_gateway_id' => $sandbox->getKey(),
            'status' => OrderStatus::Pending,
        ]);

        // Unsigned request must be rejected with 403.
        $this->postJson('/api/webhooks/sandbox', ['reference' => $order->reference])
            ->assertForbidden();
        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);

        // Disabled sandbox gateway must return 404.
        $sandbox->update(['is_enabled' => false]);
        $body = json_encode(['reference' => $order->reference], JSON_THROW_ON_ERROR);
        $sig = hash_hmac('sha256', $body, (string) config('app.key'));

        $this->call('POST', '/api/webhooks/sandbox', [], [], [], ['HTTP_X-Sandbox-Signature' => $sig], $body)
            ->assertNotFound();
    }

    public function test_sandbox_webhook_cannot_complete_order_created_with_another_gateway(): void
    {
        Queue::fake();

        $product = Product::factory()->create(['is_active' => true]);
        $plan = Plan::factory()->create(['product_id' => $product->getKey()]);
        PaymentGateway::factory()->create(['driver' => 'sandbox', 'is_enabled' => true]);
        $cashfree = PaymentGateway::factory()->create(['driver' => 'cashfree', 'is_enabled' => true]);

        $order = Order::factory()->create([
            'product_id' => $product->getKey(),
            'plan_id' => $plan->getKey(),
            'payment_gateway_id' => $cashfree->getKey(),
            'status' => OrderStatus::Pending,
        ]);

        $body = json_encode(['reference' => $order->reference], JSON_THROW_ON_ERROR);
        $sig = hash_hmac('sha256', $body, (string) config('app.key'));

        $this->call('POST', '/api/webhooks/sandbox', [], [], [], ['HTTP_X-Sandbox-Signature' => $sig], $body)
            ->assertOk()
            ->assertSee('ignored');

        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
    }

    public function test_cross_origin_post_to_checkout_result_is_not_blocked_by_csrf(): void
    {
        $product = Product::factory()->create(['is_active' => true]);
        $plan = Plan::factory()->create(['product_id' => $product->getKey()]);
        $gateway = PaymentGateway::factory()->create(['driver' => 'sandbox', 'is_enabled' => true]);

        $order = Order::factory()->create([
            'product_id' => $product->getKey(),
            'plan_id' => $plan->getKey(),
            'payment_gateway_id' => $gateway->getKey(),
            'status' => OrderStatus::Pending,
        ]);

        $response = $this->post(route('checkout.result', [$product, $order]), []);
        $this->assertNotSame(419, $response->getStatusCode());
    }

    public function test_license_download_requires_valid_signature_and_matching_product(): void
    {
        $productA = SoftwareProduct::create(['name' => 'App A', 'slug' => 'app-a', 'is_active' => true]);
        $productB = SoftwareProduct::create(['name' => 'App B', 'slug' => 'app-b', 'is_active' => true]);

        $releaseB = SoftwareRelease::create([
            'product_id' => $productB->id,
            'version' => '1.0.0',
            'file_path' => 'releases/app-b.zip',
            'file_size_bytes' => 100,
            'sha256_checksum' => str_repeat('a', 64),
            'is_active' => true,
        ]);

        $licenseA = License::create([
            'product_id' => $productA->id,
            'license_key' => 'AGAPE-AAA-1111',
            'channel' => 'agape_direct',
            'buyer_email' => 'buyer@example.com',
            'tier' => 'regular',
            'max_domains' => 1,
            'status' => 'active',
            'client_secret_salt' => 'salt',
        ]);

        // Unsigned request with license_key must be rejected.
        $this->getJson(route('api.license.download', [
            'release_id' => $releaseB->id,
            'license_key' => $licenseA->license_key,
        ]))->assertForbidden();

        // Signed URL for Product B's release using Product A's license must 404.
        $signedUrl = URL::temporarySignedRoute('api.license.download', now()->addMinutes(5), [
            'release_id' => $releaseB->id,
            'license_key' => $licenseA->license_key,
        ]);

        $this->getJson($signedUrl)->assertNotFound();
    }

    public function test_envato_webhook_requires_secret_and_scopes_to_envato_channel(): void
    {
        config(['services.envato.webhook_secret' => 'envato-secret']);

        $product = SoftwareProduct::create(['name' => 'App A', 'slug' => 'app-a', 'is_active' => true]);
        $directLicense = License::create([
            'product_id' => $product->id,
            'license_key' => 'AGAPE-DIRECT-1',
            'channel' => 'agape_direct',
            'buyer_email' => 'direct@example.com',
            'tier' => 'regular',
            'max_domains' => 1,
            'status' => 'active',
            'client_secret_salt' => 'salt',
        ]);

        // Unauthenticated attempt must fail with 401.
        $this->postJson(route('api.license.webhooks.envato'), [
            'event' => 'refund',
            'purchase_code' => $directLicense->license_key,
        ])->assertUnauthorized();

        // Even with valid secret, agape_direct license cannot be refunded via Envato webhook.
        $this->postJson(route('api.license.webhooks.envato'), [
            'event' => 'refund',
            'purchase_code' => $directLicense->license_key,
        ], ['X-Envato-Secret' => 'envato-secret'])->assertOk();

        $this->assertSame('active', $directLicense->refresh()->status);
    }

    public function test_cashfree_license_webhook_fails_closed_without_secret_and_deduplicates(): void
    {
        Mail::fake();
        config(['services.cashfree.secret_key' => '']);

        $this->postJson(route('api.license.webhooks.cashfree'), [])->assertStatus(503);

        config(['services.cashfree.secret_key' => 'cf-secret']);
        SoftwareProduct::create(['name' => 'SRS Genie', 'slug' => 'srs-genie', 'is_active' => true]);

        $payload = [
            'data' => [
                'order' => [
                    'order_id' => 'ord_dedup_1',
                    'order_tags' => ['product_slug' => 'srs-genie', 'tier' => 'regular'],
                ],
                'payment' => ['payment_status' => 'SUCCESS'],
                'customer_details' => ['customer_email' => 'dedup@example.com'],
            ],
        ];
        $timestamp = (string) time();
        $raw = json_encode($payload, JSON_THROW_ON_ERROR);
        $sig = base64_encode(hash_hmac('sha256', $timestamp.$raw, 'cf-secret', true));
        $headers = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_TIMESTAMP' => $timestamp,
            'HTTP_X_WEBHOOK_SIGNATURE' => $sig,
        ];

        $this->call('POST', route('api.license.webhooks.cashfree'), [], [], [], $headers, $raw)
            ->assertOk()
            ->assertJson(['status' => 'handled']);

        $this->call('POST', route('api.license.webhooks.cashfree'), [], [], [], $headers, $raw)
            ->assertOk()
            ->assertJson(['status' => 'duplicate']);

        $this->assertSame(1, License::where('buyer_email', 'dedup@example.com')->count());
    }

    public function test_non_superuser_admin_cannot_escalate_privileges_via_user_controller(): void
    {
        $perm = Permission::query()->create(['slug' => 'users.manage', 'name' => 'Manage Users', 'group' => 'Users']);
        $role = Role::query()->create(['slug' => 'user-manager', 'name' => 'User Manager']);
        $role->permissions()->attach($perm->id);

        $manager = User::factory()->create(['is_admin' => false]);
        $manager->roles()->attach($role->id);

        $superAdmin = User::factory()->create(['is_admin' => true]);

        // Cannot create a superuser.
        $this->actingAs($manager)->post(route('admin.users.store'), [
            'name' => 'Evil',
            'email' => 'evil@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_admin' => '1',
        ])->assertForbidden();

        // Cannot promote self.
        $this->actingAs($manager)->put(route('admin.users.update', $manager), [
            'name' => $manager->name,
            'email' => $manager->email,
            'is_admin' => '1',
        ])->assertForbidden();

        // Cannot delete a superuser.
        $this->actingAs($manager)->delete(route('admin.users.destroy', $superAdmin))
            ->assertForbidden();
    }

    public function test_unverified_user_cannot_claim_orders_subscriptions_or_crm_records_by_email(): void
    {
        Mail::fake();

        $victimEmail = 'victim@example.com';
        $product = Product::factory()->create(['is_active' => true]);
        $plan = Plan::factory()->create(['product_id' => $product->getKey()]);

        $order = Order::factory()->paid()->create([
            'product_id' => $product->getKey(),
            'plan_id' => $plan->getKey(),
            'email' => $victimEmail,
        ]);

        $subscription = Subscription::factory()->create([
            'product_id' => $product->getKey(),
            'plan_id' => $plan->getKey(),
            'email' => $victimEmail,
        ]);

        $contact = CrmContact::create([
            'first_name' => 'Victim',
            'last_name' => 'Client',
            'email' => $victimEmail,
        ]);

        $quotation = CrmQuotation::create([
            'reference' => 'QT-9001',
            'title' => 'Private Quote',
            'contact_id' => $contact->id,
            'quotation_date' => now()->toDateString(),
            'currency' => 'INR',
            'subtotal' => 1000,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'total' => 1000,
            'status' => 'sent',
        ]);

        $attacker = User::factory()->create(['email' => 'attacker@example.com']);

        // Attacker changes profile email to victim's email -> email_verified_at is cleared.
        $this->actingAs($attacker)->put(route('dashboard.profile.update'), [
            'name' => $attacker->name,
            'email' => $victimEmail,
        ])->assertRedirect(route('dashboard.profile.edit'));

        $this->assertNull($attacker->refresh()->email_verified_at);

        // Attacker cannot view victim's order, cancel subscription, or view CRM quotation.
        $this->actingAs($attacker)->get(route('dashboard.orders.show', $order))->assertNotFound();
        $this->actingAs($attacker)->post(route('dashboard.subscriptions.cancel', $subscription))->assertNotFound();
        $this->actingAs($attacker)->get(route('dashboard.crm.quotations.show', $quotation))->assertForbidden();
    }
}
