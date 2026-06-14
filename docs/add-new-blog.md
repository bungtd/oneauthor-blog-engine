# Adding a New Blog

To add a new blog to OneAuthor:

## 1. Create the Blog

```bash
php artisan blog:create
```

Or via database:
```sql
INSERT INTO blogs (blog_key, name, domain, language, country_target, timezone, theme_key, status)
VALUES ('mynewblog', 'My New Blog', 'mynewblog.localhost', 'en', 'US', 'America/New_York', 'default', 'active');
```

## 2. Seed Categories

```bash
php artisan categories:seed mynewblog
```

## 3. Configure AI (if using AI Editorial Studio)

```bash
php artisan ai:seed mynewblog
```

This creates:
- Default AI provider connection
- AI models
- Blog AI settings (with safe defaults)
- Writing profile (customize in admin panel)
- Prompt templates
- AI skills

## 4. Customize AI Settings

Visit `/admin/{blog_key}/ai/settings` and configure:
- Default provider and model
- Generation parameters (temperature, max tokens)
- Quality threshold
- Daily article limits
- Auto-scheduling preference

## 5. Customize Writing Profile

Visit `/admin/{blog_key}/ai/writing-profile` and set:
- Language, audience, tone, style
- Niche and topic focus
- What to include / avoid
- High-risk topics for this blog
- Safety rules

## 6. Add to Scheduler

Add entries to `bootstrap/app.php` in the `withSchedule()` callback:

```php
$schedule->command('stats:rollup mynewblog')->hourly()->withoutOverlapping();
$schedule->command('stats:calculate mynewblog --type=popular')->hourly()->withoutOverlapping();
$schedule->command('stats:calculate mynewblog --type=trending')->hourly()->withoutOverlapping();
$schedule->command('email:digest mynewblog --daily')->dailyAt('08:00');
$schedule->command('ai:plan mynewblog --days=7')->weekly()->sundays()->at('06:00');
$schedule->command('ai:execute mynewblog --limit=5')->hourly()->withoutOverlapping();
$schedule->command('ai:schedule mynewblog --days=1')->everyThirtyMinutes()->withoutOverlapping();
```

## 7. Set Domain

Point your domain's DNS to the server and configure your web server (Nginx/Apache) to serve the Laravel application.

## Important Notes

- Each blog is fully isolated by `blog_id`
- AI settings, profiles, plans, and runs are all blog-scoped
- Cross-blog access is blocked at the middleware level
- API keys are encrypted per-provider (shared across blogs)
