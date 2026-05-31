<?php
/**
 * CabExpert — XlsxExporter
 *
 * Génère des fichiers .xlsx multi-feuilles SANS dépendance externe.
 * Format Office Open XML (Excel 2007+).
 *
 * Limitations volontaires (gardé simple) :
 *   - Pas de formules (mais valeurs précalculées)
 *   - Styles minimaux : gras pour headers, fond couleur pour totaux
 *   - Format date / nombre basique
 *
 * Usage :
 *   $xls = new XlsxExporter();
 *   $xls->addSheet('Factures', [
 *       ['Réf', 'Date', 'Client', 'Total HT', 'Total TTC', 'Statut'],
 *       ['F-001', '2026-01-15', 'Atlas Conseil', 1000.00, 1200.00, 'Payée'],
 *       ...
 *   ]);
 *   $xls->addSheet('Paiements', [...]);
 *   $xls->download('export.xlsx');
 */
class XlsxExporter
{
    private array $sheets = [];

    /**
     * Ajoute une feuille de calcul.
     *
     * @param string $name Nom de l'onglet (max 31 chars).
     * @param array $rows Tableau de lignes ; première ligne = headers (gras automatique).
     * @param array $options ['highlight_rows' => [int], 'col_widths' => [int]]
     */
    public function addSheet(string $name, array $rows, array $options = []): void
    {
        // Nettoyage du nom (Excel limite à 31 chars + caractères interdits)
        $name = preg_replace('/[\\\\\/\?\*\[\]:]/', '', $name);
        $name = function_exists('mb_substr') ? mb_substr($name, 0, 31) : substr($name, 0, 31);

        $this->sheets[] = [
            'name' => $name,
            'rows' => $rows,
            'highlight_rows' => $options['highlight_rows'] ?? [],
            'col_widths' => $options['col_widths'] ?? [],
        ];
    }

    /**
     * Télécharge le fichier (envoie les headers HTTP + body).
     */
    public function download(string $filename = 'export.xlsx'): void
    {
        // Fallback : si ZipArchive indispo, basculer sur CSV multi-fichiers (rare cas serveur)
        if (!class_exists('ZipArchive')) {
            $this->downloadAsCsv($filename);
            return;
        }
        $bin = $this->build();
        if (headers_sent()) {
            echo $bin;
            exit;
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($bin));
        header('Cache-Control: no-store, no-cache');
        echo $bin;
        exit;
    }

