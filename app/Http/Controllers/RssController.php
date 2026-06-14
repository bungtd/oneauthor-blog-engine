<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Services\BlogResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class RssController extends Controller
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
            ->with(['author', 'category'])
            ->orderBy('published_at', 'desc')
            ->limit(50)
            ->get();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">'."\n";
        $xml .= "  <channel>\n";
        $xml .= '    <title>'.e($blog->name)."</title>\n";
        $xml .= '    <link>'.e(url('/'))."</link>\n";
        $xml .= '    <description>'.e($blog->seoSettings->site_description ?? $blog->name)."</description>\n";
        $xml .= '    <language>'.e($blog->language)."</language>\n";
        $xml .= '    <atom:link href="'.e(route('rss')).'" rel="self" type="application/rss+xml"/>'."\n";

        foreach ($articles as $article) {
            $url = route('article.show', [
                'category_slug' => $article->category?->slug ?? 'uncategorized',
                'article_slug' => $article->slug,
            ]);

            $xml .= "    <item>\n";
            $xml .= '      <title>'.e($article->title)."</title>\n";
            $xml .= '      <link>'.e($url)."</link>\n";
            $xml .= '      <guid isPermaLink="true">'.e($url)."</guid>\n";
            $xml .= '      <description>'.e($article->excerpt ?? substr(strip_tags($article->content_html), 0, 300))."</description>\n";
            $xml .= '      <pubDate>'.($article->published_at ?? $article->created_at)->toRssString()."</pubDate>\n";
            if ($article->category) {
                $xml .= '      <category>'.e($article->category->name)."</category>\n";
            }
            $xml .= "    </item>\n";
        }

        $xml .= "  </channel>\n";
        $xml .= '</rss>';

        return Response::make($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }
}
