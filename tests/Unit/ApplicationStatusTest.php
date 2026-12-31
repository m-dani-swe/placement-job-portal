<?php

namespace Tests\Unit;

use App\Enums\ApplicationStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ApplicationStatusTest extends TestCase
{
    /** Written out by hand, so a change to the enum has to be agreed here too. */
    private const ALLOWED = [
        'submitted' => ['reviewing', 'rejected', 'withdrawn'],
        'reviewing' => ['shortlisted', 'rejected', 'withdrawn'],
        'shortlisted' => ['interview', 'rejected', 'withdrawn'],
        'interview' => ['offered', 'rejected', 'withdrawn'],
        'offered' => ['hired', 'rejected', 'withdrawn'],
        'hired' => [],
        'rejected' => [],
        'withdrawn' => [],
    ];

    #[DataProvider('statuses')]
    public function test_each_status_allows_only_its_own_next_steps(ApplicationStatus $from): void
    {
        $allowed = array_values(array_filter(
            ApplicationStatus::cases(),
            fn (ApplicationStatus $next) => $from->canTransitionTo($next),
        ));

        $this->assertEqualsCanonicalizing(self::ALLOWED[$from->value], array_column($allowed, 'value'));
        $this->assertSame(self::ALLOWED[$from->value] === [], $from->isFinal());
    }

    public static function statuses(): array
    {
        return array_combine(
            array_column(ApplicationStatus::cases(), 'value'),
            array_map(fn (ApplicationStatus $status) => [$status], ApplicationStatus::cases()),
        );
    }
}
