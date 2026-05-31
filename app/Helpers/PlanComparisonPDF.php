<?php
/**
 * CabExpert — Export PDF du comparateur de plans.
 *
 * Génère un PDF A4 paysage avec tableau comparatif côte à côte.
 * Utilisé pour mailing commercial / pitch.
 */

class PlanComparisonPDF
{
    /**
     * Génère et stream le PDF du comparateur.
     */
    public static function render(array $plans, array $catalog, array $quotas, ?string $brand = 'CabExpert'): void
    {
        // Filtrer les plans visibles
        $plans = array_values(array_filter($plans, fn($p) => !empty($p['is_active'])));
        if (empty($plans)) {
            http_response_code(404);
            echo "Aucun plan actif à comparer.";
            return;
        }

        $matrix = PlanComparison::buildMatrix($plans, $catalog, $quotas);
        $html = self::buildHtml($matrix, $brand);

        // Vérifier que mPDF est dispo
        if (!class_exists('\\Mpdf\\Mpdf')) {
            // Fallback : afficher en HTML
            header('Content-Type: text/html; charset=utf-8');
            echo $html;
            return;
        }

        $tempDir = sys_get_temp_dir() . '/mpdf_' . session_id();
        if (!is_dir($tempDir)) @mkdir($tempDir, 0775, true);

        try {
            $mpdf = new \Mpdf\Mpdf([
                'mode'              => 'utf-8',
                'format'            => 'A4-L',  // Paysage pour comparatif
                'margin_left'       => 10,
                'margin_right'      => 10,
                'margin_top'        => 12,
                'margin_bottom'     => 14,
                'margin_header'     => 6,
                'margin_footer'     => 8,
                'tempDir'           => $tempDir,
                'default_font'      => 'dejavusans',
                'default_font_size' => 8,
            ]);

            $mpdf->SetTitle('Comparatif des plans — ' . $brand);
            $mpdf->SetAuthor($brand);
            $mpdf->SetCreator('CabExpert');

            $mpdf->SetHTMLFooter('<div style="text-align:center;font-size:7pt;color:#94a3b8;">'
                . htmlspecialchars((string)$brand) . ' — Comparatif des plans · '
                . date('d/m/Y') . ' · Page {PAGENO}/{nbpg}</div>');

            $mpdf->WriteHTML($html);

            $filename = 'comparatif-plans-' . date('Y-m-d') . '.pdf';
            $mpdf->Output($filename, \Mpdf\Output\Destination::DOWNLOAD);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo "Erreur génération PDF : " . htmlspecialchars($e->getMessage());
        }
    }

    private static function buildHtml(array $matrix, string $brand): string
    {
        $plans = $matrix['plans'];
        $rows  = $matrix['rows'];

        $colCount = count($plans);
        $colWidth = floor(80 / max(1, $colCount));

        $css = '<style>
            * { font-family: dejavusans, sans-serif; }
            body { color: #0f1c4f; font-size: 8pt; }
            h1 { font-size: 14pt; color: #1e3a8a; margin: 0 0 4pt 0; }
            .sub { font-size: 8pt; color: #64748b; margin-bottom: 8pt; }
            .head-block { background: #f8fafc; border-radius: 4pt; padding: 6pt 8pt; margin-bottom: 8pt; }
            table.cmp { width: 100%; border-collapse: collapse; }
            table.cmp th, table.cmp td {
                padding: 4pt 6pt; text-align: left; vertical-align: middle;
                border-bottom: 0.4pt solid #e2e8f0;
            }
            table.cmp th.plan-head {
                background: #1e3a8a;
                color: #fff;
                text-align: center;
                font-size: 9pt;
                font-weight: 700;
                padding: 8pt 4pt;
            }
            table.cmp th.plan-head .price { font-size: 11pt; margin-top: 3pt; }
            table.cmp th.plan-head .yearly { font-size: 6.5pt; opacity: .8; margin-top: 2pt; }
            table.cmp .lbl-col { width: 20%; font-weight: 600; }
            table.cmp .val-col { text-align: center; font-weight: 600; }
            table.cmp tr.section-row td {
                background: #f1f5f9;
                color: #1e3a8a;
                font-weight: 700;
                padding: 6pt 8pt;
                font-size: 9pt;
                border-bottom: 0.6pt solid #cbd5e1;
            }
            table.cmp tr.submodule td {
                font-size: 7pt;
                color: #64748b;
                padding: 2pt 6pt;
            }
            table.cmp tr.submodule td.lbl-col { padding-left: 18pt; }
            .ok { color: #16a34a; font-weight: 700; font-size: 11pt; }
            .ko { color: #cbd5e1; font-size: 11pt; }
            .footer-note { margin-top: 10pt; font-size: 7pt; color: #94a3b8; text-align: center; }
        </style>';

        $html = $css;
        $html .= '<h1>Comparatif des plans — ' . htmlspecialchars($brand) . '</h1>';
        $html .= '<div class="sub">Édité le ' . date('d/m/Y à H:i') . ' · '
              . count($plans) . ' plan(s) actif(s)</div>';

        // Header tableau : 1 colonne label + 1 colonne par plan
        $html .= '<table class="cmp"><thead><tr>';
        $html .= '<th class="lbl-col"></th>';
        foreach ($plans as $p) {
            $colorHex = (PlanService::COLORS[$p['color']]['hex'] ?? '#1e3a8a');
            $badge = !empty($p['badge']) ? '<div style="font-size:6.5pt;background:' . $colorHex . ';color:#fff;padding:1pt 4pt;border-radius:3pt;display:inline-block;margin-bottom:3pt;">' . htmlspecialchars($p['badge']) . '</div>' : '';
            $html .= '<th class="plan-head" style="width:' . $colWidth . '%;background:' . $colorHex . ';">'
                  . $badge
                  . '<div>' . htmlspecialchars($p['name']) . '</div>'
                  . '<div class="price">' . formatMoney((float)$p['price_monthly']) . '</div>'
                  . '<div class="yearly">/ mois</div>'
                  . '</th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            if (($row['type'] ?? '') === 'section') {
                $html .= '<tr class="section-row"><td colspan="' . ($colCount + 1) . '">'
                      . htmlspecialchars((string)$row['label']) . '</td></tr>';
                continue;
            }
            $rowClass = ($row['type'] ?? '') === 'submodule' ? 'submodule' : '';
            $icon = !empty($row['icon']) ? htmlspecialchars($row['icon']) . ' ' : '';
            $html .= '<tr class="' . $rowClass . '"><td class="lbl-col">' . $icon . htmlspecialchars((string)$row['label']) . '</td>';
            foreach ($plans as $p) {
                $val = $row['values'][(int)$p['id']] ?? null;
                if (!$val) { $html .= '<td class="val-col">—</td>'; continue; }

                if (in_array($row['type'] ?? '', ['module', 'submodule'], true)) {
                    $cls = $val['active'] ? 'ok' : 'ko';
                    $sym = $val['active'] ? '✓' : '✕';
                    $html .= '<td class="val-col"><span class="' . $cls . '">' . $sym . '</span></td>';
                } else {
                    $html .= '<td class="val-col">' . htmlspecialchars((string)$val['display']) . '</td>';
                }
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        $html .= '<div class="footer-note">Document généré automatiquement. Tarifs en MAD. Sans valeur contractuelle.</div>';

        return $html;
    }
}
