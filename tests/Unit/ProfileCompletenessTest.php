<?php

namespace Tests\Unit;

use App\Support\ProfileCompleteness;
use PHPUnit\Framework\TestCase;

class ProfileCompletenessTest extends TestCase
{
    public function test_it_scores_and_lists_what_is_missing(): void
    {
        $this->assertSame(
            ['percent' => 67, 'missing' => ['City']],
            ProfileCompleteness::score(['Headline' => true, 'City' => false, 'Skills' => true]),
        );
    }

    public function test_it_handles_all_none_and_no_checks(): void
    {
        $this->assertSame(100, ProfileCompleteness::score(['A' => true])['percent']);
        $this->assertSame(0, ProfileCompleteness::score(['A' => false])['percent']);
        $this->assertSame(0, ProfileCompleteness::score([])['percent']);
    }
}
