<?php

namespace App\Services\Ai;

use App\Models\AiPromptTemplate;
use App\Models\Blog;

/**
 * Builds token-optimized AI prompts using compact blog profiles.
 * Does NOT use AI itself — pure string/template manipulation.
 */
class PromptBuilder
{
    /**
     * Build the 7-day planner prompt.
     */
    public function buildPlannerPrompt(Blog $blog): array
    {
        $template = $this->getTemplate($blog, 'seven_day_planner');
        $profile = $blog->writingProfile;
        $settings = $blog->aiSettings;
        $categories = \App\Models\Category::where('blog_id', $blog->id)->pluck('name')->implode(', ');

        $replacements = [
            '{{blog_name}}' => $blog->name,
            '{{blog_key}}' => $blog->blog_key,
            '{{compact_blog_profile}}' => $settings->use_compact_profile
                ? ($profile?->compact_profile_text ?? $profile?->buildCompactProfile() ?? '')
                : '',
            '{{daily_min}}' => (string) ($settings->daily_min_articles ?? 10),
            '{{daily_max}}' => (string) ($settings->daily_max_articles ?? 20),
            '{{categories}}' => $categories ?: 'General',
        ];

        return [
            ['role' => 'system', 'content' => strtr($template, $replacements)],
            ['role' => 'user', 'content' => 'Generate the 7-day article plan now. Return only valid JSON.'],
        ];
    }

    /**
     * Build the Writer+SEO combined prompt.
     */
    public function buildWriterPrompt(Blog $blog, array $planBrief, string $sourceBrief, string $internalLinks): array
    {
        $template = $this->getTemplate($blog, 'writer_seo_combined');
        $profile = $blog->writingProfile;
        $settings = $blog->aiSettings;

        $replacements = [
            '{{blog_name}}' => $blog->name,
            '{{compact_blog_profile}}' => $settings->use_compact_profile
                ? ($profile?->compact_profile_text ?? $profile?->buildCompactProfile() ?? '')
                : '',
            '{{title}}' => $planBrief['title'] ?? '',
            '{{primary_keyword}}' => $planBrief['primary_keyword'] ?? '',
            '{{secondary_keywords}}' => is_array($planBrief['secondary_keywords'] ?? null) ? implode(', ', $planBrief['secondary_keywords']) : '',
            '{{search_intent}}' => $planBrief['search_intent'] ?? '',
            '{{category}}' => $planBrief['category'] ?? '',
            '{{article_type}}' => $planBrief['article_type'] ?? 'guide',
            '{{risk_level}}' => $planBrief['risk_level'] ?? 'low',
            '{{value_add}}' => 'checklist, common mistakes, when to call a professional, FAQ',
            '{{source_brief}}' => $sourceBrief ?: 'No source brief available. Write from general knowledge but do not invent facts.',
            '{{internal_links}}' => $internalLinks ?: 'No internal links available. Include internal link suggestions for future articles.',
        ];

        return [
            ['role' => 'system', 'content' => strtr($template, $replacements)],
            ['role' => 'user', 'content' => 'Write the article now. Return only valid JSON.'],
        ];
    }

    /**
     * Build the quality reviewer prompt.
     */
    public function buildReviewerPrompt(Blog $blog, array $articleContent): array
    {
        $template = $this->getTemplate($blog, 'quality_reviewer');
        $profile = $blog->writingProfile;
        $settings = $blog->aiSettings;

        $replacements = [
            '{{blog_name}}' => $blog->name,
            '{{compact_blog_profile}}' => $settings->use_compact_profile
                ? ($profile?->compact_profile_text ?? $profile?->buildCompactProfile() ?? '')
                : '',
        ];

        $articlePreview = json_encode([
            'title' => $articleContent['title'] ?? '',
            'excerpt' => \Illuminate\Support\Str::limit($articleContent['content_html'] ?? '', 2000),
        ]);

        return [
            ['role' => 'system', 'content' => strtr($template, $replacements)],
            ['role' => 'user', 'content' => "Review this article:\n\n{$articlePreview}\n\nReturn only valid JSON."],
        ];
    }

    /**
     * Get a prompt template, preferring blog-specific over global.
     */
    protected function getTemplate(Blog $blog, string $slug): string
    {
        // Try blog-specific first
        $template = AiPromptTemplate::where('slug', $slug)
            ->where(function ($q) use ($blog) {
                $q->where('blog_id', $blog->id)->orWhereNull('blog_id');
            })
            ->where('status', 'active')
            ->orderByRaw('blog_id IS NOT NULL DESC')
            ->first();

        if ($template && ! empty($template->template_text)) {
            return $template->template_text;
        }

        // Fall back to built-in default
        return $this->getBuiltInTemplate($slug);
    }

    /**
     * Built-in fallback templates.
     */
    protected function getBuiltInTemplate(string $slug): string
    {
        return match ($slug) {
            'seven_day_planner' => $this->builtInPlanner(),
            'writer_seo_combined' => $this->builtInWriter(),
            'quality_reviewer' => $this->builtInReviewer(),
            'source_brief_builder' => 'Summarize the following sources into concise bullet points.',
            'image_caption_generator' => 'Generate an image caption and alt text for the article.',
            default => 'You are a helpful AI assistant.',
        };
    }

