<?php

namespace Database\Seeders;

use App\Actions\Tickets\AddTicketComment;
use App\Actions\Tickets\AssignTicket;
use App\Actions\Tickets\ChangeTicketPriority;
use App\Actions\Tickets\ChangeTicketStatus;
use App\Actions\Tickets\CloseStaleResolvedTickets;
use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\ReopenTicket;
use App\Actions\Users\DeactivateUser;
use App\Enums\Locale;
use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Demo people and about 60 tickets with a realistic history, for DEMO_MODE.
 *
 * Instead of inserting finished rows, it replays 45 days of helpdesk work through the real
 * actions with the clock moved to each moment, so references, SLA deadlines, first responses,
 * resolved/closed times, the audit timeline and the nightly auto-close are all genuine.
 * Notifications are faked while seeding (nobody is emailed). The output is deterministic.
 */
class DemoSeeder extends Seeder
{
    private const RANDOM_SEED = 20261214;

    private const DAYS_OF_HISTORY = 45;

    private const TICKET_COUNT = 60;

    /** @var array<int, Ticket> */
    private array $tickets = [];

    /** @var list<array{at: CarbonImmutable, seq: int, run: Closure(): void}> */
    private array $events = [];

    public function run(): void
    {
        /** @var array<string, string> $accounts */
        $accounts = config('app.demo_accounts');

        if (User::query()->where('email', $accounts['admin'])->exists()) {
            $this->command?->warn('Demo data is already present: skipped.');

            return;
        }

        mt_srand(self::RANDOM_SEED);

        $previousNow = Carbon::getTestNow();
        $notifications = Notification::getFacadeRoot();
        Notification::fake();

        $end = CarbonImmutable::now();
        $start = $end->subDays(self::DAYS_OF_HISTORY)->startOfDay();

        try {
            $this->travelTo($start->subDays(30));
            $people = $this->createPeople($accounts);

            $this->planTickets($people, $start, $end);
            $this->planNightlyAutoClose($start, $end);

            usort($this->events, fn (array $a, array $b) => [$a['at']->getTimestamp(), $a['seq']] <=> [$b['at']->getTimestamp(), $b['seq']]);

            foreach ($this->events as $event) {
                $this->travelTo($event['at']);
                ($event['run'])();
            }

            // Someone who left the company: deactivated, with their tickets and history kept.
            $this->travelTo($end->subDay());
            app(DeactivateUser::class)->handle($people['admin'], $people['leaver']);
        } finally {
            Carbon::setTestNow($previousNow);
            CarbonImmutable::setTestNow($previousNow);
            Notification::swap($notifications);
        }

        $this->command?->info(sprintf('Demo data: %d users, %d tickets.', User::count(), Ticket::count()));
    }

    /**
     * @param  array<string, string>  $accounts
     * @return array{admin: User, agents: list<User>, requesters: list<User>, arabicRequesters: list<User>, leaver: User}
     */
    private function createPeople(array $accounts): array
    {
        $it = Department::query()->where('name_en', 'Information Technology')->first();
        $hr = Department::query()->where('name_en', 'Human Resources')->first();
        $finance = Department::query()->where('name_en', 'Finance')->first();

        $admin = $this->person('عبدالله الحربي', $accounts['admin'], Role::Admin, Locale::Arabic, $it);

        $agents = [
            $this->person('سارة القحطاني', $accounts['agent'], Role::Agent, Locale::Arabic, $it),
            $this->person('Daniel Brooks', 'daniel.brooks@helpdesk.test', Role::Agent, Locale::English, $it),
            $this->person('خالد الدوسري', 'khalid.aldossari@helpdesk.test', Role::Agent, Locale::Arabic, $it),
        ];

        $requesters = [
            $this->person('نورة العتيبي', $accounts['requester'], Role::Requester, Locale::Arabic, $hr),
            $this->person('محمد الشمري', 'mohammed.alshammari@helpdesk.test', Role::Requester, Locale::Arabic, $finance),
            $this->person('Emily Carter', 'emily.carter@helpdesk.test', Role::Requester, Locale::English, $hr),
            $this->person('فهد الزهراني', 'fahad.alzahrani@helpdesk.test', Role::Requester, Locale::Arabic, $finance),
            $this->person('ريم السبيعي', 'reem.alsubaie@helpdesk.test', Role::Requester, Locale::Arabic, $hr),
            $this->person('James Wilson', 'james.wilson@helpdesk.test', Role::Requester, Locale::English, $finance),
            $this->person('هند المطيري', 'hind.almutairi@helpdesk.test', Role::Requester, Locale::Arabic, $it),
            $this->person('عبدالرحمن القرني', 'abdulrahman.alqarni@helpdesk.test', Role::Requester, Locale::Arabic, $finance),
            $this->person('Priya Sharma', 'priya.sharma@helpdesk.test', Role::Requester, Locale::English, $hr),
            $this->person('سلطان العنزي', 'sultan.alanazi@helpdesk.test', Role::Requester, Locale::Arabic, $finance),
        ];

        return [
            'admin' => $admin,
            'agents' => $agents,
            'requesters' => $requesters,
            'arabicRequesters' => array_values(array_filter($requesters, fn (User $user) => $user->locale === Locale::Arabic)),
            'leaver' => $requesters[9],
        ];
    }

