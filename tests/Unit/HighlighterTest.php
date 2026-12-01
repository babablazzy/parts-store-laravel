<?php

namespace Tests\Unit;

use App\Support\Highlighter;
use PHPUnit\Framework\TestCase;

class HighlighterTest extends TestCase
{
    public function test_matches_are_marked_case_insensitively(): void
    {
        $html = (string) Highlighter::highlight('LG Power Board', 'power');

        $this->assertStringContainsString('<mark class="rounded-sm bg-brand-100 px-0.5 text-ink-900">Power</mark>', $html);
        $this->assertStringStartsWith('LG ', $html);
    }

    public function test_text_and_term_are_escaped(): void
    {
        $html = (string) Highlighter::highlight('<script>alert(1)</script> board', '<script>');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_a_term_cannot_split_an_html_entity(): void
    {
        $html = (string) Highlighter::highlight('Tom & Jerry amp', 'amp');

        $this->assertStringContainsString('Tom &amp; Jerry', $html);
        $this->assertSame(1, substr_count($html, '<mark'));
    }

    public function test_short_terms_leave_the_text_unmarked(): void
    {
        $this->assertSame('A &amp; B', (string) Highlighter::highlight('A & B', 'a'));
    }
}
