<?php

namespace Tests\Unit;

use App\Support\LikePattern;
use PHPUnit\Framework\TestCase;

class LikePatternTest extends TestCase
{
    public function test_wildcards_in_the_search_term_are_escaped(): void
    {
        $this->assertSame('%vue%', LikePattern::contains('vue'));
        $this->assertSame('%50!%%', LikePattern::contains('50%'));
        $this->assertSame('%a!_b%', LikePattern::contains('a_b'));
        $this->assertSame('%wow!!%', LikePattern::contains('wow!'));
    }
}
