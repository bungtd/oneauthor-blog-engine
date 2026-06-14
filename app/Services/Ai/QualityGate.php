<?php

namespace App\Services\Ai;

use App\Models\AiArticlePlan;
use App\Models\AiQualityCheck;
use App\Models\Blog;

/**
 * Rule-based quality checker for AI-generated articles.
 * Runs first before optional AI reviewer. AI is NOT used here.
 */
class QualityGate
{
    /**
     * Run rule-based quality check on article plan content.
     * Returns AiQualityCheck model.
     */
    public function evaluateRuleBased(Blog $blog, AiArticlePlan $plan, array $articleContent): AiQualityCheck
    {
        $scores = [
            'search_intent_clarity' => $this->scoreSearchIntent($plan, $articleContent),
            'original_value' => $this->scoreOriginalValue($articleContent),
            'source_quality' => $this->scoreSourceQuality($articleContent),
            'fact_check_confidence' => $this->scoreFactCheck($articleContent),
            'structure_readability' => $this->scoreStructure($articleContent),
            'seo_basics' => $this->scoreSeoBasics($plan, $articleContent),
            'internal_linking' => $this->scoreInternalLinking($articleContent),
            'safety_compliance' => $this->scoreSafetyCompliance($plan, $articleContent),
        ];

        $problems = $this->detectProblems($articleContent);
        $title = $articleContent['title'] ?? $plan->title ?? '';
        $body = $articleContent['content_html'] ?? '';
        $sources = $articleContent['sources_used'] ?? [];
        $internalLinks = $articleContent['internal_links_used'] ?? [];
        $articleType = $plan->article_type ?? '';
        $editorialAngle = $articleContent['editorial_angle'] ?? '';

        // ── NEW CHECKS ──────────────────────────────

        // Check 1: Listicle genericness detection
        $listicleProblems = $this->detectListicleGenericness($title, $body, $editorialAngle);
        $problems = array_merge($problems, $listicleProblems);
        if (! empty($listicleProblems)) $scores['original_value'] = min($scores['original_value'], 12);

        // Check 2: Generic intro detection
        if ($this->detectGenericIntro($body)) {
            $problems[] = 'Generic template-like opening — rewrite for specificity';
            $scores['original_value'] = min($scores['original_value'], 14);
        }

        // Check 3: Numeric claims without source support
        $numericProblems = $this->detectUnsupportedNumericClaims($body, $sources);
        $problems = array_merge($problems, $numericProblems);
        if (! empty($numericProblems)) {
            $scores['fact_check_confidence'] = min($scores['fact_check_confidence'], 8);
            $scores['source_quality'] = min($scores['source_quality'], 8);
        }

        // Check 4: Prioritization framework for energy/money-saving articles
        if ($this->needsPrioritizationFramework($articleType, $title)) {
            if (! $this->hasPrioritizationFramework($body)) {
                $problems[] = 'Money/energy-saving article lacks prioritization framework (effort, cost, impact)';
                $scores['original_value'] = min($scores['original_value'], 16);
            }
        }

        // Check 5: Internal link verification
        $linkProblems = $this->verifyInternalLinks($body, $internalLinks);
        $problems = array_merge($problems, $linkProblems);
        if (! empty($linkProblems)) $scores['internal_linking'] = min($scores['internal_linking'], 2);

        // Check 6: Editorial angle quality
        if (empty($editorialAngle) || $this->isGenericAngle($editorialAngle, $title)) {
            $problems[] = 'Editorial angle is missing or generic — article needs specific point of view';
            $scores['original_value'] = min($scores['original_value'], 14);
        }

        // ── DECISION ────────────────────────────────
        $totalScore = array_sum($scores);
        $threshold = $blog->aiSettings?->quality_threshold ?? 85;
        $highRiskReview = $blog->aiSettings?->high_risk_requires_review ?? true;

        if ($plan->isHighRisk() && $highRiskReview) {
            $decision = 'needs_review';
        } elseif ($totalScore >= $threshold) {
            $decision = 'auto_schedule';
        } elseif ($totalScore >= 70) {
            $decision = 'needs_review';
        } else {
            $decision = 'reject_or_regenerate';
        }

        // Rejection criteria overrides
        if ($this->hasRejectionCriteria($articleContent)) {
            $decision = 'reject_or_regenerate';
            $problems[] = 'Critical rejection criteria triggered';
        }

        return AiQualityCheck::create([
            'blog_id' => $blog->id,
            'article_plan_id' => $plan->id,
            'total_score' => $totalScore,
            'decision' => $decision,
            'scores_json' => $scores,
            'problems_json' => $problems,
            'required_fixes_json' => $decision !== 'auto_schedule' ? $problems : [],
            'summary' => $this->buildSummary($totalScore, $decision, $problems),
            'is_rule_based' => true,
        ]);
    }

