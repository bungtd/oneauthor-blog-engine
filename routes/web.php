<?php

use App\Http\Controllers\Admin\{
    AdController,
    ArticleController,
    CategoryController,
    CommentController as AdminCommentController,
    DashboardController,
    MediaController,
    PageController as AdminPageController,
    SeoController,
    SettingsController,
    SubscriberController as AdminSubscriberController,
};
use App\Http\Controllers\AuthController;
use App\Http\Controllers\{
    ArticleController as PublicArticleController,
    CategoryController as PublicCategoryController,
    CommentController,
    HomeController,
    LikeController,
    PageController,
    PushController,
    RssController,
    SearchController,
    ShareController,
    SitemapController,
    SubscriberController,
};
use App\Http\Middleware\ResolveAdminBlog;
use App\Http\Middleware\ResolveBlog;
use Illuminate\Support\Facades\Route;

// ──────────────────────────────────────────
// Auth Routes (no blog scope)
// ──────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// ──────────────────────────────────────────
// Admin Routes (blog-scoped by {blog_key})
// ──────────────────────────────────────────
Route::prefix('admin/{blog_key}')
    ->middleware(['auth', ResolveAdminBlog::class])
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Articles
        Route::resource('articles', ArticleController::class)->except(['show']);
        Route::get('articles/{article}/preview', [ArticleController::class, 'preview'])->name('articles.preview');

        // Categories
        Route::resource('categories', CategoryController::class)->except(['show']);

        // Tags
        Route::get('tags', [App\Http\Controllers\Admin\TagController::class, 'index'])->name('tags.index');
        Route::get('tags/create', [App\Http\Controllers\Admin\TagController::class, 'create'])->name('tags.create');
        Route::post('tags', [App\Http\Controllers\Admin\TagController::class, 'store'])->name('tags.store');
        Route::get('tags/{tag}/edit', [App\Http\Controllers\Admin\TagController::class, 'edit'])->name('tags.edit');
        Route::put('tags/{tag}', [App\Http\Controllers\Admin\TagController::class, 'update'])->name('tags.update');
        Route::delete('tags/{tag}', [App\Http\Controllers\Admin\TagController::class, 'destroy'])->name('tags.destroy');

        // Comments
        Route::get('comments', [AdminCommentController::class, 'index'])->name('comments.index');
        Route::post('comments/{comment}/approve', [AdminCommentController::class, 'approve'])->name('comments.approve');
        Route::post('comments/{comment}/hide', [AdminCommentController::class, 'hide'])->name('comments.hide');
        Route::post('comments/{comment}/spam', [AdminCommentController::class, 'spam'])->name('comments.spam');
        Route::delete('comments/{comment}', [AdminCommentController::class, 'destroy'])->name('comments.destroy');

        // Media
        Route::resource('media', MediaController::class)->except(['show', 'edit', 'update']);

        // Pages
        Route::resource('pages', AdminPageController::class)->except(['show']);

        // Ads
        Route::get('ads', [AdController::class, 'index'])->name('ads.index');
        Route::get('ads/create', [AdController::class, 'create'])->name('ads.create');
        Route::post('ads', [AdController::class, 'store'])->name('ads.store');
        Route::get('ads/{adCode}/edit', [AdController::class, 'edit'])->name('ads.edit');
        Route::put('ads/{adCode}', [AdController::class, 'update'])->name('ads.update');
        Route::delete('ads/{adCode}', [AdController::class, 'destroy'])->name('ads.destroy');

        // SEO
        Route::get('seo', [SeoController::class, 'edit'])->name('seo.edit');
        Route::put('seo', [SeoController::class, 'update'])->name('seo.update');

        // Subscribers
        Route::get('subscribers', [AdminSubscriberController::class, 'index'])->name('subscribers.index');

        // Settings
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');

        // Stats
        Route::get('stats', [DashboardController::class, 'stats'])->name('stats');

        // Editorial Engine v2
        Route::get('editorial', [\App\Http\Controllers\Admin\EditorialController::class, 'dashboard'])->name('editorial.dashboard');
        Route::post('editorial/discover', [\App\Http\Controllers\Admin\EditorialController::class, 'discover'])->name('editorial.discover');
        Route::post('editorial/pipeline', [\App\Http\Controllers\Admin\EditorialController::class, 'runPipeline'])->name('editorial.pipeline');
        Route::get('editorial/topics', [\App\Http\Controllers\Admin\EditorialController::class, 'topics'])->name('editorial.topics');
        Route::post('editorial/topics/{topic}/approve', [\App\Http\Controllers\Admin\EditorialController::class, 'approveTopic'])->name('editorial.topics.approve');
        Route::post('editorial/topics/{topic}/reject', [\App\Http\Controllers\Admin\EditorialController::class, 'rejectTopic'])->name('editorial.topics.reject');
        Route::get('editorial/drafts', [\App\Http\Controllers\Admin\EditorialController::class, 'drafts'])->name('editorial.drafts');
        Route::get('editorial/images', [\App\Http\Controllers\Admin\EditorialController::class, 'images'])->name('editorial.images');
        Route::post('editorial/images/{image}/select', [\App\Http\Controllers\Admin\EditorialController::class, 'selectImage'])->name('editorial.images.select');
        Route::post('editorial/images/{image}/reject', [\App\Http\Controllers\Admin\EditorialController::class, 'rejectImage'])->name('editorial.images.reject');
        Route::get('editorial/quality', [\App\Http\Controllers\Admin\EditorialController::class, 'quality'])->name('editorial.quality');
        Route::get('editorial/settings', [\App\Http\Controllers\Admin\EditorialController::class, 'settings'])->name('editorial.settings');
        Route::put('editorial/settings', [\App\Http\Controllers\Admin\EditorialController::class, 'updateSettings'])->name('editorial.settings.update');
        Route::get('ai/settings', [\App\Http\Controllers\Admin\AiSettingsController::class, 'edit'])->name('ai.settings');
        Route::put('ai/settings', [\App\Http\Controllers\Admin\AiSettingsController::class, 'update'])->name('ai.settings.update');
        Route::get('ai/providers', [\App\Http\Controllers\Admin\AiProvidersController::class, 'index'])->name('ai.providers');
        Route::post('ai/providers', [\App\Http\Controllers\Admin\AiProvidersController::class, 'store'])->name('ai.providers.store');
        Route::put('ai/providers/{provider}', [\App\Http\Controllers\Admin\AiProvidersController::class, 'update'])->name('ai.providers.update');
        Route::delete('ai/providers/{provider}', [\App\Http\Controllers\Admin\AiProvidersController::class, 'destroy'])->name('ai.providers.destroy');
        Route::get('ai/models', [\App\Http\Controllers\Admin\AiModelsController::class, 'index'])->name('ai.models');
        Route::post('ai/models', [\App\Http\Controllers\Admin\AiModelsController::class, 'store'])->name('ai.models.store');
        Route::put('ai/models/{model}', [\App\Http\Controllers\Admin\AiModelsController::class, 'update'])->name('ai.models.update');
        Route::delete('ai/models/{model}', [\App\Http\Controllers\Admin\AiModelsController::class, 'destroy'])->name('ai.models.destroy');
        Route::post('ai/models/fetch', [\App\Http\Controllers\Admin\AiModelsController::class, 'fetch'])->name('ai.models.fetch');
        Route::get('ai/writing-profile', [\App\Http\Controllers\Admin\AiWritingProfileController::class, 'edit'])->name('ai.writing-profile');
        Route::put('ai/writing-profile', [\App\Http\Controllers\Admin\AiWritingProfileController::class, 'update'])->name('ai.writing-profile.update');
        Route::post('ai/planner/generate', [\App\Http\Controllers\Admin\AiPlannerController::class, 'generate'])->name('ai.planner.generate');
        Route::get('ai/planner', [\App\Http\Controllers\Admin\AiPlannerController::class, 'index'])->name('ai.planner');
        Route::post('ai/planner/{plan}/approve', [\App\Http\Controllers\Admin\AiPlannerController::class, 'approve'])->name('ai.planner.approve');
        Route::post('ai/planner/{plan}/reject', [\App\Http\Controllers\Admin\AiPlannerController::class, 'reject'])->name('ai.planner.reject');
        Route::post('ai/planner/{plan}/regenerate', [\App\Http\Controllers\Admin\AiPlannerController::class, 'regenerate'])->name('ai.planner.regenerate');
        Route::get('ai/queue', [\App\Http\Controllers\Admin\AiQueueController::class, 'index'])->name('ai.queue');
        Route::post('ai/queue/execute', [\App\Http\Controllers\Admin\AiQueueController::class, 'executeSelected'])->name('ai.queue.execute');
        Route::get('ai/runs', [\App\Http\Controllers\Admin\AiRunsController::class, 'index'])->name('ai.runs');
        Route::get('ai/skills', [\App\Http\Controllers\Admin\AiSkillsController::class, 'index'])->name('ai.skills');
        Route::put('ai/skills/{skill}', [\App\Http\Controllers\Admin\AiSkillsController::class, 'update'])->name('ai.skills.update');
        Route::get('ai/logs', [\App\Http\Controllers\Admin\AiLogsController::class, 'index'])->name('ai.logs');
    });

