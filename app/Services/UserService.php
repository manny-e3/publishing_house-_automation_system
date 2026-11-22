<?php

namespace App\Services;

use App\Models\User;
use App\Models\Prospect;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\UserWelcomeMail;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Collection;

class UserService
{
    /**
     * Get all users with their roles.
     */
    public function getUsers(): Collection
    {
        return User::with('roles')->get();
    }

    /**
     * Create a new user, assign roles, and send a welcome email.
     */
    public function createUser(array $data): User
    {
        $password = Str::random(12);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($password),
        ]);

        $roles = $data['roles'] ?? (isset($data['role']) ? (array)$data['role'] : []);
        $user->syncRoles($roles);

        Mail::to($user->email)->send(new UserWelcomeMail($user, $password));

        return $user;
    }

    /**
     * Update an existing user.
     */
    public function updateUser(User $user, array $data): void
    {
        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
        ]);

        if (isset($data['password'])) {
            $user->update(['password' => Hash::make($data['password'])]);
        }

        if (isset($data['roles']) || isset($data['role'])) {
            $roles = $data['roles'] ?? (array)$data['role'];
            $user->syncRoles($roles);
        }
    }

    /**
     * Delete a user.
     */
    public function deleteUser(User $user, int $currentUserId): bool
    {
        if ($user->id === $currentUserId) {
            return false;
        }

        return (bool) $user->delete();
    }

    /**
     * Get all roles with user counts.
     */
    public function getRoles(): Collection
    {
        return Role::withCount('users')->get();
    }

    /**
     * Create a new role.
     */
    public function createRole(string $name): Role
    {
        return Role::create(['name' => $name]);
    }

    /**
     * Update a role and its permissions.
     */
    public function updateRole(Role $role, string $name, array $permissions): void
    {
        $role->update(['name' => $name]);
        $role->syncPermissions($permissions);
    }

    /**
     * Delete a role.
     */
    public function deleteRole(Role $role): bool
    {
        if (in_array($role->name, ['admin', 'author'])) {
            return false;
        }

        return (bool) $role->delete();
    }

    /**
     * Ensure an author user account exists for a given prospect upon acceptance.
     * Idempotently creates user with author_agent role, links prospect, and returns credentials.
     *
     * @param Prospect $prospect
     * @return array{user: User, is_new: bool, password: ?string}
     */
    public function ensureAuthorAccountForProspect(Prospect $prospect): array
    {
        $user = User::where('email', $prospect->email)->first();
        $isNew = false;
        $plainPassword = null;

        if (!$user) {
            $plainPassword = Str::random(10);
            $user = User::create([
                'name' => $prospect->name,
                'email' => $prospect->email,
                'password' => Hash::make($plainPassword),
            ]);
            $isNew = true;
        } else {
            // Check if user has staff roles
            $isStaff = false;
            if (method_exists($user, 'hasAnyRole')) {
                $isStaff = $user->hasAnyRole(['admin', 'it', 'acquisitions', 'editorial', 'design', 'production', 'finance']);
            }

            // If they are an author and have NEVER logged in (no login audit log and unverified)
            $hasLoggedIn = !is_null($user->email_verified_at) 
                || \App\Models\AuditLog::where('user_id', $user->id)->where('action', 'auth_login')->exists();

            if (!$isStaff && !$hasLoggedIn) {
                // Generate a fresh temporary password for the author so they can log in
                $plainPassword = Str::random(10);
                $user->update(['password' => Hash::make($plainPassword)]);
                $isNew = true;
            }
        }

        // Ensure user has author_agent role
        if (method_exists($user, 'assignRole')) {
            $user->assignRole('author_agent');
        }

        // Associate prospect with user if not already linked
        if ($prospect->user_id !== $user->id) {
            $prospect->user_id = $user->id;
            $prospect->save();
        }

        return [
            'user' => $user,
            'is_new' => $isNew,
            'password' => $plainPassword,
        ];
    }
}
