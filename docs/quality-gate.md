# Quality Gate

The Quality Gate ensures AI-generated content meets OneAuthor standards before publication.

## Two-Tier System

### Tier 1: Rule-Based (Free)
Runs automatically on every AI-generated article. Uses pattern matching, length checks, and heuristics — no AI call needed.

### Tier 2: AI Reviewer (Optional)
Only runs if rule-based score falls in the `needs_review` range (70-84) or if the topic is high-risk.

## Scoring Dimensions

| # | Dimension | Max | What It Checks |
|---|-----------|-----|----------------|
| 1 | Search Intent Clarity | 15 | Does the article match the search intent? Is the keyword present? Title length appropriate? |
| 2 | Original Value | 20 | Checklists? Common mistakes? FAQ? Professional recommendations? Comparisons? |
| 3 | Source Quality | 15 | Sources provided? Multiple sources? URLs in body? |
| 4 | Fact-Check Confidence | 10 | No fake prices? No fake statistics? No unsupported claims? No "experts say" without sources? |
| 5 | Structure/Readability | 10 | Headings? Paragraphs? Content length > 1000 chars? |
| 6 | SEO Basics | 10 | Title 20-70 chars? Meta description 50-160 chars? Keyword in title? |
| 7 | Internal Linking | 5 | 3+ links? 5+ links? |
| 8 | Safety Compliance | 10 | High-risk: recommends professional? No step-by-step dangerous DIY? |

## Decision Matrix

```
Score ≥ 85 + Low Risk    → auto_schedule (publish if enabled)
Score ≥ 85 + High Risk   → needs_review (override)
Score 70-84              → needs_review
Score < 70               → reject_or_regenerate
Rejection criteria hit   → reject_or_regenerate (override)
```

## Accepted Value-Add Content

- Checklists
- Comparison tables
- Decision tables
- Common mistakes sections
- Safety notes
- "When to call a professional" sections
- Practical examples
- Cost factors (without fake prices)
- FAQ from real questions
- Source-backed explanations

## Rejection Criteria

Article is automatically rejected if it contains:
- Keyword stuffing (excessive keyword density)
- Copied content patterns
- Fake price data ($XXX format without sources)
- Fake expert claims ("studies show" without citation)
- Dangerous DIY instructions (bypassing safety, cutting live wires)
- Filler paragraphs with no substance
- Duplicate search intent (already covered by another article)
- Generic AI writing patterns (excessive hedging, no specifics)
- Unsupported claims without evidence
