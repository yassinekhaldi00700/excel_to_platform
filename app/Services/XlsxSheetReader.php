<?php

namespace App\Services;

use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * Minimal, fast, streaming reader for ONE sheet of an .xlsx file.
 * Returns raw cell values (numbers as float/int, strings as string) — for formula
 * cells the value cached by Excel is returned. Number formats (dates…) are ignored on purpose.
 */
class XlsxSheetReader
{
    /**
     * @return \Generator<int, array<int, mixed>> row values indexed by 0-based column number
     */
    public function rows(string $path, string $sheetName): \Generator
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException("Impossible d'ouvrir le fichier Excel (format .xlsx attendu).");
        }

        try {
            $sheetPath = $this->findSheetPath($zip, $sheetName);
            $strings = $this->sharedStrings($zip);
            $stream = $zip->getStream($sheetPath);
            if (! $stream) {
                throw new RuntimeException("Feuille « {$sheetName} » illisible.");
            }
            // XMLReader needs a URI: use the zip:// wrapper
            fclose($stream);
            $xml = new XMLReader;
            $xml->open('zip://'.$path.'#'.$sheetPath, null, LIBXML_NONET | LIBXML_COMPACT);

            $row = null;
            $col = null;
            $type = null;
            $value = null;
            $inlineText = null;

            while ($xml->read()) {
                if ($xml->nodeType === XMLReader::ELEMENT) {
                    switch ($xml->localName) {
                        case 'row':
                            $row = [];
                            if ($xml->isEmptyElement) {
                                yield $row;
                                $row = null;
                            }
                            break;
                        case 'c':
                            $col = $this->columnIndex($xml->getAttribute('r'));
                            $type = $xml->getAttribute('t') ?? 'n';
                            $value = null;
                            $inlineText = null;
                            if ($xml->isEmptyElement) {
                                $col = null;
                            }
                            break;
                        case 'v':
                            $value = $xml->readString();
                            break;
                        case 't': // inline strings
                            if ($type === 'inlineStr') {
                                $inlineText .= $xml->readString();
                            }
                            break;
                    }
                } elseif ($xml->nodeType === XMLReader::END_ELEMENT) {
                    if ($xml->localName === 'c' && $col !== null && $row !== null) {
                        $row[$col] = $this->cast($type, $value, $inlineText, $strings);
                        $col = null;
                    } elseif ($xml->localName === 'row' && $row !== null) {
                        yield $row;
                        $row = null;
                    } elseif ($xml->localName === 'sheetData') {
                        break;
                    }
                }
            }
            $xml->close();
        } finally {
            $zip->close();
        }
    }

    /** @return string[] sheet names in workbook order */
    public function sheetNames(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException("Impossible d'ouvrir le fichier Excel (format .xlsx attendu).");
        }
        try {
            $wb = simplexml_load_string((string) $zip->getFromName('xl/workbook.xml'));
            if (! $wb) {
                throw new RuntimeException('Fichier Excel invalide.');
            }
            $names = [];
            foreach ($wb->sheets->sheet as $sheet) {
                $names[] = (string) $sheet['name'];
            }

            return $names;
        } finally {
            $zip->close();
        }
    }

    private function cast(?string $type, ?string $value, ?string $inline, array $strings): mixed
    {
        return match ($type) {
            's' => $value === null ? null : ($strings[(int) $value] ?? null),
            'inlineStr' => $inline,
            'str' => $value,
            'b' => $value === '1',
            'e' => null, // #N/A, #REF! ...
            default => $value === null || $value === '' ? null
                : (is_numeric($value) ? (preg_match('/^-?\d+$/', $value) ? (int) $value : (float) $value) : $value),
        };
    }

    private function findSheetPath(ZipArchive $zip, string $sheetName): string
    {
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if (! $workbook || ! $rels) {
            throw new RuntimeException('Fichier Excel invalide.');
        }

        $wb = simplexml_load_string($workbook);
        $rid = null;
        foreach ($wb->sheets->sheet as $sheet) {
            if (trim((string) $sheet['name']) === $sheetName) {
                $rid = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                break;
            }
        }
        if (! $rid) {
            throw new RuntimeException("La feuille « {$sheetName} » est introuvable dans ce fichier.");
        }

        $rs = simplexml_load_string($rels);
        foreach ($rs->Relationship as $r) {
            if ((string) $r['Id'] === $rid) {
                $target = ltrim((string) $r['Target'], '/');

                return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
            }
        }

        throw new RuntimeException("La feuille « {$sheetName} » est introuvable dans ce fichier.");
    }

    private function sharedStrings(ZipArchive $zip): array
    {
        $data = $zip->getFromName('xl/sharedStrings.xml');
        if ($data === false) {
            return [];
        }
        $strings = [];
        $xml = new XMLReader;
        $xml->XML($data, null, LIBXML_NONET | LIBXML_COMPACT);
        $current = null;
        $depthRph = 0;
        while ($xml->read()) {
            if ($xml->nodeType === XMLReader::ELEMENT) {
                if ($xml->localName === 'si') {
                    $current = '';
                    if ($xml->isEmptyElement) {
                        $strings[] = '';
                        $current = null;
                    }
                } elseif ($xml->localName === 'rPh') { // phonetic hints: skip
                    $depthRph++;
                } elseif ($xml->localName === 't' && $current !== null && $depthRph === 0) {
                    $current .= $xml->readString();
                }
            } elseif ($xml->nodeType === XMLReader::END_ELEMENT) {
                if ($xml->localName === 'rPh') {
                    $depthRph--;
                } elseif ($xml->localName === 'si' && $current !== null) {
                    $strings[] = $current;
                    $current = null;
                }
            }
        }

        return $strings;
    }

    private function columnIndex(?string $ref): ?int
    {
        if (! $ref || ! preg_match('/^([A-Z]+)/', $ref, $m)) {
            return null;
        }
        $n = 0;
        foreach (str_split($m[1]) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n - 1;
    }
}