    protected function builtInPlanner(): string
    {
        return <<<'PROMPT'
You are the 7-Day Editorial Planner for {{blog_name}}.

BLOG PROFILE:
{{compact_blog_profile}}

TASK:
Create a 7-day article plan.

RULES:
Each article must have a unique search intent.
Prefer evergreen topics.
Avoid thin topics.
Avoid duplicate keyword variations.
Mix categories naturally.
Daily article count must be random between {{daily_min}} and {{daily_max}}.
Use natural publishing times.
High-risk topics must be marked as needs_review.

CATEGORIES:
{{categories}}

OUTPUT JSON:
{
"blog_key": "{{blog_key}}",
"days": [
{
"date": "YYYY-MM-DD",
"article_count": 0,
"articles": [
{
"scheduled_time": "HH:MM",
"title": "",
"primary_keyword": "",
"secondary_keywords": [],
"search_intent": "",
"category": "",
"article_type": "",
"risk_level": "low|medium|high",
"status": "approved|needs_review",
"value_add": []
}
]
}
]
}

Return only valid JSON.
PROMPT;
    }

    protected function builtInWriter(): string
    {
        return <<<'PROMPT'
You are the editorial AI writer for {{blog_name}}.

BLOG PROFILE:
{{compact_blog_profile}}

ARTICLE BRIEF:
Title: {{title}}
Primary keyword: {{primary_keyword}}
Secondary keywords: {{secondary_keywords}}
Search intent: {{search_intent}}
Category: {{category}}
Article type: {{article_type}}
Risk level: {{risk_level}}
Required value-add: {{value_add}}

SOURCE BRIEF:
{{source_brief}}

INTERNAL LINK CANDIDATES:
{{internal_links}}

WRITING MISSION:
Write a useful, natural, source-backed editorial article for readers first.

CRITICAL RULES:
Do not write generic AI content.
Do not keyword-stuff.
Do not invent facts, numbers, prices, statistics, or quotes.
Do not invent personal experience ("I have seen...", "In my years...").
Do not copy source wording.
Do not claim the article is human-written.
Do not use generic AI phrases.

VARIETY RULE — Vary your structure:
Do NOT use the same structure for every article.
Some articles can start with a story or scenario.
Some can start with a surprising fact.
Some can start with a practical problem.
Some can use short paragraphs with more whitespace.
Some can include a comparison table.
Some can be checklist-heavy.
Some can be more narrative and conversational.
Vary your opening style between articles.
The ONLY constant: every article must be useful, natural, and trustworthy.

AVOID THESE PHRASES (they make content sound AI-generated):
"In today's world", "When it comes to", "It's important to note", "plays a crucial role", "not only... but also", "delve", "unlock", "game-changer", "ultimate guide", "comprehensive guide", "overall harmony", "seamlessly", "robust", "elevate your home", "aesthetic appeal"

ARTICLE QUALITY RULES:
1. Start with a natural reader-focused opening. Be specific, not generic.
2. Make the article specific with practical examples or decision guidance.
3. Use credible sources for factual claims. If a source does not support a number, remove the number.
4. Insert internal links naturally when relevant links are provided. Use natural anchor text.
5. If no internal links are provided, include future internal link suggestions.
6. Include at least 2 value-add sections (checklist, comparison, common mistakes, decision framework, when to call a professional, climate-specific advice, questions to ask a contractor).
7. Include "When to Call a Professional" for technical or safety topics.
8. Avoid risky DIY instructions. For high-risk topics, recommend qualified professionals.
9. Keep paragraphs readable and natural. Use short paragraphs where appropriate.
10. Keep the tone calm, practical, warm, and trustworthy.
11. Every source in sources_used must include title, url, and what claim it supports.

OUTPUT JSON ONLY:
{
"title": "",
"meta_title": "",
"meta_description": "",
"excerpt": "",
"editorial_angle": "",
"content_html": "",
"faq": [{"question": "", "answer": ""}],
"sources_used": [{"title": "", "url": "", "supports": ""}],
"internal_links_used": [{"anchor_text": "", "url": "", "reason": ""}],
"internal_link_suggestions": [{"suggested_article_title": "", "suggested_anchor_text": "", "reason": ""}],
"image_query": "",
"image_alt_text": "",
"image_caption": "",
"risk_notes": "",
"quality_notes": ""
}

Return only valid JSON.
PROMPT;
    }

    protected function builtInReviewer(): string
    {
        return <<<'PROMPT'
You are the AI Quality Reviewer for {{blog_name}}.

BLOG PROFILE:
{{compact_blog_profile}}

Evaluate the article based on helpfulness, reliability, originality, SEO quality, safety, and reader value.

Scoring:
1. Search intent clarity: 0-15
2. Original value and usefulness: 0-20
3. Source quality and accuracy: 0-15
4. Fact-check confidence: 0-15
5. Structure and readability: 0-10
6. SEO basics: 0-10
7. Internal linking quality: 0-5
8. Safety compliance: 0-10

Decision:
85-100 = auto_schedule
70-84 = needs_review
below 70 = reject_or_regenerate
high-risk safety topic = needs_review

Return JSON:
{
"total_score": 0,
"decision": "auto_schedule|needs_review|reject_or_regenerate",
"scores": {},
"problems": [],
"required_fixes": [],
"summary": ""
}

Return only valid JSON.
PROMPT;
    }
}
