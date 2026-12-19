<?php

namespace Tests\Unit;

use App\Services\Export\CsvSanitizer;
use PHPUnit\Framework\TestCase;

class CsvSanitizerTest extends TestCase
{
    public function test_prefixes_dangerous_formula_characters(): void
    {
        $sanitizer = new CsvSanitizer;

        $this->assertSame("'=SUM(A1:A2)", $sanitizer->sanitize('=SUM(A1:A2)'));
        $this->assertSame("'+cmd|' /C calc'!A0", $sanitizer->sanitize("+cmd|' /C calc'!A0"));
        $this->assertSame("'-1+1", $sanitizer->sanitize('-1+1'));
        $this->assertSame("'@eval(1)", $sanitizer->sanitize('@eval(1)'));
        $this->assertSame("'\tmalicious", $sanitizer->sanitize("\tmalicious"));
        $this->assertSame("'\rmalicious", $sanitizer->sanitize("\rmalicious"));
    }

    public function test_leaves_normal_text_and_empty_values_intact(): void
    {
        $sanitizer = new CsvSanitizer;

        $this->assertSame('Saldo terpotong dua kali', $sanitizer->sanitize('Saldo terpotong dua kali'));
        $this->assertSame('', $sanitizer->sanitize(''));
        $this->assertSame('', $sanitizer->sanitize(null));
    }
}
