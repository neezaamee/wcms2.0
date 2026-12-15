<?php

namespace App\Services;

/**
 * Pure-PHP ISO/IEC 18004 QR Code (Byte Mode, ECC Level L, Versions 1-4) SVG Generator.
 * Supports payloads up to 78 bytes without external extensions or Composer dependencies.
 */
class QrCodeService
{
    /** @var array<int, array{size: int, data_bytes: int, ecc_bytes: int, align: array<int>}> */
    private const VERSIONS = [
        1 => ['size' => 21, 'data_bytes' => 19, 'ecc_bytes' => 7,  'align' => []],
        2 => ['size' => 25, 'data_bytes' => 34, 'ecc_bytes' => 10, 'align' => [6, 18]],
        3 => ['size' => 29, 'data_bytes' => 55, 'ecc_bytes' => 15, 'align' => [6, 22]],
        4 => ['size' => 33, 'data_bytes' => 80, 'ecc_bytes' => 20, 'align' => [6, 26]],
    ];

    /** Precomputed 15-bit BCH format info for ECC-L (01) + Mask 0 (000) => 0x77C4 */
    private const FORMAT_BITS_L_MASK0 = 0x77C4;

    public static function getSvg(string $payload, int $pixelSize = 140, int $marginModules = 2): string
    {
        $bytes = array_values(unpack('C*', $payload));
        $len = count($bytes);

        $version = 4;
        foreach (self::VERSIONS as $v => $spec) {
            if ($len + 2 <= $spec['data_bytes']) {
                $version = $v;
                break;
            }
        }

        $spec = self::VERSIONS[$version];
        if ($len + 2 > $spec['data_bytes']) {
            $bytes = array_slice($bytes, 0, $spec['data_bytes'] - 2);
            $len = count($bytes);
        }

        $codewords = self::encodeCodewords($bytes, $spec['data_bytes'], $spec['ecc_bytes']);
        $matrix = self::buildMatrix($spec['size'], $spec['align'], $codewords);

        $totalModules = $spec['size'] + ($marginModules * 2);
        $rects = [];

        for ($r = 0; $r < $spec['size']; $r++) {
            for ($c = 0; $c < $spec['size']; $c++) {
                if ($matrix[$r][$c] === 1) {
                    $x = $c + $marginModules;
                    $y = $r + $marginModules;
                    $rects[] = "<rect x=\"{$x}\" y=\"{$y}\" width=\"1\" height=\"1\"/>";
                }
            }
        }

        $paths = implode('', $rects);

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$pixelSize}\" height=\"{$pixelSize}\" viewBox=\"0 0 {$totalModules} {$totalModules}\" shape-rendering=\"crispEdges\">"
            . "<rect width=\"{$totalModules}\" height=\"{$totalModules}\" fill=\"#ffffff\"/>"
            . "<g fill=\"#000000\">{$paths}</g></svg>";
    }

    public static function getDataUri(string $payload, int $pixelSize = 140): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode(self::getSvg($payload, $pixelSize));
    }

    /**
     * @param array<int, int> $bytes
     * @return array<int, int>
     */
    private static function encodeCodewords(array $bytes, int $dataCap, int $eccCount): array
    {
        $bits = '0100' . str_pad(decbin(count($bytes)), 8, '0', STR_PAD_LEFT);
        foreach ($bytes as $b) {
            $bits .= str_pad(decbin($b), 8, '0', STR_PAD_LEFT);
        }

        $maxBits = $dataCap * 8;
        $bits .= str_repeat('0', min(4, max(0, $maxBits - strlen($bits))));
        if (strlen($bits) % 8 !== 0) {
            $bits .= str_repeat('0', 8 - (strlen($bits) % 8));
        }

        $data = [];
        for ($i = 0; $i < strlen($bits); $i += 8) {
            $data[] = bindec(substr($bits, $i, 8));
        }

        $pads = [0xEC, 0x11];
        $p = 0;
        while (count($data) < $dataCap) {
            $data[] = $pads[$p % 2];
            $p++;
        }

        $ecc = self::reedSolomon($data, $eccCount);

        return array_merge($data, $ecc);
    }

    /**
     * @param array<int, int> $data
     * @return array<int, int>
     */
    private static function reedSolomon(array $data, int $degree): array
    {
        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            $exp[$i] = $exp[$i - 255];
        }

        $mul = fn(int $a, int $b): int => ($a === 0 || $b === 0) ? 0 : $exp[$log[$a] + $log[$b]];

        $gen = [1];
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $root = $exp[$i];
            foreach ($gen as $j => $coef) {
                $next[$j] ^= $coef;
                $next[$j + 1] ^= $mul($coef, $root);
            }
            $gen = $next;
        }

        $rem = array_fill(0, $degree, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($rem);
            $rem[] = 0;
            for ($j = 0; $j < $degree; $j++) {
                $rem[$j] ^= $mul($gen[$j + 1], $factor);
            }
        }

        return $rem;
    }

    /**
     * @param array<int> $alignCenters
     * @param array<int, int> $codewords
     * @return array<int, array<int, int>>
     */
    private static function buildMatrix(int $size, array $alignCenters, array $codewords): array
    {
        $m = array_fill(0, $size, array_fill(0, $size, 0));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        $placeFinder = function (int $row, int $col) use (&$m, &$reserved, $size) {
            for ($dr = -1; $dr <= 7; $dr++) {
                for ($dc = -1; $dc <= 7; $dc++) {
                    $r = $row + $dr;
                    $c = $col + $dc;
                    if ($r < 0 || $r >= $size || $c < 0 || $c >= $size) {
                        continue;
                    }
                    $inOuter = ($dr >= 0 && $dr <= 6 && $dc >= 0 && $dc <= 6);
                    $onBorder = ($dr === 0 || $dr === 6 || $dc === 0 || $dc === 6);
                    $inCore = ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4);
                    $m[$r][$c] = ($inOuter && ($onBorder || $inCore)) ? 1 : 0;
                    $reserved[$r][$c] = true;
                }
            }
        };

        $placeFinder(0, 0);
        $placeFinder(0, $size - 7);
        $placeFinder($size - 7, 0);

        // Alignment patterns (Version 2-4)
        foreach ($alignCenters as $ar) {
            foreach ($alignCenters as $ac) {
                if ($reserved[$ar][$ac]) {
                    continue;
                }
                for ($dr = -2; $dr <= 2; $dr++) {
                    for ($dc = -2; $dc <= 2; $dc++) {
                        $m[$ar + $dr][$ac + $dc] = (max(abs($dr), abs($dc)) !== 1) ? 1 : 0;
                        $reserved[$ar + $dr][$ac + $dc] = true;
                    }
                }
            }
        }

        // Timing patterns
        for ($i = 8; $i < $size - 8; $i++) {
            if (! $reserved[6][$i]) {
                $m[6][$i] = ($i % 2 === 0) ? 1 : 0;
                $reserved[6][$i] = true;
            }
            if (! $reserved[$i][6]) {
                $m[$i][6] = ($i % 2 === 0) ? 1 : 0;
                $reserved[$i][6] = true;
            }
        }

        // Dark module & reserve format info areas
        $m[$size - 8][8] = 1;
        $reserved[$size - 8][8] = true;

        for ($i = 0; $i < 9; $i++) {
            if ($i < $size) {
                $reserved[8][$i] = true;
                $reserved[$i][8] = true;
            }
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$size - 1 - $i] = true;
            $reserved[$size - 1 - $i][8] = true;
        }

        // Data bits with Mask 0: ((r + c) % 2 === 0)
        $bitIdx = 0;
        $totalBits = count($codewords) * 8;
        $upward = true;

        for ($col = $size - 1; $col >= 1; $col -= 2) {
            if ($col === 6) {
                $col--;
            }
            for ($step = 0; $step < $size; $step++) {
                $r = $upward ? ($size - 1 - $step) : $step;
                for ($dx = 0; $dx < 2; $dx++) {
                    $c = $col - $dx;
                    if ($reserved[$r][$c]) {
                        continue;
                    }
                    $bit = 0;
                    if ($bitIdx < $totalBits) {
                        $byte = $codewords[intdiv($bitIdx, 8)];
                        $bit = ($byte >> (7 - ($bitIdx % 8))) & 1;
                        $bitIdx++;
                    }
                    if ((($r + $c) % 2) === 0) {
                        $bit ^= 1;
                    }
                    $m[$r][$c] = $bit;
                }
            }
            $upward = ! $upward;
        }

        // Write 15-bit Format Information (ECC-L, Mask 0)
        $fmt = self::FORMAT_BITS_L_MASK0;
        $aroundTopLeftRows = [8, 8, 8, 8, 8, 8, 8, 8, 7, 5, 4, 3, 2, 1, 0];
        $aroundTopLeftCols = [0, 1, 2, 3, 4, 5, 7, 8, 8, 8, 8, 8, 8, 8, 8];

        for ($i = 0; $i < 15; $i++) {
            $bit = ($fmt >> (14 - $i)) & 1;
            $m[$aroundTopLeftRows[$i]][$aroundTopLeftCols[$i]] = $bit;

            if ($i < 7) {
                $m[$size - 1 - $i][8] = $bit;
            } else {
                $m[8][$size - 15 + $i] = $bit;
            }
        }

        return $m;
    }
}
