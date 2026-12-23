<?php

namespace Database\Seeders;

use App\Enums\BillingCycle;
use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\FinanceCategory;
use App\Models\Note;
use App\Models\NoteCategory;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\Tag;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Local-only dummy data for exploring the app.
 *
 * The seeder creates one verified demo account and refuses to touch the
 * database if that account already exists, so it never duplicates or
 * overwrites existing records.
 */
class DemoDataSeeder extends Seeder
{
    public const DEMO_EMAIL = 'demo@dayflow.test';

    public const DEMO_PASSWORD = 'password';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Demo data seeding is disabled outside local and testing environments.');

            return;
        }

        DB::transaction(function (): void {
            $user = User::firstOrCreate(
                ['email' => self::DEMO_EMAIL],
                [
                    'name' => 'Raka Pratama',
                    'password' => self::DEMO_PASSWORD,
                ],
            );

            if (! $user->wasRecentlyCreated) {
                $this->command?->info('Demo data already exists for '.self::DEMO_EMAIL.'; nothing was changed.');

                return;
            }

            $user->forceFill(['email_verified_at' => now()])->save();

            $this->seedFinance($user);
            $this->seedKnowledge($user);
            $this->seedProjects($user);
            $this->seedSubscriptions($user);
        });
    }

    private function seedFinance(User $user): void
    {
        $today = Carbon::today();
        $categories = [];

        foreach (['Salary', 'Side Freelance', 'Investments'] as $name) {
            $categories[$name] = FinanceCategory::create([
                'user_id' => $user->id,
                'name' => $name,
                'type' => TransactionType::Income,
            ]);
        }

        foreach (['Food & Dining', 'Transport', 'Housing', 'Utilities', 'Entertainment', 'Health', 'Shopping', 'Education'] as $name) {
            $categories[$name] = FinanceCategory::create([
                'user_id' => $user->id,
                'name' => $name,
                'type' => TransactionType::Expense,
            ]);
        }

        $monthDate = static function (Carbon $month, int $day) use ($today): ?Carbon {
            $date = $month->copy()->day(min($day, $month->daysInMonth))->startOfDay();

            return $date->gt($today) ? null : $date;
        };

        $addTransaction = static function (string $category, TransactionType $type, int $amount, Carbon $date, string $description) use ($user, $categories): void {
            Transaction::create([
                'user_id' => $user->id,
                'finance_category_id' => $categories[$category]->id,
                'type' => $type,
                'amount' => number_format($amount, 2, '.', ''),
                'occurred_on' => $date->toDateString(),
                'description' => $description,
            ]);
        };

        $freelanceAmounts = [0 => 2750000, 1 => 2750000, 2 => 2000000, 3 => 3250000, 4 => 1500000, 5 => 2750000];
        $dividendAmounts = [0 => 425000, 1 => 450000, 2 => 420000, 3 => 395000, 4 => 375000, 5 => 350000];

        for ($monthsAgo = 5; $monthsAgo >= 0; $monthsAgo--) {
            $month = $today->copy()->startOfMonth()->subMonths($monthsAgo);
            $variance = ($monthsAgo % 3) * 25000;

            $incomeItems = [
                ['Salary', 12500000, 1, 'Monthly salary'],
                ['Side Freelance', $freelanceAmounts[$monthsAgo], 6, 'Freelance project milestone'],
                ['Investments', $dividendAmounts[$monthsAgo], 12, 'Mutual fund dividend'],
            ];

            foreach ($incomeItems as [$category, $amount, $day, $description]) {
                $date = $monthDate($month, $day);

                if ($date !== null) {
                    $addTransaction($category, TransactionType::Income, $amount, $date, $description);
                }
            }

            $expenseItems = [
                ['Housing', 3500000, 1, 'Monthly rent'],
                ['Utilities', 650000 + $variance, 5, 'Electricity & water'],
                ['Utilities', 400000, 8, 'Home internet'],
                ['Utilities', 150000, 10, 'Mobile data plan'],
                ['Food & Dining', 850000 + $variance, 4, 'Weekly groceries'],
                ['Food & Dining', 900000 + $variance, 11, 'Weekly groceries'],
                ['Food & Dining', 875000 + $variance, 18, 'Weekly groceries'],
                ['Food & Dining', 95000, 7, 'Coffee with friends'],
                ['Food & Dining', 60000, 13, 'Lunch near office'],
                ['Food & Dining', 320000, 20, 'Weekend dinner'],
                ['Transport', 450000 + $variance, 3, 'Fuel'],
                ['Transport', 175000, 9, 'Ride-hailing trips'],
                ['Transport', 200000, 15, 'Commuter train pass'],
                ['Transport', 60000, 19, 'Parking'],
                ['Entertainment', 110000, 9, 'Cinema tickets'],
                ['Entertainment', 250000, 16, 'Game top-up'],
                ['Entertainment', 450000, 21, 'Concert tickets'],
                ['Health', 185000, 10, 'Vitamins & supplements'],
                ['Shopping', 180000, 17, 'Household supplies'],
                ['Shopping', 650000 + $variance, 14, 'New running shoes'],
                ['Education', 299000, 16, 'Online course subscription'],
                ['Education', 185000, 12, 'Programming book'],
            ];

            if ($monthsAgo % 3 === 0) {
                $expenseItems[] = ['Health', 350000, 20, 'Dentist checkup'];
            }

            foreach ($expenseItems as [$category, $amount, $day, $description]) {
                $date = $monthDate($month, $day);

                if ($date !== null) {
                    $addTransaction($category, TransactionType::Expense, $amount, $date, $description);
                }
            }
        }

        $periodStart = $today->copy()->startOfMonth()->toDateString();

        $budgets = [
            [null, 12000000],
            ['Food & Dining', 3200000],
            ['Transport', 1200000],
            ['Utilities', 1500000],
            ['Entertainment', 900000],
            ['Shopping', 700000],
        ];

        foreach ($budgets as [$category, $amount]) {
            Budget::create([
                'user_id' => $user->id,
                'finance_category_id' => $category === null ? null : $categories[$category]->id,
                'period_start' => $periodStart,
                'amount' => number_format($amount, 2, '.', ''),
            ]);
        }
    }

    private function seedKnowledge(User $user): void
    {
        $today = Carbon::today();
        $categories = [];

        foreach (['Ideas', 'Learning', 'Personal', 'Work', 'Reading'] as $name) {
            $categories[$name] = NoteCategory::create([
                'user_id' => $user->id,
                'name' => $name,
            ]);
        }

        $tags = [];

        foreach (['laravel', 'design', 'productivity', 'finance', 'health', 'reading', 'ideas', 'travel'] as $name) {
            $tags[$name] = Tag::create([
                'user_id' => $user->id,
                'name' => $name,
            ]);
        }

        $notes = [
            [
                'title' => 'Dayflow product ideas',
                'category' => 'Ideas',
                'tags' => ['ideas', 'productivity'],
                'is_pinned' => true,
                'bookmarked_url' => null,
                'days_ago' => 1,
                'body' => "A few directions worth exploring for Dayflow:\n\n- Weekly review page that combines finance, tasks, and notes.\n- Quick-capture inbox with a keyboard shortcut.\n- Reminder digest for subscriptions due in the next seven days.\n\nKeep the core simple: one owner, clear modules, and zero clutter.",
            ],
            [
                'title' => 'Laravel conventions cheat sheet',
                'category' => 'Learning',
                'tags' => ['laravel'],
                'is_pinned' => true,
                'bookmarked_url' => 'https://laravel.com/docs',
                'days_ago' => 3,
                'body' => "Keep controllers thin, move validation into Form Requests, and authorize every user-owned record through policies.\n\nFor money, convert to integer minor units before doing arithmetic so rounding never drifts.",
            ],
            [
                'title' => 'December budget review',
                'category' => 'Personal',
                'tags' => ['finance', 'productivity'],
                'is_pinned' => false,
                'bookmarked_url' => null,
                'days_ago' => 2,
                'body' => "What went well:\n- Groceries stayed close to plan.\n- Freelance income covered the extra shopping.\n\nWhat to adjust next month:\n- Lower the shopping budget or wait a month before buying gear.\n- Review subscriptions before the yearly renewals arrive.",
            ],
            [
                'title' => 'Weekly review checklist',
                'category' => 'Work',
                'tags' => ['productivity'],
                'is_pinned' => false,
                'bookmarked_url' => null,
                'days_ago' => 5,
                'body' => "1. Clear the inbox and capture loose notes.\n2. Review open tasks and pick the three most important for next week.\n3. Check transactions and budgets.\n4. Confirm upcoming subscription payments.\n5. Write a short reflection.",
            ],
            [
                'title' => 'Books to read next year',
                'category' => 'Reading',
                'tags' => ['reading', 'ideas'],
                'is_pinned' => false,
                'bookmarked_url' => 'https://www.goodreads.com',
                'days_ago' => 7,
                'body' => "- Deep Work by Cal Newport\n- The Design of Everyday Things by Don Norman\n- Refactoring UI by Adam Wathan and Steve Schoger\n- Atomic Habits by James Clear",
            ],
            [
                'title' => 'Yogyakarta trip plan',
                'category' => 'Personal',
                'tags' => ['travel'],
                'is_pinned' => false,
                'bookmarked_url' => 'https://www.indonesia.travel/gb/en/destinations/java/yogyakarta',
                'days_ago' => 9,
                'body' => "Long weekend in Yogyakarta:\n\n- Stay around Prawirotaman so breakfast and coffee are walkable.\n- Day 1: Taman Sari and Malioboro in the evening.\n- Day 2: Borobudur sunrise, then a slow afternoon.\n- Day 3: Prambanan and a quiet dinner before the train home.",
            ],
            [
                'title' => 'Home office upgrade notes',
                'category' => 'Personal',
                'tags' => ['design', 'ideas'],
                'is_pinned' => false,
                'bookmarked_url' => null,
                'days_ago' => 12,
                'body' => "Measurements: desk should be at least 140 cm wide with room for a monitor arm.\n\nLighting matters more than decoration: put a warm lamp on the left side and keep the background simple for calls.",
            ],
            [
                'title' => 'Eloquent performance tips',
                'category' => 'Learning',
                'tags' => ['laravel'],
                'is_pinned' => false,
                'bookmarked_url' => 'https://laravel.com/docs/eloquent-relationships#eager-loading',
                'days_ago' => 15,
                'body' => "- Eager load relationships used in lists to avoid N+1 queries.\n- Select only the columns you need for dashboards.\n- Use withCount instead of loading full relations when only totals are shown.",
            ],
            [
                'title' => 'Simple health routine',
                'category' => 'Personal',
                'tags' => ['health'],
                'is_pinned' => false,
                'bookmarked_url' => null,
                'days_ago' => 20,
                'body' => "Morning: stretch for ten minutes and drink a glass of water before coffee.\n\nEvening: walk for twenty minutes after dinner and keep screens off thirty minutes before bed.",
            ],
            [
                'title' => 'Design inspiration board',
                'category' => 'Ideas',
                'tags' => ['design'],
                'is_pinned' => false,
                'bookmarked_url' => 'https://www.awwwards.com',
                'days_ago' => 25,
                'body' => "Calm interfaces that feel personal:\n\n- Generous whitespace and one clear accent color.\n- Thin borders instead of heavy shadows.\n- Small, purposeful icons next to labels.\n- Numbers presented plainly with enough context.",
            ],
        ];

        foreach ($notes as $noteData) {
            $note = Note::create([
                'user_id' => $user->id,
                'note_category_id' => $categories[$noteData['category']]->id,
                'title' => $noteData['title'],
                'body' => $noteData['body'],
                'bookmarked_url' => $noteData['bookmarked_url'],
                'is_pinned' => $noteData['is_pinned'],
            ]);

            $note->tags()->attach(array_map(fn (string $name): int => $tags[$name]->id, $noteData['tags']));

            $timestamp = $today->copy()->subDays($noteData['days_ago'])->setTime(9, 30);
            $note->timestamps = false;
            $note->forceFill([
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])->save();
            $note->timestamps = true;
        }
    }

    private function seedProjects(User $user): void
    {
        $today = Carbon::today();

        $projects = [
            [
                'title' => 'Personal Website Revamp',
                'description' => 'Refresh the portfolio with a cleaner case study layout and faster page loads.',
                'status' => ProjectStatus::Active,
                'deadline_in_days' => 21,
                'tasks' => [
                    ['title' => 'Audit current content', 'status' => TaskStatus::Done, 'priority' => TaskPriority::High, 'due_in_days' => -10],
                    ['title' => 'Design new landing page', 'status' => TaskStatus::Done, 'priority' => TaskPriority::High, 'due_in_days' => -4],
                    ['title' => 'Build responsive layout', 'status' => TaskStatus::InProgress, 'priority' => TaskPriority::High, 'due_in_days' => 2],
                    ['title' => 'Write case study copy', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::Medium, 'due_in_days' => 0],
                    ['title' => 'Set up analytics', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::Low, 'due_in_days' => 6],
                    ['title' => 'Launch checklist review', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::Medium, 'due_in_days' => 12],
                ],
            ],
            [
                'title' => 'Home Office Upgrade',
                'description' => 'Build a comfortable workspace for focused work and video calls.',
                'status' => ProjectStatus::Active,
                'deadline_in_days' => 40,
                'tasks' => [
                    ['title' => 'Measure desk area', 'status' => TaskStatus::Done, 'priority' => TaskPriority::Low, 'due_in_days' => -8],
                    ['title' => 'Order standing desk', 'status' => TaskStatus::InProgress, 'priority' => TaskPriority::High, 'due_in_days' => 1],
                    ['title' => 'Set up cable management', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::Medium, 'due_in_days' => 5],
                    ['title' => 'Buy ergonomic chair', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::High, 'due_in_days' => 14],
                ],
            ],
            [
                'title' => 'Learn Laravel Advanced',
                'description' => 'Deepen understanding of queues, service container, and package development.',
                'status' => ProjectStatus::Active,
                'deadline_in_days' => 60,
                'tasks' => [
                    ['title' => 'Complete queue & jobs module', 'status' => TaskStatus::Done, 'priority' => TaskPriority::Medium, 'due_in_days' => -6],
                    ['title' => 'Practice service container bindings', 'status' => TaskStatus::InProgress, 'priority' => TaskPriority::Medium, 'due_in_days' => 3],
                    ['title' => 'Build a small package', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::Low, 'due_in_days' => 25],
                ],
            ],
            [
                'title' => '2027 Budget Planning',
                'description' => 'Set savings targets and monthly spending limits for next year.',
                'status' => ProjectStatus::Planned,
                'deadline_in_days' => 10,
                'tasks' => [
                    ['title' => 'Gather last 6 months spending', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::High, 'due_in_days' => 0],
                    ['title' => 'Draft savings targets', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::Medium, 'due_in_days' => 4],
                    ['title' => 'Review subscriptions list', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::Low, 'due_in_days' => 4],
                ],
            ],
            [
                'title' => 'Year-End Decluttering',
                'description' => 'Clear out unused items from the wardrobe and digital files.',
                'status' => ProjectStatus::Completed,
                'deadline_in_days' => -5,
                'tasks' => [
                    ['title' => 'Clean out wardrobe', 'status' => TaskStatus::Done, 'priority' => TaskPriority::Medium, 'due_in_days' => -12],
                    ['title' => 'Organize digital files', 'status' => TaskStatus::Done, 'priority' => TaskPriority::Low, 'due_in_days' => -8],
                ],
            ],
            [
                'title' => 'Yogyakarta Trip',
                'description' => 'Plan a relaxed long weekend trip with trains, food, and a few heritage sites.',
                'status' => ProjectStatus::Planned,
                'deadline_in_days' => 30,
                'tasks' => [
                    ['title' => 'Book train tickets', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::High, 'due_in_days' => 2],
                    ['title' => 'Compare accommodation options', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::Medium, 'due_in_days' => 7],
                    ['title' => 'Create packing list', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::Low, 'due_in_days' => 20],
                ],
            ],
        ];

        foreach ($projects as $projectData) {
            $project = Project::create([
                'user_id' => $user->id,
                'title' => $projectData['title'],
                'description' => $projectData['description'],
                'status' => $projectData['status'],
                'deadline' => $today->copy()->addDays($projectData['deadline_in_days'])->toDateString(),
            ]);

            foreach ($projectData['tasks'] as $taskData) {
                Task::create([
                    'user_id' => $user->id,
                    'project_id' => $project->id,
                    'title' => $taskData['title'],
                    'status' => $taskData['status'],
                    'priority' => $taskData['priority'],
                    'due_on' => $today->copy()->addDays($taskData['due_in_days'])->toDateString(),
                ]);
            }
        }
    }

    private function seedSubscriptions(User $user): void
    {
        $today = Carbon::today();

        $subscriptions = [
            ['name' => 'Netflix Premium', 'price' => 186000, 'billing_cycle' => BillingCycle::Monthly, 'next_payment_in_days' => 2, 'category' => 'Entertainment', 'is_active' => true],
            ['name' => 'Spotify Family', 'price' => 86900, 'billing_cycle' => BillingCycle::Monthly, 'next_payment_in_days' => 1, 'category' => 'Entertainment', 'is_active' => true],
            ['name' => 'iCloud+ 200 GB', 'price' => 49000, 'billing_cycle' => BillingCycle::Monthly, 'next_payment_in_days' => 4, 'category' => 'Storage', 'is_active' => true],
            ['name' => 'Canva Pro', 'price' => 149000, 'billing_cycle' => BillingCycle::Monthly, 'next_payment_in_days' => 6, 'category' => 'Design', 'is_active' => true],
            ['name' => 'Notion Plus', 'price' => 145000, 'billing_cycle' => BillingCycle::Monthly, 'next_payment_in_days' => 12, 'category' => 'Productivity', 'is_active' => true],
            ['name' => 'Adobe Photography Plan', 'price' => 319000, 'billing_cycle' => BillingCycle::Monthly, 'next_payment_in_days' => 20, 'category' => 'Design', 'is_active' => true],
            ['name' => 'Domain pribadi .id', 'price' => 250000, 'billing_cycle' => BillingCycle::Yearly, 'next_payment_in_days' => 75, 'category' => 'Web', 'is_active' => true],
            ['name' => 'Majalah Tempo Digital', 'price' => 79000, 'billing_cycle' => BillingCycle::Monthly, 'next_payment_in_days' => 9, 'category' => 'Reading', 'is_active' => false],
        ];

        foreach ($subscriptions as $subscriptionData) {
            Subscription::create([
                'user_id' => $user->id,
                'name' => $subscriptionData['name'],
                'price' => number_format($subscriptionData['price'], 2, '.', ''),
                'billing_cycle' => $subscriptionData['billing_cycle'],
                'next_payment_on' => $today->copy()->addDays($subscriptionData['next_payment_in_days'])->toDateString(),
                'category' => $subscriptionData['category'],
                'is_active' => $subscriptionData['is_active'],
            ]);
        }
    }
}
