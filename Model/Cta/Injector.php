<?php
/**
 * Copyright (c) 2025 Content Basis LLC
 *
 * This source file is subject to the Open Software License (OSL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available at https://opensource.org/licenses/OSL-3.0
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 * @author    Content Basis LLC
 * @copyright Copyright (c) 2025 Content Basis LLC
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License 3.0
 */
declare(strict_types=1);

namespace RequestDesk\Blog\Model\Cta;

use RequestDesk\Blog\Model\Cta;

/**
 * Places a snippet inside a rendered post body.
 *
 * The body is only ever cut and joined, never parsed and written back, so
 * everything around the snippet stays byte for byte as it was. Paragraphs in
 * lists, quotes, tables and similar are not places to break the text, and
 * neither is anything in the Q&A section.
 *
 * Pure string work with no Magento dependencies, so it is unit-tested alone.
 */
class Injector
{
    /**
     * Comments, whole script/style elements, or one tag. Quoted attribute values
     * are read as a unit because they can contain ">".
     */
    private const TOKEN_PATTERN = '#<!--.*?-->|<(script|style|template)\b[^>]*>.*?</\1\s*>'
        . '|<(/?)([a-z][a-z0-9]*)\b(?:[^>"\']++|"[^"]*"|\'[^\']*\')*+>#is';

    /**
     * Elements whose paragraphs do not count
     */
    private const CLOSED_CONTAINERS = [
        'ul', 'ol', 'dl', 'blockquote', 'table', 'figure', 'details', 'aside', 'nav', 'form', 'a', 'button', 'pre',
    ];

    /**
     * RequestDesk's marked block, or a heading that opens a Q&A section
     */
    private const QA_PATTERN = '#<section\b[^>]*\bdata-qa\b'
        . '|<(h[2-4])\b[^>]*>(?:\s|&nbsp;|<(?!/\1)[^>]*>)*'
        . '(?:faqs?\b|frequently asked|q\s*(?:&amp;|&|and)\s*a\b|questions\s+(?:&amp;|&|and)\s+answers)#i';

    /**
     * Return the body with the snippet in place.
     *
     * A body too short for the asked position gets the snippet at its end, before
     * a Q&A section if there is one.
     *
     * @param string $html
     * @param string $snippet
     * @param string $placement One of Cta::PLACEMENT_*
     * @param int $paragraph Used by Cta::PLACEMENT_AFTER_PARAGRAPH, counted from 1
     * @return string
     */
    public function inject(string $html, string $snippet, string $placement, int $paragraph = 1): string
    {
        if ($snippet === '') {
            return $html;
        }

        $bodyEnd = strlen($html);
        if ($placement !== Cta::PLACEMENT_END) {
            $bodyEnd = $this->findQaStart($html) ?? $bodyEnd;
        }

        $position = $bodyEnd;
        if ($placement === Cta::PLACEMENT_AFTER_PARAGRAPH || $placement === Cta::PLACEMENT_MIDDLE) {
            $paragraphs = $this->findParagraphs(substr($html, 0, $bodyEnd));
            if ($placement === Cta::PLACEMENT_MIDDLE) {
                $paragraph = (int) ceil(count($paragraphs) / 2);
            }
            $position = $this->pickPosition($paragraphs, max(1, $paragraph)) ?? $bodyEnd;
        }

        return substr($html, 0, $position) . $snippet . substr($html, $position);
    }

    /**
     * End of the wanted paragraph, or of the next one that does not lead into
     * what follows it ("There are three reasons:").
     *
     * @param array<int, array{end:int, leads:bool}> $paragraphs
     * @param int $number Counted from 1
     * @return int|null
     */
    private function pickPosition(array $paragraphs, int $number): ?int
    {
        foreach (array_slice($paragraphs, $number - 1) as $paragraph) {
            if (!$paragraph['leads']) {
                return $paragraph['end'];
            }
        }

        return null;
    }

    /**
     * Every paragraph with text that the snippet may follow.
     *
     * @param string $html
     * @return array<int, array{end:int, leads:bool}>
     */
    private function findParagraphs(string $html): array
    {
        if (!preg_match_all(self::TOKEN_PATTERN, $html, $tokens, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return [];
        }

        $paragraphs = [];
        $depth = 0;
        $textStart = null;

        foreach ($tokens as $token) {
            if (!isset($token[3])) {
                continue;
            }
            $isClosing = $token[2][0] === '/';
            $name = strtolower($token[3][0]);
            $tokenEnd = $token[0][1] + strlen($token[0][0]);

            if (in_array($name, self::CLOSED_CONTAINERS, true)) {
                $depth = max(0, $depth + ($isClosing ? -1 : 1));
                continue;
            }
            if ($name !== 'p') {
                continue;
            }
            if (!$isClosing) {
                $textStart = $depth === 0 ? $tokenEnd : null;
                continue;
            }
            if ($textStart === null) {
                continue;
            }

            $text = $this->toText(substr($html, $textStart, $token[0][1] - $textStart));
            if ($text !== '') {
                $paragraphs[] = ['end' => $tokenEnd, 'leads' => str_ends_with($text, ':')];
            }
            $textStart = null;
        }

        return $paragraphs;
    }

    /**
     * Where the body's own Q&A section starts, or null when it has none.
     *
     * @param string $html
     * @return int|null
     */
    private function findQaStart(string $html): ?int
    {
        return preg_match(self::QA_PATTERN, $html, $match, PREG_OFFSET_CAPTURE) ? $match[0][1] : null;
    }

    /**
     * Plain text of a fragment, empty for one that holds only spaces or an image.
     *
     * @param string $fragment
     * @return string
     */
    private function toText(string $fragment): string
    {
        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        $text = html_entity_decode(strip_tags($fragment), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $text)));
    }
}
