<?php

namespace App;

enum UserRole: string
{
    case Admin = 'admin';
    case Learner = 'learner';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Learner => 'Learner',
        };
    }
}
