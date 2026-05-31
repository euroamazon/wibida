<?php
/**
 * XlsxWriter — Générateur de fichiers .xlsx natif (sans dépendance externe).
 *
 * Un .xlsx c'est un .zip contenant du XML au format OpenXML.
 * Cette classe crée les fichiers XML minimum nécessaires + les compresse.
 *
 * Usage:
 *   $x = new XlsxWriter();
 *   $x->addSheet('Ventes', [
 *       ['Date', 'Client', 'HT', 'TVA%', 'TVA', 'TTC'],  // header
 *       ['2026-03-05', 'COFARMA', 5000, 20, 1000, 6000],
 *   ]);
 *   $x->addSheet('Achats', [...]);
 *   $x->download('ventes_mars_2026.xlsx');
 */
class XlsxWriter
{
    private array $sheets = [];   // [ ['name' => 'Ventes', 'rows' => [...], 'headerStyle' => 1] ]
    private array $sharedStrings = [];
    private array $stringIndex = [];

    /**
     * Ajoute une feuille avec ses données.
     *
     * @param string $name Nom de la feuille (max 31 chars, sans / \ ? * [ ])
     * @param array $rows  Tableau de tableaux (première ligne = headers)
     */
    public function addSheet(string $name, array $rows): void
    {
        // Nettoyer le nom de la feuille
        $name = preg_replace('/[\\/\\\\\\?\\*\\[\\]]/', '_', $name);
        $name = function_exists('mb_substr') ? mb_substr($name, 0, 31) : substr($name, 0, 31);

        $this->sheets[] = [
            'name' => $name,
            'rows' => $rows,
        ];
    }

    /**
     * Enregistre ou récupère l'index d'une chaîne (shared strings).
     */
    private function getStringIndex(string $s): int
    {
        if (!isset($this->stringIndex[$s])) {
            $this->stringIndex[$s] = count($this->sharedStrings);
            $this->sharedStrings[] = $s;
        }
        return $this->stringIndex[$s];
    }

    /**
     * Convertit un numéro de colonne (0-based) en lettre (A, B, ..., AA, AB, ...).
     */
    private function colLetter(int $col): string
    {
        $letter = '';
        $col++;  // 1-based
        while ($col > 0) {
            $col--;
            $letter = chr(65 + ($col % 26)) . $letter;
            $col = intdiv($col, 26);
        }
        return $letter;
    }

    /**
     * Échappe une chaîne XML.
     */
    private function xmlEscape(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * Génère le XML d'une feuille.
     */
    private function renderSheetXml(array $sheet): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $xml .= '<sheetData>';

        foreach ($sheet['rows'] as $rowIdx => $row) {
            $rowNum = $rowIdx + 1;
            $xml .= '<row r="' . $rowNum . '">';

            foreach (array_values($row) as $colIdx => $value) {
                $cellRef = $this->colLetter($colIdx) . $rowNum;

                if ($value === null || $value === '') {
                    // Cellule vide : on la saute
                    continue;
                }

                // Header (ligne 1) ou chaîne = style 1
                $isHeader = ($rowIdx === 0);

                if (is_numeric($value) && !is_string($value)) {
                    // Nombre
                    $styleAttr = $isHeader ? ' s="1"' : '';
                    $xml .= '<c r="' . $cellRef . '"' . $styleAttr . '><v>' . $value . '</v></c>';
                } elseif (is_numeric($value) && is_string($value) && $value !== '' && !preg_match('/^0\d/', $value)) {
                    // String qui ressemble à un nombre (sans leading zero) → traiter comme nombre
                    $styleAttr = $isHeader ? ' s="1"' : '';
                    $xml .= '<c r="' . $cellRef . '"' . $styleAttr . '><v>' . (float)$value . '</v></c>';
                } else {
                    // Texte (shared strings)
                    $idx = $this->getStringIndex((string)$value);
                    $styleAttr = $isHeader ? ' s="1"' : '';
                    $xml .= '<c r="' . $cellRef . '" t="s"' . $styleAttr . '><v>' . $idx . '</v></c>';
                }
            }

            $xml .= '</row>';
        }

        $xml .= '</sheetData></worksheet>';
        return $xml;
    }

