<?php
namespace App\Support;

use ZipArchive;

/**
 * Penulis berkas Excel (.xlsx) minimal tanpa paket tambahan (hanya butuh ekstensi zip PHP).
 * Mendukung: banyak sheet, lebar kolom, freeze panes, format angka/tanggal, rumus, dan "Table" Excel asli
 * (filter + baris berselang-seling). Semua teks disimpan sebagai string, sehingga isi yang diawali "=", "+", "-", "@"
 * TIDAK pernah dijalankan sebagai rumus.
 */
class XlsxWriter
{
    // Indeks gaya (lihat styles())
    const S_TEXT = 0, S_TITLE = 1, S_SUB = 2, S_INT = 3, S_DATE = 4, S_BOLD = 5, S_BOLDINT = 6, S_NOTE = 7;

    private array $sheets = [];
    private array $strings = [];
    private array $stringIdx = [];
    private int $tableCount = 0;

    public function sheet(string $name, array $widths = [], int $freezeRows = 0): int
    {
        $name = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', $name), 0, 31);
        $this->sheets[] = ['name' => $name, 'widths' => $widths, 'freeze' => $freezeRows, 'cells' => [], 'table' => null];
        return count($this->sheets) - 1;
    }

    /** $value: string | int | float | ['date' => 'Y-m-d'] | ['f' => 'RUMUS', 'v' => nilaiTersimpan] */
    public function set(int $sheet, int $row, int $col, $value, int $style = self::S_TEXT): void
    {
        $this->sheets[$sheet]['cells'][$row][$col] = [$value, $style];
    }

    /** Jadikan rentang (baris header + data) sebagai Table Excel. $headers = nama kolom (harus unik). */
    public function table(int $sheet, string $name, int $headerRow, int $firstCol, int $lastRow, array $headers): void
    {
        if ($lastRow <= $headerRow) return; // Excel mewajibkan minimal 1 baris data
        $this->sheets[$sheet]['table'] = [
            'name' => $name, 'headerRow' => $headerRow, 'firstCol' => $firstCol,
            'lastRow' => $lastRow, 'headers' => array_values($headers), 'id' => ++$this->tableCount,
        ];
    }

