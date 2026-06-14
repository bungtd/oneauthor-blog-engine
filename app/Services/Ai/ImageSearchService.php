<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;

/**
 * Searches for relevant images to use as article covers or inline images.
 * Uses Unsplash and Pexels free APIs, with fallback to DuckDuckGo image search.
 */
class ImageSearchService
{
    /**
     * Search for images related to the topic.
     * Returns array of [url, alt_text, source_url, width, height, credit].
     */
    public function search(string $query, int $limit = 3): array
    {
        $results = [];

        // Try Pexels first (free, generous API)
        $pexels = $this->searchPexels($query, $limit);
        $results = array_merge($results, $pexels);

        // Fallback: DuckDuckGo image search
        if (empty($results)) {
            $ddg = $this->searchDuckDuckGoImages($query, $limit);
            $results = array_merge($results, $ddg);
        }

        return array_slice($results, 0, $limit);
    }

    /**
     * Search Pexels API (free, no key needed for basic use).
     */
    protected function searchPexels(string $query, int $limit): array
    {
        $apiKey = config('services.pexels.api_key');
        if (empty($apiKey)) return [];

        try {
            $response = Http::timeout(10)
                ->withHeaders(['Authorization' => $apiKey])
                ->get('https://api.pexels.com/v1/search', [
                    'query' => $query,
                    'per_page' => $limit,
                    'orientation' => 'landscape',
                    'size' => 'medium',
                ]);

            if (! $response->successful()) return [];

            $photos = $response->json('photos') ?? [];
            $results = [];

            foreach ($photos as $photo) {
                $results[] = [
                    'url' => $photo['src']['large'] ?? $photo['src']['medium'] ?? '',
                    'alt_text' => $query . ' - ' . ($photo['alt'] ?? 'article image'),
                    'source_url' => $photo['url'] ?? '',
                    'width' => $photo['width'] ?? 800,
                    'height' => $photo['height'] ?? 500,
                    'credit' => $photo['photographer'] ?? 'Pexels',
                ];
            }

            return $results;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Search DuckDuckGo Images.
     */
    protected function searchDuckDuckGoImages(string $query, int $limit): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; OneAuthorBot/1.0)'])
                ->get('https://duckduckgo.com/', [
                    'q' => $query,
                    'iax' => 'images',
                    'ia' => 'images',
                ]);

            if (! $response->successful()) return [];

            $html = $response->body();

            // Extract image URLs from vqd token approach
            preg_match_all('/"image":"(https?:\/\/[^"]+)"/', $html, $matches);
            $results = [];
            $urls = array_unique($matches[1] ?? []);

            foreach ($urls as $i => $url) {
                if ($i >= $limit) break;
                $url = stripslashes($url);
                $results[] = [
                    'url' => $url,
                    'alt_text' => $query . ' image',
                    'source_url' => '',
                    'credit' => 'Web search',
                ];
            }

            return $results;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Build an image query optimized for finding editorial article images.
     */
    public function buildImageQuery(string $title, string $category): string
    {
        // Strip common words and keep key nouns
        $clean = preg_replace('/\b(how|to|the|a|an|in|on|at|for|with|and|or|your|guide|tips|best|top)\b/i', '', $title);
        $clean = trim(preg_replace('/\s+/', ' ', $clean));

        return $clean . ' ' . $category;
    }
}
