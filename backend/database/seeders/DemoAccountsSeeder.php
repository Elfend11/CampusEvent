<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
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
        $user->roles()->delete();
        UserRoleAssignment::create([
            'user_id' => $user->id,
            'role' => UserRole::STUDENT->value,
        ]);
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
        $cio->roles()->delete();
        UserRoleAssignment::create([
            'user_id' => $cio->id,
            'role' => UserRole::STUDENT->value,
        ]);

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