    /**
     * Fallback CSV (si ZipArchive indispo) : on télécharge la première feuille en CSV.
     */
    private function downloadAsCsv(string $filename): void
    {
        $csvName = preg_replace('/\.xlsx?$/i', '.csv', $filename);
        if ($csvName === $filename) $csvName .= '.csv';

        $sheet = $this->sheets[0] ?? ['rows' => []];
        $output = fopen('php://output', 'w');
        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $csvName . '"');
            // BOM UTF-8 pour Excel
            echo "\xEF\xBB\xBF";
        }
        foreach ($sheet['rows'] as $row) {
            fputcsv($output, $row, ';');
        }
        fclose($output);
        exit;
    }

    /**
     * Sauvegarde dans un fichier sur disque (pour cron, archivage).
     */
    public function saveToFile(string $path): bool
    {
        return file_put_contents($path, $this->build()) !== false;
    }

    /**
     * Construit le binaire .xlsx (ZIP de XMLs).
     */
    private function build(): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Impossible de créer le ZIP XLSX.");
        }

        // Pré-calcul des shared strings (toutes les chaînes du document)
        $strings = [];
        $stringMap = [];
        $sheetData = [];
        foreach ($this->sheets as $idx => $sheet) {
            $rowsXml = '';
            $rowNum = 1;
            foreach ($sheet['rows'] as $rowIdx => $row) {
                $isHeader = ($rowIdx === 0);
                $isHighlight = in_array($rowIdx, $sheet['highlight_rows'], true);
                $rowsXml .= '<row r="' . $rowNum . '">';
                $colNum = 0;
                foreach ($row as $cell) {
                    $colLetter = self::colLetter($colNum);
                    $cellRef = $colLetter . $rowNum;
                    $styleIdx = 0;
                    if ($isHeader) $styleIdx = 1;
                    elseif ($isHighlight) $styleIdx = 2;

                    if (is_numeric($cell) && !is_string($cell)) {
                        // Number (avec décimal ou non)
                        if (is_int($cell)) {
                            $rowsXml .= '<c r="' . $cellRef . '" s="' . $styleIdx . '"><v>' . $cell . '</v></c>';
                        } else {
                            $rowsXml .= '<c r="' . $cellRef . '" s="' . ($styleIdx === 0 ? 3 : $styleIdx) . '"><v>' . $cell . '</v></c>';
                        }
                    } elseif ($cell === null || $cell === '') {
                        $rowsXml .= '<c r="' . $cellRef . '" s="' . $styleIdx . '"/>';
                    } else {
                        // String : utiliser shared strings
                        $str = (string)$cell;
                        if (!isset($stringMap[$str])) {
                            $stringMap[$str] = count($strings);
                            $strings[] = $str;
                        }
                        $rowsXml .= '<c r="' . $cellRef . '" s="' . $styleIdx . '" t="s"><v>' . $stringMap[$str] . '</v></c>';
                    }
                    $colNum++;
                }
                $rowsXml .= '</row>';
                $rowNum++;
            }

            // Largeurs de colonnes
            $colsXml = '';
            if (!empty($sheet['col_widths'])) {
                $colsXml = '<cols>';
                foreach ($sheet['col_widths'] as $i => $w) {
                    $colsXml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
                }
                $colsXml .= '</cols>';
            }

            $sheetData[] = $rowsXml;
            $this->sheets[$idx]['cols_xml'] = $colsXml;
        }

        // Préparer XMLs

        // 1. [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        foreach ($this->sheets as $idx => $sheet) {
            $contentTypes .= '<Override PartName="/xl/worksheets/sheet' . ($idx + 1) . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
            . '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // 2. _rels/.rels
        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
        $zip->addFromString('_rels/.rels', $rootRels);

        // 3. xl/_rels/workbook.xml.rels
        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach ($this->sheets as $idx => $sheet) {
            $rid = $idx + 1;
            $wbRels .= '<Relationship Id="rId' . $rid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $rid . '.xml"/>';
        }
        $sharedRid = count($this->sheets) + 1;
        $stylesRid = count($this->sheets) + 2;
        $wbRels .= '<Relationship Id="rId' . $sharedRid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>';
        $wbRels .= '<Relationship Id="rId' . $stylesRid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $wbRels .= '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);

        // 4. xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>';
        foreach ($this->sheets as $idx => $sheet) {
            $workbook .= '<sheet name="' . self::escapeAttr($sheet['name']) . '" sheetId="' . ($idx + 1) . '" r:id="rId' . ($idx + 1) . '"/>';
        }
        $workbook .= '</sheets></workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // 5. xl/worksheets/sheetN.xml (un par feuille)
        foreach ($this->sheets as $idx => $sheet) {
            $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
            $sheetXml .= ($sheet['cols_xml'] ?? '');
            $sheetXml .= '<sheetData>' . $sheetData[$idx] . '</sheetData>';
            $sheetXml .= '</worksheet>';
            $zip->addFromString('xl/worksheets/sheet' . ($idx + 1) . '.xml', $sheetXml);
        }

        // 6. xl/sharedStrings.xml
        $sharedXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . count($strings) . '" uniqueCount="' . count($strings) . '">';
        foreach ($strings as $s) {
            $sharedXml .= '<si><t xml:space="preserve">' . self::escapeText($s) . '</t></si>';
        }
        $sharedXml .= '</sst>';
        $zip->addFromString('xl/sharedStrings.xml', $sharedXml);

        // 7. xl/styles.xml — quelques styles basiques (header gras + highlight + nombre 2 décimales)
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            // Format codes (numFmts)
            . '<numFmts count="1">'
            . '<numFmt numFmtId="164" formatCode="#,##0.00"/>'
            . '</numFmts>'
            // Fonts (3) : default, header bold, highlight bold
            . '<fonts count="3">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><sz val="11"/><name val="Calibri"/><b/><color rgb="FFFFFFFF"/></font>'
            . '<font><sz val="11"/><name val="Calibri"/><b/></font>'
            . '</fonts>'
            // Fills (3) : none, gray (system), navy (header), gold (highlight)
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1C4A8A"/><bgColor rgb="FF1C4A8A"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFF4DD"/><bgColor rgb="FFFFF4DD"/></patternFill></fill>'
            . '</fills>'
            // Borders
            . '<borders count="1">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '</borders>'
            // Cell xfs (4 styles) :
            //   0 = default
            //   1 = header (bold white on navy)
            //   2 = highlight (bold on gold)
            //   3 = number 2 decimals
            . '<cellXfs count="4">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" applyNumberFormat="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';
        $zip->addFromString('xl/styles.xml', $styles);

        $zip->close();
        $bin = file_get_contents($tmpFile);
        @unlink($tmpFile);
        return $bin;
    }

    private static function colLetter(int $colIdx): string
    {
        $letter = '';
        $n = $colIdx;
        while ($n >= 0) {
            $letter = chr(65 + ($n % 26)) . $letter;
            $n = intdiv($n, 26) - 1;
        }
        return $letter;
    }

    private static function escapeAttr(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function escapeText(string $s): string
    {
        return htmlspecialchars($s, ENT_NOQUOTES | ENT_XML1, 'UTF-8');
    }
}
