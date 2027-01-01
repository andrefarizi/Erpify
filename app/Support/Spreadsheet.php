<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Membaca lembar pertama berkas Excel (.xlsx) atau CSV menjadi baris-baris tulisan.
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