    public function save(string $path): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Tidak bisa membuat berkas Excel.');
        }

        $sheetXml = [];
        foreach ($this->sheets as $i => $s) $sheetXml[$i] = $this->sheetXml($s); // isi shared strings dibangun di sini

        $n = count($this->sheets);
        $types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>';
        foreach ($this->sheets as $i => $s) {
            $types .= '<Override PartName="/xl/worksheets/sheet' . ($i + 1) . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            if ($s['table']) $types .= '<Override PartName="/xl/tables/table' . $s['table']['id'] . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.table+xml"/>';
        }
        $zip->addFromString('[Content_Types].xml', $types . '</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');

        $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach ($this->sheets as $i => $s) {
            $wb .= '<sheet name="' . $this->esc($s['name']) . '" sheetId="' . ($i + 1) . '" r:id="rId' . ($i + 1) . '"/>';
            $rels .= '<Relationship Id="rId' . ($i + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . ($i + 1) . '.xml"/>';
        }
        $wb .= '</sheets><calcPr fullCalcOnLoad="1"/></workbook>';
        $rels .= '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '<Relationship Id="rId' . ($n + 2) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/></Relationships>';
        $zip->addFromString('xl/workbook.xml', $wb);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $rels);
        $zip->addFromString('xl/styles.xml', $this->styles());

        foreach ($this->sheets as $i => $s) {
            $zip->addFromString('xl/worksheets/sheet' . ($i + 1) . '.xml', $sheetXml[$i]);
            if ($s['table']) {
                $t = $s['table'];
                $zip->addFromString('xl/worksheets/_rels/sheet' . ($i + 1) . '.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/table" Target="../tables/table' . $t['id'] . '.xml"/></Relationships>');
                $zip->addFromString('xl/tables/table' . $t['id'] . '.xml', $this->tableXml($t));
            }
        }

        $ss = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . count($this->strings) . '" uniqueCount="' . count($this->strings) . '">';
        foreach ($this->strings as $str) $ss .= '<si><t xml:space="preserve">' . $this->esc($str) . '</t></si>';
        $zip->addFromString('xl/sharedStrings.xml', $ss . '</sst>');
        $zip->close();
    }

    /* ---------- internal ---------- */

    private function sheetXml(array $s): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';

        $view = '<sheetViews><sheetView workbookViewId="0" showGridLines="0">';
        if ($s['freeze'] > 0) $view .= '<pane ySplit="' . $s['freeze'] . '" topLeftCell="A' . ($s['freeze'] + 1) . '" activePane="bottomLeft" state="frozen"/>';
        $x .= $view . '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/>';

        if ($s['widths']) {
            $x .= '<cols>';
            foreach ($s['widths'] as $i => $w) $x .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
            $x .= '</cols>';
        }

        $x .= '<sheetData>';
        ksort($s['cells']);
        foreach ($s['cells'] as $r => $cols) {
            ksort($cols);
            $x .= '<row r="' . $r . '"' . ($r === 1 ? ' ht="24" customHeight="1"' : '') . '>';
            foreach ($cols as $c => [$v, $st]) $x .= $this->cellXml($r, $c, $v, $st);
            $x .= '</row>';
        }
        $x .= '</sheetData>';
        if ($s['table']) $x .= '<tableParts count="1"><tablePart r:id="rId1"/></tableParts>';
        return $x . '</worksheet>';
    }

    private function cellXml(int $r, int $c, $v, int $st): string
    {
        $ref = $this->col($c) . $r;
        $s = $st ? ' s="' . $st . '"' : '';
        if (is_array($v) && isset($v['date'])) {
            $serial = intdiv(strtotime($v['date'] . ' 00:00:00 UTC'), 86400) + 25569; // tanggal serial Excel
            return '<c r="' . $ref . '" s="' . self::S_DATE . '"><v>' . $serial . '</v></c>';
        }
        if (is_array($v) && isset($v['f'])) {
            return '<c r="' . $ref . '"' . $s . '><f>' . $this->esc($v['f']) . '</f><v>' . $v['v'] . '</v></c>';
        }
        if (is_int($v) || is_float($v)) return '<c r="' . $ref . '"' . $s . '><v>' . $v . '</v></c>';
        if ($v === null || $v === '') return '<c r="' . $ref . '"' . $s . '/>';
        return '<c r="' . $ref . '"' . $s . ' t="s"><v>' . $this->str((string) $v) . '</v></c>';
    }

    private function tableXml(array $t): string
    {
        $c1 = $this->col($t['firstCol']);
        $c2 = $this->col($t['firstCol'] + count($t['headers']) - 1);
        $ref = $c1 . $t['headerRow'] . ':' . $c2 . $t['lastRow'];
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><table xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" id="' . $t['id'] . '" name="' . $t['name'] . '" displayName="' . $t['name'] . '" ref="' . $ref . '" totalsRowShown="0">'
            . '<autoFilter ref="' . $ref . '"/><tableColumns count="' . count($t['headers']) . '">';
        foreach ($t['headers'] as $i => $h) $x .= '<tableColumn id="' . ($i + 1) . '" name="' . $this->esc($h) . '"/>';
        return $x . '</tableColumns><tableStyleInfo name="TableStyleMedium2" showFirstColumn="0" showLastColumn="0" showRowStripes="1" showColumnStripes="0"/></table>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="yyyy\-mm\-dd"/></numFmts>'
            . '<fonts count="5">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="16"/><color rgb="FF1E1B4B"/><name val="Calibri"/></font>'
            . '<font><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '<font><i/><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="8">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="left"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="3" fontId="3" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    private function str(string $s): int
    {
        if (!isset($this->stringIdx[$s])) { $this->stringIdx[$s] = count($this->strings); $this->strings[] = $s; }
        return $this->stringIdx[$s];
    }

    private function col(int $c): string // 1 => A
    {
        $s = '';
        while ($c > 0) { $m = ($c - 1) % 26; $s = chr(65 + $m) . $s; $c = intdiv($c - 1, 26); }
        return $s;
    }

    private function esc(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $s) ?? $s; // karakter yang tidak sah di XML
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
