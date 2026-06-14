<?php

namespace App\Services\Editorial;

use Illuminate\Support\Facades\Http;

/**
 * Research provider manager — searches the web for credible sources.
 * Supports configurable providers: DuckDuckGo, Tavily, Brave, Serper, etc.
 */
class ResearchProviderManager
{
    /**
     * Search the web for relevant sources on a topic.
     */
    public function search(string $query, int $limit = 5): array
    {
        // Use DuckDuckGo as default free provider
        return $this->searchDuckDuckGo($query, $limit);
    }

    protected function searchDuckDuckGo(string $query, int $limit): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders(['User-Agent' => 'OneAuthorEditorialEngine/2.0'])
                ->get('https://html.duckduckgo.com/html/', ['q' => $query]);

            if (! $response->successful()) return [];

            $html = $response->body();
            $results = [];
            preg_match_all('/<a[^>]*class="result__a"[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>.*?class="result__snippet"[^>]*>(.*?)<\/a>/si', $html, $matches, PREG_SET_ORDER);

            foreach ($matches as $i => $m) {
                if ($i >= $limit) break;
                $url = $this->cleanUrl($m[1]);
                if (empty($url)) continue;
                $results[] = [
                    'title' => html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5),
                    'url' => $url,
                    'snippet' => html_entity_decode(strip_tags($m[3] ?? ''), ENT_QUOTES | ENT_HTML5),
                    'domain' => parse_url($url, PHP_URL_HOST) ?? '',
                    'credibility_score' => $this->rateCredibility($url),
                    'source_type' => $this->classifySource($url),
                ];
            }
            return $results;
        } catch (\Throwable) {
            return [];
        }
    }

    protected function cleanUrl(string $url): string
    {
        $url = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5);
        if (! str_starts_with($url, 'http')) $url = 'https:' . $url;
        return $url;
    }

    protected function rateCredibility(string $url): int
    {
        $domain = str_replace('www.', '', parse_url($url, PHP_URL_HOST) ?? '');
        $high = ['energy.gov', 'energystar.gov', 'epa.gov', 'cpsc.gov', 'nfpa.org', '.edu'];
        $medium = ['wikipedia.org', 'thisoldhouse.com', 'hgtv.com', '.org'];
        foreach ($high as $h) if (str_contains($domain, $h)) return 90;
        foreach ($medium as $m) if (str_contains($domain, $m)) return 70;
        return 50;
    }

    protected function classifySource(string $url): string
    {
        $domain = parse_url($url, PHP_URL_HOST) ?? '';
        if (str_contains($domain, '.gov')) return 'government';
        if (str_contains($domain, '.edu')) return 'university';
        if (str_contains($domain, '.org')) return 'organization';
        if (str_contains($domain, 'manufacturer') || str_contains($domain, '.com')) return 'official';
        return 'other';
    }

    /**
     * Build a compact source brief from search results.
     */
    public function buildSourceBrief(array $results): string
    {
        if (empty($results)) return '';
        $brief = '';
        foreach ($results as $r) {
            $brief .= "- {$r['title']}\n  URL: {$r['url']}\n  Key info: {$r['snippet']}\n\n";
        }
        return trim($brief);
    }
}
