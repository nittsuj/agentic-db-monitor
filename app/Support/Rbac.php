<?php

declare(strict_types=1);

namespace App\Support;

final class Rbac
{
    public const ADMIN = 'admin';

    public const STAF = 'staf';

    public const APPROVE_ACTIONS = 'approve-actions';

    public const MANAGE_PROJECTS = 'manage-projects';

    public const DELETE_PROJECTS = 'delete-projects';

    public const MANAGE_THRESHOLDS = 'manage-thresholds';

    public const MANAGE_AI_SETTINGS = 'manage-ai-settings';

    public const RESET_DEMO_DATA = 'reset-demo-data';

    public const MANAGE_USERS = 'manage-users';

    /** @return list<string> */
    public static function roles(): array
    {
        return [self::ADMIN, self::STAF];
    }

    /** @return list<string> */
    public static function permissions(): array
    {
        return [
            self::APPROVE_ACTIONS,
            self::MANAGE_PROJECTS,
            self::DELETE_PROJECTS,
            self::MANAGE_THRESHOLDS,
            self::MANAGE_AI_SETTINGS,
            self::RESET_DEMO_DATA,
            self::MANAGE_USERS,
        ];
    }

    /** @return list<string> */
    public static function permissionsFor(string $role): array
    {
        return $role === self::ADMIN ? self::permissions() : [];
    }
}
