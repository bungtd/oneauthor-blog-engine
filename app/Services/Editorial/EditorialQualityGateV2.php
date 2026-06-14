<?php

namespace App\Services\Editorial;

use App\Models\EditorialArticleDraft;
use App\Models\EditorialTopicCandidate;

/**
 * V2 Quality Gate — evaluates article drafts for real editorial quality.
 * Human review required by default.
 */
class EditorialQualityGateV2
{
    /**
     * Score an article draft 0-100.
     */
    public function evaluate(EditorialArticleDraft $draft, EditorialTopicCandidate $topic): array
    {
        $content = $draft->content_html ?? '';
        $sources = $draft->sources_used_json ?? [];
        $links = $draft->internal_links_used_json ?? [];

        $scores = [
            'helpfulness' => $this->scoreHelpfulness($content),
            'reader_problem' => $this->scoreReaderProblem($topic),
            'source_reliability' => $this->scoreSources($sources),
            'claim_support' => $this->scoreClaimSupport($content, $sources),
            'originality' => $this->scoreOriginality($content, $topic),
            'internal_linking' => $this->scoreInternalLinking($links),
            'image_usefulness' => $this->scoreImages($draft),
            'seo' => $this->scoreSeo($draft),
            'readability' => $this->scoreReadability($content),
            'safety' => $this->scoreSafety($content, $topic),
        ];

        $totalScore = array_sum($scores);
        $decision = $this->decide($totalScore, $topic, $content, $sources);
        $problems = $this->collectProblems($scores, $topic, $content, $sources, $links);

        return [
            'total_score' => $totalScore,
            'decision' => $decision,
            'scores' => $scores,
            'problems' => $problems,
            'required_fixes' => $decision !== 'ready_for_review' ? $problems : [],
        ];
    }

    protected function decide(int $score, $topic, string $content, array $sources): string
    {
        // Critical failures first
        if ($this->hasFakeSource($sources)) return 'reject';
        if ($this->hasDangerousInstructions($content)) return 'reject';
        if ($topic->risk_level === 'high') return 'needs_review';

        // Unsupported numeric claims
        if ($this->hasUnsupportedNumericClaims($content, $sources)) return 'needs_review';

        // Generic listicle without angle
        if ($this->isGenericListicle($content, $topic->topic_angle)) $score = min($score, 79);

        // No reader problem
        if (empty($topic->reader_problem)) $score = min($score, 69);

        if ($score >= 90) return 'ready_for_review';
        if ($score >= 80) return 'needs_light_review';
        if ($score >= 70) return 'needs_heavy_review';
        return 'reject_or_regenerate';
    }

    protected function scoreHelpfulness(string $content): int
    {
        $score = 10;
        $indicators = ['checklist', 'example', 'tip', 'how to', 'step', 'guide', 'common mistake', 'call a professional', 'before you', 'what to'];
        foreach ($indicators as $i) if (stripos($content, $i) !== false) $score++;
        return min(20, $score);
    }

    protected function scoreReaderProblem($topic): int
    {
        $score = 7;
        if (! empty($topic->reader_problem)) $score += 5;
        if (strlen($topic->reader_problem ?? '') > 30) $score += 3;
        return min(15, $score);
    }

    protected function scoreSources(array $sources): int
    {
        $score = 5;
        $count = count($sources);
        if ($count >= 1) $score += 3;
        if ($count >= 2) $score += 3;
        if ($count >= 3) $score += 2;
        // Check for credible domains
        foreach ($sources as $s) {
            $url = $s['url'] ?? '';
            if (str_contains($url, '.gov') || str_contains($url, '.edu') || str_contains($url, '.org')) $score += 1;
        }
        return min(15, $score);
    }

    protected function scoreClaimSupport(string $content, array $sources): int
    {
        $score = 5;
        $hasSources = ! empty($sources);
        $numericFound = 0;
        $patterns = ['%\s*(less|more|of|sav)', 'save\s*\$', 'cost\s*\$', '\d{2,3}°\s*F', 'pays?\s*for\s*itself'];
        foreach ($patterns as $p) if (preg_match("/{$p}/i", $content)) $numericFound++;
        if ($numericFound === 0) $score += 8;
        elseif ($numericFound >= 1 && $hasSources) $score += 6;
        else $score -= 3;
        return max(0, min(15, $score));
    }

