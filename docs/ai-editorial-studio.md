# AI Editorial Studio

The AI Editorial Studio automates content planning, writing, quality review, and scheduling for OneAuthor blogs. It uses a token-saving architecture to minimize AI API costs while maintaining content quality.

## Architecture

```
┌─────────────┐    ┌──────────────┐    ┌───────────────┐
│  ai:plan     │───▶│ ai_article_  │───▶│  ai:execute    │
│  (Planner)   │    │    plans     │    │  (Writer+SEO)  │
└─────────────┘    └──────────────┘    └───────┬───────┘
                                                │
                    ┌──────────────┐            │
                    │ Quality Gate │◀───────────┘
                    │ (Rule-based) │
                    └──────┬───────┘
                           │
              ┌────────────┼────────────┐
              ▼            ▼            ▼
        auto_schedule  needs_review  reject_or_regenerate
              │
              ▼
       ┌──────────────┐
       │ ai:schedule   │
       │ (Publisher)   │
       └──────────────┘
```

## Commands

### Seed AI Configuration
```bash
php artisan ai:seed homenestguide
```
Creates: provider, models, blog AI settings, writing profile, prompt templates, skills.

### Generate 7-Day Plan
```bash
php artisan ai:plan homenestguide --days=7
```
Calls the Planner AI model to generate article topics for the next 7 days. Requires a configured provider with API key.

### Execute Article Generation
```bash
php artisan ai:execute homenestguide --limit=10
```
Processes approved/planned articles through Writer+SEO AI, runs rule-based quality check, and routes to draft/review/reject.

### Schedule Articles
```bash
php artisan ai:schedule homenestguide --days=7
```
Publishes quality-checked draft articles with natural random times, spread across days, avoiding category clustering.

## Quality Gate

The rule-based quality checker runs first (no AI cost). It scores 8 dimensions:

| Dimension | Max Points |
|-----------|-----------|
| Search intent clarity | 15 |
| Original value/usefulness | 20 |
| Source quality/accuracy | 15 |
| Fact-check confidence | 15 |
| Structure/readability | 10 |
| SEO basics | 10 |
| Internal linking | 5 |
| Safety compliance | 10 |
| **Total** | **100** |

### Decisions
- **85-100** → `auto_schedule` (publish if auto_schedule_enabled)
- **70-84** → `needs_review` (admin approval required)
- **< 70** → `reject_or_regenerate`
- **High-risk topic** → `needs_review` regardless of score

## Risk Routing

| Risk Level | AI Calls | Process |
|-----------|----------|---------|
| Low | 1 (Writer+SEO) | Rule-based check → auto-schedule |
| Medium | 2 (Source + Writer) | Rule-based check → review |
| High | 3-4 (Source + Writer + Safety + Review) | Always needs_review |

## Token Saving

When `token_saving_mode: true`, the system uses compact blog profiles in prompts instead of verbose descriptions. This typically reduces prompt tokens by 40-60% without quality loss.

When `store_full_prompts: false` (default), only metadata is stored — never the full AI prompt content.
