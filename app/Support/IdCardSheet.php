<?php

namespace App\Support;

/**
 * Paper and card geometry for the ID card print sheet.
 *
 * The controller, the validator and the print view all used to carry their own copy of
 * these tables, and the print view interpolated the raw `paper` and `paper_orientation`
 * request values straight into a CSS `@page` rule. Everything geometric now comes from
 * here, and a value that is not a key in one of these tables never reaches the stylesheet.
 */
final class IdCardSheet
{
    /** Paper name => [short edge mm, long edge mm], and the CSS `@page size` keyword. */
    public const PAPERS = [
        'a4' => [210.0, 297.0, 'A4'],
        'a3' => [297.0, 420.0, 'A3'],
        'letter' => [215.9, 279.4, 'Letter'],
        'legal' => [215.9, 355.6, 'Legal'],
    ];

    /** Card size key => [width mm, height mm, label]. 'template' and 'custom' are resolved separately. */
    public const CARD_SIZES = [
        'cr80_portrait' => [54.0, 85.6, 'CR80 Portrait — 54 × 85.6 mm'],
        'cr80_landscape' => [85.6, 54.0, 'CR80 Landscape — 85.6 × 54 mm'],
        'a7_portrait' => [74.0, 105.0, 'A7 Badge — 74 × 105 mm'],
        'a7_landscape' => [105.0, 74.0, 'A7 Badge Landscape — 105 × 74 mm'],
        'a6_portrait' => [105.0, 148.0, 'A6 Portrait — 105 × 148 mm'],
        'a6_landscape' => [148.0, 105.0, 'A6 Landscape — 148 × 105 mm'],
    ];

    public const ORIENTATIONS = ['portrait', 'landscape'];

    public const OUTPUT_TYPES = ['preview', 'pdf', 'images'];

    /** The smallest and largest card a sheet can usefully carry, in mm. */
    public const MIN_CARD_MM = 20.0;
    public const MAX_CARD_MM = 400.0;

    /**
     * Most desktop printers cannot print to the paper edge. Below this margin the sheet
     * is either clipped or silently scaled by the driver, which ruins the card geometry —
     * so the print view says so rather than letting the user find out after cutting.
     */
    public const SAFE_MARGIN_MM = 5.0;

    public static function paperKeys(): array
    {
        return array_keys(self::PAPERS);
    }

    public static function cardSizeKeys(): array
    {
        return array_keys(self::CARD_SIZES);
    }

    /** The keys the card_size field accepts, including the two that resolve elsewhere. */
    public static function cardSizeChoices(): array
    {
        return array_merge(['template', 'custom'], self::cardSizeKeys());
    }

    /** The CSS `@page size` keyword for a paper key. Never raw request text. */
    public static function cssPageSize(string $paper, string $orientation): string
    {
        $keyword = self::PAPERS[strtolower($paper)][2] ?? 'A4';
        $orientation = in_array(strtolower($orientation), self::ORIENTATIONS, true)
            ? strtolower($orientation)
            : 'portrait';

        return $keyword . ' ' . $orientation;
    }

    /**
     * Resolve the card's physical size in mm.
     *
     * @param object|null $template a row of id_card_templates
     */
    public static function cardDimensions(
        string $cardSize,
        ?object $template = null,
        ?float $customWidth = null,
        ?float $customHeight = null
    ): array {
        if ($cardSize === 'custom') {
            return [
                'width' => self::clampCard($customWidth ?? 54.0),
                'height' => self::clampCard($customHeight ?? 85.6),
            ];
        }

        if ($cardSize === 'template' && $template) {
            return [
                'width' => self::clampCard((float) ($template->width_mm ?? 54.0)),
                'height' => self::clampCard((float) ($template->height_mm ?? 85.6)),
            ];
        }

        $size = self::CARD_SIZES[$cardSize] ?? self::CARD_SIZES['cr80_portrait'];

        return ['width' => $size[0], 'height' => $size[1]];
    }

    private static function clampCard(float $mm): float
    {
        if ($mm <= 0) {
            return 54.0;
        }

        return min(self::MAX_CARD_MM, max(self::MIN_CARD_MM, $mm));
    }

    /**
     * Work out the imposition grid: how many cards fit, where each column and row starts,
     * and where the crop marks go.
     */
    public static function specs(
        string $paper,
        string $orientation,
        float $cardW,
        float $cardH,
        float $marginMm,
        float $gapMm,
        bool $alignCenter
    ): array {
        $base = self::PAPERS[strtolower($paper)] ?? self::PAPERS['a4'];

        if (strtolower($orientation) === 'landscape') {
            $sheetW = $base[1];
            $sheetH = $base[0];
        } else {
            $sheetW = $base[0];
            $sheetH = $base[1];
        }

        $cardW = self::clampCard($cardW);
        $cardH = self::clampCard($cardH);
        $margin = max(0.0, min(50.0, $marginMm));
        $gap = max(0.0, min(30.0, $gapMm));

        // A card wider than the printable area would be clipped at the sheet edge rather
        // than being rejected, which is how a run of unusable sheets used to happen. The
        // margin gives way first, and only then do we report that it does not fit.
        $usableW = $sheetW - 2 * $margin;
        $usableH = $sheetH - 2 * $margin;
        $oversized = ($cardW > $usableW) || ($cardH > $usableH);

        if ($oversized) {
            $margin = 0.0;
            $usableW = $sheetW;
            $usableH = $sheetH;
        }

        $cols = max(1, (int) floor(($usableW + $gap) / ($cardW + $gap)));
        $rows = max(1, (int) floor(($usableH + $gap) / ($cardH + $gap)));
        $perSheet = $cols * $rows;

        $gridW = $cols * $cardW + ($cols - 1) * $gap;
        $gridH = $rows * $cardH + ($rows - 1) * $gap;

        $startX = $alignCenter ? max(0.0, ($sheetW - $gridW) / 2) : $margin;
        $startY = $alignCenter ? max(0.0, ($sheetH - $gridH) / 2) : $margin;

        $colCuts = [];
        for ($c = 0; $c < $cols; $c++) {
            $left = $startX + $c * ($cardW + $gap);
            $colCuts[] = ['left' => round($left, 2), 'right' => round($left + $cardW, 2)];
        }

        $rowCuts = [];
        for ($r = 0; $r < $rows; $r++) {
            $top = $startY + $r * ($cardH + $gap);
            $rowCuts[] = ['top' => round($top, 2), 'bottom' => round($top + $cardH, 2)];
        }

        return [
            'sheetW' => $sheetW,
            'sheetH' => $sheetH,
            'cols' => $cols,
            'rows' => $rows,
            'perSheet' => $perSheet,
            'startX' => round($startX, 2),
            'startY' => round($startY, 2),
            'marginMm' => round($margin, 2),
            'gapMm' => round($gap, 2),
            'colCuts' => $colCuts,
            'rowCuts' => $rowCuts,
            // True when the card could only be placed by dropping the margin to zero,
            // so the print view can warn that the printer will clip it.
            'oversized' => $oversized,
            'tightMargin' => $margin < self::SAFE_MARGIN_MM,
        ];
    }
}