// ──────────────────────────────────────────
// Public Routes (blog resolved by domain)
// ──────────────────────────────────────────
Route::middleware(ResolveBlog::class)->group(function () {

    // Homepage
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/load-more', [HomeController::class, 'loadMore'])->name('home.load-more');

    // Static / specific routes — MUST come before wildcards
    Route::get('/search', [SearchController::class, 'index'])->name('search');

    // Static Pages
    Route::get('/about', [PageController::class, 'show'])->defaults('slug', 'about')->name('page.about');
    Route::get('/contact', [PageController::class, 'show'])->defaults('slug', 'contact')->name('page.contact');
    Route::get('/privacy-policy', [PageController::class, 'show'])->defaults('slug', 'privacy-policy')->name('page.privacy');
    Route::get('/terms', [PageController::class, 'show'])->defaults('slug', 'terms')->name('page.terms');
    Route::get('/disclaimer', [PageController::class, 'show'])->defaults('slug', 'disclaimer')->name('page.disclaimer');
    Route::get('/cookie-policy', [PageController::class, 'show'])->defaults('slug', 'cookie-policy')->name('page.cookie');
    Route::get('/editorial-policy', [PageController::class, 'show'])->defaults('slug', 'editorial-policy')->name('page.editorial');
    Route::get('/home-safety-disclaimer', [PageController::class, 'show'])->defaults('slug', 'home-safety-disclaimer')->name('page.safety');

    // Feeds
    Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
    Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
    Route::get('/rss.xml', [RssController::class, 'index'])->name('rss');

    // Subscribers
    Route::post('/subscribe', [SubscriberController::class, 'store'])->name('subscribe');
    Route::get('/unsubscribe/{token}', [SubscriberController::class, 'unsubscribe'])->name('unsubscribe');

    // Comments (auth required)
    Route::middleware('auth')->group(function () {
        Route::post('/comments', [CommentController::class, 'store'])->name('comments.store');
        Route::put('/comments/{comment}', [CommentController::class, 'update'])->name('comments.update');
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

        // Likes
        Route::post('/articles/{article}/like', [LikeController::class, 'toggle'])->name('like.toggle');

        // Push
        Route::post('/push-subscribe', [PushController::class, 'subscribe'])->name('push.subscribe');
        Route::post('/push-unsubscribe', [PushController::class, 'unsubscribe'])->name('push.unsubscribe');
    });

    // Shares (no auth required, just count)
    Route::post('/articles/{article}/share', [ShareController::class, 'record'])->name('share.record');

    // Stats tracking
    Route::post('/track/view', [App\Http\Controllers\StatsController::class, 'trackView'])->name('track.view');

    // Wildcard routes — MUST come last
    // Article
    Route::get('/{category_slug}/{article_slug}', [PublicArticleController::class, 'show'])
        ->name('article.show')
        ->where(['category_slug' => '[a-zA-Z0-9-]+', 'article_slug' => '[a-zA-Z0-9-]+']);

    // Category
    Route::get('/{category_slug}', [PublicCategoryController::class, 'show'])
        ->name('category.show')
        ->where(['category_slug' => '[a-zA-Z0-9-]+']);
});
