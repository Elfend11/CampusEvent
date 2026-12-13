<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\PaymentStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationApplication;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Services\CheckInService;
use App\Services\OrganizationApplicationService;
use App\Services\PaymentService;
use App\Services\RegistrationService;
use App\Services\StaffInvitationService;
use App\Services\TicketService;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoPresentationSeeder extends Seeder
{
    private const MARKER_PREFIX = '[DEMO:campusevent-presentation-v1:';

    public function run(): void
    {
        $this->assertSafeTarget();

        $markedEvents = Event::query()
            ->where('description', 'like', '%'.self::MARKER_PREFIX.'%')
            ->count();

        if ($markedEvents > 0) {
            if ($markedEvents !== 3) {
                throw new RuntimeException(
                    "Found {$markedEvents} presentation demo events; expected exactly 3. No data was changed.",
                );
            }

            $this->command?->info('Presentation demo already exists; existing demo data was left unchanged.');

            return;
        }

        DB::transaction(function (): void {
            $this->call(DemoAccountsSeeder::class);

            $cio = User::query()->where('email', 'cio@campusevent.test')->firstOrFail();
            $admin = User::query()->where('email', 'admin@campusevent.test')->firstOrFail();
            $staff = User::query()->where('email', 'staff@campusevent.test')->firstOrFail();
            $applicant = User::query()->where('email', 'student10@campusevent.test')->firstOrFail();
            $students = User::query()
                ->whereIn('email', array_map(
                    static fn (int $number): string => sprintf('student%02d@campusevent.test', $number),
                    range(1, 10),
                ))
                ->get()
                ->keyBy('email');

            $organizationName = 'CampusEvent Demo Check-In Organization';
            $applicationName = 'Demo Student Association Pending Review';

            if (Organization::query()->where('name', $organizationName)->exists()) {
                throw new RuntimeException("An organization already uses '{$organizationName}'. No data was changed.");
            }

            if (OrganizationApplication::query()->where('name', $applicationName)->exists()) {
                throw new RuntimeException("An application already uses '{$applicationName}'. No data was changed.");
            }

            $organization = Organization::query()->create([
                'name' => $organizationName,
                'type' => 'Community',
                'status' => Organization::STATUS_ACTIVE,
                'cio_user_id' => $cio->id,
            ]);

            OrganizationMember::query()->updateOrCreate(
                [
                    'organization_id' => $organization->id,
                    'user_id' => $cio->id,
                ],
                ['role' => OrganizationMember::ROLE_ADMIN],
            );

            $now = now('Asia/Makassar');
            $ongoingEvent = $this->createEvent(
                $organization,
                'ongoing',
                'Campus Celebration - Ongoing',
                20,
                0,
                $now->copy()->subHour(),
                $now->copy()->addHours(2),
            );
            $nearFullEvent = $this->createEvent(
                $organization,
                'near-full',
                'Student Leadership Workshop - 1 Seat Left',
                10,
                25000,
                $now->copy()->addDays(2),
                $now->copy()->addDays(2)->addHours(3),
            );
            $soldOutEvent = $this->createEvent(
                $organization,
                'sold-out',
                'Campus Music Forum - Sold Out',
                5,
                0,
                $now->copy()->addDays(4),
                $now->copy()->addDays(4)->addHours(3),
            );

            $staffInvitation = app(StaffInvitationService::class)->invite(
                $cio,
                $ongoingEvent,
                $staff->email,
            );
            app(StaffInvitationService::class)->respond($staff, $staffInvitation, true);

            $registrationService = app(RegistrationService::class);
            $liveRegistration = $registrationService->register(
                $students['student01@campusevent.test'],
                $ongoingEvent,
            )['registration'];
            $registrationService->register(
                $students['student02@campusevent.test'],
                $ongoingEvent,
            );
            $cancelledRegistration = $registrationService->register(
                $students['student03@campusevent.test'],
                $ongoingEvent,
            )['registration'];

            $ticket = $liveRegistration->ticket;
            if ($ticket === null) {
                throw new RuntimeException('The ongoing demo event did not issue its active ticket.');
            }

            $checkIn = app(CheckInService::class)->checkIn(
                $staff,
                app(TicketService::class)->tokenFor($ticket),
                $ongoingEvent->id,
            );

            if ($checkIn['status'] !== 200 || $checkIn['ticket']?->status !== TicketStatus::USED) {
                throw new RuntimeException('Could not seed the used-ticket check-in scenario.');
            }

            $registrationService->cancel(
                $cancelledRegistration,
                $cio,
                'Demo fixture: cancelled registration',
            );

            foreach (range(1, 9) as $number) {
                $registration = $registrationService->register(
                    $students[sprintf('student%02d@campusevent.test', $number)],
                    $nearFullEvent,
                )['registration'];
                $paymentResult = app(PaymentService::class)->simulate($registration->payment, true);

                if (
                    $paymentResult['status'] !== 200
                    || $paymentResult['payment']->status !== PaymentStatus::PAID
                ) {
                    throw new RuntimeException('Could not seed a paid registration for the nearly-full event.');
                }
            }

            foreach (range(1, 5) as $number) {
                $registrationService->register(
                    $students[sprintf('student%02d@campusevent.test', $number)],
                    $soldOutEvent,
                );
            }

            app(OrganizationApplicationService::class)->submit([
                'name' => $applicationName,
                'type' => OrganizationApplication::TYPE_COMMUNITY,
                'description' => 'A fictional community application for the local presentation demo.',
                'category' => 'Student Community',
                'representative_name' => 'Demo Representative',
                'representative_position' => 'Coordinator',
                'representative_email' => 'representative@campusevent.test',
                'representative_phone' => '+620000000000',
                'institution' => null,
                'social_link' => 'https://example.test/demo-student-association',
            ], $applicant);

            $this->assertSeededScenario($ongoingEvent, $nearFullEvent, $soldOutEvent, $admin);
        });

        $this->command?->info(
            'Presentation demo seeded: 14 accounts, 2 organizations, 3 events, '
            .'17 registrations/tickets, 9 paid payments, 1 check-in, and 1 pending application.',
        );
    }

    private function assertSafeTarget(): void
    {
        $environment = app()->environment();
        $connectionName = (string) Config::get('database.default');
        $connection = Config::get("database.connections.{$connectionName}", []);
        $database = (string) ($connection['database'] ?? '');

        $safeTestingDatabase = $environment === 'testing'
            && preg_match('/\Acampusevent_test(?:_[a-z0-9_]+)?\z/i', $database) === 1;
        $safeLocalDatabase = $environment === 'local'
            && ($connection['driver'] ?? null) === 'mysql'
            && preg_match('/\Acampusevent_demo(?:_[a-z0-9_]+)?\z/i', $database) === 1
            && in_array(strtolower((string) ($connection['host'] ?? '')), [
                '127.0.0.1',
                'localhost',
                '::1',
            ], true);

        if (! $safeTestingDatabase && ! $safeLocalDatabase) {
            throw new RuntimeException(
                'Refusing to seed presentation data: use a local loopback campusevent_demo* '
                .'database or the isolated campusevent_test* database.',
            );
        }
    }

    private function createEvent(
        Organization $organization,
        string $key,
        string $title,
        int $capacity,
        int $ticketPrice,
        CarbonInterface $eventStart,
        CarbonInterface $eventEnd,
    ): Event {
        if (Event::query()->where('title', $title)->exists()) {
            throw new RuntimeException("An event already uses '{$title}'. No data was changed.");
        }

        $now = now('Asia/Makassar');

        return Event::query()->create([
            'organization_id' => $organization->id,
            'title' => $title,
            'description' => 'Fictional local presentation fixture. '.self::MARKER_PREFIX.$key.']',
            'location' => 'Campus Demonstration Hall, Samarinda',
            'category' => 'Campus Demo',
            'registration_start' => $now->copy()->subDay(),
            'registration_end' => $now->copy()->addDays(30),
            'event_start' => $eventStart,
            'event_end' => $eventEnd,
            'capacity' => $capacity,
            'reserved_count' => 0,
            'sold_count' => 0,
            'ticket_price' => $ticketPrice,
            'status' => EventStatus::PUBLISHED,
        ]);
    }

    private function assertSeededScenario(
        Event $ongoingEvent,
        Event $nearFullEvent,
        Event $soldOutEvent,
        User $admin,
    ): void {
        $ongoingEvent->refresh();
        $nearFullEvent->refresh();
        $soldOutEvent->refresh();

        $ongoingTicketStatuses = DB::table('tickets')
            ->join('registrations', 'tickets.registration_id', '=', 'registrations.id')
            ->where('registrations.event_id', $ongoingEvent->id)
            ->select('tickets.status')
            ->orderBy('tickets.status')
            ->pluck('status')
            ->all();

        if ($ongoingTicketStatuses !== [
            TicketStatus::ACTIVE->value,
            TicketStatus::USED->value,
            TicketStatus::VOID->value,
        ]) {
            throw new RuntimeException('The ongoing demo event must contain one active, one used, and one void ticket.');
        }

        if (
            $ongoingEvent->sold_count !== 2
            || $ongoingEvent->reserved_count !== 0
            || $nearFullEvent->sold_count !== 9
            || $nearFullEvent->reserved_count !== 0
            || $soldOutEvent->sold_count !== 5
            || $soldOutEvent->reserved_count !== 0
        ) {
            throw new RuntimeException('Demo event inventory counters do not match the presentation scenarios.');
        }

        if (
            DB::table('attendances')
                ->join('tickets', 'attendances.ticket_id', '=', 'tickets.id')
                ->join('registrations', 'tickets.registration_id', '=', 'registrations.id')
                ->where('registrations.event_id', $ongoingEvent->id)
                ->count() !== 1
        ) {
            throw new RuntimeException('The ongoing demo event must have exactly one recorded check-in.');
        }

        if (
            DB::table('payments')
                ->join('registrations', 'payments.registration_id', '=', 'registrations.id')
                ->where('registrations.event_id', $nearFullEvent->id)
                ->where('payments.status', PaymentStatus::PAID->value)
                ->count() !== 9
        ) {
            throw new RuntimeException('The nearly-full paid event must have exactly nine paid registrations.');
        }

        if (
            ! OrganizationApplication::query()
                ->where('name', 'Demo Student Association Pending Review')
                ->where('status', OrganizationApplication::STATUS_PENDING)
                ->whereNull('reviewed_by')
                ->exists()
            || ! $admin->hasRole(UserRole::SUPER_ADMIN)
        ) {
            throw new RuntimeException('The pending organization review scenario is incomplete.');
        }

        $this->assertNoOrphanedDemoRecords();
    }

    private function assertNoOrphanedDemoRecords(): void
    {
        $orphanedTickets = DB::table('tickets')
            ->leftJoin('registrations', 'tickets.registration_id', '=', 'registrations.id')
            ->whereNull('registrations.id')
            ->count();
        $orphanedPayments = DB::table('payments')
            ->leftJoin('registrations', 'payments.registration_id', '=', 'registrations.id')
            ->whereNull('registrations.id')
            ->count();

        if ($orphanedTickets !== 0 || $orphanedPayments !== 0) {
            throw new RuntimeException('Demo fixture integrity check found orphaned tickets or payments.');
        }
    }
}
