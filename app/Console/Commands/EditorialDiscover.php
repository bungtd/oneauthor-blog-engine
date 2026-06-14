<?php

namespace App\Console\Commands;

use App\Models\Blog;
use App\Models\Category;
use App\Models\EditorialTopicCandidate;
use Illuminate\Console\Command;

class EditorialDiscover extends Command
{
    protected $signature = 'editorial:discover {blog_key} {--days=7} {--limit=30}';
    protected $description = 'Discover useful editorial topic candidates';

    public function handle(): int
    {
        $blog = Blog::where('blog_key', $this->argument('blog_key'))->first();
        if (! $blog) { $this->error('Blog not found.'); return self::FAILURE; }

        $categories = Category::where('blog_id', $blog->id)->pluck('name', 'id');
        if ($categories->isEmpty()) { $this->error('No categories found.'); return self::FAILURE; }

        $limit = (int) $this->option('limit');
        $this->info("Discovering up to {$limit} topic candidates for {$blog->name}...");

        $topics = $this->buildTopics($blog, $categories, $limit);
        $created = 0;

        foreach ($topics as $t) {
            EditorialTopicCandidate::create([
                'blog_id' => $blog->id,
                'title' => $t['title'],
                'reader_problem' => $t['reader_problem'] ?? '',
                'search_intent' => $t['search_intent'] ?? '',
                'topic_angle' => $t['angle'] ?? '',
                'why_this_is_useful' => $t['why_useful'] ?? '',
                'risk_level' => $t['risk_level'] ?? 'low',
                'category_id' => $t['category_id'] ?? $categories->keys()->first(),
                'tags_json' => $t['tags'] ?? [],
                'usefulness_score' => $t['score'] ?? 85,
                'status' => 'candidate',
                'scheduled_for' => now()->addDays($created % max(1, (int) $this->option('days'))),
            ]);
            $this->line("  + {$t['title']}");
            $created++;
        }

        $this->info("Created {$created} topic candidates.");
        return self::SUCCESS;
    }

