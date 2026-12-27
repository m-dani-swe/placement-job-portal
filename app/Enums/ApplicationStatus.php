<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Submitted = 'submitted';
    case Reviewing = 'reviewing';
    case Shortlisted = 'shortlisted';
    case Interview = 'interview';
    case Offered = 'offered';
    case Hired = 'hired';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    public function isFinal(): bool
    {
        return in_array($this, [self::Hired, self::Rejected, self::Withdrawn], true);
    }

    public function canTransitionTo(self $next): bool
    {
        if ($this->isFinal()) {
            return false;
        }

        if ($next === self::Rejected || $next === self::Withdrawn) {
            return true;
        }

        return $next === match ($this) {
            self::Submitted => self::Reviewing,
            self::Reviewing => self::Shortlisted,
            self::Shortlisted => self::Interview,
            self::Interview => self::Offered,
            self::Offered => self::Hired,
        };
    }
}