    protected function scoreSearchIntent($plan, $content): int
    {
        $score = 10;
        $title = $content['title'] ?? $plan->title ?? '';
        $body = $content['content_html'] ?? '';

        if (empty($plan->search_intent)) $score -= 5;
        if (stripos($body, $plan->primary_keyword ?? '') === false) $score -= 3;
        if (strlen($title) < 10 || strlen($title) > 80) $score -= 2;

        return max(0, min(15, $score));
    }

    protected function scoreOriginalValue($content): int
    {
        $score = 10;
        $body = $content['content_html'] ?? '';

        // Check for value-add patterns
        $valueAdds = 0;
        if (stripos($body, 'checklist') !== false) $valueAdds++;
        if (stripos($body, 'common mistake') !== false) $valueAdds++;
        if (stripos($body, 'FAQ') !== false || stripos($body, 'asked question') !== false) $valueAdds++;
        if (stripos($body, 'call a professional') !== false) $valueAdds++;
        if (stripos($body, 'comparison') !== false) $valueAdds++;

        $score += $valueAdds * 2;

        // Penalize short content
        if (strlen(strip_tags($body)) < 500) $score -= 5;

        return max(0, min(20, $score));
    }

    protected function scoreSourceQuality($content): int
    {
        $score = 8;
        $sources = $content['sources_used'] ?? [];

        if (empty($sources)) $score -= 5;
        if (count($sources) >= 2) $score += 3;
        if (count($sources) >= 3) $score += 2;

        // Check for source-like URLs in body
        $body = $content['content_html'] ?? '';
        if (preg_match_all('/https?:\/\/[^\s<>"]+/', $body, $m) > 0) $score += 2;

        return max(0, min(15, $score));
    }

    protected function scoreFactCheck($content): int
    {
        $score = 10;
        $body = $content['content_html'] ?? '';

        // Bonus for source-backed claims
        if (preg_match_all('/https?:\/\/[^\s<>"]+/', $body, $m) >= 2) $score += 3;
        if (stripos($body, 'according to') !== false && preg_match_all('/https?:\/\/[^\s<>"]+/', $body, $m) >= 1) $score += 2;

        // Penalize fake data indicators
        if (preg_match('/\$\d{2,}/', $body)) $score -= 3; // Prices
        if (preg_match('/\d{2,}%\s+(of|increase|decrease)/i', $body)) $score -= 2; // Fake stats
        if (stripos($body, 'studies show') !== false && stripos($body, 'http') === false) $score -= 2;
        if (stripos($body, 'experts say') !== false && stripos($body, 'http') === false) $score -= 3;

        return max(0, min(15, $score));
    }

    protected function scoreStructure($content): int
    {
        $score = 5;
        $body = $content['content_html'] ?? '';

        if (stripos($body, '<h2') !== false || stripos($body, '## ') !== false) $score += 2;
        if (stripos($body, '<p') !== false) $score += 1;
        if (strlen(strip_tags($body)) > 1000) $score += 2;

        return max(0, min(10, $score));
    }

    protected function scoreSeoBasics($plan, $content): int
    {
        $score = 5;
        $title = $content['title'] ?? $plan->title ?? '';
        $meta = $content['meta_description'] ?? '';
        $keyword = $plan->primary_keyword ?? '';

        if (strlen($title) >= 20 && strlen($title) <= 70) $score += 2;
        if (strlen($meta) >= 50 && strlen($meta) <= 160) $score += 2;
        if ($keyword && stripos($title, $keyword) !== false) $score += 1;

        return max(0, min(10, $score));
    }

    protected function scoreInternalLinking($content): int
    {
        $score = 2;
        $body = $content['content_html'] ?? '';

        if (preg_match_all('/href="[^"]*"/', $body, $m) >= 3) $score += 2;
        if (preg_match_all('/href="[^"]*"/', $body, $m) >= 5) $score += 1;

        return max(0, min(5, $score));
    }

