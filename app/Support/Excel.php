<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Bantuan ekspor/impor Excel sederhana. */
class Excel
{
    /**
     * @param  array  $sheets  [['title' => ..., 'headers' => [...], 'rows' => [[...]], 'money' => [colIndex...], 'heading' => [..lines]]]
     */
    public static function download(string $filename, array $sheets): StreamedResponse
    {
        $book = new Spreadsheet;
        $book->removeSheetByIndex(0);

        foreach ($sheets as $i => $def) {
            $ws = $book->createSheet($i);
            $ws->setTitle(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '-', $def['title'] ?? 'Sheet'.($i + 1)), 0, 31));
            $r = 1;
            foreach ($def['heading'] ?? [] as $line) {
                $ws->setCellValue([1, $r], $line);
                $ws->getStyle([1, $r])->getFont()->setBold($r === 1)->setSize($r === 1 ? 13 : 10);
                $r++;
            }
            if (! empty($def['heading'])) {
                $r++;
            }
            $headerRow = $r;
            foreach ($def['headers'] as $c => $h) {
                $ws->setCellValue([$c + 1, $r], $h);
            }
            $lastCol = Coordinate::stringFromColumnIndex(max(1, count($def['headers'])));
            $ws->getStyle("A{$r}:{$lastCol}{$r}")->getFont()->setBold(true);
            $ws->getStyle("A{$r}:{$lastCol}{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E8F3EC');
            $r++;
            foreach ($def['rows'] as $row) {
                foreach (array_values($row) as $c => $v) {
                    $ws->setCellValue([$c + 1, $r], $v);
                }
                $r++;
            }
            foreach ($def['money'] ?? [] as $c) {
                $col = Coordinate::stringFromColumnIndex($c + 1);
                $ws->getStyle("{$col}".($headerRow + 1).":{$col}{$r}")->getNumberFormat()->setFormatCode('#,##0;-#,##0');
            }
            foreach (range(1, count($def['headers'])) as $c) {
                $ws->getColumnDimensionByColumn($c)->setAutoSize(true);
            }
            $ws->freezePane('A'.($headerRow + 1));
        }
        $book->setActiveSheetIndex(0);

        return new StreamedResponse(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /** Baca sheet pertama (atau sesuai nama) menjadi array baris (nilai terhitung). */
    public static function read(string $path, ?string $sheet = null): array
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (in_array($ext, ['csv', 'txt'])) {
            return self::readCsv($path);
        }
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $book = $reader->load($path);
        $ws = $sheet ? $book->getSheetByName($sheet) : $book->getSheet(0);

        return $ws ? $ws->toArray(null, true, false, false) : [];
    }

    public static function readCsv(string $path): array
    {
        $content = file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\r|\n/', trim($content));
        $first = $lines[0] ?? '';
        $delim = collect([',', ';', "\t", '|'])->sortByDesc(fn ($d) => substr_count($first, $d))->first();

        return array_map(fn ($l) => str_getcsv($l, $delim, '"', '\\'), $lines);
    }

    /** Ubah nilai sel menjadi tanggal Y-m-d (mendukung serial Excel, dd/mm/yyyy, yyyy-mm-dd, "12 Jan 2026"). */
    public static function toDate($v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if ($v instanceof \DateTimeInterface) {
            return $v->format('Y-m-d');
        }
        if (is_numeric($v) && $v > 20000 && $v < 80000) {
            return ExcelDate::excelToDateTimeObject((float) $v)->format('Y-m-d');
        }
        $s = trim((string) $v);
        if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})/', $s, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]) : null;
        }
        if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{2,4})/', $s, $m)) {
            $y = strlen($m[3]) === 2 ? 2000 + (int) $m[3] : (int) $m[3];

            return checkdate((int) $m[2], (int) $m[1], $y) ? sprintf('%04d-%02d-%02d', $y, $m[2], $m[1]) : null;
        }
        $map = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7,
            'agu' => 8, 'agt' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'des' => 12, 'dec' => 12];
        // "11 Juni 2022", "10-Mei-2021", "27-Sept-2018", "17-Mar-19"
        if (preg_match('/^(\d{1,2})[\s\-\/.]+([a-z]{3})[a-z]*[\s\-\/.]+(\d{4}|\d{2})\b/i', $s, $m) && isset($map[strtolower($m[2])])) {
            $y = (int) $m[3];
            if (strlen($m[3]) === 2) {
                $y += $y <= (int) date('y') ? 2000 : 1900;
            }
            $mo = $map[strtolower($m[2])];

            return checkdate($mo, (int) $m[1], $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $m[1]) : null;
        }
        try {
            return \Illuminate\Support\Carbon::parse($s)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
