<?php

namespace App\Services\Editorial;

use App\Models\Article;
use App\Models\Category;
use App\Models\EditorialTopicCandidate;

/**
 * Builds a structured article brief before writing.
 */
class ArticleBriefBuilder
{
    /**
     * Build a complete article brief from a topic candidate.
     */
    public function build(EditorialTopicCandidate $topic): array
    {
        return [
            'title' => $topic->title,
            'reader_problem' => $topic->reader_problem,
            'search_intent' => $topic->search_intent,
            'editorial_angle' => $topic->topic_angle,
            'category' => $topic->category?->name,
            'category_id' => $topic->category_id,
            'tags' => $topic->tags_json ?? [],
            'risk_level' => $topic->risk_level,
            'article_shape' => $this->determineShape($topic),
            'required_sections' => $this->requiredSections($topic),
            'forbidden' => $this->forbidden($topic),
            'value_add_requirements' => [
                'Include at least 2 of: checklist, common mistakes, when to call a professional, decision framework, quick reference, FAQ.',
                'Do NOT use a generic listicle format.',
                'Start with the specific reader problem.',
                'End with practical next steps.',
            ],
            'safety_notes' => $topic->risk_level !== 'low'
                ? 'This topic involves safety considerations. Recommend qualified professionals for any technical work. Do not provide step-by-step DIY repair instructions.'
                : '',
            'target_reader' => 'Everyday homeowners and renters who want practical, trustworthy guidance.',
        ];
    }

    protected function determineShape(EditorialTopicCandidate $topic): string
    {
        $title = strtolower($topic->title);
        if (str_contains($title, 'check') || str_contains($title, 'tell')) return 'diagnostic guide';
        if (str_contains($title, 'before you')) return 'pre-purchase guide';
        if (str_contains($title, 'plan') || str_contains($title, 'week')) return 'action plan';
        if (str_contains($title, 'choose') || str_contains($title, 'color')) return 'decision guide';
        if (str_contains($title, 'skip') || str_contains($title, 'expensive')) return 'preventive maintenance';
        if (str_contains($title, 'test') || str_contains($title, 'safety')) return 'safety guide';
        if (str_contains($title, 'bill') || str_contains($title, 'save')) return 'cost-saving guide';
        return 'practical guide';
    }

    protected function requiredSections(EditorialTopicCandidate $topic): array
    {
        $sections = ['reader-focused opening', 'main guidance'];
        $shape = $this->determineShape($topic);
        if ($shape === 'diagnostic guide') $sections = array_merge($sections, ['what to check first', 'common causes', 'when to call a professional']);
        if ($shape === 'pre-purchase guide') $sections = array_merge($sections, ['pre-purchase checklist', 'what to verify', 'common mistakes']);
        if ($shape === 'action plan') $sections = array_merge($sections, ['day-by-day plan', 'effort and cost table', 'what to do first']);
        if ($topic->risk_level !== 'low') $sections[] = 'safety considerations';
        $sections[] = 'sources';
        return $sections;
    }

    protected function forbidden(EditorialTopicCandidate $topic): array
    {
        $forbidden = [
            'Do not use generic AI phrases.',
            'Do not invent facts, numbers, or prices.',
            'Do not fake personal experience.',
            'Do not use a generic listicle format.',
        ];
        if ($topic->risk_level !== 'low') {
            $forbidden[] = 'Do not provide step-by-step DIY repair instructions.';
        }
        return $forbidden;
    }
}