    protected function buildTopics(Blog $blog, $categories, int $limit): array
    {
        $catIds = $categories->keys()->toArray();

        $findCat = function (string $name) use ($catIds, $categories): int {
            foreach ($catIds as $id) {
                if (stripos($categories[$id] ?? '', $name) !== false) return $id;
            }
            return $catIds[0] ?? 1;
        };

        $topics = [
            [
                'title' => "What to Check First When One Room Feels Colder Than the Rest",
                'reader_problem' => "Homeowners notice temperature differences between rooms and want to find the cause before calling an HVAC technician.",
                'search_intent' => "Diagnose temperature imbalance between rooms in a house",
                'angle' => "A step-by-step troubleshooting guide that helps homeowners identify the most common and fixable causes of uneven room temperatures before spending money on HVAC service calls.",
                'why_useful' => "Saves readers money on unnecessary HVAC service calls and helps them understand home heating basics.",
                'risk_level' => "low",
                'category_id' => $findCat('HVAC'),
                'tags' => ['hvac', 'temperature', 'troubleshooting', 'energy saving'],
                'score' => 92,
            ],
            [
                'title' => "Before You Buy a Smart Thermostat, Check These HVAC Basics",
                'reader_problem' => "People buy smart thermostats expecting energy savings but may have underlying HVAC issues that make the savings impossible.",
                'search_intent' => "What to verify about HVAC system before installing smart thermostat",
                'angle' => "A practical pre-purchase checklist that helps homeowners avoid the common mistake of buying a smart thermostat for an inefficient system.",
                'why_useful' => "Prevents wasted money on gadgets that cannot deliver savings if the underlying system has problems.",
                'risk_level' => "low",
                'category_id' => $findCat('Smart Home'),
                'tags' => ['smart home', 'thermostat', 'hvac', 'energy saving', 'buying guide'],
                'score' => 90,
            ],
            [
                'title' => "How to Tell If a Draft Is a Window Problem or an Insulation Problem",
                'reader_problem' => "Homeowners feel drafts but cannot tell whether replacing windows or adding insulation is the right fix.",
                'search_intent' => "Differentiate window drafts from insulation problems",
                'angle' => "A diagnostic guide that walks through simple tests homeowners can do themselves to identify the real source of drafts.",
                'why_useful' => "Window replacement is expensive. Many drafts are insulation issues that cost much less to fix.",
                'risk_level' => "low",
                'category_id' => $findCat('Energy Saving'),
                'tags' => ['energy saving', 'windows', 'insulation', 'drafts', 'troubleshooting'],
                'score' => 91,
            ],
            [
                'title' => "The Home Maintenance Tasks People Skip That Eventually Become Expensive",
                'reader_problem' => "Homeowners neglect routine maintenance because the consequences are not immediately visible, then face large repair bills.",
                'search_intent' => "Most commonly skipped home maintenance tasks and their long-term costs",
                'angle' => "A prioritised checklist of maintenance tasks ordered by how expensive they become when ignored.",
                'why_useful' => "Helps homeowners understand the real cost of procrastination on maintenance with concrete examples.",
                'risk_level' => "low",
                'category_id' => $findCat('Home Maintenance'),
                'tags' => ['maintenance', 'checklist', 'cost saving', 'seasonal'],
                'score' => 88,
            ],
            [
                'title' => "What a Homeowner Should Know Before Calling a Roofer About a Leak",
                'reader_problem' => "Homeowners panic when they see water stains and call roofers without understanding what questions to ask first.",
                'search_intent' => "How to prepare before calling a roofing contractor about a leak",
                'angle' => "A homeowner-first guide to documenting and understanding a roof leak before contacting contractors.",
                'why_useful' => "Empowers homeowners to have informed conversations with contractors and avoid unnecessary full roof replacements.",
                'risk_level' => "medium",
                'category_id' => $findCat('Roofing'),
                'tags' => ['roofing', 'leak', 'contractor', 'cost', 'troubleshooting'],
                'score' => 87,
            ],
            [
                'title' => "How to Test Smoke Alarms Without Just Guessing",
                'reader_problem' => "Many homeowners press the test button and assume the alarm works, but real smoke detection may be failing.",
                'search_intent' => "Proper methods to test smoke alarm functionality beyond the test button",
                'angle' => "A practical guide to smoke alarm testing that goes beyond pressing the button, including when to replace units.",
                'why_useful' => "Home safety is critical and many homes have improperly maintained or positioned smoke alarms.",
                'risk_level' => "medium",
                'category_id' => $findCat('Home Safety'),
                'tags' => ['safety', 'smoke alarm', 'fire safety', 'testing', 'maintenance'],
                'score' => 89,
            ],
            [
                'title' => "Why Your Electricity Bill Went Up Even Though Your Usage Feels the Same",
                'reader_problem' => "Homeowners see higher bills without obvious changes in behavior and cannot identify the cause.",
                'search_intent' => "Reasons electricity bills increase without noticeable usage change",
                'angle' => "A diagnostic walkthrough of hidden electricity consumers that explains how to systematically investigate a bill increase.",
                'why_useful' => "Helps readers identify waste and avoid overpaying without buying expensive monitoring equipment first.",
                'risk_level' => "low",
                'category_id' => $findCat('Energy Saving'),
                'tags' => ['electricity', 'energy bill', 'troubleshooting', 'appliance', 'cost saving'],
                'score' => 88,
            ],
            [
                'title' => "How to Choose Roof Shingle Colors Without Regretting Them Later",
                'reader_problem' => "Homeowners pick shingle colors from small samples and regret the choice once the full roof is installed.",
                'search_intent' => "How to choose a roof shingle color that will look good long-term",
                'angle' => "A decision framework considering climate, home style, resale value, and long-term color fading.",
                'why_useful' => "Roof color is a 20+ year decision. Bad choices affect resale value and daily enjoyment of the home.",
                'risk_level' => "low",
                'category_id' => $findCat('Roofing'),
                'tags' => ['roofing', 'color', 'buying guide', 'home style', 'resale'],
                'score' => 86,
            ],
            [
                'title' => "A Practical 7-Day Plan to Find and Fix Wasted Electricity at Home",
                'reader_problem' => "People want to lower bills but feel overwhelmed by too many tips without knowing where to start.",
                'search_intent' => "Structured week-long plan to systematically reduce home electricity waste",
                'angle' => "A day-by-day action plan that prioritises the biggest electricity wasters first, with effort and cost estimates.",
                'why_useful' => "Gives readers an achievable, structured approach instead of an overwhelming list of random tips.",
                'risk_level' => "low",
                'category_id' => $findCat('Energy Saving'),
                'tags' => ['electricity', 'energy saving', 'action plan', 'cost saving'],
                'score' => 87,
            ],
            [
                'title' => "Before You Paint Interior Walls Yourself, Read This",
                'reader_problem' => "DIY painters make common mistakes that make the result look amateurish and require redoing.",
                'search_intent' => "Common DIY painting mistakes and how to avoid them",
                'angle' => "A guide focusing on the critical steps that separate a professional-looking paint job from an amateur one.",
                'why_useful' => "Painting is the most common DIY project and small mistakes are highly visible. Saves time and money.",
                'risk_level' => "low",
                'category_id' => $findCat('Remodeling'),
                'tags' => ['painting', 'diy', 'interior', 'beginner', 'remodeling'],
                'score' => 85,
            ],
        ];

        return array_slice($topics, 0, $limit);
    }
}