    /**
     * Génère le XML shared strings.
     */
    private function renderSharedStringsXml(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . count($this->sharedStrings) . '" uniqueCount="' . count($this->sharedStrings) . '">';
        foreach ($this->sharedStrings as $s) {
            $xml .= '<si><t xml:space="preserve">' . $this->xmlEscape($s) . '</t></si>';
        }
        $xml .= '</sst>';
        return $xml;
    }

    /**
     * Génère workbook.xml (liste des sheets).
     */
    private function renderWorkbookXml(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $xml .= '<sheets>';
        foreach ($this->sheets as $i => $sheet) {
            $sheetId = $i + 1;
            $rId = 'rId' . $sheetId;
            $xml .= '<sheet name="' . $this->xmlEscape($sheet['name']) . '" sheetId="' . $sheetId . '" r:id="' . $rId . '"/>';
        }
        $xml .= '</sheets></workbook>';
        return $xml;
    }

    /**
     * Génère les relations (workbook.xml.rels).
     */
    private function renderWorkbookRelsXml(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach ($this->sheets as $i => $sheet) {
            $sheetId = $i + 1;
            $xml .= '<Relationship Id="rId' . $sheetId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $sheetId . '.xml"/>';
        }
        $sharedId = count($this->sheets) + 1;
        $stylesId = count($this->sheets) + 2;
        $xml .= '<Relationship Id="rId' . $sharedId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>';
        $xml .= '<Relationship Id="rId' . $stylesId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $xml .= '</Relationships>';
        return $xml;
    }

    /**
     * Génère [Content_Types].xml.
     */
    private function renderContentTypesXml(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $xml .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $xml .= '<Default Extension="xml" ContentType="application/xml"/>';
        $xml .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        foreach ($this->sheets as $i => $sheet) {
            $sheetId = $i + 1;
            $xml .= '<Override PartName="/xl/worksheets/sheet' . $sheetId . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        $xml .= '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>';
        $xml .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $xml .= '</Types>';
        return $xml;
    }

    /**
     * Génère _rels/.rels (relation racine).
     */
    private function renderRootRelsXml(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $xml .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
        $xml .= '</Relationships>';
        return $xml;
    }

    /**
     * Génère styles.xml (style 1 = header gras + fond).
     */
    private function renderStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <fonts count="2">
        <font><sz val="11"/><name val="Calibri"/></font>
        <font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
    </fonts>
    <fills count="3">
        <fill><patternFill patternType="none"/></fill>
        <fill><patternFill patternType="gray125"/></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FF1A2D4A"/></patternFill></fill>
    </fills>
    <borders count="1"><border/></borders>
    <cellStyleXfs count="1"><xf/></cellStyleXfs>
    <cellXfs count="2">
        <xf xfId="0"/>
        <xf xfId="0" fontId="1" fillId="2" applyFont="1" applyFill="1"/>
    </cellXfs>
</styleSheet>';
    }

    /**
     * Construit le ZIP .xlsx et le retourne en string.
     */
    public function build(): string
    {
        if (empty($this->sheets)) {
            $this->addSheet('Feuille1', [['']]);
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Impossible de créer le fichier XLSX.');
        }

        // Ajouter les fichiers OpenXML dans l'ordre
        $zip->addFromString('[Content_Types].xml', $this->renderContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->renderRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->renderWorkbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->renderWorkbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->renderStylesXml());

        foreach ($this->sheets as $i => $sheet) {
            $zip->addFromString('xl/worksheets/sheet' . ($i + 1) . '.xml', $this->renderSheetXml($sheet));
        }

        // SharedStrings ajoutées en dernier (après tous les renderSheet qui remplissent stringIndex)
        $zip->addFromString('xl/sharedStrings.xml', $this->renderSharedStringsXml());

        $zip->close();

        $data = file_get_contents($tmpFile);
        @unlink($tmpFile);
        return $data;
    }

    /**
     * Envoie le fichier au navigateur pour téléchargement.
     */
    public function download(string $filename): void
    {
        $data = $this->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($data));
        header('Cache-Control: max-age=0');
        echo $data;
        exit;
    }
}
