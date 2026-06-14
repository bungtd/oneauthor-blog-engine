<?php

namespace App\Mail;

use App\Models\Blog;
use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class DailyDigest extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Blog $blog,
        public Subscriber $subscriber,
        public Collection $articles,
        public string $period = 'daily',
    ) {}

    public function envelope(): Envelope
    {
        $label = $this->period === 'weekly' ? 'Weekly' : 'Daily';
        $subject = "{$label} Digest — {$this->blog->name}";

        return new Envelope(
            to: $this->subscriber->email,
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.digest',
            with: [
                'blog' => $this->blog,
                'subscriber' => $this->subscriber,
                'articles' => $this->articles,
                'period' => $this->period,
                'unsubscribeUrl' => route('unsubscribe', ['token' => $this->subscriber->token]),
            ],
        );
    }
}
