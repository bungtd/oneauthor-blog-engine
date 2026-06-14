<?php

namespace Tests\Feature;

use App\Models\AiExecutionLog;
use App\Models\AiModel;
use App\Models\AiProvider;
use App\Models\Blog;
use App\Models\BlogAiSetting;
use App\Models\BlogUserRole;
use App\Models\BlogWritingProfile;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiStudioTest extends TestCase
{
    use RefreshDatabase;

    protected Blog $blog;
    protected User $admin;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->blog = Blog::factory()->create(['blog_key' => 'testblog', 'status' => 'active']);
        $this->admin = User::factory()->create();
        $this->user = User::factory()->create();

        \App\Models\BlogUserRole::create([
            'blog_id' => $this->blog->id,
            'user_id' => $this->admin->id,
            'role' => 'blog_admin',
        ]);

        AiProvider::create([
            'name' => 'Test Provider',
            'slug' => 'test-provider',
            'type' => 'openai_compatible',
            'base_url' => 'https://api.test.com',
            'status' => 'active',
        ]);
    }

    public function test_ai_provider_can_be_created(): void
    {
        $this->actingAs($this->admin);
        $this->assertDatabaseHas('ai_providers', ['slug' => 'test-provider']);
    }

    public function test_ai_api_key_is_encrypted(): void
    {
        $provider = AiProvider::create([
            'name' => 'Encrypted Test',
            'slug' => 'encrypted-test',
            'type' => 'openai_compatible',
            'api_key' => 'sk-sec...2345',
        ]);

        $this->assertNotEquals('sk-sec...2345', $provider->getRawOriginal('api_key'));
        $this->assertEquals('sk-sec...2345', $provider->getDecryptedApiKey());
    }

    public function test_ai_api_key_is_hidden_from_array(): void
    {
        $provider = AiProvider::create([
            'name' => 'Hidden Test',
            'slug' => 'hidden-test',
            'type' => 'openai_compatible',
            'api_key' => 'my-secret-key',
        ]);

        $array = $provider->toArray();
        $this->assertArrayNotHasKey('api_key', $array);
    }

    public function test_ai_model_belongs_to_provider(): void
    {
        $provider = AiProvider::first();
        $model = AiModel::create([
            'provider_id' => $provider->id,
            'model_name' => 'test-model',
            'display_name' => 'Test Model',
            'status' => 'active',
        ]);

        $this->assertEquals($provider->id, $model->provider->id);
    }

    public function test_blog_ai_settings_are_blog_scoped(): void
    {
        $otherBlog = Blog::factory()->create(['blog_key' => 'otherblog', 'status' => 'active']);

        BlogAiSetting::create(['blog_id' => $this->blog->id, 'token_saving_mode' => true]);
        BlogAiSetting::create(['blog_id' => $otherBlog->id, 'token_saving_mode' => false]);

        $this->assertTrue((bool) $this->blog->aiSettings->token_saving_mode);
        $this->assertFalse((bool) $otherBlog->aiSettings->token_saving_mode);
    }

    public function test_writing_profile_is_blog_scoped(): void
    {
        $otherBlog = Blog::factory()->create(['blog_key' => 'otherprofile', 'status' => 'active']);

        BlogWritingProfile::create(['blog_id' => $this->blog->id, 'language' => 'English']);
        BlogWritingProfile::create(['blog_id' => $otherBlog->id, 'language' => 'Spanish']);

        $this->assertEquals('English', $this->blog->writingProfile->language);
        $this->assertEquals('Spanish', $otherBlog->writingProfile->language);
    }

    public function test_registered_user_cannot_access_ai_admin(): void
    {
        $this->actingAs($this->user);
        $response = $this->get(route('admin.ai.settings', $this->blog->blog_key));
        $response->assertStatus(403);
    }

    public function test_blog_admin_can_access_ai_admin(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get(route('admin.ai.settings', $this->blog->blog_key));
        $response->assertStatus(200);
    }

    public function test_cross_blog_ai_access_is_blocked(): void
    {
        $otherBlog = Blog::factory()->create(['blog_key' => 'otherblog2', 'status' => 'active']);
        $this->actingAs($this->admin);
        $response = $this->get(route('admin.ai.settings', $otherBlog->blog_key));
        $response->assertStatus(403);
    }

    public function test_ai_plan_fails_gracefully_without_api_key(): void
    {
        $this->artisan('ai:plan testblog --days=1')
            ->assertFailed();
    }

    public function test_ai_seed_creates_blog_settings(): void
    {
        $this->artisan('ai:seed testblog')->assertSuccessful();
        $this->assertDatabaseHas('blog_ai_settings', ['blog_id' => $this->blog->id]);
        $this->assertDatabaseHas('blog_writing_profiles', ['blog_id' => $this->blog->id]);
    }

    public function test_ai_execution_logs_are_blog_scoped(): void
    {
        $otherBlog = Blog::factory()->create(['blog_key' => 'logblog', 'status' => 'active']);

        AiExecutionLog::create(['blog_id' => $this->blog->id, 'status' => 'completed', 'message' => 'Log A']);
        AiExecutionLog::create(['blog_id' => $otherBlog->id, 'status' => 'completed', 'message' => 'Log B']);

        $this->assertEquals(1, AiExecutionLog::where('blog_id', $this->blog->id)->count());
    }

    public function test_quality_gate_scores_are_stored(): void
    {
        BlogAiSetting::create(['blog_id' => $this->blog->id]);

        $plan = \App\Models\AiArticlePlan::create([
            'blog_id' => $this->blog->id,
            'planned_date' => now(),
            'title' => 'Test Article Plan',
            'risk_level' => 'low',
            'status' => 'planned',
        ]);

        $gate = new \App\Services\Ai\QualityGate();
        $check = $gate->evaluateRuleBased($this->blog, $plan, [
            'title' => 'Test Article',
            'content_html' => '<p>This is a helpful guide with a checklist and FAQ section. Always call a professional for complex issues.</p>',
            'meta_description' => 'A helpful guide for testing quality checks on articles with useful information.',
            'sources_used' => ['https://example.com/source1'],
        ]);

        $this->assertNotNull($check->total_score);
        $this->assertContains($check->decision, ['auto_schedule', 'needs_review', 'reject_or_regenerate']);
    }

    public function test_ai_plan_requires_blog_key(): void
    {
        // Running without blog_key throws Symfony Console exception — that's correct behavior
        $this->expectException(\RuntimeException::class);
        $this->artisan('ai:plan');
    }

    public function test_ai_plan_fails_for_invalid_blog(): void
    {
        $this->artisan('ai:plan nonexistent --days=1')
            ->assertFailed();
    }

    public function test_ai_execute_fails_for_invalid_blog(): void
    {
        $this->artisan('ai:execute nonexistent')
            ->assertFailed();
    }

    public function test_generic_electricity_article_does_not_auto_schedule(): void
    {
        $blog = Blog::factory()->create(['blog_key' => 'testblog2', 'status' => 'active']);
        $user = User::factory()->create();
        BlogUserRole::create(['blog_id' => $blog->id, 'user_id' => $user->id, 'role' => 'blog_admin']);
        BlogAiSetting::create(['blog_id' => $blog->id, 'quality_threshold' => 85, 'auto_schedule_enabled' => true]);

        $category = Category::create(['blog_id' => $blog->id, 'name' => 'Energy', 'slug' => 'energy', 'is_visible' => true]);
        $plan = \App\Models\AiArticlePlan::create([
            'blog_id' => $blog->id,
            'category_id' => $category->id,
            'title' => '5 Simple Ways to Reduce Your Electricity Bill This Month',
            'primary_keyword' => 'reduce electricity bill',
            'article_type' => 'guide',
            'risk_level' => 'low',
            'status' => 'approved',
            'planned_date' => now()->toDateString(),
        ]);

        $content = [
            'title' => '5 Simple Ways to Reduce Your Electricity Bill This Month',
            'editorial_angle' => 'Help homeowners reduce bills',
            'content_html' => "<p>If your electricity bill keeps climbing, you're not alone. The good news is there are simple fixes.</p><p>LED bulbs use up to 80% less energy and save about \$75 a year. Smart power strips cost \$15-\$30 and pay for themselves in less than a year. Set your thermostat to 68F in winter and 78F in summer.</p>",
            'sources_used' => [],
            'internal_links_used' => [],
        ];

        $quality = app(\App\Services\Ai\QualityGate::class);
        $check = $quality->evaluateRuleBased($blog, $plan, $content);

        // Should NOT auto-schedule because of generic listicle, unsupported numeric claims, no sources
        $this->assertNotEquals('auto_schedule', $check->decision);
        $this->assertTrue(in_array($check->decision, ['needs_review', 'reject_or_regenerate']));
        $this->assertLessThan(85, $check->total_score);
    }
}