    protected function scoreSafetyCompliance($plan, $content): int
    {
        $score = 8;
        $body = $content['content_html'] ?? '';

        if ($plan->isHighRisk()) {
            // High-risk topics must recommend professionals
            if (stripos($body, 'professional') !== false || stripos($body, 'qualified') !== false) {
                $score += 2;
            } else {
                $score -= 5;
            }

            // Must NOT have step-by-step DIY repair instructions
            if (preg_match('/(step\s*\d|step\s*one|first,?\s*turn\s*off|remove\s*the\s*panel)/i', $body)) {
                $score -= 5;
            }
        }

        return max(0, min(10, $score));
    }

    protected function detectProblems($content): array
    {
        $problems = [];
        $body = $content['content_html'] ?? '';

        if (strlen(strip_tags($body)) < 300) $problems[] = 'Article content too short';
        if (stripos($body, 'keyword') !== false && substr_count(strtolower($body), 'keyword') > 3) $problems[] = 'Possible keyword stuffing';
        if (preg_match('/\$\d{3,}/', $body)) $problems[] = 'Contains price figures — verify accuracy';
        if (preg_match('/\d{2,}%/m', $body)) $problems[] = 'Contains percentage statistics — verify sources';

        // Detect AI-generated phrases
        $aiPhrases = [
            "in today's world", 'when it comes to', "it's important to note",
            'plays a crucial role', 'not only', 'but also', 'delve', 'unlock',
            'game-changer', 'ultimate guide', 'comprehensive guide', 'overall harmony',
            'seamlessly', 'robust', 'elevate your home', 'aesthetic appeal',
            'curb appeal', 'in conclusion', 'as we have seen',
        ];
        $found = 0;
        foreach ($aiPhrases as $phrase) {
            if (stripos($body, $phrase) !== false) $found++;
        }
        if ($found >= 3) $problems[] = "Contains {$found} AI-generated sounding phrases — rewrite for natural tone";

        // Check sources
        $sources = $content['sources_used'] ?? [];
        if (empty($sources)) {
            $problems[] = 'No sources provided';
        } else {
            $sourceText = is_array($sources) ? json_encode($sources) : (string) $sources;
            if (stripos($sourceText, 'general knowledge') !== false || stripos($sourceText, 'general home improvement') !== false) {
                $problems[] = 'Sources section contains weak "general knowledge" claim — needs real sources';
            }
        }

        // Check editorial angle
        if (empty($content['editorial_angle'] ?? '')) {
            $problems[] = 'No editorial angle — article may be generic';
        }

        return $problems;
    }

    protected function hasRejectionCriteria($content): bool
    {
        $body = $content['content_html'] ?? '';

        // Check for dangerous instructions
        if (preg_match('/(cut\s*the\s*(live|power|gas|main)|bypass\s*(safety|breaker|fuse)|remove\s*the\s*ground)/i', $body)) {
            return true;
        }

        return false;
    }

    protected function buildSummary(int $totalScore, string $decision, array $problems): string
    {
        $summary = "Quality Score: {$totalScore}/100. Decision: {$decision}.";
        if (! empty($problems)) {
            $summary .= ' Issues: ' . implode('; ', array_slice($problems, 0, 5)) . '.';
        }
        return $summary;
    }

    // ═══════════════════════════════════════════════
    // NEW DETECTION METHODS
    // ═══════════════════════════════════════════════

    /**
     * Detect generic listicle title patterns.
     */
    protected function detectListicleGenericness(string $title, string $body, string $editorialAngle): array
    {
        $problems = [];
        $listPatterns = [
            '/^\d+\s+(simple|easy|best|top|quick)\s+(ways?|tips?|tricks?|hacks?|ideas?)/i',
            '/simple\s+(ways?|tips?)/i', '/easy\s+(ways?|tips?)/i',
            '/how\s+to\s+save\s+money\s+on/i',
        ];
        foreach ($listPatterns as $p) {
            if (preg_match($p, $title)) {
                if (empty($editorialAngle) || strlen($editorialAngle) < 30) {
                    $problems[] = 'Generic listicle title detected without strong editorial angle';
                }
                break;
            }
        }
        return $problems;
    }

