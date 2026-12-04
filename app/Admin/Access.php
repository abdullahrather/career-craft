<?php

declare(strict_types=1);

namespace App\Admin;

use App\Models\User;
use Spatie\Permission\Models\Role;

/**
 * Who on the team may do what. Each permission guards one part of the admin panel; a role
 * is a set of them. Admin has every permission, including ones added later, and support
 * starts with seeing people and helping them. Admins can make more roles in the panel.
 */
final class Access
{
    public const string ADMIN = 'admin';

    public const string SUPPORT = 'support';

    public const string VIEW_USERS = 'users.view';

    public const string MANAGE_USERS = 'users.manage';

    public const string IMPERSONATE = 'users.impersonate';

    public const string AI_USAGE = 'ai.usage';

    public const string SETTINGS = 'settings.manage';

    public const string AUDIT = 'audit.view';

    public const string ROLES = 'roles.manage';

    public const string FLAGS = 'flags.manage';

    public const string METRICS = 'metrics.view';

    public const string OPERATIONS = 'operations.view';

    public const string TICKETS = 'tickets.manage';

    public const string CONTENT = 'content.manage';

    /** What support may do from the start. */
    public const array SUPPORT_PERMISSIONS = [self::VIEW_USERS, self::IMPERSONATE, self::AUDIT, self::TICKETS];

    /** @return array<string, string> Every permission, with what it allows. */
    public static function permissions(): array
    {
        return [
            self::VIEW_USERS => __('See users'),
            self::MANAGE_USERS => __('Change plans and roles'),
            self::IMPERSONATE => __('Sign in as someone'),
            self::AI_USAGE => __('See AI usage and cost'),
            self::SETTINGS => __('Change the AI settings'),
            self::AUDIT => __('See the audit log'),
            self::ROLES => __('Manage roles'),
            self::FLAGS => __('Switch parts of the app on and off'),
            self::METRICS => __('See the platform\'s figures'),
            self::OPERATIONS => __('See how the app is running'),
            self::TICKETS => __('Handle support tickets and feedback'),
            self::CONTENT => __('Write help articles and updates'),
        ];
    }

    /**
     * The strings among some values, such as role names from the database.
     *
     * @param  iterable<mixed>  $values
     * @return list<string>
     */
    public static function names(iterable $values): array
    {
        $names = [];
        foreach ($values as $value) {
            if (is_string($value)) {
                $names[] = $value;
            }
        }

        return $names;
    }

    /**
     * The permissions someone may hand on, in a role or to a person: all of them for an
     * admin, otherwise only those they hold, so no one passes on more than they have.
     *
     * @return list<string>
     */
    public static function grantable(?User $actor): array
    {
        if ($actor === null) {
            return [];
        }

        return $actor->hasRole(self::ADMIN) ? array_keys(self::permissions()) : self::names($actor->getAllPermissions()->pluck('name'));
    }

    /** Whether someone may give a role to a person, or take it away: Admin only by an admin, others if they hold all of its permissions. */
    public static function canGrant(?User $actor, Role $role): bool
    {
        if ($role->name === self::ADMIN) {
            return $actor?->hasRole(self::ADMIN) ?? false;
        }

        return array_diff(self::names($role->permissions->pluck('name')), self::grantable($actor)) === [];
    }

    /** A role's name to show: the two built in are translated, others are as their creator named them. */
    public static function roleLabel(string $role): string
    {
        return match ($role) {
            self::ADMIN => __('Admin'),
            self::SUPPORT => __('Support'),
            default => $role,
        };
    }
}
