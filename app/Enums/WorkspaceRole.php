<?php

namespace App\Enums;

enum WorkspaceRole: string
{
    case Owner = 'owner';
    case Administrator = 'administrator';
    case Designer = 'designer';
    case Developer = 'developer';
    case ClientViewer = 'client_viewer';

    public function canManageMembers(): bool
    {
        return in_array($this, [self::Owner, self::Administrator], true);
    }

    /**
     * @return list<self>
     */
    public static function assignableBy(WorkspaceRole $actorRole): array
    {
        return $actorRole === self::Owner
            ? [self::Administrator, self::Designer, self::Developer, self::ClientViewer]
            : [self::Designer, self::Developer, self::ClientViewer];
    }

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Administrator => 'Administrator',
            self::Designer => 'Designer',
            self::Developer => 'Developer',
            self::ClientViewer => 'Client viewer',
        };
    }
}
