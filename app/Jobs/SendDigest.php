<?php

namespace App\Jobs;

use App\Mail\DailyDigest;
use App\Models\Blog;
use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

class SendDigest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Blog $blog,
        public Subscriber $subscriber,
        public Collection $articles,
        public string $period = 'daily',
    ) {}

    public function handle(): void
    {
        Mail::to($this->subscriber->email)
            ->send(new DailyDigest(
                $this->blog,
                $this->subscriber,
                $this->articles,
                $this->period,
            ));
    }
}