    protected function scoreOriginality(string $content, $topic): int
    {
        $score = 5;
        if (strlen($topic->topic_angle ?? '') > 30) $score += 5;
        // Penalize generic AI phrases
        $generic = ['in today', 'when it comes to', 'crucial role', 'not only', 'ultimate guide', 'comprehensive guide'];
        $found = 0;
        foreach ($generic as $g) if (stripos($content, $g) !== false) $found++;
        if ($found === 0) $score += 3;
        if ($found >= 3) $score -= 3;
        return max(0, min(10, $score));
    }

    protected function scoreInternalLinking(array $links): int
    {
        return count($links) >= 3 ? 5 : (count($links) >= 1 ? 3 : 0);
    }

    protected function scoreImages($draft): int
    {
        return $draft->cover_image_asset_id ? 5 : 0;
    }

    protected function scoreSeo($draft): int
    {
        $score = 2;
        if (strlen($draft->meta_title ?? '') >= 20 && strlen($draft->meta_title ?? '') <= 70) $score += 1;
        if (strlen($draft->meta_description ?? '') >= 50) $score += 1;
        if (! empty($draft->slug)) $score += 1;
        return min(5, $score);
    }

    protected function scoreReadability(string $content): int
    {
        $score = 3;
        $text = strip_tags($content);
        if (strlen($text) > 500) $score++;
        if (substr_count($content, '<p>') > 3) $score++;
        return min(5, $score);
    }

    protected function scoreSafety(string $content, $topic): int
    {
        if (in_array($topic->risk_level, ['medium', 'high'])) {
            return (stripos($content, 'professional') !== false || stripos($content, 'qualified') !== false) ? 5 : 0;
        }
        return 5;
    }

    protected function collectProblems(array $scores, $topic, string $content, array $sources, array $links): array
    {
        $p = [];
        if ($scores['helpfulness'] < 13) $p[] = 'Article lacks practical helpfulness';
        if ($scores['reader_problem'] < 10) $p[] = 'Reader problem not clear';
        if ($scores['source_reliability'] < 8) $p[] = 'Sources are weak or missing';
        if ($scores['claim_support'] < 8) $p[] = 'Claims lack source support';
        if ($scores['originality'] < 6) $p[] = 'Article feels generic or AI-generated';
        if ($scores['internal_linking'] < 3) $p[] = 'Internal links insufficient';
        if ($scores['seo'] < 4) $p[] = 'SEO metadata weak';
        if ($topic->risk_level === 'high') $p[] = 'High-risk topic — requires human review';
        if ($this->isGenericListicle($content, $topic->topic_angle)) $p[] = 'Generic listicle without editorial angle';
        return $p;
    }

    protected function hasFakeSource(array $sources): bool
    {
        foreach ($sources as $s) {
            $url = $s['url'] ?? '';
            if (empty($url)) return true;
            if (! filter_var($url, FILTER_VALIDATE_URL)) return true;
        }
        return false;
    }

    protected function hasDangerousInstructions(string $content): bool
    {
        return (bool) preg_match('/(cut\s*the\s*(live|power|gas|main)|bypass\s*(safety|breaker|fuse)|remove\s*the\s*ground|working\s*on\s*live)/i', $content);
    }

    protected function hasUnsupportedNumericClaims(string $content, array $sources): bool
    {
        $hasSources = ! empty($sources);
        $claimFound = (bool) preg_match('/\d{1,3}%\s*(less|more|sav|effic)|save\s*\$|cost\s*\$|pays?\s*for\s*itself/i', $content);
        return $claimFound && ! $hasSources;
    }

    protected function isGenericListicle(string $content, ?string $angle): bool
    {
        return (bool) preg_match('/\d+\s+(simple|easy|best|top)\s+(ways?|tips?)/i', strip_tags($content))
            && (empty($angle) || strlen($angle) < 30);
    }
}
