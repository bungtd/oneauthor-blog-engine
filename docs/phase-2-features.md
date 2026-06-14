# Phase 2 Features — OneAuthor Blog Engine

## Overview

Phase 2 builds on Phase 1's blog foundation with stats tracking, email subscriptions, push notifications, advanced SEO, and semantic search preparation.

---

## 1. Stats Tracking

### Architecture

- **Tracking**: `ArticleViewEvent` stores raw view/read/engaged_read events
- **Rollup**: `stats:rollup {blog_key}` aggregates events into `ArticleStatsDaily`
- **Scoring**: `stats:calculate {blog_key} --type=popular|trending` computes scores

### Metrics Tracked

| Metric | Definition |
|--------|-----------|
| View | Article page opened |
| Unique view | Unique visitor_hash per article per day |
| Read | 30+ seconds or 50%+ scroll |
| Engaged read | 60+ seconds and 70%+ scroll |

### Popular Score Formula

```
(reads_last_30_days * 3) + (unique_views_last_30_days * 1)
+ (likes * 2) + (comments * 3) + (shares * 4)
```

### Trending Score Formula

```
(reads_last_24h * 4) + (reads_last_72h * 2)
+ (shares_last_72h * 4) + (comments_last_72h * 3)
+ freshness_boost
```

### Commands

```bash
php artisan stats:rollup homenestguide
php artisan stats:calculate homenestguide --type=popular
php artisan stats:calculate homenestguide --type=trending
```

### Public Display Rules

- **Never** show view counts publicly
- **Never** show "0 comments", "0 likes", "0 shares"
- If count > 0: show icon + number
- If count = 0: show icon only
- Popular/Trending sections show articles without view counts

---

## 2. Email Subscriptions

### Features

- Subscribe forms on homepage, article page, footer
- Double opt-in via token
- Unsubscribe via token link
- Daily digest (default for high-volume)
- Weekly digest (optional)
- No per-article emails by default

### Commands

```bash
php artisan email:digest homenestguide --daily
php artisan email:digest homenestguide --weekly
```

### Architecture

- `SubscriberController` handles subscribe/unsubscribe
- `email:digest` command dispatches `SendDigest` jobs
- `SendDigest` job sends `DailyDigest` mailable

---

## 3. Push Notifications

### Features

- Web Push API + Service Worker (`/service-worker.js`)
- Soft prompt — never requests immediately
- Soft prompt triggers: 2 articles read OR 60% scroll OR manual click
- Max 1-3 pushes per day per blog
- Admin manual push sending
- Auto-push only for selected/important articles

### Endpoints

```
POST /push-subscribe     — Save subscription
POST /push-unsubscribe   — Remove subscription
```

---

## 4. Advanced SEO

### JSON-LD Schemas

- **BlogPosting**: Article pages
- **BreadcrumbList**: All pages
- **FAQPage**: Articles with FAQ data

### Improved Handling

- Canonical URLs
- Open Graph image from featured media
- Twitter Card support
- Sitemap with lastmod, changefreq, priority
- RSS 2.0 feed

---

## 5. Related Articles

### Layered Fallback

1. Same category articles (exclude self)
2. Shared tags
3. Latest articles from same blog
4. pgvector cosine similarity (production only, when embedding exists)
5. Always returns results — never empty

---

## 6. Semantic Search (pgvector)

### Production Only

- PostgreSQL + pgvector extension
- Guarded by `DatabaseHelper::supportsVectorSearch()` and `config('oneauthor.related.vector_enabled')`
- Safe no-op on SQLite
- Embedding column on `articles` table (vector(1536))

### Safety Rules

- Articles can publish without embeddings
- If embedding generation fails, article still publishes
- Related articles work without semantic search
- SQLite migrations never touch vector columns

---

## 7. AdSense Approval Mode & Interstitial

### Settings (per blog)

- `adsense_approval_mode`: manual | auto | disabled
- `interstitial_enabled`: true | false (default: false)

### Interstitial Safety

- Disabled by default
- Auto-disabled when AdSense Approval Mode is enabled
- Never shows on first page load
- Not shown on About, Contact, Privacy, Terms, Cookie, Disclaimer, Editorial pages
- Clear close button required

---

## 8. Queue & Scheduler

### Scheduled Tasks

| Task | Frequency |
|------|-----------|
| `stats:rollup homenestguide` | Every hour |
| `stats:calculate homenestguide --type=popular` | Every 6 hours |
| `stats:calculate homenestguide --type=trending` | Every hour |
| `email:digest homenestguide --daily` | Daily at 09:00 |
| `email:digest homenestguide --weekly` | Weekly Monday 09:00 |

### Queue Driver

- Development: database
- Production: Redis

---

## 9. New Files Created

| File | Purpose |
|------|---------|
| `app/Services/StatsService.php` | Stats rollup + popular/trending calculation |
| `app/Services/RelatedArticlesService.php` | Layered related articles |
| `app/Console/Commands/StatsRollup.php` | `stats:rollup` command |
| `app/Console/Commands/StatsCalculate.php` | `stats:calculate` command |
| `app/Console/Commands/EmailDigest.php` | `email:digest` command |
| `app/Jobs/SendDigest.php` | Queue job for digest emails |
| `app/Mail/DailyDigest.php` | Digest email mailable |
| `resources/views/components/seo-jsonld.blade.php` | JSON-LD schemas |
| `resources/views/components/soft-prompt.blade.php` | Push notification soft prompt |
| `resources/views/emails/digest.blade.php` | Digest email template |
| `public/service-worker.js` | Web Push service worker |
| `config/oneauthor.php` | Feature config defaults |
| `database/migrations/2025_06_15_200000_add_vector_support.php` | pgvector guard migration |

### Modified Files

| File | Change |
|------|--------|
| `app/Http/Controllers/Admin/DashboardController.php` | stats() with real data |
| `app/Http/Controllers/Admin/SubscriberController.php` | Inject subscriber counts |
| `app/Http/Controllers/ArticleController.php` | Related articles + SEO data |
| `app/Http/Controllers/PushController.php` | Service worker + admin send |
| `app/Http/Controllers/SearchController.php` | Improved search |
| `app/Http/Controllers/Admin/SettingsController.php` | AdSense + interstitial settings |
| `resources/views/admin/settings/edit.blade.php` | Monetization section |
| `resources/views/article.blade.php` | JSON-LD + soft prompt + related |
| `routes/console.php` | Scheduled tasks |
