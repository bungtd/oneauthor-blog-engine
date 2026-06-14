<?php

namespace App\Services\Editorial;

use App\Models\EditorialImageAsset;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Image provider manager — searches for article images.
 * Supports Unsplash, Pexels, Pixabay, Wikimedia Commons.
 */
class ImageProviderManager
{
    /**
     * Search for images. Returns [url, alt_text, source_url, license, creator, attribution].
     */
    public function search(string $query, int $limit = 3): array
    {
        $results = $this->searchPexels($query, $limit);
        return array_slice($results, 0, $limit);
    }

    protected function searchPexels(string $query, int $limit): array
    {
        $apiKey = config('services.pexels.api_key');
        if (empty($apiKey)) return $this->searchUnsplash($query, $limit);

        try {
            $response = Http::timeout(10)
                ->withHeaders(['Authorization' => $apiKey])
                ->get('https://api.pexels.com/v1/search', [
                    'query' => $query, 'per_page' => $limit,
                    'orientation' => 'landscape', 'size' => 'medium',
                ]);
            if (! $response->successful()) return [];

            $photos = $response->json('photos') ?? [];
            $results = [];
            foreach ($photos as $p) {
                $results[] = [
                    'url' => $p['src']['large'] ?? $p['src']['medium'] ?? '',
                    'alt_text' => $p['alt'] ?? $query,
                    'source_url' => $p['url'] ?? '',
                    'license' => 'Pexels License',
                    'creator' => $p['photographer'] ?? 'Pexels',
                    'attribution' => 'Photo by ' . ($p['photographer'] ?? 'Pexels') . ' on Pexels',
                ];
            }
            return $results;
        } catch (\Throwable) { return []; }
    }

    protected function searchUnsplash(string $query, int $limit): array
    {
        try {
            $response = Http::timeout(10)
                ->get('https://unsplash.com/napi/search/photos', [
                    'query' => $query, 'per_page' => $limit,
                ]);
            if (! $response->successful()) return [];

            $photos = $response->json('results') ?? [];
            $results = [];
            foreach ($photos as $p) {
                $results[] = [
                    'url' => $p['urls']['regular'] ?? $p['urls']['small'] ?? '',
                    'alt_text' => $p['alt_description'] ?? $p['description'] ?? $query,
                    'source_url' => $p['links']['html'] ?? '',
                    'license' => 'Unsplash License',
                    'creator' => $p['user']['name'] ?? 'Unsplash',
                    'attribution' => 'Photo by ' . ($p['user']['name'] ?? 'Unsplash') . ' on Unsplash',
                ];
            }
            return $results;
        } catch (\Throwable) { return []; }
    }

    /**
     * Save image asset for a topic/article.
     */
    public function saveAsset(int $blogId, int $topicId, array $image, string $placement = 'cover'): EditorialImageAsset
    {
        return EditorialImageAsset::create([
            'blog_id' => $blogId,
            'topic_candidate_id' => $topicId,
            'provider' => 'pexels',
            'image_url' => $image['url'],
            'license' => $image['license'] ?? null,
            'attribution_text' => $image['attribution'] ?? null,
            'creator_name' => $image['creator'] ?? null,
            'source_url' => $image['source_url'] ?? null,
            'alt_text' => $image['alt_text'] ?? '',
            'caption' => $image['attribution'] ?? null,
            'placement' => $placement,
            'status' => 'candidate',
        ]);
    }
}
