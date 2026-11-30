<?php

declare(strict_types=1);

namespace App\Admin;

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

    /** What support may do from the start. */
    public const array SUPPORT_PERMISSIONS = [self::VIEW_USERS, self::IMPERSONATE, self::AUDIT];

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
