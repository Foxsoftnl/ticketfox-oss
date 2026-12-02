<?php

namespace Tests\Unit;

use App\Support\TicketNumber;
use PHPUnit\Framework\TestCase;

class TicketNumberPatternTest extends TestCase
{
    private function found(string $format, string $subject): ?string
    {
        return preg_match(TicketNumber::pattern($format), $subject, $m) ? $m[1] : null;
    }

    public function test_numbers_in_the_configured_format_are_found_in_a_subject()
    {
        $this->assertSame('26 11 25 001', $this->found('{YY} {MM} {DD} {###}', 'RE: Melding 26 11 25 001 printer'));
        $this->assertSame('261125001', $this->found('{YY} {MM} {DD} {###}', 'Re: 261125001'));
        $this->assertSame('INC-00042', $this->found('INC-{#####}', 'Re: [INC-00042] Printer doet het niet'));
        $this->assertSame('2026/0042', $this->found('{YYYY}/{####}', 'Antw: melding 2026/0042'));
        $this->assertSame('M2026-123456', $this->found('M{YYYY}-{#####}', 'Re: M2026-123456 (volgnummer langer dan #)'));
        $this->assertNull($this->found('INC-{#####}', 'Re: XINC-00042'), 'Niet midden in een ander woord');
        $this->assertNull($this->found('{YYYY}/{####}', 'Factuur 12345'));
    }
}
