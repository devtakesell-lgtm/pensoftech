<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
});

function createStaffMember(string $roleName = 'developer', array $permissions = ['access-admin']): User
{
    $role = Role::firstOrCreate(
        ['name' => $roleName, 'guard_name' => 'web'],
        ['slug' => $roleName, 'is_active' => true]
    );

    foreach ($permissions as $permissionName) {
        $permission = Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
    }

    $user = User::factory()->create([
        'role_id' => $role->id,
        'password' => Hash::make('old-password-123'),
        'is_active' => true,
    ]);

    $user->syncRoles([$role]);

    return $user;
}

test('unauthenticated guests are redirected from admin profile to login', function () {
    $this->get(route('admin.profile.edit'))
        ->assertRedirect(route('admin.login'));
});

test('non-staff users without access-admin permission cannot access admin profile', function () {
    $clientRole = Role::firstOrCreate(
        ['name' => 'client', 'guard_name' => 'web'],
        ['slug' => 'client', 'is_active' => true]
    );

    $client = User::factory()->create([
        'role_id' => $clientRole->id,
        'is_active' => true,
    ]);
    $client->syncRoles([$clientRole]);

    $this->actingAs($client)
        ->get(route('admin.profile.edit'))
        ->assertForbidden();
});

test('non-super-admin staff without view-settings or edit-users can view their own profile', function () {
    $staff = createStaffMember('developer', ['access-admin']);

    $response = $this->actingAs($staff)->get(route('admin.profile.edit'));

    $response->assertOk()
        ->assertSee('My Profile & Security', false)
        ->assertSee('My Profile')
        ->assertSee('Change Password')
        ->assertDontSee('Site Settings');
});

test('staff member can update their own profile without escalating role or active status', function () {
    $staff = createStaffMember('developer', ['access-admin']);
    $adminRole = Role::firstOrCreate(
        ['name' => 'administrator', 'guard_name' => 'web'],
        ['slug' => 'administrator', 'is_active' => true]
    );

    $response = $this->actingAs($staff)->put(route('admin.profile.update'), [
        'name' => 'Updated Developer',
        'email' => 'updated.dev@pensoftech.com',
        'phone' => '+8801711111111',
        'designation' => 'Lead Engineer',
        'short_bio' => 'Building scalable Laravel platforms.',
        'social_links' => [
            'github' => 'https://github.com/updated-dev',
        ],
        'role_id' => $adminRole->id,
        'is_active' => false,
    ]);

    $response->assertRedirect(route('admin.profile.edit'))
        ->assertSessionHas('success');

    $staff->refresh();
    $staff->load('profile');

    expect($staff->name)->toBe('Updated Developer')
        ->and($staff->email)->toBe('updated.dev@pensoftech.com')
        ->and($staff->phone)->toBe('+8801711111111')
        ->and($staff->hasRole('administrator'))->toBeFalse()
        ->and($staff->is_active)->toBeTrue()
        ->and($staff->profile?->designation)->toBe('Lead Engineer')
        ->and($staff->profile?->short_bio)->toBe('Building scalable Laravel platforms.')
        ->and($staff->profile?->social_links['github'] ?? null)->toBe('https://github.com/updated-dev');
});

test('non-super-admin staff can change their own password with valid current password', function () {
    $staff = createStaffMember('sales-manager', ['access-admin']);

    $response = $this->actingAs($staff)->put(route('admin.profile.password'), [
        'current_password' => 'old-password-123',
        'password' => 'new-secure-password-456',
        'password_confirmation' => 'new-secure-password-456',
    ]);

    $response->assertRedirect(route('admin.profile.edit').'#password')
        ->assertSessionHas('password_success');

    $staff->refresh();

    expect(Hash::check('new-secure-password-456', $staff->password))->toBeTrue();
});

test('password update fails when current password is incorrect', function () {
    $staff = createStaffMember('content-writer', ['access-admin']);

    $response = $this->actingAs($staff)
        ->from(route('admin.profile.edit'))
        ->put(route('admin.profile.password'), [
            'current_password' => 'wrong-password',
            'password' => 'new-secure-password-456',
            'password_confirmation' => 'new-secure-password-456',
        ]);

    $response->assertRedirect(route('admin.profile.edit'))
        ->assertSessionHasErrors('current_password');

    $staff->refresh();

    expect(Hash::check('old-password-123', $staff->password))->toBeTrue();
});