    /**
     * Detect generic AI-template openings.
     */
    protected function detectGenericIntro(string $body): bool
    {
        $text = strip_tags($body);
        $first200 = strtolower(substr($text, 0, 200));
        $genericOpeners = [
            'if your', 'you\'re not alone', 'the good news is', 'in today\'s',
            'when it comes to', 'it\'s no secret', 'we all know',
            'let\'s face it', 'it goes without saying',
        ];
        $count = 0;
        foreach ($genericOpeners as $opener) {
            if (strpos($first200, $opener) !== false) $count++;
        }
        return $count >= 2;
    }

    /**
     * Detect numeric claims that lack source support.
     */
    protected function detectUnsupportedNumericClaims(string $body, array $sources): array
    {
        $problems = [];
        $hasSources = ! empty($sources);
        $text = strip_tags($body);

        // Detect patterns that need sources
        $patterns = [
            '/\d{1,3}%\s*(less|more|of|savings?|efficient)/i' => 'Percentage efficiency claim',
            '/save\s*(about|around|up\s*to)?\s*\$?\d+/i' => 'Dollar savings claim',
            '/costs?\s*(about|around)?\s*\$?\d+/i' => 'Cost claim',
            '/\d{2,3}°?\s*F/' => 'Temperature value claim',
            '/pays?\s*for\s*itself/i' => 'Payback period claim',
            '/\d+\s*(year|month|day)\s*(lifespan|warranty|last)/i' => 'Lifespan/warranty claim',
            '/up\s*to\s*\d+/i' => 'Up to X claim',
            '/biggest\s+(energy|electricity|power)\s*(user|consumer)/i' => 'Biggest energy user claim',
            '/most\s+homes/i' => 'Most homes claim',
        ];

        $found = 0;
        foreach ($patterns as $pattern => $label) {
            if (preg_match($pattern, $text)) $found++;
        }

        if ($found >= 2 && ! $hasSources) {
            $problems[] = "{$found} numeric/factual claims without source support — needs sources or softening";
        }

        return $problems;
    }

    /**
     * Check if article type needs a prioritization framework.
     */
    protected function needsPrioritizationFramework(string $articleType, string $title): bool
    {
        $needsTypes = ['energy-saving', 'money-saving', 'saving', 'analysis', 'guide'];
        $needsKeywords = ['save money', 'electricity bill', 'energy bill', 'reduce', 'cut cost', 'budget', 'lower your'];
        if (in_array($articleType, $needsTypes)) return true;
        foreach ($needsKeywords as $kw) {
            if (stripos($title, $kw) !== false) return true;
        }
        return false;
    }

    /**
     * Check if body contains a prioritization framework (effort/cost/impact).
     */
    protected function hasPrioritizationFramework(string $body): bool
    {
        $indicators = ['cost', 'effort', 'impact', 'priority', 'first', 'do first', 'best for', 'start with', 'try first'];
        $found = 0;
        foreach ($indicators as $ind) {
            if (stripos($body, $ind) !== false) $found++;
        }
        return $found >= 3;
    }

    /**
     * Verify internal links are real hrefs in the body.
     */
    protected function verifyInternalLinks(string $body, array $internalLinks): array
    {
        $problems = [];
        if (empty($internalLinks)) return $problems;

        // Count actual href links in body
        preg_match_all('/<a\s+[^>]*href="([^"]*)"[^>]*>/i', $body, $matches);
        $actualHrefs = $matches[1] ?? [];

        $linkedCount = 0;
        foreach ($internalLinks as $link) {
            $url = $link['url'] ?? '';
            if ($url && in_array($url, $actualHrefs)) $linkedCount++;
        }

        if (count($internalLinks) > 0 && $linkedCount === 0) {
            $problems[] = 'Internal links listed but not found as real <a href> in content';
        }

        // Check for plain text mentions that should be links
        if (preg_match('/"[^"]{10,80}"/', $body) && $linkedCount === 0) {
            $problems[] = 'Possible plain-text article references that should be internal links';
        }

        return $problems;
    }

    /**
     * Check if editorial angle is too generic.
     */
    protected function isGenericAngle(string $angle, string $title): bool
    {
        if (strlen($angle) < 20) return true;
        $generic = ['help homeowners', 'help readers', 'provide information', 'explain how to', 'guide to'];
        $angleLower = strtolower($angle);
        foreach ($generic as $g) {
            if (strpos($angleLower, $g) !== false && strlen($angle) < 60) return true;
        }
        // Angle that just repeats the title
        if (levenshtein(strtolower($title), strtolower($angle)) < 10) return true;
        return false;
    }
}
