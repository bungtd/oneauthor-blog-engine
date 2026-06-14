<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="font-family: system-ui, -apple-system, sans-serif; background: #f9f9f9; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">

        {{-- Header --}}
        <div style="background: #4A7C59; padding: 32px 24px; text-align: center;">
            <h1 style="color: #ffffff; margin: 0; font-size: 24px; font-weight: 700;">
                {{ $blog->name }}
            </h1>
            <p style="color: rgba(255,255,255,0.85); margin: 8px 0 0; font-size: 14px;">
                {{ $period === 'weekly' ? 'Your Weekly Digest' : 'Your Daily Digest' }}
            </p>
        </div>

        {{-- Body --}}
        <div style="padding: 24px;">

            <p style="font-size: 15px; color: #444; margin: 0 0 20px;">
                Here are the latest articles from {{ $blog->name }}:
            </p>

            @foreach($articles as $article)
            <div style="border-bottom: 1px solid #eee; padding: 16px 0; margin: 0;">
                <a href="{{ route('article.show', [$article->category->slug, $article->slug]) }}"
                   style="font-size: 16px; font-weight: 600; color: #2F6F5E; text-decoration: none; display: block; margin-bottom: 4px;">
                    {{ $article->title }}
                </a>
                <p style="font-size: 13px; color: #888; margin: 4px 0 0;">
                    {{ $article->published_at->format('M j, Y') }} · {{ $article->category->name ?? '' }}
                </p>
                <p style="font-size: 14px; color: #555; margin: 6px 0 0; line-height: 1.5;">
                    {{ \Illuminate\Support\Str::limit($article->excerpt ?? strip_tags($article->content_html), 150) }}
                </p>
            </div>
            @endforeach

            <div style="margin-top: 24px; text-align: center;">
                <a href="{{ route('home') }}"
                   style="display: inline-block; background: #4A7C59; color: #ffffff; padding: 12px 28px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 14px;">
                    View All Articles
                </a>
            </div>

            <p style="font-size: 12px; color: #aaa; margin: 24px 0 0; text-align: center; line-height: 1.6;">
                You're receiving this because you subscribed to {{ $blog->name }}.<br>
                <a href="{{ $unsubscribeUrl }}" style="color: #aaa;">Unsubscribe</a>
            </p>
        </div>
    </div>
</body>
</html>
