<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Support;

use App\Models\Facility;
use Illuminate\Support\Carbon;

final class ListTools
{
    public static function text($value): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
    }

    public static function pick($value, array $allowed, string $default): string
    {
        return is_string($value) && array_key_exists($value, $allowed) ? $value : $default;
    }

    public static function date($value): string
    {
        return is_string($value) && Carbon::canBeCreatedFromFormat($value, 'Y-m-d') ? $value : '';
    }

    public static function venueOptions()
    {
        return ['' => 'All venues'] + array_combine(Facility::VENUES, Facility::VENUES);
    }

    public static function facilityOptions()
    {
        return ['' => 'All facilities'] + Facility::orderBy('name')->pluck('name', 'id')->all();
    }

    public static function unitLike(string $text)
    {
        return function ($unit) use ($text) {
            $unit->where('name', 'like', '%' . $text . '%')
                ->orWhereHas('facility', function ($facility) use ($text) {
                    $facility->where('name', 'like', '%' . $text . '%');
                });
        };
    }

    public static function listView($request, string $view, string $partial, array $data)
    {
        if ($request->ajax()) {
            return response()->view($partial, $data)->header('Vary', 'X-Requested-With')->header('Cache-Control', 'no-store');
        }

        return response()->view($view, $data)->header('Vary', 'X-Requested-With');
    }

    public static function filterLines(array $filters): array
    {
        $lines = [];

        foreach ($filters as $label => $value) {
            if ($value !== '') {
                $lines[] = $label . ': ' . $value;
            }
        }

        return $lines;
    }

    public static function csvCell($cell): string
    {
        $cell = (string) $cell;

        if ($cell !== '' && ! is_numeric($cell) && in_array($cell[0], ['=', '+', '-', '@', "\t", "\r"])) {
            return "'" . $cell;
        }

        return $cell;
    }

    public static function csv(string $filename, array $rows)
    {
        return response()->streamDownload(function () use ($rows) {
            $file = fopen('php://output', 'w');

            foreach ($rows as $row) {
                fputcsv($file, array_map(fn ($cell) => self::csvCell($cell), $row));
            }

            fclose($file);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public static function printPage(string $title, array $filters, array $headings, array $rows)
    {
        return self::printTables($title, $filters, [['title' => '', 'headings' => $headings, 'rows' => $rows]]);
    }

    public static function printTables(string $title, array $filters, array $tables)
    {
        return view('print-table', compact('title', 'filters', 'tables'));
    }
}
