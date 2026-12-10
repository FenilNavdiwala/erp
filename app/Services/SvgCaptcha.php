<?php

namespace App\Services;

class SvgCaptcha
{
    public const SESSION_KEY = 'login_captcha';

    private const CHARSET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** 5×7 bitmap glyphs. Ambiguous characters (0, 1, I, O) are omitted. */
    private const GLYPHS = [
        'A' => ['01110', '10001', '10001', '11111', '10001', '10001', '10001'],
        'B' => ['11110', '10001', '10001', '11110', '10001', '10001', '11110'],
        'C' => ['01111', '10000', '10000', '10000', '10000', '10000', '01111'],
        'D' => ['11110', '10001', '10001', '10001', '10001', '10001', '11110'],
        'E' => ['11111', '10000', '10000', '11110', '10000', '10000', '11111'],
        'F' => ['11111', '10000', '10000', '11110', '10000', '10000', '10000'],
        'G' => ['01111', '10000', '10000', '10111', '10001', '10001', '01111'],
        'H' => ['10001', '10001', '10001', '11111', '10001', '10001', '10001'],
        'J' => ['00111', '00010', '00010', '00010', '10010', '10010', '01100'],
        'K' => ['10001', '10010', '10100', '11000', '10100', '10010', '10001'],
        'L' => ['10000', '10000', '10000', '10000', '10000', '10000', '11111'],
        'M' => ['10001', '11011', '10101', '10001', '10001', '10001', '10001'],
        'N' => ['10001', '11001', '10101', '10011', '10001', '10001', '10001'],
        'P' => ['11110', '10001', '10001', '11110', '10000', '10000', '10000'],
        'Q' => ['01110', '10001', '10001', '10001', '10101', '10010', '01101'],
        'R' => ['11110', '10001', '10001', '11110', '10100', '10010', '10001'],
        'S' => ['01111', '10000', '10000', '01110', '00001', '00001', '11110'],
        'T' => ['11111', '00100', '00100', '00100', '00100', '00100', '00100'],
        'U' => ['10001', '10001', '10001', '10001', '10001', '10001', '01110'],
        'V' => ['10001', '10001', '10001', '10001', '01010', '01010', '00100'],
        'W' => ['10001', '10001', '10001', '10101', '10101', '10101', '01010'],
        'X' => ['10001', '10001', '01010', '00100', '01010', '10001', '10001'],
        'Y' => ['10001', '10001', '01010', '00100', '00100', '00100', '00100'],
        'Z' => ['11111', '00001', '00010', '00100', '01000', '10000', '11111'],
        '2' => ['01110', '10001', '00001', '00110', '01000', '10000', '11111'],
        '3' => ['11110', '00001', '00001', '01110', '00001', '00001', '11110'],
        '4' => ['00110', '01010', '10010', '11111', '00010', '00010', '00010'],
        '5' => ['11111', '10000', '11110', '00001', '00001', '10001', '01110'],
        '6' => ['01110', '10000', '11110', '10001', '10001', '10001', '01110'],
        '7' => ['11111', '00001', '00010', '00100', '01000', '01000', '01000'],
        '8' => ['01110', '10001', '10001', '01110', '10001', '10001', '01110'],
        '9' => ['01110', '10001', '10001', '01111', '00001', '00001', '01110'],
    ];

    public static function issue(int $length = 5): string
    {
        $code = '';
        $max = strlen(self::CHARSET) - 1;

        for ($i = 0; $i < $length; $i++) {
            $code .= self::CHARSET[random_int(0, $max)];
        }

        session([self::SESSION_KEY => $code]);

        return self::render($code);
    }

    public static function matches(?string $input): bool
    {
        $expected = session()->pull(self::SESSION_KEY);

        if (!is_string($expected) || $expected === '' || !is_string($input)) {
            return false;
        }

        $given = strtoupper((string) preg_replace('/\s+/', '', $input));

        if (strlen($given) !== strlen($expected)) {
            return false;
        }

        return hash_equals($expected, $given);
    }

    private static function render(string $code): string
    {
        $cell = 4;
        $gap = 14;
        $padX = 16;
        $padY = 16;
        $glyphWidth = 5 * $cell;
        $glyphHeight = 7 * $cell;
        $length = strlen($code);
        $width = ($padX * 2) + ($length * $glyphWidth) + (($length - 1) * $gap);
        $height = ($padY * 2) + $glyphHeight;

        $ink = ['#0f172a', '#1e3a8a', '#1d4ed8', '#0f766e', '#334155'];
        $parts = [];

        $parts[] = sprintf(
            '<rect width="%d" height="%d" rx="8" fill="#f8fafc"/>',
            $width,
            $height
        );

        for ($i = 0; $i < 7; $i++) {
            $parts[] = sprintf(
                '<path d="M0 %d C %d %d, %d %d, %d %d" fill="none" stroke="%s" stroke-width="1.2" opacity="0.55"/>',
                random_int(8, $height - 8),
                (int) ($width * 0.3),
                random_int(0, $height),
                (int) ($width * 0.7),
                random_int(0, $height),
                $width,
                random_int(4, $height - 4),
                $i % 2 === 0 ? '#93c5fd' : '#cbd5e1'
            );
        }

        $x = $padX;
        foreach (str_split($code) as $char) {
            $rows = self::GLYPHS[$char];
            $color = $ink[array_rand($ink)];
            $centerX = $x + ($glyphWidth / 2);
            $centerY = $height / 2;
            $rotation = random_int(-16, 16);
            $shiftY = random_int(-3, 3);
            $rects = [];

            foreach ($rows as $row => $bits) {
                for ($col = 0; $col < 5; $col++) {
                    if ($bits[$col] !== '1') {
                        continue;
                    }

                    $rects[] = sprintf(
                        '<rect x="%d" y="%d" width="%d" height="%d" rx="0.8" fill="%s"/>',
                        $x + ($col * $cell),
                        $padY + $shiftY + ($row * $cell),
                        $cell - 0.4,
                        $cell - 0.4,
                        $color
                    );
                }
            }

            $parts[] = sprintf(
                '<g transform="rotate(%d %.1f %.1f)">%s</g>',
                $rotation,
                $centerX,
                $centerY,
                implode('', $rects)
            );

            $x += $glyphWidth + $gap;
        }

        for ($i = 0; $i < 28; $i++) {
            $parts[] = sprintf(
                '<circle cx="%d" cy="%d" r="%s" fill="%s" opacity="0.7"/>',
                random_int(4, $width - 4),
                random_int(4, $height - 4),
                random_int(0, 1) === 0 ? '1' : '1.4',
                random_int(0, 1) === 0 ? '#64748b' : '#94a3b8'
            );
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d" role="img" aria-label="Security code">%s</svg>',
            $width,
            $height,
            $width,
            $height,
            implode('', $parts)
        );
    }
}
