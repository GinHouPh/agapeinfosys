<?php

namespace Tests\Feature;

use App\Enums\Crm\CrmQuotationStatus;
use App\Enums\OrderStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmDocument;
use App\Models\Crm\CrmQuotation;
use App\Models\DomainBinding;
use App\Models\License;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use App\Models\SoftwareProduct;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Payments\CheckoutService;
use App\Services\Payments\Drivers\CashfreeDriver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase2HardeningRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_licensing_rejects_cross_product_verify_reactivation_bypass_unauthenticated_deactivate_and_public_dev_subdomain(): void
    {
        $productA = SoftwareProduct::create(['name' => 'App A', 'slug' => 'app-a', 'is_active' => true]);
        $productB = SoftwareProduct::create(['name' => 'App B', 'slug' => 'app-b', 'is_active' => true]);

        $license = License::create([
            'product_id' => $productA->id,
            'license_key' => 'AGAPE-AAA-1234',
            'channel' => 'agape_direct',
            'buyer_email' => 'buyer@example.com',
            'tier' => 'regular',
            'max_domains' => 1,
            'status' => 'active',
            'client_secret_salt' => 'secret-salt',
        ]);

        // Cross-product verify must fail.
        $this->postJson(route('api.license.verify'), [
            'license_key' => $license->license_key,
            'domain' => 'site1.com',
            'product_slug' => 'app-b',
        ])->assertForbidden();

        // Public dev.client.com must NOT bypass domain binding.
        $this->postJson(route('api.license.verify'), [
            'license_key' => $license->license_key,
            'domain' => 'dev.client.com',
            'product_slug' => 'app-a',
        ])->assertOk();
        $this->assertSame(1, $license->activeBindings()->count());

        // Deactivate without activation_hash must fail.
        $this->postJson(route('api.license.deactivate'), [
            'license_key' => $license->license_key,
            'domain' => 'dev.client.com',
        ])->assertStatus(422);

        // Add deactivated binding for site2.com, then verify reactivation cannot exceed max_domains = 1.
        DomainBinding::create([
            'license_id' => $license->id,
            'domain' => 'site2.com',
            'status' => 'deactivated',
            'activated_at' => now(),
        ]);

        $this->postJson(route('api.license.verify'), [
            'license_key' => $license->license_key,
            'domain' => 'site2.com',
            'product_slug' => 'app-a',
        ])->assertForbidden();
        $this->assertSame(1, $license->activeBindings()->count());
    }

    public function test_cashfree_confirm_rejects_amount_mismatch_and_cancelled_subscription_is_not_reactivated(): void
    {
        Queue::fake();

        $gateway = PaymentGateway::factory()->configured([
            'client_id' => 'cid',
            'client_secret' => 'csec',
        ])->create([
            'driver' => 'cashfree',
            'is_enabled' => true,
            'mode' => 'test',
        ]);

        $product = Product::factory()->create(['is_active' => true]);
        $plan = Plan::factory()->create(['product_id' => $product->getKey(), 'price' => 50000, 'currency' => 'INR']);
        $order = Order::factory()->create([
            'product_id' => $product->getKey(),
            'plan_id' => $plan->getKey(),
            'payment_gateway_id' => $gateway->getKey(),
            'amount' => 50000,
            'currency' => 'INR',
            'status' => OrderStatus::Pending,
        ]);

        Http::fake([
            'sandbox.cashfree.com/pg/orders/'.$order->reference => Http::response([
                'order_status' => 'PAID',
                'order_amount' => 1.00,
                'order_currency' => 'INR',
            ], 200),
            'sandbox.cashfree.com/pg/subscriptions/*/manage' => Http::response(['status' => 'CANCELLED'], 200),
        ]);

        $this->assertFalse((new CashfreeDriver($gateway))->confirm($order));

        // Cancelled subscription must not be reactivated by a late webhook.
        $user = User::factory()->create(['email' => 'sub@example.com']);
        $subscription = Subscription::factory()->create([
            'product_id' => $product->getKey(),
            'plan_id' => $plan->getKey(),
            'last_order_id' => $order->getKey(),
            'email' => $user->email,
            'status' => SubscriptionStatus::Active,
        ]);

        $this->actingAs($user)->post(route('dashboard.subscriptions.cancel', $subscription))->assertRedirect();
        $this->assertSame(SubscriptionStatus::Cancelled, $subscription->refresh()->status);

        app(CheckoutService::class)->extendSubscriptionFromWebhook($order, 'cashfree', 'SUBSCRIPTION_PAYMENT_SUCCESS', [
            'data' => ['payment' => ['cf_payment_id' => 'cf_pay_999']],
        ]);

        $this->assertSame(SubscriptionStatus::Cancelled, $subscription->refresh()->status);
    }

    public function test_upload_allowlists_and_private_crm_storage(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $admin = User::factory()->create(['is_admin' => true]);

        // Media library rejects .html.
        $this->actingAs($admin)->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->create('xss.html', 10, 'text/html'),
        ])->assertSessionHasErrors('file');

        // CRM document rejects .html and stores valid PDF on local disk.
        $this->actingAs($admin)->post(route('admin.crm.documents.store'), [
            'title' => 'Secret Doc',
            'category' => 'contract',
            'visibility' => 'internal',
            'file' => UploadedFile::fake()->create('xss.html', 10, 'text/html'),
        ])->assertSessionHasErrors('file');

        $this->actingAs($admin)->post(route('admin.crm.documents.store'), [
            'title' => 'Internal PDF',
            'category' => 'contract',
            'visibility' => 'internal',
            'file' => UploadedFile::fake()->create('internal.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $doc = CrmDocument::query()->firstOrFail();
        Storage::disk('local')->assertExists($doc->file_path);
        Storage::disk('public')->assertMissing($doc->file_path);

        // Release controller rejects path traversal in file_path.
        $product = SoftwareProduct::create(['name' => 'App A', 'slug' => 'app-a', 'is_active' => true]);
        $this->actingAs($admin)->post(route('admin.licensing.releases.store'), [
            'product_id' => $product->id,
            'version' => '1.0.1',
            'min_php_version' => '8.2',
            'file_path' => '../../.env',
        ])->assertSessionHasErrors('file_path');
    }

    public function test_rbac_form_requests_maintenance_login_and_crm_guards(): void
    {
        // Role-based admin with pages.manage can create a page via StorePageRequest.
        $pagesPerm = Permission::query()->create(['slug' => 'pages.manage', 'name' => 'Pages', 'group' => 'CMS']);
        $role = Role::query()->create(['slug' => 'editor', 'name' => 'Editor']);
        $role->permissions()->attach($pagesPerm->id);

        $editor = User::factory()->create(['is_admin' => false]);
        $editor->roles()->attach($role->id);

        $this->actingAs($editor)->post(route('admin.pages.store'), [
            'title' => 'Editor Page',
            'slug' => 'editor-page',
            'status' => 'draft',
        ])->assertRedirect();

        // Non-CRM admin cannot access CRM notifications.
        $this->actingAs($editor)->get(route('admin.crm.notifications.index'))->assertForbidden();

        // Maintenance mode still allows /admin/login for guests.
        Setting::store(['maintenance' => ['enabled' => true, 'message' => 'Down']]);
        auth()->logout();
        $this->get(route('admin.login'))->assertOk();
        Setting::store(['maintenance' => ['enabled' => false, 'message' => '']]);

        // Client cannot respond to an already accepted quotation.
        $client = User::factory()->create(['email' => 'client@example.com']);
        $contact = CrmContact::create([
            'user_id' => $client->id,
            'first_name' => 'Client',
            'last_name' => 'User',
            'email' => $client->email,
        ]);
        $quotation = CrmQuotation::create([
            'reference' => 'QT-2001',
            'title' => 'Accepted Quote',
            'contact_id' => $contact->id,
            'quotation_date' => now()->toDateString(),
            'currency' => 'INR',
            'subtotal' => 1000,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'total' => 1000,
            'status' => CrmQuotationStatus::Accepted->value,
        ]);

        $this->actingAs($client)->post(route('dashboard.crm.quotations.respond', $quotation), [
            'decision' => 'rejected',
        ])->assertSessionHasErrors('decision');

        $this->assertSame(CrmQuotationStatus::Accepted, $quotation->refresh()->status);
    }
}
