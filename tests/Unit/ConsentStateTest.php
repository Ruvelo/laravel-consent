<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ruvelo\Consent\ConsentState;

class ConsentStateTest extends TestCase
{
    public function test_it_reads_the_cookie_format(): void
    {
        $state = ConsentState::parse('3|analytics,preferences|1764806400|abc-123');

        $this->assertNotNull($state);
        $this->assertSame('3', $state->version);
        $this->assertSame(['analytics', 'preferences'], $state->categories);
        $this->assertSame(1764806400, $state->givenAt->getTimestamp());
        $this->assertSame('abc-123', $state->id);
    }

    public function test_reject_all_is_an_empty_list(): void
    {
        $state = ConsentState::parse('1||1764806400|abc');

        $this->assertNotNull($state);
        $this->assertSame([], $state->categories);
    }

    public function test_it_writes_what_it_reads(): void
    {
        $value = '2026-12|analytics,marketing|1764806400|abc-123';

        $this->assertSame($value, ConsentState::parse($value)?->toCookieValue());
    }

    /**
     * @return array<string, array{0: string|null}>
     */
    public static function malformed(): array
    {
        return [
            'missing' => [null],
            'empty' => [''],
            'too few parts' => ['1|analytics|1764806400'],
            'too many parts' => ['1|analytics|1764806400|abc|x'],
            'bad time' => ['1|analytics|yesterday|abc'],
            'bad id' => ['1|analytics|1764806400|<script>'],
            'bad category' => ['1|analytics,"x"|1764806400|abc'],
            'bad version' => ['1 2|analytics|1764806400|abc'],
            'huge' => [str_repeat('a', 2000)],
        ];
    }

    #[DataProvider('malformed')]
    public function test_malformed_values_are_no_choice(?string $value): void
    {
        $this->assertNull(ConsentState::parse($value));
    }
}
