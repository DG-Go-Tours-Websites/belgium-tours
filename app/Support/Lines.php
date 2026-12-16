<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Plain text typed in an admin box, shown the way it was typed: an empty line starts a new paragraph, a single new line stays
 * a new line, and lines starting with "-", "*" or "•" become a bulleted list. Everything is escaped. Style: .rich-lines (app.css).
 * With $bulletLines (tour highlights) every line of a block of two or more lines is a bullet, except a line ending in ":", which stays a heading.
 */
class Lines
{
    public static function html(?string $text, bool $bulletLines = false): HtmlString
    {
        $html = '';
        foreach (preg_split('/\n\s*\n/', str_replace(["\r\n", "\r"], "\n", trim((string) $text))) as $block) {
            $lines = [];
            $items = [];
            $flush = function () use (&$html, &$lines, &$items) {
                $html .= $lines ? '<p>'.implode('<br>', $lines).'</p>' : '';
                $html .= $items ? '<ul><li>'.implode('</li><li>', $items).'</li></ul>' : '';
                $lines = $items = [];
            };
            $all = explode("\n", $block);
            $listed = $bulletLines && count($all) > 1;
            foreach ($all as $line) {
                if (preg_match('/^\s*[-*•]\s+(.*)$/u', $line, $m)) {
                    if ($lines) {
                        $flush();
                    }
                    $items[] = e(trim($m[1]));
                } elseif ($listed && trim($line) !== '' && ! str_ends_with(trim($line), ':')) {
                    if ($lines) {
                        $flush();
                    }
                    $items[] = e(trim($line));
                } elseif (trim($line) !== '') {
                    if ($items) {
                        $flush();
                    }
                    $lines[] = e(trim($line));
                }
            }
            $flush();
        }

        return new HtmlString($html);
    }
}
