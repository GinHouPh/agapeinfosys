<?php

namespace Tests\Feature\HelpDesk;

use App\Enums\HelpDesk\HdArticleStatus;
use App\Enums\HelpDesk\HdArticleVisibility;
use App\Models\HelpDesk\HdKbArticle;
use App\Models\HelpDesk\HdKbCategory;
use App\Models\User;
use Database\Seeders\HelpDeskSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpDeskKnowledgeBaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_kb_visibility_search_voting_and_markdown_export(): void
    {
        $this->seed([PermissionSeeder::class, HelpDeskSeeder::class]);
        $category = HdKbCategory::query()->where('slug', 'general')->firstOrFail();

        $publicArticle = HdKbArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Public SSO Setup Guide',
            'slug' => 'public-sso-setup-guide',
            'content' => '<p>Configure SAML SSO in three steps.</p>',
            'status' => HdArticleStatus::Published,
            'visibility' => HdArticleVisibility::Public,
            'published_at' => now(),
        ]);

        $customerArticle = HdKbArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Customer Portal Billing FAQ',
            'slug' => 'customer-portal-billing-faq',
            'content' => '<p>Only logged in customers can read this.</p>',
            'status' => HdArticleStatus::Published,
            'visibility' => HdArticleVisibility::Customers,
            'published_at' => now(),
        ]);

        $privateArticle = HdKbArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Internal Runbook',
            'slug' => 'internal-runbook',
            'content' => '<p>Agents only.</p>',
            'status' => HdArticleStatus::Published,
            'visibility' => HdArticleVisibility::Private,
            'published_at' => now(),
        ]);

        // Guest sees public, not customer/private
        $this->get(route('help.index'))
            ->assertOk()
            ->assertSee('Public SSO Setup Guide');

        $this->get(route('help.article', $publicArticle->slug))->assertOk();
        $this->get(route('help.article', $customerArticle->slug))->assertNotFound();
        $this->get(route('help.article', $privateArticle->slug))->assertNotFound();

        // Markdown export
        $this->get(route('help.article.markdown', $publicArticle->slug))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
            ->assertSee('# Public SSO Setup Guide');

        // Guest search & vote
        $this->getJson(route('help.search', ['q' => 'SSO']))
            ->assertOk()
            ->assertJsonFragment(['title' => 'Public SSO Setup Guide']);

        $this->post(route('help.article.vote', $publicArticle), ['vote' => 1])
            ->assertRedirect();
        $this->assertDatabaseHas('hd_kb_article_feedback', [
            'article_id' => $publicArticle->id,
            'vote' => 1,
        ]);

        // Customer sees customer-only article, still not private
        $customer = User::factory()->create();
        $this->actingAs($customer)
            ->get(route('help.article', $customerArticle->slug))
            ->assertOk();
        $this->actingAs($customer)
            ->get(route('help.article', $privateArticle->slug))
            ->assertNotFound();
    }

    public function test_deleting_category_moves_articles_to_general_and_protects_general(): void
    {
        $this->seed([PermissionSeeder::class, HelpDeskSeeder::class]);
        $admin = User::factory()->admin()->create();
        $general = HdKbCategory::query()->where('slug', 'general')->firstOrFail();
        $billing = HdKbCategory::query()->where('slug', 'account-billing')->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('admin.helpdesk.kb.categories.destroy', $general))
            ->assertSessionHasErrors('category');

        $this->actingAs($admin)
            ->delete(route('admin.helpdesk.kb.categories.destroy', $billing))
            ->assertRedirect();

        $this->assertDatabaseMissing('hd_kb_categories', ['id' => $billing->id]);
        $this->assertDatabaseHas('hd_kb_articles', [
            'slug' => 'managing-software-licenses-and-domains',
            'category_id' => $general->id,
        ]);
    }
}
