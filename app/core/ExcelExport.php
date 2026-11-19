<?php
declare(strict_types=1);

/**
 * Small XLSX writer for the organizer registration report.
 * Produces an actual Excel workbook without a Composer dependency.
 * All values use inline strings so phone numbers retain leading zeroes and
 * untrusted attendee names never become executable spreadsheet formulas.
 */
function veneExportExcel(array $headers, array $rows, string $filename): never
{
    $escape = static function ($value): string {
        $string = (string)($value ?? '');
        $string = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $string) ?? '';
        return htmlspecialchars($string, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    };
    $colName = static function (int $index): string {
        $name = '';
        while ($index >= 0) {
            $name = chr(65 + ($index % 26)) . $name;
            $index = intdiv($index, 26) - 1;
        }
        return $name;
    };
    $headers = array_values($headers);
    $lastColumn = $colName(count($headers) - 1);
    $lastRow = count($rows) + 1;
    $xmlRows = [];

    foreach (array_merge([$headers], $rows) as $rowIndex => $values) {
        $excelRow = $rowIndex + 1;
        $cells = [];
        foreach (array_values($values) as $i => $value) {
            $address = $colName($i) . $excelRow;
            $style = $rowIndex === 0 ? ' s="1"' : '';
            $cells[] = '<c r="' . $address . '"' . $style . ' t="inlineStr"><is><t xml:space="preserve">'
                . $escape($value) . '</t></is></c>';
        }
        $xmlRows[] = '<row r="' . $excelRow . '"' . ($rowIndex === 0 ? ' ht="26" customHeight="1"' : '') . '>'
            . implode('', $cells) . '</row>';
    }

    $widths = [19, 26, 38, 18, 24, 23, 20, 18, 24];
    $cols = '';
    foreach ($headers as $i => $_) {
        $index = $i + 1;
        $width = $widths[$i] ?? 22;
        $cols .= '<col min="' . $index . '" max="' . $index . '" width="' . $width . '" customWidth="1"/>';
    }

    $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<dimension ref="A1:' . $lastColumn . $lastRow . '"/>'
        . '<sheetViews><sheetView workbookViewId="0">'
        . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
        . '</sheetView></sheetViews>'
        . '<sheetFormatPr defaultRowHeight="19"/>'
        . '<cols>' . $cols . '</cols>'
        . '<sheetData>' . implode('', $xmlRows) . '</sheetData>'
        . '<autoFilter ref="A1:' . $lastColumn . $lastRow . '"/>'
        . '</worksheet>';

    $types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';
    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';
    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
        . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Nguoi dang ky" sheetId="1" r:id="rId1"/></sheets></workbook>';
    $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2">'
        . '<font><sz val="11"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FF243255"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="3"><fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFEEE9FF"/><bgColor indexed="64"/></patternFill></fill></fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
        . '</styleSheet>';

    // Build a valid XLSX (ZIP) archive in memory. XAMPP may not allow writes
    // to the PHP system temporary directory, and ZipArchive may not be enabled.
    $files = [
        '[Content_Types].xml' => $types,
        '_rels/.rels' => $rels,
        'xl/workbook.xml' => $workbook,
        'xl/_rels/workbook.xml.rels' => $workbookRels,
        'xl/worksheets/sheet1.xml' => $worksheet,
        'xl/styles.xml' => $styles,
    ];

    $archive = '';
    $centralDirectory = '';
    foreach ($files as $name => $contents) {
        $originalLength = strlen($contents);
        $compressed = function_exists('gzdeflate') ? gzdeflate($contents, 6) : false;
        $method = $compressed === false ? 0 : 8; // DEFLATE or uncompressed ZIP.
        if ($compressed === false) $compressed = $contents;
        $compressedLength = strlen($compressed);
        $checksum = crc32($contents);
        $nameLength = strlen($name);
        $offset = strlen($archive);

        // ZIP local file header, followed by the filename and payload.
        $archive .= pack(
            'VvvvvvVVVvv',
            0x04034b50, 20, 0, $method, 0, 0,
            $checksum, $compressedLength, $originalLength, $nameLength, 0
        ) . $name . $compressed;

        // ZIP central directory entry; references the local header offset.
        $centralDirectory .= pack(
            'VvvvvvvVVVvvvvvVV',
            0x02014b50, 20, 20, 0, $method, 0, 0,
            $checksum, $compressedLength, $originalLength,
            $nameLength, 0, 0, 0, 0, 0, $offset
        ) . $name;
    }

    $centralOffset = strlen($archive);
    $archive .= $centralDirectory;
    $entryCount = count($files);
    $archive .= pack(
        'VvvvvVVv',
        0x06054b50, 0, 0, $entryCount, $entryCount,
        strlen($centralDirectory), $centralOffset, 0
    );

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
    header('Content-Length: ' . strlen($archive));
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo $archive;
    exit;
}
