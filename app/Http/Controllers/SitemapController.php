<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Services\BlogResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class SitemapController extends Controller
{
    protected BlogResolver $blogResolver;

    public function __construct(BlogResolver $blogResolver)
    {
        $this->blogResolver = $blogResolver;
    }

    public function index(Request $request)
    {
        $blog = $this->blogResolver->currentOrFail();

        $articles = Article::where('blog_id', $blog->id)
            ->where('status', 'published')
            ->with('category')
            ->orderBy('published_at', 'desc')
            ->get();

        $categories = Category::where('blog_id', $blog->id)
            ->where('is_visible', true)
            ->get();

        $pages = Page::where('blog_id', $blog->id)
            ->where('status', 'published')
            ->get();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        // Homepage
        $xml .= "  <url>\n";
        $xml .= '    <loc>'.e(url('/'))."</loc>\n";
        $xml .= '    <changefreq>daily</changefreq>'."\n";
        $xml .= '    <priority>1.0</priority>'."\n";
        $xml .= "  </url>\n";

        // Categories
        foreach ($categories as $cat) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>'.e(route('category.show', $cat->slug))."</loc>\n";
            $xml .= '    <changefreq>weekly</changefreq>'."\n";
            $xml .= '    <priority>0.7</priority>'."\n";
            $xml .= "  </url>\n";
        }

        // Articles
        foreach ($articles as $article) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>'.e(route('article.show', [
                'category_slug' => $article->category?->slug ?? 'uncategorized',
                'article_slug' => $article->slug,
            ]))."</loc>\n";
            $xml .= '    <lastmod>'.($article->updated_at ?? $article->published_at)->toAtomString()."</lastmod>\n";
            $xml .= '    <changefreq>monthly</changefreq>'."\n";
            $xml .= '    <priority>0.8</priority>'."\n";
            $xml .= "  </url>\n";
        }

        // Pages
        foreach ($pages as $page) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>'.e(url('/'.$page->slug))."</loc>\n";
            $xml .= '    <lastmod>'.$page->updated_at->toAtomString()."</lastmod>\n";
            $xml .= '    <changefreq>monthly</changefreq>'."\n";
            $xml .= '    <priority>0.5</priority>'."\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';

        return Response::make($xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(Request $request)
    {
        $sitemapUrl = url('/sitemap.xml');
        $content = "User-agent: *\nAllow: /\nSitemap: {$sitemapUrl}\n";

        return Response::make($content, 200, ['Content-Type' => 'text/plain']);
    }
}
