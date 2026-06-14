# Token-Saving AI Architecture

OneAuthor's AI Editorial Studio is designed to minimize API costs while maintaining output quality.

## Principles

1. **AI is expensive, rules are free.** Use rule-based checks before AI calls.
2. **One call when possible.** Writer+SEO generates article + meta + FAQ in a single API call.
3. **Compact profiles.** Blog writing profiles are compressed to essential tokens.
4. **No full prompt storage.** Only metadata is stored unless explicitly enabled.

## What Does NOT Use AI

These features use pure code, database queries, or templates — never AI:

- Slug generation
- Table of Contents (TOC)
- Sitemap / robots.txt
- Canonical URLs
- Open Graph tags
- Internal link search
- Related article selection
- Popular/trending score calculation
- Ad space rendering
- Random schedule time generation
- Image download/compression
- CMS publishing
- Duplicate title checking
- Zero-counter display

## What Uses AI

These tasks benefit from AI and use it when configured:

- 7-day article topic planning
- Search intent classification
- Full article writing (Writer+SEO combined)
- Source brief summarization
- High-risk fact/safety review
- Readability improvement suggestions
- Natural meta description generation
- FAQ question/answer generation
- Value-added content sections

## Compact Profile System

Instead of sending verbose writing guidelines with every prompt, the system generates a compact profile:

```
BLOG_PROFILE:homenestguide
Language: English
Audience: everyday homeowners and renters
Tone: practical, calm, warm, trustworthy
...
```

This is typically 200-500 tokens vs. 1000+ for verbose descriptions.

## Cost Estimation

Token counts are tracked per AI run in `ai_article_runs`:
- `prompt_tokens` — input tokens used
- `completion_tokens` — output tokens generated
- `total_tokens` — combined total
- `estimated_cost` — calculated from token counts (if provider pricing is known)

## Quality Gate Economics

The rule-based quality checker costs $0 to run. It filters out bad content before spending money on AI review:

1. Rule-based check → free
2. If score ≥ 85 → no AI review needed → $0 additional
3. If score 70-84 → optional AI review → 1 additional call
4. If high-risk → AI safety review → 1-2 additional calls

This ensures AI budget is spent only where it adds real value.
