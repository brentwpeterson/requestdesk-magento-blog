<?php
/**
 * Copyright © RequestDesk. All rights reserved.
 * See LICENSE.txt for license details.
 */
declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Test\Unit\Model\Cta;

use PHPUnit\Framework\TestCase;
use RequestDesk\Blog\Model\Cta;
use RequestDesk\Blog\Model\Cta\Injector;

/**
 * Where a call to action lands in a post body, and that nothing else in the
 * body changes.
 */
class InjectorTest extends TestCase
{
    private const X = '[CTA]';

    /**
     * @dataProvider positions
     */
    public function testPosition(string $expected, string $placement, int $paragraph = 1): void
    {
        $html = str_replace(self::X, '', $expected);

        $this->assertSame($expected, (new Injector())->inject($html, self::X, $placement, $paragraph));
    }

    public static function positions(): array
    {
        $after = Cta::PLACEMENT_AFTER_PARAGRAPH;
        $middle = Cta::PLACEMENT_MIDDLE;
        $qa = Cta::PLACEMENT_BEFORE_QA;

        return [
            'after paragraph 2' => ['<p>a</p><p>b</p>[CTA]<p>c</p>', $after, 2],
            'too short goes to the end' => ['<p>a</p><p>b</p>[CTA]', $after, 9],
            'no paragraphs at all' => ['plain text<br>more[CTA]', $after, 1],
            'empty body' => ['[CTA]', $middle],
            'middle of four' => ['<p>a</p><p>b</p>[CTA]<p>c</p><p>d</p>', $middle],
            'middle of three' => ['<p>a</p><p>b</p>[CTA]<p>c</p>', $middle],
            'blank and image paragraphs do not count' => [
                '<p>&nbsp;</p><p><img src="a.jpg"/></p><p>a</p>[CTA]<p>b</p>', $after, 1,
            ],
            'lists, quotes and tables are skipped' => [
                '<ul><li><p>x</p></li></ul><blockquote><p>y</p></blockquote>'
                . '<table><tr><td><p>z</p></td></tr></table><p>a</p>[CTA]<p>b</p>', $after, 1,
            ],
            'does not split a lead-in from its list' => [
                '<p>Three reasons:</p><ul><li>1</li></ul><p>a</p>[CTA]<p>b</p>', $after, 1,
            ],
            'tags inside scripts and comments are text' => [
                '<script>var a = "<p>x</p>";</script><!-- <p>y</p> --><p>a</p>[CTA]<p>b</p>', $after, 1,
            ],
            'a > inside an attribute' => ['<p title="a > b">a</p>[CTA]<p>b</p>', $after, 1],
            'inside Page Builder wrappers' => [
                '<div data-content-type="row"><div data-content-type="text"><p>a</p>[CTA]<p>b</p></div></div>', $after, 1,
            ],
            'multibyte text' => ['<p>café “naïve” 日本</p>[CTA]<p>b</p>', $after, 1],
            'before the marked Q&A block' => [
                '<p>a</p>[CTA]<section class="rd-qa" data-qa><h2>Questions and answers</h2><p>b</p></section>', $qa,
            ],
            'before an FAQ heading' => ['<p>a</p>[CTA]<h2><strong>FAQs</strong></h2><p>b</p>', $qa],
            'before a Q&A heading' => ['<p>a</p>[CTA]<h3>Q&amp;A with Brent</h3><p>b</p>', $qa],
            'no Q&A goes to the end' => ['<h2>Quality assurance</h2><p>a</p>[CTA]', $qa],
            'never lands inside the Q&A' => ['<p>a</p>[CTA]<h2>FAQ</h2><p>b</p><p>c</p>', $after, 3],
            'the end is after the Q&A' => ['<p>a</p><h2>FAQ</h2><p>b</p>[CTA]', Cta::PLACEMENT_END],
        ];
    }

    public function testAnEmptySnippetChangesNothing(): void
    {
        $this->assertSame('<p>a</p>', (new Injector())->inject('<p>a</p>', '', Cta::PLACEMENT_END));
    }

    /**
     * A long body must not hit the regex engine's limits and lose its place.
     */
    public function testALargeBody(): void
    {
        $image = '<figure><img src="data:image/png;base64,' . str_repeat('A', 500000) . '"/></figure>';
        $html = str_repeat('<p>text</p>' . $image, 4);

        $this->assertSame(
            '<p>text</p>' . $image . '<p>text</p>' . self::X,
            substr((new Injector())->inject($html, self::X, Cta::PLACEMENT_MIDDLE), 0, 2 * 11 + strlen($image) + 5)
        );
    }
}
