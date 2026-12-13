<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;

class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (! $this->isSafeTarget()) {
            $this->command?->warn(
                'Demo account seeding skipped: use local campusevent_demo* or testing campusevent_test* only.',
            );

            return;
        }

        $admin = $this->seedUser(
            'Admin CampusEvent',
            'admin@campusevent.test',
            'Admin123!',
        );
        $admin->roles()->delete();
        UserRoleAssignment::create([
            'user_id' => $admin->id,
            'role' => UserRole::SUPER_ADMIN->value,
        ]);

        $user = $this->seedUser(
            'Pengguna CampusEvent',
            'user@campusevent.test',
            'User123!',
        );
        $this->assignStudentRole($user);
        Organization::query()
            ->where('cio_user_id', $user->id)
            ->update(['cio_user_id' => null]);
        OrganizationMember::query()
            ->where('user_id', $user->id)
            ->delete();

        $cio = $this->seedUser(
            'CIO CampusEvent',
            'cio@campusevent.test',
            'Cio123!',
        );
        $this->assignStudentRole($cio);

        $staff = $this->seedUser(
            'Staff CampusEvent',
            'staff@campusevent.test',
            'Staff123!',
        );
        $this->assignStudentRole($staff);

        for ($number = 1; $number <= 10; $number++) {
            $suffix = str_pad((string) $number, 2, '0', STR_PAD_LEFT);
            $student = $this->seedUser(
                "Mahasiswa Demo {$suffix}",
                "student{$suffix}@campusevent.test",
                'Student123!',
            );
            $this->assignStudentRole($student);
        }

        $organization = Organization::query()->updateOrCreate(
            ['name' => 'CampusEvent Demo Organization'],
            [
                'type' => 'Community',
                'status' => Organization::STATUS_ACTIVE,
                'cio_user_id' => $cio->id,
            ],
        );

        OrganizationMember::query()->updateOrCreate(
            [
                'organization_id' => $organization->id,
                'user_id' => $cio->id,
            ],
            ['role' => OrganizationMember::ROLE_ADMIN],
        );
    }

    private function isSafeTarget(): bool
    {
        $environment = app()->environment();
        $connectionName = (string) Config::get('database.default');
        $connection = Config::get("database.connections.{$connectionName}", []);
        $database = (string) ($connection['database'] ?? '');

        if ($environment === 'testing') {
            return preg_match('/\Acampusevent_test(?:_[a-z0-9_]+)?\z/i', $database) === 1;
        }

        if ($environment !== 'local' || ($connection['driver'] ?? null) !== 'mysql') {
            return false;
        }

        return preg_match('/\Acampusevent_demo(?:_[a-z0-9_]+)?\z/i', $database) === 1
            && in_array(strtolower((string) ($connection['host'] ?? '')), [
                '127.0.0.1',
                'localhost',
                '::1',
            ], true);
    }

    private function assignStudentRole(User $user): void
    {
        $user->roles()->delete();
        UserRoleAssignment::create([
            'user_id' => $user->id,
            'role' => UserRole::STUDENT->value,
        ]);
    }

    private function seedUser(string $name, string $email, string $password): User
    {
        /** @var User $user */
        $user = User::withTrashed()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ],
        );

        if (method_exists($user, 'restore') && $user->trashed()) {
            $user->restore();
        }

        return $user;
    }
}
