<?php

namespace App\Enums;

enum UserRole: string
{
    case Player = 'player';
    case PitchOwner = 'pitch_owner';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Player => 'Player',
            self::PitchOwner => 'Pitch owner',
            self::Admin => 'Admin',
        };
    }

    public function managesPitches(): bool
    {
        return $this === self::PitchOwner || $this === self::Admin;
    }
}
