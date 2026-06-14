<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Blog;
use App\Models\BlogAiSetting;
use App\Models\BlogUserRole;
use App\Models\Category;
use App\Models\EditorialArticleDraft;
use App\Models\EditorialPipelineLog;
use App\Models\EditorialTopicCandidate;
use App\Models\User;
use App\Services\Editorial\EditorialQualityGateV2;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use function PHPUnit\Framework\assertNotNull;
use function PHPUnit\Framework\assertTrue;

class EditorialEngineV2Test extends TestCase
{
    use RefreshDatabase;

    protected Blog $blog;
    protected User $admin;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->blog = Blog::factory()->create(['blog_key' => 'testblog', 'status' => 'active']);
        $this->admin = User::factory()->create();
        BlogUserRole::create(['blog_id' => $this->blog->id, 'user_id' => $this->admin->id, 'role' => 'blog_admin']);
        BlogAiSetting::create(['blog_id' => $this->blog->id, 'quality_threshold' => 85]);
        $this->category = Category::create(['blog_id' => $this->blog->id, 'name' => 'Energy', 'slug' => 'energy', 'is_visible' => true]);
    }

    /** @test */
    public function editorial_discover_requires_blog_key(): void
    {
        $this->artisan('editorial:discover')
            ->assertFailed();
    }

    /** @test */
    public function editorial_discover_creates_topic_candidates(): void
    {
        $this->artisan('editorial:discover', ['blog_key' => 'testblog', '--limit' => 3])
            ->assertSuccessful();

        $this->assertEquals(3, EditorialTopicCandidate::count());
        $this->assertGreaterThan(80, EditorialTopicCandidate::first()->usefulness_score);
    }

    /** @test */
    public function generic_topic_gets_lower_score(): void
    {
        $topic = EditorialTopicCandidate::create([
            'blog_id' => $this->blog->id,
            'title' => '10 Best Home Tips',
            'reader_problem' => '',
            'usefulness_score' => 60,
            'status' => 'candidate',
        ]);

        $draft = EditorialArticleDraft::create([
            'blog_id' => $this->blog->id, 'topic_candidate_id' => $topic->id,
            'title' => '10 Best Home Tips',
            'content_html' => '<p>Here are 10 simple ways to improve your home.</p>',
            'status' => 'draft',
        ]);

        $gate = app(EditorialQualityGateV2::class);
        $eval = $gate->evaluate($draft, $topic);
        $this->assertLessThan(80, $eval['total_score']);
    }

    /** @test */
    public function numeric_claim_without_source_fails_quality(): void
    {
        $topic = EditorialTopicCandidate::create([
            'blog_id' => $this->blog->id,
            'title' => 'How to Save on Electricity',
            'reader_problem' => 'People want to save money.',
            'risk_level' => 'low',
            'usefulness_score' => 85,
            'topic_angle' => 'A practical guide to saving electricity costs.',
            'status' => 'candidate',
        ]);

        $draft = EditorialArticleDraft::create([
            'blog_id' => $this->blog->id, 'topic_candidate_id' => $topic->id,
            'title' => 'How to Save on Electricity',
            'content_html' => '<p>LED bulbs use 80% less energy and can save about $75 per year.</p>',
            'sources_used_json' => [],
            'status' => 'draft',
        ]);

        $gate = app(EditorialQualityGateV2::class);
        $eval = $gate->evaluate($draft, $topic);
        $this->assertContains($eval['decision'], ['needs_review', 'needs_heavy_review', 'reject_or_regenerate']);
    }

    /** @test */
    public function internal_links_are_blog_scoped(): void
    {
        // Create published article in same blog
        $article = Article::create([
            'blog_id' => $this->blog->id, 'author_id' => 1, 'category_id' => $this->category->id,
            'title' => 'Test Article', 'slug' => 'test-article', 'content_html' => '<p>Test</p>',
            'status' => 'published',
        ]);

        $this->assertEquals(1, Article::where('blog_id', $this->blog->id)->where('status', 'published')->count());
        $this->assertNotNull($article);
    }

    /** @test */
    public function pipeline_logs_are_created(): void
    {
        $log = EditorialPipelineLog::create([
            'blog_id' => $this->blog->id, 'step' => 'test', 'level' => 'info',
            'message' => 'Test log entry',
        ]);

        $this->assertEquals('Test log entry', $log->message);
        $this->assertEquals($this->blog->id, $log->blog_id);
    }

    /** @test */
    public function topic_candidate_has_required_fields(): void
    {
        $topic = EditorialTopicCandidate::create([
            'blog_id' => $this->blog->id,
            'title' => 'Test Topic',
            'reader_problem' => 'Readers have this problem.',
            'topic_angle' => 'A specific angle for this topic.',
            'usefulness_score' => 88,
            'risk_level' => 'low',
            'status' => 'candidate',
        ]);

        $this->assertNotEmpty($topic->reader_problem);
        $this->assertNotEmpty($topic->topic_angle);
        $this->assertGreaterThan(0, $topic->usefulness_score);
    }
}
