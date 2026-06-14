<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;

/**
 * Searches the web for real sources, facts, and information.
 * Uses multiple fallback search methods.
 */
class WebSearchService
{
    /**
     * Search the web for relevant sources.
     * Returns array of [title, url, snippet, domain, credibility].
     */
    public function search(string $query, int $limit = 5): array
    {
        $results = [];

        // Try DuckDuckGo HTML search (no API key needed for basic use)
        $ddgResults = $this->searchDuckDuckGo($query, $limit);
        if (! empty($ddgResults)) {
            $results = array_merge($results, $ddgResults);
        }

        // If no results, try Google via scraping
        if (empty($results)) {
            $googleResults = $this->searchGoogle($query, $limit);
            $results = array_merge($results, $googleResults);
        }

        // Deduplicate by URL
        $seen = [];
        $unique = [];
        foreach ($results as $r) {
            $url = $r['url'] ?? '';
            if ($url && ! isset($seen[$url])) {
                $seen[$url] = true;
                $unique[] = $r;
            }
        }

        return array_slice($unique, 0, $limit);
    }

    /**
     * Search using DuckDuckGo HTML (lite version, no JS).
     */
    protected function searchDuckDuckGo(string $query, int $limit): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; OneAuthorBot/1.0)',
                ])
                ->get('https://html.duckduckgo.com/html/', [
                    'q' => $query,
                ]);

            if (! $response->successful()) return [];

            $html = $response->body();
            $results = [];

            // Extract result blocks
            preg_match_all('/<a[^>]*class="result__a"[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>.*?class="result__snippet"[^>]*>(.*?)<\/a>/si', $html, $matches, PREG_SET_ORDER);

            foreach ($matches as $i => $m) {
                if ($i >= $limit) break;
                $url = $this->cleanUrl($m[1]);
                $title = strip_tags($m[2]);
                $snippet = strip_tags($m[3] ?? '');

                if (empty($url) || empty($title)) continue;

                $results[] = [
                    'title' => html_entity_decode($title, ENT_QUOTES | ENT_HTML5),
                    'url' => $url,
                    'snippet' => html_entity_decode($snippet, ENT_QUOTES | ENT_HTML5),
                    'domain' => parse_url($url, PHP_URL_HOST) ?? '',
                    'credibility' => $this->rateCredibility($url),
                ];
            }

            return $results;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Fallback: Google search via scraping.
     */
    protected function searchGoogle(string $query, int $limit): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; OneAuthorBot/1.0)',
                ])
                ->get('https://www.google.com/search', [
                    'q' => $query,
                    'num' => $limit,
                    'hl' => 'en',
                ]);

            if (! $response->successful()) return [];

            $html = $response->body();
            $results = [];

            // Extract organic results
            preg_match_all('/<a[^>]*href="\/url\?q=([^"&]*)[^"]*"[^>]*>(.*?)<\/a>.*?<span[^>]*>(.*?)<\/span>/si', $html, $linkMatches, PREG_SET_ORDER);
            preg_match_all('/<div[^>]*class="[^"]*VwiC3b[^"]*"[^>]*>(.*?)<\/div>/si', $html, $snippetMatches);

            $snippets = $snippetMatches[1] ?? [];
            foreach ($linkMatches as $i => $m) {
                if ($i >= $limit) break;
                $url = urldecode($m[1]);
                $title = strip_tags($m[2]);
                $snippet = isset($snippets[$i]) ? strip_tags($snippets[$i]) : '';

                if (empty($url) || empty($title) || str_starts_with($url, '/')) continue;

                $results[] = [
                    'title' => html_entity_decode($title, ENT_QUOTES | ENT_HTML5),
                    'url' => $url,
                    'snippet' => html_entity_decode($snippet, ENT_QUOTES | ENT_HTML5),
                    'domain' => parse_url($url, PHP_URL_HOST) ?? '',
                    'credibility' => $this->rateCredibility($url),
                ];
            }

            return $results;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Rate source credibility based on domain.
     */
    public function rateCredibility(string $url): string
    {
        $domain = parse_url($url, PHP_URL_HOST) ?? '';
        $domain = str_replace('www.', '', $domain);

        $highCredibility = [
            'energy.gov', 'energystar.gov', 'epa.gov', 'cpsc.gov', 'nfpa.org',
            'osha.gov', 'hud.gov', 'nist.gov', 'usda.gov', 'cdc.gov',
            'coolroofs.org', 'nrca.net', 'nahb.org', 'ashrae.org',
            'extension.org', '.edu',
        ];

        foreach ($highCredibility as $hc) {
            if (str_contains($domain, $hc)) return 'high';
        }

        $mediumCredibility = ['wikipedia.org', 'thisoldhouse.com', 'bhg.com', 'hgtv.com', 'angi.com', 'lowes.com', 'homedepot.com'];
        foreach ($mediumCredibility as $mc) {
            if (str_contains($domain, $mc)) return 'medium';
        }

        return 'unknown';
    }

    /**
     * Clean and validate a URL from search results.
     */
    protected function cleanUrl(string $url): string
    {
        $url = html_entity_decode($url, ENT_QUOTES | ENT_HTML5);
        $url = trim($url);

        if (! str_starts_with($url, 'http')) {
            $url = 'https:' . $url;
        }

        return $url;
    }

    /**
     * Build a compact source brief from search results.
     */
    public function buildSourceBrief(string $topic, int $maxSources = 3): string
    {
        $results = $this->search($topic, $maxSources);
        if (empty($results)) return '';

        $brief = '';
        foreach ($results as $r) {
            $brief .= "- {$r['title']}\n";
            $brief .= "  URL: {$r['url']}\n";
            $brief .= "  Domain: {$r['domain']} (credibility: {$r['credibility']})\n";
            $brief .= "  Key info: {$r['snippet']}\n\n";
        }

        return trim($brief);
    }
}