    private function person(string $name, string $email, Role $role, Locale $locale, ?Department $department): User
    {
        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => config('app.demo_password') ?: Str::random(40),
        ]);
        $user->forceFill([
            'email_verified_at' => now(),
            'locale' => $locale,
            'department_id' => $department?->id,
            'is_active' => true,
        ])->save();
        $user->assignPrimaryRole($role);

        return $user;
    }

    /**
     * @param  array{admin: User, agents: list<User>, requesters: list<User>, arabicRequesters: list<User>, leaver: User}  $people
     */
    private function planTickets(array $people, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $templates = $this->templates();
        $order = array_keys($templates);
        shuffle($order);
        while (count($order) < self::TICKET_COUNT) {
            $order[] = mt_rand(0, count($templates) - 1);
        }

        $categories = Category::query()->get()->keyBy('name_en');
        $plan = $this->scenarioPlan();

        foreach ($plan as $i => [$scenario, $minAgeMinutes, $maxAgeMinutes]) {
            $ageMinutes = mt_rand($minAgeMinutes, min($maxAgeMinutes, (int) $start->diffInMinutes($end) - 60));
            [$language, $categoryName, $subject, $description] = $templates[$order[$i]];
            $requester = $this->randomItem($language === 'ar' ? $people['arabicRequesters'] : $people['requesters']);

            $this->planTicket(
                index: $i,
                createdAt: $end->subMinutes($ageMinutes),
                end: $end,
                scenario: $scenario,
                language: $language,
                requester: $requester,
                category: $categories->get($categoryName),
                subject: $subject,
                description: $description,
                people: $people,
                reassignedByAdmin: in_array($i, [5, 30], true),
            );
        }
    }

    /**
     * What happens to each ticket and how old it is (in minutes), so the result looks like a
     * working helpdesk: active tickets are mostly recent and within SLA, a few are stuck and
     * overdue, and older ones are resolved and auto-closed.
     *
     * @return list<array{0: string, 1: int, 2: int}>
     */
    private function scenarioPlan(): array
    {
        $day = 1440;
        $plan = [];
        $add = function (int $count, string $scenario, int $minAge, int $maxAge) use (&$plan): void {
            for ($n = 0; $n < $count; $n++) {
                $plan[] = [$scenario, $minAge, $maxAge];
            }
        };

        $add(4, 'new', 10, 300);
        $add(4, 'open', 30, 720);
        $add(6, 'in_progress', 60, 420);
        $add(2, 'in_progress', 3 * $day, 9 * $day);
        $add(4, 'pending_user', 90, 360);
        $add(2, 'pending_user', 3 * $day, 8 * $day);
        $add(10, 'resolved', $day, (int) (6.5 * $day));
        $add(22, 'resolved', 8 * $day, 44 * $day);
        $add(2, 'reopened', 2 * $day, 6 * $day);
        $add(4, 'reopened_resolved', 10 * $day, 40 * $day);

        return $plan;
    }

    /**
     * @param  array{admin: User, agents: list<User>, requesters: list<User>, arabicRequesters: list<User>, leaver: User}  $people
     */
    private function planTicket(
        int $index,
        CarbonImmutable $createdAt,
        CarbonImmutable $end,
        string $scenario,
        string $language,
        User $requester,
        ?Category $category,
        string $subject,
        string $description,
        array $people,
        bool $reassignedByAdmin,
    ): void {
        $ticket = fn (): Ticket => $this->tickets[$index];
        $text = $this->replies()[$language];
        $source = TicketSource::from($this->pick(['web' => 65, 'email' => 20, 'whatsapp' => 10, 'agent' => 5]));
        $agent = $this->pickAgent($people['agents']);

        /** @var list<array{0: int, 1: Closure(): void}> $steps */
        $steps = [[0, function () use ($index, $requester, $subject, $description, $category, $source): void {
            $this->tickets[$index] = app(CreateTicket::class)->handle($requester, $subject, $description, $category, $source);
        }]];
        $minute = 0;
        $step = function (int $after, Closure $run) use (&$steps, &$minute): void {
            $minute += $after;
            $steps[] = [$minute, $run];
        };

        if ($scenario !== 'new') {
            $step(mt_rand(5, 90), fn () => app(AssignTicket::class)->handle($agent, $ticket(), $agent));

            if ($category?->default_priority !== TicketPriority::Critical && mt_rand(1, 100) <= 15) {
                $step(2, fn () => app(ChangeTicketPriority::class)->handle($agent, $ticket(), TicketPriority::High));
            }

            if ($reassignedByAdmin) {
                $colleague = $agent->is($people['agents'][0]) ? $people['agents'][2] : $people['agents'][0];
                $step(mt_rand(30, 180), fn () => app(AssignTicket::class)->handle($people['admin'], $ticket(), $colleague));
                $agent = $colleague;
            }
        }

        if (! in_array($scenario, ['new', 'open'], true)) {
            $step(mt_rand(5, 60), fn () => app(ChangeTicketStatus::class)->handle($agent, $ticket(), TicketStatus::InProgress));
            $step(1, fn () => app(AddTicketComment::class)->handle($agent, $ticket(), $this->randomItem($text['acknowledge'])));

            if (mt_rand(1, 100) <= 35) {
                $step(mt_rand(10, 90), fn () => app(AddTicketComment::class)->handle($agent, $ticket(), $this->randomItem($this->internalNotes()), internal: true));
            }
        }

        $needsInfo = $scenario === 'pending_user' || (str_starts_with($scenario, 're') && mt_rand(1, 100) <= 40);
        if ($needsInfo) {
            $step(mt_rand(15, 120), fn () => app(AddTicketComment::class)->handle($agent, $ticket(), $this->randomItem($text['ask'])));
            $step(1, fn () => app(ChangeTicketStatus::class)->handle($agent, $ticket(), TicketStatus::PendingUser));

            if ($scenario !== 'pending_user') {
                // A requester reply on a pending ticket moves it back to in progress (domain rule).
                $step(mt_rand(30, 600), fn () => app(AddTicketComment::class)->handle($requester, $ticket(), $this->randomItem($text['info'])));
            }
        }

        if (in_array($scenario, ['resolved', 'reopened', 'reopened_resolved'], true)) {
            $this->planResolution($step, $agent, $ticket, $text);
        }

        if (in_array($scenario, ['reopened', 'reopened_resolved'], true)) {
            $step(mt_rand(600, 2880), fn () => app(ReopenTicket::class)->handle($requester, $ticket()));
            $step(1, fn () => app(AddTicketComment::class)->handle($requester, $ticket(), $this->randomItem($text['reopen'])));
            $step(mt_rand(30, 240), fn () => app(ChangeTicketStatus::class)->handle($agent, $ticket(), TicketStatus::InProgress));
            $step(1, fn () => app(AddTicketComment::class)->handle($agent, $ticket(), $this->randomItem($text['acknowledge'])));

            if ($scenario === 'reopened_resolved') {
                $this->planResolution($step, $agent, $ticket, $text);
            }
        }

        $this->schedule($steps, $createdAt, $end);
    }

    /**
     * @param  Closure(int, Closure): void  $step
     * @param  Closure(): Ticket  $ticket
     * @param  array<string, list<string>>  $text
     */
    private function planResolution(Closure $step, User $agent, Closure $ticket, array $text): void
    {
        $step(mt_rand(1, 100) <= 80 ? mt_rand(20, 300) : mt_rand(300, 2000), fn () => app(AddTicketComment::class)->handle($agent, $ticket(), $this->randomItem($text['resolved'])));
        $step(1, fn () => app(ChangeTicketStatus::class)->handle($agent, $ticket(), TicketStatus::Resolved));
    }

    /**
     * Turns a ticket's steps (minutes after creation) into events, compressing them when the
     * ticket is too recent for its story to have finished by now.
     *
     * @param  list<array{0: int, 1: Closure(): void}>  $steps
     */
    private function schedule(array $steps, CarbonImmutable $createdAt, CarbonImmutable $end): void
    {
        $available = max(0, (int) $createdAt->diffInMinutes($end) - 5);
        $last = $steps[count($steps) - 1][0];
        $scale = $last > $available ? $available / $last : 1.0;

        foreach ($steps as [$minute, $run]) {
            $this->events[] = [
                'at' => $createdAt->addSeconds((int) floor($minute * 60 * $scale)),
                'seq' => count($this->events),
                'run' => $run,
            ];
        }
    }

    /**
     * The scheduled tickets:auto-close command, run every night of the simulated period.
     */
    private function planNightlyAutoClose(CarbonImmutable $start, CarbonImmutable $end): void
    {
        for ($night = $start->setTime(3, 0); $night->lessThan($end); $night = $night->addDay()) {
            $this->events[] = [
                'at' => $night,
                'seq' => count($this->events),
                'run' => function (): void {
                    app(CloseStaleResolvedTickets::class)->handle();
                },
            ];
        }
    }

    private function travelTo(CarbonImmutable $moment): void
    {
        Carbon::setTestNow($moment);
        CarbonImmutable::setTestNow($moment);
    }

    /**
     * Sara (the demo agent) gets the most tickets, so the demo agent's queue is never empty.
     *
     * @param  list<User>  $agents
     */
    private function pickAgent(array $agents): User
    {
        return $agents[(int) $this->pick(['0' => 45, '1' => 30, '2' => 25])];
    }

    /**
     * @param  array<int|string, int>  $weights
     */
    private function pick(array $weights): string
    {
        $roll = mt_rand(1, array_sum($weights));

        foreach ($weights as $value => $weight) {
            $roll -= $weight;
            if ($roll <= 0) {
                return (string) $value;
            }
        }

        return (string) array_key_last($weights);
    }

    /**
     * @template T
     *
     * @param  list<T>  $items
     * @return T
     */
    private function randomItem(array $items): mixed
    {
        return $items[mt_rand(0, count($items) - 1)];
    }

    /**
     * @return list<array{0: 'ar'|'en', 1: string, 2: string, 3: string}>
     */
    private function templates(): array
    {
        return [
            ['ar', 'Hardware & Devices', 'الحاسب المحمول لا يعمل بعد التحديث', 'بعد تحديث ويندوز أمس لا يتجاوز الجهاز شاشة الشعار ويعيد التشغيل تلقائيًا.'],
            ['ar', 'Hardware & Devices', 'الشاشة الثانية لا تظهر', 'وصلت الشاشة الإضافية بمنفذ HDMI لكن الجهاز لا يتعرف عليها.'],
            ['ar', 'Hardware & Devices', 'لوحة المفاتيح لا تكتب بعض الحروف', 'حروف (ض، ص، ث) لا تعمل في لوحة المفاتيح اللاسلكية، وجربت تغيير البطاريات.'],
            ['ar', 'Hardware & Devices', 'طلب جهاز حاسب محمول جديد', 'الجهاز الحالي عمره أكثر من خمس سنوات وبطيء جدًا في العمل اليومي.'],
            ['ar', 'Software & Applications', 'طلب تثبيت برنامج Microsoft Visio', 'أحتاج برنامج Visio لإعداد مخططات سير العمل للقسم.'],
            ['ar', 'Software & Applications', 'برنامج المحاسبة يتوقف عند فتح التقارير', 'عند فتح تقرير الميزانية الشهري يظهر خطأ ويُغلق البرنامج.'],
            ['ar', 'Software & Applications', 'Excel بطيء جدًا مع الملفات الكبيرة', 'ملفات الرواتب تأخذ أكثر من دقيقة للفتح وأحيانًا يتجمد البرنامج.'],
            ['ar', 'Software & Applications', 'Teams لا يعرض الكاميرا', 'في اجتماعات Teams تظهر الكاميرا سوداء مع أنها تعمل في التطبيقات الأخرى.'],
            ['ar', 'Network & Internet', 'لا أستطيع الاتصال بالشبكة الافتراضية VPN', "منذ تحديث الأمس ينقطع الاتصال كل ساعة تقريبًا.\nرسالة الخطأ: 809"],
            ['ar', 'Network & Internet', 'الإنترنت بطيء في قاعة الاجتماعات', 'شبكة الواي فاي في قاعة الاجتماعات الكبرى بطيئة جدًا أثناء الاجتماعات المرئية.'],
            ['ar', 'Network & Internet', 'لا يوجد اتصال بالشبكة في المكتب 214', 'منفذ الشبكة في المكتب لا يعمل، والجهاز يظهر "غير متصل".'],
            ['ar', 'Email & Calendar', 'لا تصلني رسائل البريد الخارجية', 'الرسائل من خارج الشركة لا تصل إلى صندوق الوارد منذ صباح اليوم.'],
            ['ar', 'Email & Calendar', 'التقويم لا يتزامن مع الجوال', 'المواعيد الجديدة لا تظهر في تطبيق Outlook على الجوال.'],
            ['ar', 'Email & Calendar', 'صندوق البريد ممتلئ', 'تظهر رسالة أن صندوق البريد تجاوز الحد المسموح ولا أستطيع الإرسال.'],
            ['ar', 'Accounts & Access', 'طلب صلاحية الوصول إلى مجلد المالية', 'أحتاج صلاحية قراءة فقط على مجلد التقارير المالية المشترك.'],
            ['ar', 'Accounts & Access', 'حسابي مقفل', 'أدخلت كلمة المرور بشكل خاطئ عدة مرات وتم قفل الحساب.'],
            ['ar', 'Accounts & Access', 'إنشاء حساب لموظف جديد', 'موظف جديد ينضم لقسم الموارد البشرية يوم الأحد، ونحتاج له حساب بريد وصلاحيات الأنظمة.'],
            ['ar', 'Accounts & Access', 'إعادة تعيين التحقق الثنائي', 'غيّرت جوالي ولا أستطيع استلام رمز التحقق.'],
            ['ar', 'Printers & Scanners', 'الطابعة في الطابق الثاني لا تطبع', 'تظهر رسالة خطأ 0x01 وجميع المهام عالقة في قائمة الانتظار.'],
            ['ar', 'Printers & Scanners', 'الماسح الضوئي لا يرسل إلى البريد', 'عند المسح والإرسال إلى البريد لا تصل الملفات.'],
            ['ar', 'Phones & VoIP', 'الهاتف المكتبي لا يعمل', 'لا توجد نغمة عند رفع سماعة الهاتف المكتبي.'],
            ['ar', 'Phones & VoIP', 'تحويل المكالمات إلى الجوال', 'أرغب بتفعيل تحويل المكالمات من التحويلة 4512 إلى جوالي أثناء الإجازة.'],
            ['ar', 'Security Incident', 'رسالة بريد مشبوهة تطلب كلمة المرور', 'وصلتني رسالة تدّعي أنها من قسم تقنية المعلومات وتطلب تحديث كلمة المرور عبر رابط. لم أضغط على الرابط.'],
            ['ar', 'Security Incident', 'ظهور نوافذ إعلانية غريبة على الجهاز', 'تظهر نوافذ منبثقة باستمرار حتى بدون فتح المتصفح.'],
            ['en', 'Hardware & Devices', 'Laptop battery drains in an hour', 'My laptop battery goes from 100% to empty in about an hour, even with only Outlook open.'],
            ['en', 'Hardware & Devices', 'Docking station not charging laptop', 'The USB-C dock powers both monitors but the laptop does not charge.'],
            ['en', 'Software & Applications', 'Request: Adobe Acrobat Pro licence', 'I need to edit and sign PDF contracts. Could you install Acrobat Pro?'],
            ['en', 'Software & Applications', 'VPN client update fails', 'The VPN client update fails with error 1603 and asks me to restart.'],
            ['en', 'Network & Internet', 'Wi-Fi keeps disconnecting on the 3rd floor', 'The corporate Wi-Fi drops every few minutes near the east meeting rooms.'],
            ['en', 'Email & Calendar', 'Outlook keeps asking for my password', 'Since Monday, Outlook asks for my password again every 10 minutes.'],
            ['en', 'Email & Calendar', 'Shared mailbox not showing in Outlook', 'I was added to the finance shared mailbox but it does not appear in Outlook.'],
            ['en', 'Accounts & Access', 'HR system access for a new hire', 'Please grant HR system access to our new coordinator, who starts next week.'],
            ['en', 'Printers & Scanners', 'Printer prints blank pages', 'The colour printer near reception prints blank pages for every PDF.'],
            ['en', 'Phones & VoIP', 'Voicemail PIN reset', 'I forgot my voicemail PIN and cannot access my messages.'],
            ['en', 'Security Incident', 'Suspicious email with an invoice attachment', 'I received an invoice from an unknown sender with a .zip attachment. I did not open it.'],
            ['en', 'Security Incident', 'Lost company phone', 'I lost my company phone in a taxi this morning. My email and Teams are on it.'],
        ];
    }

    /**
     * @return array<'ar'|'en', array<string, list<string>>>
     */
    private function replies(): array
    {
        return [
            'ar' => [
                'acknowledge' => [
                    'مرحبًا، استلمنا طلبك وسنعمل عليه الآن.',
                    'شكرًا لتواصلك، تم إسناد الطلب لي وسأتابع معك.',
                    'أهلًا، أعمل على المشكلة حاليًا وسأحدّثك قريبًا.',
                ],
                'ask' => [
                    'هل يمكنك إرسال لقطة شاشة لرسالة الخطأ؟',
                    'نحتاج رقم الجهاز المكتوب على الملصق خلف الجهاز للمتابعة.',
                    'متى بدأت المشكلة بالضبط؟ وهل تظهر على جهاز آخر؟',
                ],
                'info' => [
                    'تفضل، رقم الجهاز IT-0452 والمشكلة بدأت أمس.',
                    'المشكلة تظهر على جهازي فقط، والزملاء لا يواجهونها.',
                    'جربت إعادة التشغيل ولم تتغير النتيجة.',
                ],
                'resolved' => [
                    'تم حل المشكلة، يرجى التأكد وإبلاغنا إن احتجت أي مساعدة.',
                    'حدّثنا التعريفات وأعدنا الإعداد، ويُفترض أن يعمل كل شيء الآن.',
                    'تم تنفيذ الطلب بنجاح.',
                ],
                'reopen' => [
                    'المشكلة رجعت مرة ثانية بعد إعادة التشغيل.',
                    'للأسف ما زالت المشكلة موجودة.',
                ],
            ],
            'en' => [
                'acknowledge' => [
                    'Hi, thanks for reaching out. I am looking into this now.',
                    'Thanks, this is assigned to me and I will keep you posted.',
                    'Hello, we have picked this up and will update you shortly.',
                ],
                'ask' => [
                    'Could you send a screenshot of the error message?',
                    'Please send the asset tag from the sticker on the back of the device.',
                    'When exactly did this start, and does it happen on another computer?',
                ],
                'info' => [
                    'Sure, the asset tag is IT-0871 and it started yesterday afternoon.',
                    'It only happens on my laptop; my colleagues are fine.',
                    'I restarted twice and nothing changed.',
                ],
                'resolved' => [
                    'This should be fixed now. Please check and let us know if anything is still wrong.',
                    'We updated the drivers and reconfigured the device; everything should work again.',
                    'Done, the request has been completed.',
                ],
                'reopen' => [
                    'The problem came back after a restart.',
                    'Unfortunately this is still happening.',
                ],
            ],
        ];
    }

    /**
     * Staff-only notes: never shown to requesters.
     *
     * @return list<string>
     */
    private function internalNotes(): array
    {
        return [
            'Checked AD: account locked after 5 failed attempts. Unlocked and reset the counter.',
            'Same issue reported on two other machines on this floor; possibly the access switch.',
            'Waiting on the vendor for a warranty replacement (case 88231).',
            'Driver rollback fixed it on a test machine; applying the same here.',
            'تم التحقق من السجلات، ولا يوجد نشاط مشبوه.',
            'تم التصعيد إلى فريق الشبكات.',
        ];
    }
}
