<?php

namespace Tests\Unit;

use App\Models\Risk;
use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_that_true_is_true(): void
    {
        $this->assertTrue(true);
    }

    public function test_risk_levels_match_the_itpln_matrix_cutoffs(): void
    {
        $expectedLevels = [
            1 => 'Rendah',
            4 => 'Rendah',
            5 => 'Moderat',
            9 => 'Moderat',
            10 => 'Tinggi',
            15 => 'Tinggi',
            16 => 'Ekstrem',
            25 => 'Ekstrem',
        ];

        foreach ($expectedLevels as $score => $expectedLevel) {
            $this->assertSame($expectedLevel, Risk::level($score)[0]);
        }
    }
}
