<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventOfficer;
use App\Models\OrganizationApplication;
use App\Models\StaffInvitation;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DemoPresentationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DemoPresentationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_presentation_fixtures_use_real_services_and_are_idempotent(): void
    {
        $this->seed(DemoPresentationSeeder::class);

        $ongoingEvent = Event::query()->where('title', 'Campus Celebration - Ongoing')->firstOrFail();
        $nearFullEvent = Event::query()->where('title', 'Student Leadership Workshop - 1 Seat Left')->firstOrFail();
        $soldOutEvent = Event::query()->where('title', 'Campus Music Forum - Sold Out')->firstOrFail();

        $this->assertSame(20, $ongoingEvent->capacity);
        $this->assertSame(2, $ongoingEvent->sold_count);
        $this->assertSame(9, $nearFullEvent->sold_count);
        $this->assertSame(1, $nearFullEvent->availableQuota());
        $this->assertSame(5, $soldOutEvent->sold_count);
        $this->assertSame(0, $soldOutEvent->availableQuota());

        $this->assertDatabaseCount('users', 14);
        $this->assertDatabaseCount('organizations', 2);
        $this->assertDatabaseCount('events', 3);
        $this->assertDatabaseCount('registrations', 17);
        $this->assertDatabaseCount('tickets', 17);
        $this->assertDatabaseCount('payments', 9);
        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseCount('staff_invitations', 1);
        $this->assertDatabaseCount('organization_applications', 1);

        $this->assertSame(
            [TicketStatus::ACTIVE, TicketStatus::USED, TicketStatus::VOID],
            Ticket::query()
                ->whereHas('registration', fn ($query) => $query->where('event_id', $ongoingEvent->id))
                ->orderBy('status')
                ->get()
                ->pluck('status')
                ->all(),
        );
        $this->assertSame(
            RegistrationStatus::CANCELLED,
            $ongoingEvent->registrations()
                ->whereHas('ticket', fn ($query) => $query->where('status', TicketStatus::VOID->value))
                ->firstOrFail()
                ->status,
        );
        $this->assertSame(
            PaymentStatus::PAID,
            $nearFullEvent->registrations()->firstOrFail()->payment->status,
        );
        $this->assertSame(
            StaffInvitation::STATUS_ACCEPTED,
            StaffInvitation::query()->firstOrFail()->status,
        );
        $this->assertSame(
            EventOfficer::STATUS_ACCEPTED,
            EventOfficer::query()->firstOrFail()->status,
        );
        $this->assertSame(
            OrganizationApplication::STATUS_PENDING,
            OrganizationApplication::query()->firstOrFail()->status,
        );

        $user = User::query()->where('email', 'user@campusevent.test')->firstOrFail();
        $this->assertTrue($user->hasRole(UserRole::STUDENT));
        $user->update([
            'name' => 'Changed after fixture setup',
            'password' => Hash::make('Changed123!'),
        ]);

        $this->seed(DemoPresentationSeeder::class);

        $this->assertSame('Changed after fixture setup', $user->fresh()->name);
        $this->assertTrue(Hash::check('Changed123!', $user->fresh()->password));
        $this->assertDatabaseCount('events', 3);
        $this->assertDatabaseCount('registrations', 17);
    }

    public function test_presentation_seeder_refuses_the_operational_database(): void
    {
        $originalDatabase = config('database.connections.mysql.database');
        $this->app['env'] = 'local';
        config(['database.connections.mysql.database' => 'campusevent']);
        $this->expectException(RuntimeException::class);

        try {
            app(DemoPresentationSeeder::class)->run();
        } finally {
            config(['database.connections.mysql.database' => $originalDatabase]);
            $this->app['env'] = 'testing';
        }
    }
}
