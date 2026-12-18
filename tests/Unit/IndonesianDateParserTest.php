<?php

namespace Tests\Unit;

use App\Services\MetadataParser\IndonesianDateParser;
use PHPUnit\Framework\TestCase;

class IndonesianDateParserTest extends TestCase
{
    private IndonesianDateParser $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new IndonesianDateParser();
    }

    public function test_it_parses_indonesian_and_numeric_date_formats(): void
    {
        $this->assertSame('2026-01-12', $this->parser->parse('12 Januari 2026'));
        $this->assertSame('2026-02-05', $this->parser->parse('Jakarta, 05 Feb 2026'));
        $this->assertSame('2026-08-17', $this->parser->parse('17 Ags 2026'));
        $this->assertSame('2026-12-25', $this->parser->parse('25 Des 2026'));
        $this->assertSame('2026-03-18', $this->parser->parse('18/03/2026'));
        $this->assertSame('2026-03-18', $this->parser->parse('18-03-2026'));
        $this->assertSame('2026-03-18', $this->parser->parse('2026-03-18'));
    }

    public function test_it_returns_null_for_invalid_or_unrecognized_dates(): void
    {
        $this->assertNull($this->parser->parse(null));
        $this->assertNull($this->parser->parse(''));
        $this->assertNull($this->parser->parse('31 Februari 2026'));
        $this->assertNull($this->parser->parse('32/13/2026'));
        $this->assertNull($this->parser->parse('Tanggal tidak tercantum'));
    }
}