<?php

namespace Tests\Feature;

use App\Enums\Crm\CrmInvoiceStatus;
use App\Enums\Crm\CrmProposalStatus;
use App\Enums\Crm\CrmQuotationStatus;
use App\Enums\OrderStatus;
use App\Models\Crm\CrmInvoice;
use App\Models\Crm\CrmProposal;
use App\Models\Crm\CrmQuotation;
use App\Models\DomainBinding;
use App\Models\License;
use App\Models\Locale;
use App\Models\Order;
use App\Models\Page;
use App\Models\PageRevision;
use App\Models\PageView;
use App\Models\PaymentGateway;
use App\Models\Plan;
use App\Models\Product;
use App\Models\SoftwareProduct;
use App\Models\SoftwareRelease;
use App\Models\User;
use App\Services\Licensing\EnvatoVerificationService;
use App\Services\Shop\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase3WorkflowRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_licensing_semver_prerelease_heartbeat_and_envato_null_cache(): void
    {
        $product = SoftwareProduct::create(['name' => 'App', 'slug' => 'app', 'is_active' => true]);

        SoftwareRelease::create([
            'product_id' => $product->id,
            'version' => '2.0.0',
            'file_path' => 'releases/2.0.0.zip',
            'file_size_bytes' => 10,
            'sha256_checksum' => str_repeat('a', 64),
            'is_prerelease' => false,
            'is_active' => true,
        ]);

        // Hotfix for 1.9.x created later must not beat 2.0.0, and prerelease 2.1.0-beta must be excluded.
        SoftwareRelease::create([
            'product_id' => $product->id,
            'version' => '1.9.1',
            'file_path' => 'releases/1.9.1.zip',
            'file_size_bytes' => 10,
            'sha256_checksum' => str_repeat('b', 64),
            'is_prerelease' => false,
            'is_active' => true,
        ]);

        SoftwareRelease::create([
            'product_id' => $product->id,
            'version' => '2.1.0-beta',
            'file_path' => 'releases/2.1.0-beta.zip',
            'file_size_bytes' => 10,
            'sha256_checksum' => str_repeat('c', 64),
            'is_prerelease' => true,
            'is_active' => true,
        ]);

        $this->assertSame('2.0.0', $product->latestStableRelease()?->version);

        $license = License::create([
            'product_id' => $product->id,
            'license_key' => 'AGAPE-APP-9999',
            'channel' => 'agape_direct',
            'buyer_email' => 'b@example.com',
            'tier' => 'regular',
            'max_domains' => 1,
            'status' => 'active',
            'client_secret_salt' => 'secret-salt',
        ]);

        // /verify must not expose client_salt.
        $this->postJson(route('api.license.verify'), [
            'license_key' => $license->license_key,
            'domain' => 'example.com',
            'product_slug' => 'app',
            'installed_version' => '1.5.0',
        ])->assertOk()->assertJsonMissingPath('client_salt');

        // Heartbeat without version preserves installed_version; unbound domain is rejected.
        $this->postJson(route('api.license.heartbeat'), [
            'license_key' => $license->license_key,
            'domain' => 'example.com',
        ])->assertOk();

        $this->assertSame(
            '1.5.0',
            DomainBinding::where('license_id', $license->id)->where('domain', 'example.com')->value('installed_version')
        );

        $this->postJson(route('api.license.heartbeat'), [
            'license_key' => $license->license_key,
            'domain' => 'unbound.com',
        ])->assertForbidden();

        // Envato transient failure must not be cached.
        Http::fakeSequence()
            ->push('Server Error', 500)
            ->push(['buyer' => 'ok_user', 'item' => ['id' => '1']], 200);

        $envato = new EnvatoVerificationService('tok');
        $this->assertNull($envato->verifyPurchaseCode('code-123'));
        $this->assertNotNull($envato->verifyPurchaseCode('code-123'));
    }

    public function test_checkout_inactive_plan_returns_422_and_cart_prunes_stale_items_and_payu_rebuilds(): void
    {
        $product = Product::factory()->create(['is_active' => true]);
        $inactivePlan = Plan::factory()->create(['product_id' => $product->getKey(), 'is_active' => false]);
        $activePlan = Plan::factory()->create(['product_id' => $product->getKey(), 'is_active' => true]);

        PaymentGateway::factory()->configured([
            'merchant_key' => 'K1',
            'salt' => 'S1',
        ])->create([
            'driver' => 'payu',
            'is_enabled' => true,
            'is_default' => true,
            'mode' => 'test',
        ]);

        // Inactive plan returns 422 JSON, not 404.
        $this->postJson(route('checkout.store', $product), [
            'plan' => $inactivePlan->code,
            'email' => 'buyer@example.com',
        ])->assertStatus(422);

        $this->postJson(route('api.checkout.session'), [
            'plan' => $inactivePlan->code,
            'subscriber_key' => 'sub-1',
        ], ['X-Agape-Key' => $product->api_key])->assertStatus(422);

        // Cart prunes deactivated plan from session so Cart::count() matches.
        $cart = app(Cart::class);
        $cart->add($product, $activePlan);
        $this->assertSame(1, $cart->count());
        $activePlan->update(['is_active' => false]);
        $this->assertSame(0, $cart->lines()->count());
        $this->assertSame(0, $cart->count());

        // PayU pay page rebuilds form without flash session.
        $order = Order::factory()->create([
            'product_id' => $product->getKey(),
            'plan_id' => $activePlan->getKey(),
            'payment_gateway_id' => PaymentGateway::where('driver', 'payu')->value('id'),
            'status' => OrderStatus::Pending,
        ]);

        $this->get(route('checkout.pay', [$product, $order]))
            ->assertOk()
            ->assertSee('https://test.payu.in/_payment');
    }

    public function test_crm_conversion_guards_and_invoice_payment_caps(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $quotation = CrmQuotation::create([
            'reference' => 'QT-3001',
            'title' => 'Quote',
            'quotation_date' => now()->toDateString(),
            'currency' => 'INR',
            'subtotal' => 1000,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'total' => 1000,
            'status' => CrmQuotationStatus::Sent,
        ]);

        $this->actingAs($admin)->post(route('admin.crm.quotations.convert-to-invoice', $quotation))
            ->assertRedirect();
        $this->assertSame(1, CrmInvoice::where('quotation_id', $quotation->id)->count());

        // Second conversion is blocked.
        $this->actingAs($admin)->post(route('admin.crm.quotations.convert-to-invoice', $quotation))
            ->assertSessionHasErrors('quotation');
        $this->assertSame(1, CrmInvoice::where('quotation_id', $quotation->id)->count());

        // Accepted proposal cannot be converted again.
        $proposal = CrmProposal::create([
            'reference' => 'PR-3001',
            'title' => 'Prop',
            'currency' => 'INR',
            'estimated_value' => 1000,
            'status' => CrmProposalStatus::Accepted,
        ]);
        $this->actingAs($admin)->post(route('admin.crm.proposals.convert-to-project', $proposal))
            ->assertSessionHasErrors('proposal');

        // Overpayment and cancelled invoice payments are rejected.
        $invoice = CrmInvoice::firstOrFail();
        $this->actingAs($admin)->post(route('admin.crm.invoices.payments.store', $invoice), [
            'amount' => 2000,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
        ])->assertSessionHasErrors('amount');

        $invoice->update(['status' => CrmInvoiceStatus::Cancelled]);
        $this->actingAs($admin)->post(route('admin.crm.invoices.payments.store', $invoice), [
            'amount' => 100,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
        ])->assertSessionHasErrors('amount');
    }

    public function test_cms_cross_page_revision_duplicate_slugs_and_middleware_exclusions(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Locale::query()->create(['code' => 'de', 'name' => 'German', 'native_name' => 'Deutsch', 'is_active' => true]);

        $pageA = Page::factory()->create(['slug' => 'page-a']);
        $pageB = Page::factory()->create(['slug' => 'page-b']);
        $revB = PageRevision::create([
            'page_id' => $pageB->id,
            'title' => 'Rev B',
            'schema' => ['blocks' => []],
            'created_by' => $admin->id,
        ]);

        // Cross-page revision diff/restore must 404.
        $this->actingAs($admin)->get(route('admin.pages.diff', [$pageA, $revB]))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.pages.restore', [$pageA, $revB]))->assertNotFound();

        // Duplicating twice creates unique slugs.
        $this->actingAs($admin)->post(route('admin.pages.duplicate', $pageA))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.pages.duplicate', $pageA))->assertRedirect();
        $this->assertDatabaseHas('pages', ['slug' => 'page-a-copy']);
        $this->assertDatabaseHas('pages', ['slug' => 'page-a-copy-2']);

        // RecordTraffic ignores /admin/* routes.
        $beforeCount = PageView::query()->count();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->assertSame($beforeCount, PageView::query()->count());

        // LocalisePath strips /de and serves /admin/users without error.
        $this->actingAs($admin)->get('/de/admin/users')->assertOk();
    }
}
