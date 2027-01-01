<?php

namespace App\Support;

use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Membaca dan menulis lembar pertama berkas Excel (.xlsx) atau CSV menjadi baris-baris tulisan.
 * shortcut: rumus dan tanggal Excel dibaca apa adanya, pakai pustaka PhpSpreadsheet bila berkas serumit itu mulai dipakai
 */
final class Spreadsheet
{
    private const MAX_BYTES = 50_000_000;

    /** @return list<list<string>> */
    public static function read(UploadedFile $file): array
    {
        $rows = strtolower($file->getClientOriginalExtension()) === 'xlsx' ? self::xlsx($file->getRealPath()) : self::csv($file->getRealPath());

        return array_values(array_filter($rows, fn ($r) => trim(implode('', $r)) !== ''));
    }

    /**
     * Membuat berkas .xlsx satu lembar. Angka tetap menjadi angka, jadi bisa dijumlahkan di Excel.
     *
     * @param  list<list<string|float|int|null>>  $rows
     */
    public static function write(array $rows): string
    {
        $sheet = '';
        foreach ($rows as $y => $row) {
            $sheet .= '<row r="'.($y + 1).'">';
            foreach (array_values($row) as $x => $value) {
                $ref = ($x > 25 ? chr(64 + intdiv($x, 26)) : '').chr(65 + $x % 26).($y + 1);
                $sheet .= match (true) {
                    $value === null || $value === '' => '',
                    is_string($value) => "<c r=\"$ref\" t=\"inlineStr\"><is><t xml:space=\"preserve\">".htmlspecialchars($value, ENT_XML1 | ENT_SUBSTITUTE).'</t></is></c>',
                    default => "<c r=\"$ref\"><v>".round($value, 2).'</v></c>',
                };
            }
            $sheet .= '</row>';
        }
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $office = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $package = 'http://schemas.openxmlformats.org/package/2006';
        $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml';
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', "$head<Types xmlns=\"$package/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"$type.sheet.main+xml\"/><Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"$type.worksheet+xml\"/></Types>");
        $zip->addFromString('_rels/.rels', "$head<Relationships xmlns=\"$package/relationships\"><Relationship Id=\"r1\" Type=\"$office/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>");
        $zip->addFromString('xl/workbook.xml', "$head<workbook xmlns=\"$main\" xmlns:r=\"$office\"><sheets><sheet name=\"Laporan\" sheetId=\"1\" r:id=\"r1\"/></sheets></workbook>");
        $zip->addFromString('xl/_rels/workbook.xml.rels', "$head<Relationships xmlns=\"$package/relationships\"><Relationship Id=\"r1\" Type=\"$office/worksheet\" Target=\"worksheets/sheet1.xml\"/></Relationships>");
        $zip->addFromString('xl/worksheets/sheet1.xml', "$head<worksheet xmlns=\"$main\"><cols><col min=\"1\" max=\"1\" width=\"34\" customWidth=\"1\"/><col min=\"2\" max=\"12\" width=\"20\" customWidth=\"1\"/></cols><sheetData>$sheet</sheetData></worksheet>");
        $zip->close();
        $content = file_get_contents($path);
        unlink($path);

        return $content;
    }

    /** @param list<list<string|float|int|null>> $rows */
    public static function download(string $name, array $rows): Response
    {
        return response(self::write($rows), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => 'attachment; filename="'.$name.'.xlsx"']);
    }

    private static function csv(string $path): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($path));
        $text = mb_check_encoding($text, 'UTF-8') ? $text : mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        $first = strtok($text, "\n");
        $separator = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $text);
        rewind($stream);
        $rows = [];
        while (($row = fgetcsv($stream, null, $separator, '"', '')) !== false) {
            $rows[] = array_map(fn ($v) => trim((string) $v), $row);
        }

        return $rows;
    }

    private static function xlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Berkas Excel tidak bisa dibuka.');
        }
        $shared = [];
        foreach (self::xml($zip, 'xl/sharedStrings.xml')?->si ?? [] as $si) {
            $shared[] = trim((string) $si->t ?: implode('', array_map(strval(...), $si->xpath('.//*[local-name()="t"]'))));
        }
        $sheet = self::xml($zip, 'xl/worksheets/sheet1.xml') ?? throw new RuntimeException('Lembar pertama berkas Excel kosong.');
        $rows = [];
        foreach ($sheet->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $value = (string) $c['t'] === 'inlineStr' ? (string) $c->is->t : (string) $c->v;
                $cells[self::column((string) $c['r'])] = trim((string) $c['t'] === 's' ? $shared[(int) $value] ?? '' : $value);
            }
            $rows[] = $cells ? array_map(fn ($i) => $cells[$i] ?? '', range(0, max(array_keys($cells)))) : [];
        }

        return $rows;
    }

    /** "C12" menjadi 2. */
    private static function column(string $ref): int
    {
        $n = 0;
        foreach (str_split(preg_replace('/\d/', '', $ref)) as $letter) {
            $n = $n * 26 + ord($letter) - 64;
        }

        return min($n - 1, 200);
    }

    private static function xml(ZipArchive $zip, string $name): ?SimpleXMLElement
    {
        $size = $zip->statName($name)['size'] ?? null;
        if ($size === null || $size > self::MAX_BYTES) { // berkas kecil yang mengembang sangat besar ditolak
            return null;
        }

        return simplexml_load_string($zip->getFromName($name), options: LIBXML_NONET) ?: null;
    }
}
