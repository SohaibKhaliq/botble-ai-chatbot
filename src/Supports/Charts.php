<?php

namespace Botble\TrevoraChatbot\Supports;

/**
 * Small server-rendered SVG charts for the analytics dashboard.
 * No JavaScript dependency, works inside the Botble admin theme.
 */
class Charts
{
    public static function line(array $series, string $color = '#FFB91D', int $width = 720, int $height = 220): string
    {
        $values = array_values($series);
        $labels = array_keys($series);
        $count = max(1, count($values));
        $max = max(1, (float) max($values ?: [0]));
        $padL = 44;
        $padR = 12;
        $padT = 14;
        $padB = 26;
        $innerW = $width - $padL - $padR;
        $innerH = $height - $padT - $padB;

        $points = [];
        $dots = '';

        foreach ($values as $i => $value) {
            $x = $padL + ($count > 1 ? ($i / ($count - 1)) * $innerW : $innerW / 2);
            $y = $padT + $innerH - ((float) $value / $max) * $innerH;
            $points[] = round($x, 1) . ',' . round($y, 1);
            $dots .= '<circle cx="' . round($x, 1) . '" cy="' . round($y, 1) . '" r="3" fill="' . $color . '"><title>'
                . e($labels[$i] ?? '') . ': ' . e((string) $value) . '</title></circle>';
        }

        $grid = '';

        foreach ([0, 0.5, 1] as $fraction) {
            $y = $padT + $innerH - $fraction * $innerH;
            $grid .= '<line x1="' . $padL . '" y1="' . round($y, 1) . '" x2="' . ($width - $padR) . '" y2="' . round($y, 1) . '" stroke="#e5e7eb" stroke-width="1"/>';
            $grid .= '<text x="' . ($padL - 6) . '" y="' . round($y + 4, 1) . '" text-anchor="end" font-size="11" fill="#6b7280">' . e((string) round($max * $fraction, $max < 10 ? 2 : 0)) . '</text>';
        }

        $xLabels = '';
        $step = max(1, (int) ceil($count / 7));

        foreach ($labels as $i => $label) {
            if ($i % $step !== 0 && $i !== $count - 1) {
                continue;
            }

            $x = $padL + ($count > 1 ? ($i / ($count - 1)) * $innerW : $innerW / 2);
            $xLabels .= '<text x="' . round($x, 1) . '" y="' . ($height - 6) . '" text-anchor="middle" font-size="11" fill="#6b7280">' . e((string) $label) . '</text>';
        }

        return '<svg viewBox="0 0 ' . $width . ' ' . $height . '" width="100%" role="img" aria-label="Line chart">'
            . $grid
            . '<polyline fill="none" stroke="' . $color . '" stroke-width="2.5" points="' . implode(' ', $points) . '"/>'
            . $dots . $xLabels . '</svg>';
    }

    public static function bars(array $series, string $color = '#0ea5e9', int $width = 720, int $height = 220): string
    {
        $values = array_values($series);
        $labels = array_keys($series);
        $count = max(1, count($values));
        $max = max(1, (float) max($values ?: [0]));
        $padL = 44;
        $padR = 12;
        $padT = 14;
        $padB = 26;
        $innerW = $width - $padL - $padR;
        $innerH = $height - $padT - $padB;
        $slot = $innerW / $count;
        $barW = max(4, $slot * 0.62);

        $bars = '';
        $xLabels = '';
        $step = max(1, (int) ceil($count / 10));

        foreach ($values as $i => $value) {
            $h = ((float) $value / $max) * $innerH;
            $x = $padL + $i * $slot + ($slot - $barW) / 2;
            $y = $padT + $innerH - $h;
            $bars .= '<rect x="' . round($x, 1) . '" y="' . round($y, 1) . '" width="' . round($barW, 1) . '" height="' . round(max(1, $h), 1) . '" rx="3" fill="' . $color . '"><title>'
                . e((string) ($labels[$i] ?? '')) . ': ' . e((string) $value) . '</title></rect>';

            if ($i % $step === 0 || $i === $count - 1) {
                $xLabels .= '<text x="' . round($x + $barW / 2, 1) . '" y="' . ($height - 6) . '" text-anchor="middle" font-size="11" fill="#6b7280">' . e((string) ($labels[$i] ?? '')) . '</text>';
            }
        }

        $grid = '';

        foreach ([0, 0.5, 1] as $fraction) {
            $y = $padT + $innerH - $fraction * $innerH;
            $grid .= '<line x1="' . $padL . '" y1="' . round($y, 1) . '" x2="' . ($width - $padR) . '" y2="' . round($y, 1) . '" stroke="#e5e7eb" stroke-width="1"/>';
            $grid .= '<text x="' . ($padL - 6) . '" y="' . round($y + 4, 1) . '" text-anchor="end" font-size="11" fill="#6b7280">' . e((string) round($max * $fraction, $max < 10 ? 2 : 0)) . '</text>';
        }

        return '<svg viewBox="0 0 ' . $width . ' ' . $height . '" width="100%" role="img" aria-label="Bar chart">'
            . $grid . $bars . $xLabels . '</svg>';
    }

    public static function donut(array $series, int $size = 220): string
    {
        $colors = ['#FFB91D', '#0ea5e9', '#22c55e', '#a855f7', '#ef4444', '#14b8a6', '#f97316', '#6366f1'];
        $total = array_sum($series);
        $cx = $size / 2;
        $cy = $size / 2;
        $r = $size / 2 - 14;
        $stroke = 30;
        $circumference = 2 * M_PI * $r;

        if ($total <= 0) {
            return '<svg viewBox="0 0 ' . $size . ' ' . $size . '" width="100%" role="img" aria-label="Donut chart"><circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" fill="none" stroke="#e5e7eb" stroke-width="' . $stroke . '"/></svg>';
        }

        $segments = '';
        $offset = 0;
        $index = 0;

        foreach ($series as $label => $value) {
            $fraction = $value / $total;
            $length = $fraction * $circumference;
            $segments .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" fill="none" stroke="' . $colors[$index % count($colors)] . '" stroke-width="' . $stroke . '" stroke-dasharray="' . round($length, 1) . ' ' . round($circumference - $length, 1) . '" stroke-dashoffset="' . round(-$offset, 1) . '" transform="rotate(-90 ' . $cx . ' ' . $cy . ')"><title>' . e((string) $label) . ': ' . e((string) $value) . '</title></circle>';
            $offset += $length;
            $index++;
        }

        $legend = '';
        $index = 0;

        foreach ($series as $label => $value) {
            $percent = $total > 0 ? round($value / $total * 100, 1) : 0;
            $legend .= '<div style="display:flex;align-items:center;gap:8px;margin:4px 0;font-size:13px"><span style="width:12px;height:12px;border-radius:3px;background:' . $colors[$index % count($colors)] . ';display:inline-block"></span>' . e((string) $label) . ' — ' . e((string) $value) . ' (' . $percent . '%)</div>';
            $index++;
        }

        return '<div style="display:flex;gap:20px;align-items:center;flex-wrap:wrap"><div style="width:' . $size . 'px;max-width:100%"><svg viewBox="0 0 ' . $size . ' ' . $size . '" width="100%" role="img" aria-label="Donut chart">' . $segments . '</svg></div><div>' . $legend . '</div></div>';
    }
}
