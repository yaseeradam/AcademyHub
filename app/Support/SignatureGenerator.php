<?php

namespace App\Support;

class SignatureGenerator
{
    public const STYLES = [
        'classic'   => 'Classic Flourish',
        'executive' => 'Executive Loop',
        'minimal'   => 'Clean Script',
    ];

    public const COLORS = [
        '#0b2a5b' => 'Navy Fountain Ink',
        '#0f172a' => 'Jet Black Ink',
        '#1d4ed8' => 'Royal Blue Ink',
        '#064e3b' => 'Emerald Ink',
    ];

    /**
     * Generate a crisp vector handwritten signature SVG string from any name or initials.
     * Pure SVG cubic Bezier paths so DomPDF, WhatsApp PDFs, and browser previews render identically
     * with zero external font dependencies.
     */
    public static function toSvg(string $name, string $style = 'classic', string $color = '#0b2a5b'): string
    {
        $cleanName = trim(preg_replace('/\s+/', ' ', $name) ?? '');
        if ($cleanName === '') {
            $cleanName = 'yk';
        }

        $color = preg_match('/^#[0-9A-Fa-f]{6}$/', $color) ? $color : '#0b2a5b';
        $style = array_key_exists($style, self::STYLES) ? $style : 'classic';

        // Preserve the exact beloved "yk" fountain-pen vector signature when name is "yk" in classic style
        if (mb_strtolower($cleanName) === 'yk' && $style === 'classic') {
            return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 56">'
                . '<path d="M 34,23 C 38,16 42,14 43,20 C 44,26 42,31 47,31 C 52,31 57,22 60,16 L 49,45 C 46,52 39,53 38,48 C 37,43 47,35 64,26 C 73,21 81,11 84,5 C 86,2 81,3 78,9 C 74,17 69,29 66,38" fill="none" stroke="' . $color . '" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>'
                . '<path d="M 69,28 C 76,20 86,16 89,20 C 91,23 82,28 73,29 C 79,30 84,36 94,37 C 105,38 120,33 134,28" fill="none" stroke="' . $color . '" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>'
                . '</svg>';
        }

        // For executive style with multi-word full names (e.g. "Yasir Adamu"), format as Initials + Last Name (e.g. "Y. Adamu")
        // if longer than 12 chars so it looks like a real fast executive signature.
        $renderText = $cleanName;
        if ($style === 'executive' && mb_strlen($cleanName) > 11 && str_contains($cleanName, ' ')) {
            $parts = array_values(array_filter(explode(' ', $cleanName)));
            if (count($parts) >= 2) {
                $last = array_pop($parts);
                $initials = implode('.', array_map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)), $parts)) . '. ';
                $renderText = $initials . $last;
            }
        }

        // Limit max rendered length to keep proportions natural
        $renderText = mb_substr($renderText, 0, 26);

        $paths = [];
        $extras = [];
        $cursorX = 18.0;
        $prevExitY = null;
        $chars = preg_split('//u', $renderText, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $currentStroke = '';
        $wordStartX = $cursorX;

        foreach ($chars as $idx => $ch) {
            if ($ch === ' ') {
                if ($currentStroke !== '') {
                    $paths[] = $currentStroke;
                    $currentStroke = '';
                }
                $prevExitY = null;
                $cursorX += 11.5;
                $wordStartX = $cursorX;
                continue;
            }

            // Slight organic human wave across character positions
            $jitterY = round(sin($idx * 1.7) * 0.65, 2);
            $scaleX = ($style === 'executive') ? 0.94 : 1.0;

            $glyph = self::glyph($ch);
            $w = $glyph['w'] * $scaleX;
            $entryY = $glyph['entryY'] + $jitterY;
            $exitY = $glyph['exitY'] + $jitterY;
            $connectFromPrev = $prevExitY !== null && ($glyph['connectIn'] ?? true);

            if (! $connectFromPrev) {
                if ($currentStroke !== '') {
                    $paths[] = $currentStroke;
                }
                $currentStroke = sprintf('M %.2f,%.2f', $cursorX + ($glyph['startX'] ?? 0) * $scaleX, $entryY);
            } else {
                $midX = $cursorX - 1.2;
                $currentStroke .= sprintf(
                    ' C %.2f,%.2f %.2f,%.2f %.2f,%.2f',
                    $midX,
                    $prevExitY,
                    $cursorX - 0.4,
                    $entryY,
                    $cursorX + ($glyph['startX'] ?? 0) * $scaleX,
                    $entryY
                );
            }

            foreach ($glyph['segs'] as $seg) {
                $cmd = $seg[0];
                if ($cmd === 'C') {
                    $currentStroke .= sprintf(
                        ' C %.2f,%.2f %.2f,%.2f %.2f,%.2f',
                        $cursorX + $seg[1] * $scaleX,
                        $seg[2] + $jitterY,
                        $cursorX + $seg[3] * $scaleX,
                        $seg[4] + $jitterY,
                        $cursorX + $seg[5] * $scaleX,
                        $seg[6] + $jitterY
                    );
                } elseif ($cmd === 'L') {
                    $currentStroke .= sprintf(
                        ' L %.2f,%.2f',
                        $cursorX + $seg[1] * $scaleX,
                        $seg[2] + $jitterY
                    );
                }
            }

            if (! empty($glyph['extras'])) {
                foreach ($glyph['extras'] as $ex) {
                    $extras[] = self::translatePath($ex, $cursorX, $jitterY, $scaleX);
                }
            }

            $prevExitY = ($glyph['connectOut'] ?? true) ? $exitY : null;
            if ($prevExitY === null && $currentStroke !== '') {
                $paths[] = $currentStroke;
                $currentStroke = '';
            }

            $cursorX += $w;
        }

        // Tail flourish extending from the final pen exit
        $endX = $cursorX;
        $startX = 18.0;
        $span = max(36.0, $endX - $startX);

        if ($style === 'classic') {
            if ($currentStroke !== '' && $prevExitY !== null) {
                $currentStroke .= sprintf(
                    ' C %.2f,%.2f %.2f,%.2f %.2f,%.2f',
                    $endX + 6,
                    $prevExitY - 1,
                    $endX + 13,
                    $prevExitY - 4,
                    $endX + 18,
                    $prevExitY - 7
                );
                $endX += 18;
            }
            if ($currentStroke !== '') {
                $paths[] = $currentStroke;
                $currentStroke = '';
            }
            // Graceful fountain-pen underline swash beneath the signature
            $uStart = $startX + min(10.0, $span * 0.08);
            $uEnd = $endX + 6.0;
            $uMid = ($uStart + $uEnd) / 2.0;
            $extras[] = sprintf(
                'M %.2f,46.5 C %.2f,42.0 %.2f,40.8 %.2f,43.2 C %.2f,44.4 %.2f,46.5 %.2f,45.0',
                $uStart,
                $uStart + ($uEnd - $uStart) * 0.35,
                $uMid + ($uEnd - $uStart) * 0.18,
                $uEnd,
                $uEnd + 3,
                $uEnd - 8,
                $uEnd - 16
            );
            $endX = $uEnd + 6;
        } elseif ($style === 'executive') {
            if ($currentStroke !== '' && $prevExitY !== null) {
                // Sweeping executive loop-back underneath and across
                $loopRight = $endX + 20.0;
                $loopLeft = max(10.0, $startX - 4.0);
                $currentStroke .= sprintf(
                    ' C %.2f,%.2f %.2f,47.5 %.2f,48.5 C %.2f,49.5 %.2f,44.0 %.2f,40.5',
                    $loopRight,
                    $prevExitY - 4.0,
                    $endX + 12.0,
                    ($startX + $endX) * 0.52,
                    $loopLeft + 8.0,
                    $loopLeft,
                    $endX + 14.0
                );
                $endX = $loopRight + 4.0;
            }
            if ($currentStroke !== '') {
                $paths[] = $currentStroke;
                $currentStroke = '';
            }
        } else {
            // Minimal clean script: gentle short release tail
            if ($currentStroke !== '' && $prevExitY !== null) {
                $currentStroke .= sprintf(
                    ' C %.2f,%.2f %.2f,%.2f %.2f,%.2f',
                    $endX + 4,
                    $prevExitY,
                    $endX + 8,
                    $prevExitY - 2,
                    $endX + 11,
                    $prevExitY - 3.5
                );
                $endX += 11;
            }
            if ($currentStroke !== '') {
                $paths[] = $currentStroke;
                $currentStroke = '';
            }
        }

        $viewWidth = max(150.0, round($endX + 18.0, 1));
        $viewHeight = 62.0;
        $strokeWidth = $style === 'executive' ? '2.25' : ($style === 'classic' ? '2.15' : '1.95');

        // Center short signatures inside the viewBox so they sit centered over the signature line
        $contentRight = $endX + 6.0;
        $offsetX = $contentRight < ($viewWidth - 20.0)
            ? round(($viewWidth - $contentRight) / 2.0, 1)
            : 4.0;

        $svgPaths = '';
        foreach ($paths as $d) {
            $svgPaths .= '<path d="' . $d . '" fill="none" stroke="' . $color . '" stroke-width="' . $strokeWidth . '" stroke-linecap="round" stroke-linejoin="round"/>';
        }
        foreach ($extras as $d) {
            $svgPaths .= '<path d="' . $d . '" fill="none" stroke="' . $color . '" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" opacity="0.92"/>';
        }

        // Apply natural fountain-pen right slant (skewX -12 deg) and slight upward signing angle (-2.2 deg)
        $transform = sprintf('translate(%.1f, 3.5) rotate(-2.2 %.1f 30) skewX(-12)', $offsetX + 7.0, $viewWidth / 2.0);

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %.1f %.1f"><g transform="%s">%s</g></svg>',
            $viewWidth,
            $viewHeight,
            $transform,
            $svgPaths
        );
    }

    /**
     * Return a base64 SVG data URI ready for DomPDF <img src="..."> rendering.
     */
    public static function toDataUri(string $name, string $style = 'classic', string $color = '#0b2a5b'): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode(self::toSvg($name, $style, $color));
    }

    private static function translatePath(array $rawSegs, float $ox, float $oy, float $sx): string
    {
        $out = '';
        foreach ($rawSegs as $seg) {
            if ($seg[0] === 'M') {
                $out .= sprintf('M %.2f,%.2f ', $ox + $seg[1] * $sx, $seg[2] + $oy);
            } elseif ($seg[0] === 'C') {
                $out .= sprintf(
                    'C %.2f,%.2f %.2f,%.2f %.2f,%.2f ',
                    $ox + $seg[1] * $sx,
                    $seg[2] + $oy,
                    $ox + $seg[3] * $sx,
                    $seg[4] + $oy,
                    $ox + $seg[5] * $sx,
                    $seg[6] + $oy
                );
            } elseif ($seg[0] === 'L') {
                $out .= sprintf('L %.2f,%.2f ', $ox + $seg[1] * $sx, $seg[2] + $oy);
            }
        }
        return trim($out);
    }

    /**
     * Cursive vector glyph table (baseline y=35, x-height y=23..35, ascender y=8, descender y=49).
     */
    private static function glyph(string $ch): array
    {
        static $map = null;
        if ($map === null) {
            $map = [
                // Lowercase cursive letters (connected entry -> exit)
                'a' => ['w' => 11.5, 'startX' => 8.5, 'entryY' => 25, 'exitY' => 33, 'segs' => [
                    ['C', 5.5, 21.5, 1.0, 24.5, 1.2, 31.0],
                    ['C', 1.4, 36.2, 6.8, 36.0, 8.6, 29.0],
                    ['C', 8.9, 25.5, 8.8, 33.8, 11.5, 33.0],
                ]],
                'b' => ['w' => 11.0, 'startX' => 1.0, 'entryY' => 33, 'exitY' => 27, 'segs' => [
                    ['C', 3.5, 24.0, 5.8, 11.0, 4.2, 8.5],
                    ['C', 2.4, 8.0, 1.4, 24.0, 2.2, 34.0],
                    ['C', 3.4, 37.0, 9.2, 35.5, 9.0, 29.0],
                    ['C', 8.8, 24.5, 5.5, 25.5, 11.0, 27.0],
                ]],
                'c' => ['w' => 9.5, 'startX' => 7.5, 'entryY' => 25, 'exitY' => 33, 'segs' => [
                    ['C', 4.5, 21.8, 1.0, 25.0, 1.4, 31.2],
                    ['C', 1.8, 36.2, 6.5, 35.8, 9.5, 33.0],
                ]],
                'd' => ['w' => 12.0, 'startX' => 8.5, 'entryY' => 25, 'exitY' => 33, 'segs' => [
                    ['C', 5.2, 21.8, 1.0, 25.0, 1.3, 31.5],
                    ['C', 1.6, 36.2, 7.2, 35.8, 8.8, 28.5],
                    ['C', 9.8, 20.0, 10.2, 10.0, 9.4, 8.5],
                    ['C', 8.6, 14.0, 8.5, 33.5, 12.0, 33.0],
                ]],
                'e' => ['w' => 9.8, 'startX' => 1.0, 'entryY' => 31, 'exitY' => 33, 'segs' => [
                    ['C', 4.8, 30.5, 8.2, 26.5, 6.8, 23.5],
                    ['C', 4.8, 21.2, 1.2, 25.5, 1.6, 31.5],
                    ['C', 2.0, 36.2, 6.8, 35.8, 9.8, 33.0],
                ]],
                'f' => ['w' => 10.0, 'startX' => 1.0, 'entryY' => 32, 'exitY' => 31, 'segs' => [
                    ['C', 4.2, 23.0, 7.2, 11.0, 5.5, 8.5],
                    ['C', 3.5, 8.0, 3.0, 26.0, 2.2, 46.5],
                    ['C', 1.8, 50.5, 5.5, 48.0, 5.2, 37.5],
                    ['C', 4.8, 33.5, 7.2, 32.0, 10.0, 31.0],
                ]],
                'g' => ['w' => 11.5, 'startX' => 8.5, 'entryY' => 25, 'exitY' => 32, 'segs' => [
                    ['C', 5.2, 21.8, 1.0, 25.0, 1.4, 31.2],
                    ['C', 1.8, 36.0, 7.2, 35.5, 8.8, 27.5],
                    ['C', 8.6, 35.0, 8.2, 47.5, 5.0, 49.5],
                    ['C', 1.8, 50.5, 1.5, 43.0, 11.5, 32.0],
                ]],
                'h' => ['w' => 12.0, 'startX' => 1.0, 'entryY' => 33, 'exitY' => 33, 'segs' => [
                    ['C', 3.5, 23.0, 5.5, 11.0, 4.0, 8.5],
                    ['C', 2.5, 8.5, 1.8, 25.0, 2.0, 35.0],
                    ['C', 3.5, 27.0, 7.8, 22.8, 9.0, 26.5],
                    ['C', 9.8, 30.0, 9.4, 35.2, 12.0, 33.0],
                ]],
                'i' => ['w' => 6.8, 'startX' => 1.0, 'entryY' => 32, 'exitY' => 33, 'segs' => [
                    ['C', 2.2, 29.0, 3.2, 25.0, 3.4, 23.5],
                    ['C', 3.2, 29.5, 3.4, 35.5, 6.8, 33.0],
                ], 'extras' => [
                    [['M', 3.8, 17.8], ['C', 4.1, 17.2, 4.7, 17.2, 4.5, 18.1]],
                ]],
                'j' => ['w' => 7.8, 'startX' => 1.0, 'entryY' => 32, 'exitY' => 32, 'segs' => [
                    ['C', 2.5, 28.5, 3.8, 25.5, 4.2, 23.8],
                    ['C', 4.0, 34.0, 3.8, 47.5, 1.2, 49.5],
                    ['C', -1.2, 50.2, -0.5, 42.5, 7.8, 32.0],
                ], 'extras' => [
                    [['M', 4.5, 17.8], ['C', 4.8, 17.2, 5.4, 17.2, 5.2, 18.1]],
                ]],
                'k' => ['w' => 11.5, 'startX' => 1.0, 'entryY' => 33, 'exitY' => 33, 'segs' => [
                    ['C', 3.4, 23.0, 5.4, 11.0, 4.0, 8.5],
                    ['C', 2.5, 8.5, 1.8, 25.0, 2.0, 35.2],
                    ['C', 4.2, 28.0, 8.8, 22.5, 9.2, 25.2],
                    ['C', 9.4, 27.5, 5.2, 29.8, 4.2, 30.2],
                    ['C', 6.2, 31.2, 8.5, 35.5, 11.5, 33.0],
                ]],
                'l' => ['w' => 7.4, 'startX' => 1.0, 'entryY' => 33, 'exitY' => 33, 'segs' => [
                    ['C', 3.5, 24.0, 5.6, 11.0, 4.0, 8.5],
                    ['C', 2.2, 8.5, 1.6, 28.0, 3.2, 34.8],
                    ['C', 4.0, 36.2, 5.8, 35.0, 7.4, 33.0],
                ]],
                'm' => ['w' => 17.5, 'startX' => 1.0, 'entryY' => 31, 'exitY' => 33, 'segs' => [
                    ['C', 1.8, 26.0, 2.4, 23.5, 2.5, 35.0],
                    ['C', 3.8, 26.5, 6.8, 23.0, 8.0, 26.5],
                    ['C', 8.8, 29.5, 8.5, 34.8, 8.6, 35.0],
                    ['C', 10.2, 26.5, 13.2, 23.0, 14.5, 26.5],
                    ['C', 15.2, 30.0, 14.8, 35.5, 17.5, 33.0],
                ]],
                'n' => ['w' => 12.2, 'startX' => 1.0, 'entryY' => 31, 'exitY' => 33, 'segs' => [
                    ['C', 2.0, 26.0, 2.5, 23.8, 2.6, 35.0],
                    ['C', 4.2, 26.5, 7.8, 22.8, 9.2, 26.5],
                    ['C', 10.0, 30.2, 9.6, 35.5, 12.2, 33.0],
                ]],
                'o' => ['w' => 10.5, 'startX' => 5.2, 'entryY' => 23.5, 'exitY' => 27.5, 'segs' => [
                    ['C', 1.8, 23.8, 0.8, 29.5, 2.0, 33.8],
                    ['C', 3.4, 36.5, 8.4, 35.5, 8.8, 29.2],
                    ['C', 9.0, 24.5, 6.0, 23.2, 5.2, 25.5],
                    ['C', 5.5, 27.5, 8.2, 28.0, 10.5, 27.5],
                ]],
                'p' => ['w' => 11.2, 'startX' => 1.0, 'entryY' => 31, 'exitY' => 33, 'segs' => [
                    ['C', 2.0, 27.0, 2.5, 24.5, 2.2, 48.0],
                    ['C', 2.0, 38.0, 2.4, 29.0, 3.0, 26.5],
                    ['C', 4.8, 22.5, 9.5, 24.5, 9.2, 30.5],
                    ['C', 8.8, 35.5, 4.5, 35.5, 3.2, 33.5],
                    ['C', 5.5, 34.8, 8.8, 34.5, 11.2, 33.0],
                ]],
                'q' => ['w' => 11.5, 'startX' => 8.5, 'entryY' => 25, 'exitY' => 32, 'segs' => [
                    ['C', 5.2, 21.8, 1.0, 25.0, 1.4, 31.2],
                    ['C', 1.8, 36.0, 7.2, 35.5, 8.6, 27.5],
                    ['C', 8.2, 36.0, 7.8, 48.0, 8.2, 49.0],
                    ['C', 9.2, 44.5, 9.8, 36.5, 11.5, 32.0],
                ]],
                'r' => ['w' => 8.8, 'startX' => 1.0, 'entryY' => 32, 'exitY' => 33, 'segs' => [
                    ['C', 2.2, 28.0, 2.8, 23.8, 2.2, 23.5],
                    ['C', 3.8, 25.2, 6.2, 23.5, 7.0, 25.2],
                    ['C', 7.4, 29.5, 6.8, 35.2, 8.8, 33.0],
                ]],
                's' => ['w' => 9.5, 'startX' => 1.0, 'entryY' => 33, 'exitY' => 33, 'segs' => [
                    ['C', 3.2, 29.0, 4.8, 23.2, 5.5, 23.5],
                    ['C', 7.2, 25.5, 8.8, 31.5, 6.2, 34.8],
                    ['C', 4.0, 36.5, 1.8, 34.8, 2.8, 33.5],
                    ['C', 5.0, 34.5, 7.5, 34.2, 9.5, 33.0],
                ]],
                't' => ['w' => 8.5, 'startX' => 1.0, 'entryY' => 33, 'exitY' => 33, 'segs' => [
                    ['C', 2.8, 25.0, 4.2, 15.0, 4.2, 11.5],
                    ['C', 3.6, 21.0, 3.2, 34.2, 5.2, 35.2],
                    ['C', 6.4, 35.8, 7.5, 34.2, 8.5, 33.0],
                ], 'extras' => [
                    [['M', 1.4, 20.5], ['C', 3.8, 20.0, 6.5, 19.5, 8.2, 19.2]],
                ]],
                'u' => ['w' => 11.8, 'startX' => 1.0, 'entryY' => 28, 'exitY' => 33, 'segs' => [
                    ['C', 1.8, 25.0, 1.8, 24.0, 1.8, 31.8],
                    ['C', 1.8, 36.2, 6.8, 36.0, 8.4, 29.5],
                    ['C', 8.8, 24.5, 8.6, 35.2, 11.8, 33.0],
                ]],
                'v' => ['w' => 10.5, 'startX' => 1.0, 'entryY' => 26, 'exitY' => 27, 'segs' => [
                    ['C', 2.2, 24.5, 3.5, 35.2, 5.2, 35.2],
                    ['C', 7.0, 35.2, 8.6, 26.5, 8.4, 24.8],
                    ['C', 8.2, 26.5, 9.2, 27.5, 10.5, 27.0],
                ]],
                'w' => ['w' => 15.5, 'startX' => 1.0, 'entryY' => 26, 'exitY' => 27, 'segs' => [
                    ['C', 1.8, 24.5, 2.2, 35.2, 4.5, 35.2],
                    ['C', 6.4, 35.2, 7.4, 28.5, 7.6, 26.5],
                    ['C', 8.0, 31.5, 9.2, 35.4, 11.4, 35.2],
                    ['C', 13.2, 34.8, 14.0, 26.5, 13.6, 24.8],
                    ['C', 13.5, 26.5, 14.4, 27.4, 15.5, 27.0],
                ]],
                'x' => ['w' => 10.2, 'startX' => 1.0, 'entryY' => 26, 'exitY' => 33, 'segs' => [
                    ['C', 3.5, 24.0, 6.8, 35.5, 10.2, 33.0],
                ], 'extras' => [
                    [['M', 8.2, 24.0], ['C', 5.8, 27.5, 3.4, 32.0, 1.5, 35.2]],
                ]],
                'y' => ['w' => 11.8, 'startX' => 1.0, 'entryY' => 27, 'exitY' => 32, 'segs' => [
                    ['C', 1.8, 24.0, 1.8, 32.5, 3.2, 34.8],
                    ['C', 5.0, 36.2, 7.8, 32.5, 8.8, 24.8],
                    ['C', 8.4, 34.5, 7.8, 47.8, 4.5, 49.8],
                    ['C', 1.2, 50.8, 1.5, 42.5, 11.8, 32.0],
                ]],
                'z' => ['w' => 10.5, 'startX' => 1.0, 'entryY' => 25, 'exitY' => 32, 'segs' => [
                    ['C', 3.8, 23.5, 7.8, 23.5, 8.2, 25.0],
                    ['C', 6.2, 28.5, 3.5, 32.0, 2.2, 33.8],
                    ['C', 5.5, 33.5, 8.5, 45.5, 4.5, 49.2],
                    ['C', 1.5, 50.5, 2.0, 42.0, 10.5, 32.0],
                ]],

                // Punctuation
                '.' => ['w' => 5.5, 'startX' => 1.8, 'entryY' => 34.2, 'exitY' => 34.2, 'connectIn' => false, 'connectOut' => false, 'segs' => [
                    ['C', 2.4, 33.6, 3.2, 33.8, 2.6, 34.8],
                ]],
                '-' => ['w' => 8.0, 'startX' => 1.2, 'entryY' => 28.5, 'exitY' => 28.5, 'connectIn' => false, 'connectOut' => false, 'segs' => [
                    ['C', 3.2, 28.2, 5.4, 28.0, 6.8, 27.8],
                ]],
                "'" => ['w' => 4.5, 'startX' => 2.0, 'entryY' => 14.0, 'exitY' => 18.5, 'connectIn' => false, 'connectOut' => false, 'segs' => [
                    ['C', 2.2, 15.8, 1.6, 17.5, 1.2, 18.8],
                ]],
            ];

            // Calligraphic Uppercase Letters A-Z (start fresh stroke, exit ready to connect to lowercase)
            $caps = [
                'A' => ['w' => 16.5, 'startX' => 1.0, 'entryY' => 35.5, 'exitY' => 32.0, 'connectIn' => false, 'segs' => [
                    ['C', 4.5, 25.0, 9.5, 8.0, 11.2, 8.5],
                    ['C', 12.5, 9.2, 12.2, 28.0, 13.5, 35.2],
                    ['C', 14.2, 36.2, 15.2, 33.5, 16.5, 32.0],
                ], 'extras' => [
                    [['M', 2.8, 25.5], ['C', 7.2, 24.2, 12.2, 23.5, 15.5, 23.2]],
                ]],
                'B' => ['w' => 16.0, 'startX' => 3.5, 'entryY' => 9.5, 'exitY' => 32.5, 'connectIn' => false, 'segs' => [
                    ['C', 3.2, 19.0, 2.5, 29.0, 2.2, 35.5],
                    ['C', 1.8, 22.0, 2.5, 8.5, 8.8, 8.8],
                    ['C', 13.8, 9.0, 13.2, 18.5, 6.2, 21.2],
                    ['C', 14.2, 21.5, 15.2, 33.8, 7.2, 35.2],
                    ['C', 4.2, 35.6, 12.0, 34.5, 16.0, 32.5],
                ]],
                'C' => ['w' => 14.5, 'startX' => 12.8, 'entryY' => 12.5, 'exitY' => 32.5, 'connectIn' => false, 'segs' => [
                    ['C', 9.5, 7.2, 2.0, 12.0, 1.8, 24.5],
                    ['C', 1.6, 35.2, 8.8, 36.8, 14.5, 32.5],
                ]],
                'D' => ['w' => 16.5, 'startX' => 3.8, 'entryY' => 9.5, 'exitY' => 32.5, 'connectIn' => false, 'segs' => [
                    ['C', 3.2, 20.0, 2.6, 30.5, 1.5, 35.0],
                    ['C', 0.5, 35.5, 0.8, 31.5, 3.2, 32.5],
                    ['C', 8.5, 36.5, 15.2, 31.5, 14.8, 20.2],
                    ['C', 14.2, 9.5, 6.5, 7.5, 2.2, 11.5],
                ], 'connectOut' => false],
                'E' => ['w' => 14.5, 'startX' => 12.2, 'entryY' => 10.5, 'exitY' => 32.5, 'connectIn' => false, 'segs' => [
                    ['C', 7.5, 7.5, 2.5, 11.0, 3.2, 17.5],
                    ['C', 3.8, 21.0, 8.5, 21.5, 9.8, 20.8],
                    ['C', 5.2, 21.5, 1.4, 26.5, 2.2, 32.5],
                    ['C', 3.0, 36.8, 9.8, 36.0, 14.5, 32.5],
                ]],
                'F' => ['w' => 14.5, 'startX' => 2.5, 'entryY' => 11.5, 'exitY' => 33.0, 'connectIn' => false, 'connectOut' => false, 'segs' => [
                    ['C', 6.5, 9.0, 11.5, 8.5, 14.0, 9.2],
                    ['C', 9.5, 9.5, 6.5, 9.8, 6.2, 12.0],
                    ['C', 5.5, 20.5, 4.5, 31.5, 2.2, 35.8],
                ], 'extras' => [
                    [['M', 2.8, 22.2], ['C', 5.8, 21.5, 9.2, 21.0, 11.8, 20.8]],
                ]],
                'G' => ['w' => 15.8, 'startX' => 12.8, 'entryY' => 12.0, 'exitY' => 32.5, 'connectIn' => false, 'segs' => [
                    ['C', 8.8, 7.2, 1.8, 12.5, 1.8, 24.5],
                    ['C', 1.8, 35.0, 8.8, 36.5, 12.2, 28.5],
                    ['C', 12.8, 24.5, 9.5, 25.0, 12.5, 25.2],
                    ['C', 12.2, 31.5, 12.5, 35.5, 15.8, 32.5],
                ]],
                'H' => ['w' => 16.5, 'startX' => 3.5, 'entryY' => 9.0, 'exitY' => 32.5, 'connectIn' => false, 'segs' => [
                    ['C', 3.0, 19.5, 2.2, 29.5, 1.8, 35.5],
                    ['C', 2.5, 25.5, 8.5, 22.5, 12.2, 22.0],
                    ['C', 13.0, 15.0, 13.5, 9.5, 13.2, 8.8],
                    ['C', 12.5, 19.5, 12.2, 34.5, 16.5, 32.5],
                ]],
                'I' => ['w' => 11.0, 'startX' => 2.5, 'entryY' => 11.5, 'exitY' => 32.5, 'connectIn' => false, 'segs' => [
                    ['C', 5.2, 8.5, 8.2, 8.5, 7.5, 12.0],
                    ['C', 6.8, 20.5, 5.8, 31.5, 3.8, 35.2],
                    ['C', 2.2, 36.2, 7.2, 35.0, 11.0, 32.5],
                ]],
                'J' => ['w' => 12.5, 'startX' => 3.5, 'entryY' => 11.0, 'exitY' => 32.0, 'connectIn' => false, 'segs' => [
                    ['C', 6.8, 8.5, 10.5, 8.5, 9.8, 11.5],
                    ['C', 8.8, 22.5, 8.2, 44.5, 4.2, 48.5],
                    ['C', 0.8, 50.2, 0.5, 41.5, 12.5, 32.0],
                ]],
                'K' => ['w' => 16.0, 'startX' => 3.5, 'entryY' => 9.0, 'exitY' => 32.5, 'connectIn' => false, 'segs' => [
                    ['C', 3.0, 19.0, 2.2, 29.0, 2.0, 35.5],
                    ['C', 4.5, 25.5, 11.5, 14.0, 13.8, 9.8],
                    ['C', 10.5, 16.5, 6.2, 21.8, 4.8, 23.0],
                    ['C', 8.2, 25.0, 11.8, 35.5, 16.0, 32.5],
                ]],
                'L' => ['w' => 14.5, 'startX' => 5.5, 'entryY' => 9.5, 'exitY' => 32.8, 'connectIn' => false, 'segs' => [
                    ['C', 4.5, 18.0, 3.2, 30.5, 1.8, 34.5],
                    ['C', 1.0, 36.0, 4.2, 32.5, 7.5, 34.5],
                    ['C', 10.5, 36.0, 12.5, 34.2, 14.5, 32.8],
                ]],
                'M' => ['w' => 20.5, 'startX' => 1.2, 'entryY' => 35.5, 'exitY' => 32.5, 'connectIn' => false, 'segs' => [
                    ['C', 3.2, 25.0, 5.5, 9.0, 6.5, 9.0],
                    ['C', 7.8, 9.0, 9.0, 26.5, 10.2, 31.5],
                    ['C', 12.2, 22.0, 15.2, 8.8, 16.4, 9.0],
                    ['C', 17.4, 9.5, 16.8, 35.0, 20.5, 32.5],
                ]],
                'N' => ['w' => 17.5, 'startX' => 1.5, 'entryY' => 35.5, 'exitY' => 32.5, 'connectIn' => false, 'segs' => [
                    ['C', 3.2, 25.0, 5.2, 9.2, 6.2, 9.2],
                    ['C', 7.8, 9.5, 11.5, 32.0, 13.5, 34.8],
                    ['C', 14.8, 26.0, 15.8, 13.0, 16.2, 9.0],
                ], 'connectOut' => false],
                'O' => ['w' => 15.5, 'startX' => 9.5, 'entryY' => 9.5, 'exitY' => 26.0, 'connectIn' => false, 'segs' => [
                    ['C', 3.8, 8.8, 1.2, 17.5, 1.8, 27.5],
                    ['C', 2.4, 36.2, 10.8, 36.8, 13.5, 27.2],
                    ['C', 15.5, 18.0, 12.2, 9.8, 7.8, 11.5],
                    ['C', 5.8, 13.5, 9.5, 24.5, 15.5, 26.0],
                ]],
                'P' => ['w' => 14.5, 'startX' => 3.8, 'entryY' => 9.5, 'exitY' => 23.0, 'connectIn' => false, 'connectOut' => false, 'segs' => [
                    ['C', 3.2, 19.5, 2.5, 29.5, 2.2, 35.8],
                    ['C', 2.0, 22.0, 2.8, 8.5, 9.5, 9.0],
                    ['C', 14.8, 9.5, 14.2, 21.5, 4.2, 22.8],
                ]],
                'Q' => ['w' => 16.2, 'startX' => 9.5, 'entryY' => 9.5, 'exitY' => 34.0, 'connectIn' => false, 'segs' => [
                    ['C', 3.8, 8.8, 1.2, 17.5, 1.8, 27.5],
                    ['C', 2.4, 36.2, 10.8, 36.8, 13.5, 27.2],
                    ['C', 15.5, 18.0, 12.0, 9.8, 9.5, 9.5],
                ], 'extras' => [
                    [['M', 8.2, 29.5], ['C', 10.8, 32.5, 13.5, 36.5, 16.2, 34.0]],
                ]],
                'R' => ['w' => 16.2, 'startX' => 3.5, 'entryY' => 9.5, 'exitY' => 32.5, 'connectIn' => false, 'segs' => [
                    ['C', 3.0, 19.5, 2.4, 29.5, 2.0, 35.5],
                    ['C', 2.0, 21.5, 2.8, 8.5, 9.5, 9.0],
                    ['C', 14.5, 9.5, 13.8, 20.8, 4.5, 22.2],
                    ['C', 8.8, 23.8, 11.8, 35.5, 16.2, 32.5],
                ]],
                'S' => ['w' => 14.5, 'startX' => 12.2, 'entryY' => 11.5, 'exitY' => 32.5, 'connectIn' => false, 'segs' => [
                    ['C', 8.8, 7.2, 2.8, 10.2, 3.5, 16.2],
                    ['C', 4.2, 21.8, 12.8, 23.5, 12.2, 30.8],
                    ['C', 11.6, 36.5, 3.8, 36.5, 1.8, 32.5],
                    ['C', 4.5, 35.5, 10.5, 35.2, 14.5, 32.5],
                ]],
                'T' => ['w' => 14.5, 'startX' => 1.5, 'entryY' => 11.2, 'exitY' => 33.0, 'connectIn' => false, 'connectOut' => false, 'segs' => [
                    ['C', 5.8, 8.8, 10.8, 8.5, 14.2, 9.2],
                    ['C', 10.2, 9.2, 8.2, 9.8, 7.8, 12.2],
                    ['C', 7.0, 20.5, 6.0, 31.5, 4.2, 35.5],
                ]],
                'U' => ['w' => 16.5, 'startX' => 3.0, 'entryY' => 9.5, 'exitY' => 32.5, 'connectIn' => false, 'segs' => [
                    ['C', 2.2, 19.5, 1.8, 31.8, 5.2, 35.0],
                    ['C', 8.5, 37.2, 12.5, 31.5, 13.5, 10.0],
                    ['C', 12.8, 22.0, 12.5, 35.2, 16.5, 32.5],
                ]],
                'V' => ['w' => 15.2, 'startX' => 2.2, 'entryY' => 9.5, 'exitY' => 12.0, 'connectIn' => false, 'connectOut' => false, 'segs' => [
                    ['C', 3.5, 19.5, 5.5, 34.5, 7.5, 35.2],
                    ['C', 9.5, 34.5, 12.8, 17.5, 14.5, 9.5],
                ]],
                'W' => ['w' => 20.0, 'startX' => 1.8, 'entryY' => 9.5, 'exitY' => 12.0, 'connectIn' => false, 'connectOut' => false, 'segs' => [
                    ['C', 2.8, 19.5, 4.2, 34.8, 6.0, 35.2],
                    ['C', 7.8, 34.5, 9.2, 21.0, 10.2, 16.5],
                    ['C', 11.2, 22.0, 12.5, 34.8, 14.2, 35.2],
                    ['C', 16.0, 34.5, 18.2, 17.5, 19.5, 9.5],
                ]],
                'X' => ['w' => 15.5, 'startX' => 2.2, 'entryY' => 10.0, 'exitY' => 33.0, 'connectIn' => false, 'segs' => [
                    ['C', 5.8, 16.5, 10.2, 29.5, 14.8, 34.5],
                ], 'extras' => [
                    [['M', 13.5, 9.8], ['C', 9.5, 17.5, 5.2, 27.5, 1.8, 35.2]],
                ]],
                'Y' => ['w' => 15.5, 'startX' => 2.5, 'entryY' => 10.0, 'exitY' => 32.0, 'connectIn' => false, 'segs' => [
                    ['C', 2.5, 18.5, 3.8, 25.8, 6.8, 26.2],
                    ['C', 9.8, 26.2, 12.2, 17.5, 13.0, 9.8],
                    ['C', 11.8, 24.5, 10.5, 46.5, 6.2, 49.5],
                    ['C', 2.5, 50.8, 2.8, 41.5, 15.5, 32.0],
                ]],
                'Z' => ['w' => 15.2, 'startX' => 2.5, 'entryY' => 10.8, 'exitY' => 32.8, 'connectIn' => false, 'segs' => [
                    ['C', 6.5, 9.2, 11.5, 9.0, 13.2, 10.2],
                    ['C', 9.8, 18.5, 4.8, 28.5, 2.0, 34.8],
                    ['C', 6.2, 34.2, 11.2, 35.2, 15.2, 32.8],
                ]],
            ];

            $map = array_merge($map, $caps);
        }

        if (isset($map[$ch])) {
            return $map[$ch];
        }

        $lower = mb_strtolower($ch);
        if (isset($map[$lower])) {
            return $map[$lower];
        }

        // Fallback short dash connector for unsupported characters/digits
        return [
            'w' => 8.5,
            'startX' => 1.0,
            'entryY' => 28.0,
            'exitY' => 31.0,
            'segs' => [
                ['C', 3.5, 24.0, 6.2, 34.0, 8.5, 31.0],
            ],
        ];
    }
}
