<?php
/**
 * CabExpert — Génération du rapport PDF de rentabilité.
 *
 * Génère un rapport 6 pages :
 *   1. Page de garde
 *   2. Synthèse exécutive (KPIs + interprétation auto)
 *   3. Évolution mensuelle (graphique 6 mois)
 *   4. Top 10 clients rentables + déficitaires
 *   5. Performance équipe (top collabs)
 *   6. Recommandations auto
 *
 * Stocke le PDF + retourne les métadonnées.
 */
class RapportRentabiliteGenerator
{
    /** Sous-dossier de stockage dans UPLOAD_PATH */
    const STORAGE_SUBDIR = 'rentabilite_rapports';

    // ========================================================================
    // GENERATION
    // ========================================================================

    /**
     * Génère le rapport PDF pour un cabinet sur une période donnée.
     *
     * @return array  ['success' => bool, 'rapport_id' => int, 'file_path' => string, 'error' => ?string]
     */
    public static function generateForCabinet(int $cabinetId, string $dateFrom, string $dateTo, string $periodLabel = '', ?int $generatedByUserId = null): array
    {
        if ($cabinetId <= 0) {
            return ['success' => false, 'error' => 'Cabinet invalide'];
        }
        if (!class_exists('\Mpdf\Mpdf')) {
            return ['success' => false, 'error' => 'mPDF non disponible'];
        }
        if (!class_exists('ClientProfitability')) {
            return ['success' => false, 'error' => 'Helper ClientProfitability non disponible'];
        }

        // 1. Récupérer infos cabinet
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch();
        if (!$cabinet) {
            return ['success' => false, 'error' => 'Cabinet introuvable'];
        }

        // 2. Calculer toutes les données
        $data = self::computeReportData($cabinetId, $dateFrom, $dateTo);

        // 3. Render HTML
        $html = self::buildHtml($cabinet, $data, $dateFrom, $dateTo, $periodLabel);

        // 4. Render PDF avec mPDF
        try {
            $pdfBinary = self::renderPdf($html, $cabinet, $periodLabel);
        } catch (Throwable $e) {
            error_log('[CabExpert] PDF rentabilité failed: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur génération PDF : ' . $e->getMessage()];
        }

        // 5. Sauver le fichier
        $storage = self::getStoragePath($cabinetId);
        if (!is_dir($storage)) {
            if (!@mkdir($storage, 0755, true)) {
                return ['success' => false, 'error' => 'Impossible de créer le dossier de stockage'];
            }
        }

        $slug = 'rapport_' . date('Y-m-d_His') . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $fullPath = $storage . '/' . $slug;
        if (file_put_contents($fullPath, $pdfBinary) === false) {
            return ['success' => false, 'error' => 'Erreur sauvegarde fichier'];
        }
        @chmod($fullPath, 0644);

        $relativePath = self::STORAGE_SUBDIR . '/' . $cabinetId . '/' . $slug;
        $fileSizeKb = (int)round(strlen($pdfBinary) / 1024);

        // 6. Enregistrer en BDD
        try {
            $stmt = $db->prepare("
                INSERT INTO rentabilite_rapports
                  (cabinet_id, period_label, period_from, period_to, file_path, file_size_kb,
                   nb_clients, total_revenue, total_margin, margin_pct, generated_by, generated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $cabinetId,
                mb_substr($periodLabel ?: ('Période ' . $dateFrom . ' → ' . $dateTo), 0, 60),
                $dateFrom,
                $dateTo,
                $relativePath,
                $fileSizeKb,
                $data['totals']['total_clients'] ?? 0,
                $data['totals']['total_revenue'] ?? 0,
                $data['totals']['total_margin'] ?? 0,
                $data['totals']['margin_pct'] ?? 0,
                $generatedByUserId,
            ]);
            $rapportId = (int)$db->lastInsertId();
        } catch (Throwable $e) {
            @unlink($fullPath);
            error_log('[CabExpert] Insert rapport DB failed: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur enregistrement : ' . $e->getMessage()];
        }

        return [
            'success'      => true,
            'rapport_id'   => $rapportId,
            'file_path'    => $relativePath,
            'full_path'    => $fullPath,
            'file_size_kb' => $fileSizeKb,
            'data'         => $data,
        ];
    }

    /**
     * Envoie le rapport par email aux destinataires.
     */
    public static function sendByEmail(int $rapportId, array $recipientEmails, ?string $customMessage = null): array
    {
        if (!class_exists('Mailer')) {
            return ['success' => false, 'error' => 'Mailer non disponible'];
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT r.*, c.name AS cabinet_name FROM rentabilite_rapports r JOIN cabinets c ON c.id = r.cabinet_id WHERE r.id = ?");
        $stmt->execute([$rapportId]);
        $rapport = $stmt->fetch();
        if (!$rapport) {
            return ['success' => false, 'error' => 'Rapport introuvable'];
        }

        $fullPath = (defined('UPLOAD_PATH') ? UPLOAD_PATH : '') . '/' . $rapport['file_path'];
        if (!is_file($fullPath)) {
            return ['success' => false, 'error' => 'Fichier PDF introuvable'];
        }

        // Filtrer emails valides
        $validEmails = array_filter(array_map('trim', $recipientEmails), fn($e) => !empty($e) && filter_var($e, FILTER_VALIDATE_EMAIL));
        if (empty($validEmails)) {
            return ['success' => false, 'error' => 'Aucun email valide'];
        }

        $subject = '[CabExpert] Rapport rentabilité - ' . $rapport['period_label'];
        $bodyHtml = self::buildEmailBody($rapport, $customMessage);

        $sentCount = 0;
        $failedEmails = [];
        foreach ($validEmails as $email) {
            try {
                // Passer le PDF en pièce jointe via options
                $result = Mailer::send($email, $subject, $bodyHtml, [
                    'attachments' => [
                        [
                            'path'  => $fullPath,
                            'name'  => 'rapport_rentabilite_' . str_replace([' ', '/'], '_', $rapport['period_label']) . '.pdf',
                        ],
                    ],
                ]);
                if (!empty($result['ok']) || !empty($result['success'])) {
                    $sentCount++;
                } else {
                    $failedEmails[] = $email;
                }
            } catch (Throwable $e) {
                error_log('[CabExpert] Send rapport email failed: ' . $e->getMessage());
                $failedEmails[] = $email;
            }
        }

        // Update sent_to / sent_count
        try {
            $db->prepare("UPDATE rentabilite_rapports SET sent_to = ?, sent_count = ? WHERE id = ?")
               ->execute([
                   mb_substr(implode(', ', $validEmails), 0, 500),
                   $sentCount,
                   $rapportId,
               ]);
        } catch (Throwable $e) {
            // ignore
        }

        return [
            'success'    => $sentCount > 0,
            'sent_count' => $sentCount,
            'failed'     => $failedEmails,
        ];
    }

    /**
     * Liste des rapports d'un cabinet.
     */
    public static function getReportsForCabinet(int $cabinetId, int $limit = 50): array
    {
        if ($cabinetId <= 0) return [];
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT r.*, CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) AS user_name
                FROM rentabilite_rapports r
                LEFT JOIN users u ON u.id = r.generated_by
                WHERE r.cabinet_id = ?
                ORDER BY r.id DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Récupère un rapport (pour téléchargement).
     */
    public static function getReport(int $rapportId, int $cabinetId): ?array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("SELECT * FROM rentabilite_rapports WHERE id = ? AND cabinet_id = ?");
            $stmt->execute([$rapportId, $cabinetId]);
            $r = $stmt->fetch();
            return $r ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Supprime un rapport (DB + fichier).
     */
    public static function deleteReport(int $rapportId, int $cabinetId): bool
    {
        $rapport = self::getReport($rapportId, $cabinetId);
        if (!$rapport) return false;

        // Suppression fichier
        $fullPath = (defined('UPLOAD_PATH') ? UPLOAD_PATH : '') . '/' . $rapport['file_path'];
        if (is_file($fullPath)) @unlink($fullPath);

        // Suppression BDD
        try {
            $db = Database::getInstance();
            $db->prepare("DELETE FROM rentabilite_rapports WHERE id = ? AND cabinet_id = ?")
               ->execute([$rapportId, $cabinetId]);
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    // ========================================================================
    // CALCULS
    // ========================================================================

    private static function computeReportData(int $cabinetId, string $dateFrom, string $dateTo): array
    {
        $totals = ClientProfitability::getCabinetTotals($cabinetId, $dateFrom, $dateTo, 'facturation');
        $ranking = ClientProfitability::getCabinetRanking($cabinetId, $dateFrom, $dateTo, 'facturation');

        // Top 10 rentables
        $topProfitable = array_slice($ranking, 0, 10);

        // Top 10 déficitaires
        $deficitClients = array_filter($ranking, fn($r) => $r['margin'] < 0);
        usort($deficitClients, fn($a, $b) => $a['margin'] <=> $b['margin']);
        $topDeficit = array_slice($deficitClients, 0, 10);

        // Évolution mensuelle (6 derniers mois pour le graphique)
        $monthlyTrend = self::computeMonthlyTrend($cabinetId, 6);

        // Top collaborateurs (si helper dispo)
        $topCollabs = [];
        $bottomCollabs = [];
        if (class_exists('CollaboratorProfitability')) {
            $collabRanking = CollaboratorProfitability::getCabinetRanking($cabinetId, $dateFrom, $dateTo, 'facturation');
            $topCollabs = array_slice($collabRanking, 0, 5);
            $bottomCollabs = array_filter($collabRanking, fn($c) => $c['efficiency_score'] < 40 && $c['total_hours'] > 5);
            usort($bottomCollabs, fn($a, $b) => $a['efficiency_score'] <=> $b['efficiency_score']);
            $bottomCollabs = array_slice($bottomCollabs, 0, 5);
        }

        return [
            'totals'         => $totals,
            'ranking'        => $ranking,
            'top_profitable' => $topProfitable,
            'top_deficit'    => $topDeficit,
            'monthly_trend'  => $monthlyTrend,
            'top_collabs'    => $topCollabs,
            'bottom_collabs' => $bottomCollabs,
        ];
    }

    /**
     * Évolution mensuelle agrégée du cabinet sur N mois.
     */
    private static function computeMonthlyTrend(int $cabinetId, int $months = 6): array
    {
        $trend = [];
        $moisFr = ['', 'Janv','Févr','Mars','Avril','Mai','Juin','Juil','Août','Sept','Oct','Nov','Déc'];

        for ($i = $months - 1; $i >= 0; $i--) {
            $monthStart = date('Y-m-01', strtotime("-$i months"));
            $monthEnd = date('Y-m-t', strtotime("-$i months"));
            $totals = ClientProfitability::getCabinetTotals($cabinetId, $monthStart, $monthEnd, 'facturation');
            $trend[] = [
                'short'   => $moisFr[(int)date('n', strtotime($monthStart))] ?? '',
                'year'    => (int)date('Y', strtotime($monthStart)),
                'month'   => date('Y-m', strtotime($monthStart)),
                'revenue' => (float)$totals['total_revenue'],
                'cost'    => (float)$totals['total_cost'],
                'margin'  => (float)$totals['total_margin'],
                'margin_pct' => (float)$totals['margin_pct'],
            ];
        }

        return $trend;
    }

    // ========================================================================
    // RENDU PDF (mPDF)
    // ========================================================================

    private static function renderPdf(string $html, array $cabinet, string $periodLabel): string
    {
        $tempDir = self::getTempDir();

        $config = [
            'mode'              => 'utf-8',
            'format'            => 'A4',
            'orientation'       => 'P',
            'margin_left'       => 14,
            'margin_right'      => 14,
            'margin_top'        => 16,
            'margin_bottom'     => 16,
            'margin_header'     => 6,
            'margin_footer'     => 8,
            'tempDir'           => $tempDir,
            'default_font'      => 'dejavusans',
            'default_font_size' => 9,
        ];

        $mpdf = new \Mpdf\Mpdf($config);
        $mpdf->SetTitle('Rapport rentabilité - ' . $periodLabel);
        $mpdf->SetAuthor($cabinet['name'] ?? 'CabExpert');
        $mpdf->SetCreator('CabExpert');
        $mpdf->SetSubject('Rapport rentabilité');

        // Header / Footer
        $mpdf->SetHTMLHeader('<table style="width:100%;font-size:7pt;color:#94a3b8;border-bottom:1px solid #e2e8f0;">
            <tr>
                <td>' . htmlspecialchars($cabinet['name'] ?? 'CabExpert', ENT_QUOTES, 'UTF-8') . '</td>
                <td style="text-align:right;">Rapport Rentabilité · ' . htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') . '</td>
            </tr>
        </table>');

        $mpdf->SetHTMLFooter('<table style="width:100%;font-size:7pt;color:#94a3b8;border-top:1px solid #e2e8f0;padding-top:4px;">
            <tr>
                <td>Généré le ' . date('d/m/Y H:i') . '</td>
                <td style="text-align:center;">CabExpert · Confidentiel</td>
                <td style="text-align:right;">Page {PAGENO} / {nbpg}</td>
            </tr>
        </table>');

        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }

    // ========================================================================
    // BUILD HTML — chaque page séparée par page-break
    // ========================================================================

    private static function buildHtml(array $cabinet, array $data, string $dateFrom, string $dateTo, string $periodLabel): string
    {
        $totals = $data['totals'];
        $cabinetName = htmlspecialchars($cabinet['name'] ?? '', ENT_QUOTES, 'UTF-8');
        $cabinetCity = htmlspecialchars($cabinet['city'] ?? '', ENT_QUOTES, 'UTF-8');

        $html = '<style>
            body { font-family: dejavusans; color: #1a2d4a; }
            .cover { text-align: center; padding-top: 80mm; }
            .cover h1 { font-size: 26pt; color: #1a2d4a; margin: 10mm 0 4mm; font-weight: bold; }
            .cover .subtitle { font-size: 16pt; color: #c9a961; margin-bottom: 30mm; font-weight: bold; }
            .cover .cabinet { font-size: 14pt; color: #475569; }
            .cover .date { font-size: 10pt; color: #94a3b8; margin-top: 4mm; }
            .page { page-break-after: always; }
            .page-title { font-size: 16pt; color: #1a2d4a; border-bottom: 2px solid #c9a961; padding-bottom: 4px; margin: 0 0 12px; }
            .section-title { font-size: 13pt; color: #1a2d4a; margin: 14px 0 8px; padding-left: 6px; border-left: 3px solid #c9a961; }
            .kpi-row { width: 100%; }
            .kpi-cell { padding: 12px; background: #f8fafc; border-left: 3px solid #1a2d4a; vertical-align: top; }
            .kpi-label { font-size: 7pt; color: #666; text-transform: uppercase; font-weight: bold; }
            .kpi-value { font-size: 18pt; font-weight: bold; margin-top: 3px; }
            .kpi-sub { font-size: 7pt; color: #94a3b8; margin-top: 2px; }
            table.data { width: 100%; border-collapse: collapse; font-size: 8pt; }
            table.data th { background: #1a2d4a; color: #fff; padding: 5px 7px; text-align: left; font-weight: bold; font-size: 8pt; }
            table.data td { padding: 4px 7px; border-bottom: 1px solid #e2e8f0; }
            table.data tr.row-good { background: #f0fdf4; }
            table.data tr.row-bad { background: #fef2f2; }
            .interpretation { background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 4px; padding: 10px 14px; margin: 10px 0; font-size: 9pt; line-height: 1.6; color: #0369a1; }
            .reco-box { background: #fef3c7; border: 1px solid #fcd34d; border-radius: 4px; padding: 10px 14px; margin: 8px 0; font-size: 9pt; line-height: 1.6; color: #78350f; }
            .reco-box.critical { background: #fee2e2; border-color: #fca5a5; color: #7f1d1d; }
            .reco-box.good { background: #dcfce7; border-color: #86efac; color: #15803d; }
            .badge-good { color: #16a34a; font-weight: bold; }
            .badge-warn { color: #eab308; font-weight: bold; }
            .badge-bad { color: #dc2626; font-weight: bold; }
            .text-right { text-align: right; }
            .text-center { text-align: center; }
            .small { font-size: 7pt; color: #64748b; }
        </style>';

        // ============ PAGE 1 — COUVERTURE ============
        $html .= '<div class="cover page">';
        $html .= '<div style="border-top: 4px solid #c9a961; width: 60mm; margin: 0 auto 20mm;"></div>';
        $html .= '<h1>RAPPORT DE RENTABILITÉ</h1>';
        $html .= '<div class="subtitle">' . htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') . '</div>';
        $html .= '<div class="cabinet"><strong>' . $cabinetName . '</strong>';
        if (!empty($cabinetCity)) $html .= '<br>' . $cabinetCity;
        $html .= '</div>';
        $html .= '<div class="date">Généré le ' . date('d/m/Y') . '</div>';
        $html .= '<div style="margin-top: 50mm; padding: 10mm; background: #f8fafc; border-radius: 4mm; max-width: 120mm; margin-left: auto; margin-right: auto;">';
        $html .= '<div style="font-size: 8pt; color: #64748b; text-transform: uppercase; font-weight: bold;">Période analysée</div>';
        $html .= '<div style="font-size: 11pt; color: #1a2d4a; margin-top: 2mm;">Du ' . date('d/m/Y', strtotime($dateFrom)) . ' au ' . date('d/m/Y', strtotime($dateTo)) . '</div>';
        $html .= '</div>';
        $html .= '<div style="position: absolute; bottom: 30mm; left: 0; right: 0; text-align: center; color: #94a3b8; font-size: 8pt;">Document confidentiel - Usage interne uniquement</div>';
        $html .= '</div>';

        // ============ PAGE 2 — SYNTHÈSE EXÉCUTIVE ============
        $html .= '<div class="page">';
        $html .= '<h2 class="page-title">📊 Synthèse exécutive</h2>';

        // 4 KPIs
        $marginColor = $totals['margin_pct'] >= 30 ? '#16a34a' : ($totals['margin_pct'] >= 10 ? '#eab308' : ($totals['margin_pct'] >= 0 ? '#f97316' : '#dc2626'));
        $html .= '<table class="kpi-row" cellpadding="0" cellspacing="0">';
        $html .= '<tr>';
        $html .= '<td class="kpi-cell" style="border-left-color:#0891b2;">';
        $html .= '<div class="kpi-label">Revenus</div>';
        $html .= '<div class="kpi-value" style="color:#0891b2;">' . number_format($totals['total_revenue'], 0, ',', ' ') . '</div>';
        $html .= '<div class="kpi-sub">MAD · ' . (int)$totals['total_clients'] . ' clients</div>';
        $html .= '</td><td style="width:8px;"></td>';

        $html .= '<td class="kpi-cell" style="border-left-color:#c9a961;">';
        $html .= '<div class="kpi-label">Coûts</div>';
        $html .= '<div class="kpi-value" style="color:#c9a961;">' . number_format($totals['total_cost'], 0, ',', ' ') . '</div>';
        $html .= '<div class="kpi-sub">MAD · ' . number_format($totals['total_hours'] ?? 0, 0, ',', ' ') . ' heures</div>';
        $html .= '</td><td style="width:8px;"></td>';

        $html .= '<td class="kpi-cell" style="border-left-color:' . $marginColor . ';">';
        $html .= '<div class="kpi-label">Marge brute</div>';
        $html .= '<div class="kpi-value" style="color:' . $marginColor . ';">' . number_format($totals['total_margin'], 0, ',', ' ') . '</div>';
        $html .= '<div class="kpi-sub">MAD</div>';
        $html .= '</td><td style="width:8px;"></td>';

        $html .= '<td class="kpi-cell" style="border-left-color:' . $marginColor . ';">';
        $html .= '<div class="kpi-label">Marge %</div>';
        $html .= '<div class="kpi-value" style="color:' . $marginColor . ';">' . number_format($totals['margin_pct'], 1, ',', ' ') . '%</div>';
        $html .= '<div class="kpi-sub">' . (int)$totals['profitable_clients'] . ' rent. · ' . (int)$totals['deficit_clients'] . ' défic.</div>';
        $html .= '</td>';
        $html .= '</tr></table>';

        // Interprétation auto
        $html .= '<h3 class="section-title">📝 Lecture du rapport</h3>';
        $html .= '<div class="interpretation">' . self::buildInterpretation($totals, $data) . '</div>';

        // Stats clé
        $html .= '<h3 class="section-title">🔑 Indicateurs clés</h3>';
        $html .= '<table class="data" cellpadding="0" cellspacing="0">';
        $html .= '<tr><td style="padding:6px;"><strong>Coût horaire moyen équipe :</strong></td><td class="text-right">' . ($totals['total_hours'] > 0 ? number_format($totals['total_cost'] / $totals['total_hours'], 0, ',', ' ') : '—') . ' MAD/h</td></tr>';
        $html .= '<tr><td style="padding:6px;"><strong>Revenu moyen par client :</strong></td><td class="text-right">' . ($totals['total_clients'] > 0 ? number_format($totals['total_revenue'] / $totals['total_clients'], 0, ',', ' ') : '—') . ' MAD</td></tr>';
        $html .= '<tr><td style="padding:6px;"><strong>Marge moyenne par client :</strong></td><td class="text-right">' . ($totals['total_clients'] > 0 ? number_format($totals['total_margin'] / $totals['total_clients'], 0, ',', ' ') : '—') . ' MAD</td></tr>';
        $html .= '<tr><td style="padding:6px;"><strong>Heures moyennes par client :</strong></td><td class="text-right">' . ($totals['total_clients'] > 0 ? number_format(($totals['total_hours'] ?? 0) / $totals['total_clients'], 1, ',', ' ') : '—') . ' h</td></tr>';
        $html .= '</table>';
        $html .= '</div>';

        // ============ PAGE 3 — ÉVOLUTION ============
        $html .= '<div class="page">';
        $html .= '<h2 class="page-title">📈 Évolution mensuelle (6 derniers mois)</h2>';

        $maxValue = 0;
        foreach ($data['monthly_trend'] as $t) {
            $maxValue = max($maxValue, $t['revenue'], $t['cost']);
        }
        if ($maxValue <= 0) $maxValue = 1;

        $html .= '<table class="data" cellpadding="0" cellspacing="0" style="margin-top:14px;">';
        $html .= '<thead><tr>';
        $html .= '<th>Mois</th>';
        $html .= '<th class="text-right">Revenus (MAD)</th>';
        $html .= '<th class="text-right">Coûts (MAD)</th>';
        $html .= '<th class="text-right">Marge (MAD)</th>';
        $html .= '<th class="text-center">Marge %</th>';
        $html .= '</tr></thead><tbody>';
        foreach ($data['monthly_trend'] as $t) {
            $color = $t['margin_pct'] >= 30 ? 'badge-good' : ($t['margin_pct'] >= 10 ? 'badge-warn' : 'badge-bad');
            $html .= '<tr>';
            $html .= '<td><strong>' . htmlspecialchars($t['short'] . ' ' . $t['year'], ENT_QUOTES, 'UTF-8') . '</strong></td>';
            $html .= '<td class="text-right" style="color:#0891b2;font-weight:bold;">' . number_format($t['revenue'], 0, ',', ' ') . '</td>';
            $html .= '<td class="text-right" style="color:#c9a961;">' . number_format($t['cost'], 0, ',', ' ') . '</td>';
            $html .= '<td class="text-right"><strong>' . number_format($t['margin'], 0, ',', ' ') . '</strong></td>';
            $html .= '<td class="text-center"><span class="' . $color . '">' . number_format($t['margin_pct'], 1, ',', ' ') . '%</span></td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        // Mini graphique en barres ASCII via tableau
        $html .= '<h3 class="section-title">📊 Visualisation</h3>';
        $html .= '<table style="width:100%;border:1px solid #e2e8f0;border-radius:4px;padding:8px;" cellpadding="0" cellspacing="0">';
        $html .= '<tr>';
        foreach ($data['monthly_trend'] as $t) {
            $hRev = $t['revenue'] > 0 ? max(4, ($t['revenue'] / $maxValue) * 80) : 1;
            $hCost = $t['cost'] > 0 ? max(4, ($t['cost'] / $maxValue) * 80) : 1;
            $html .= '<td style="text-align:center;vertical-align:bottom;padding:4px;">';
            $html .= '<div style="font-size:7pt;color:#1a2d4a;font-weight:bold;">' . number_format($t['revenue'] / 1000, 0, ',', ' ') . 'k</div>';
            $html .= '<table cellpadding="0" cellspacing="0" style="margin: 0 auto;"><tr style="vertical-align:bottom;"><td>';
            $html .= '<div style="background:#0891b2;width:14px;height:' . $hRev . 'px;"></div>';
            $html .= '</td><td style="width:1px;"></td><td>';
            $html .= '<div style="background:#c9a961;width:14px;height:' . $hCost . 'px;"></div>';
            $html .= '</td></tr></table>';
            $html .= '<div style="font-size:7pt;color:#94a3b8;margin-top:2px;">' . htmlspecialchars($t['short'], ENT_QUOTES, 'UTF-8') . '</div>';
            $html .= '</td>';
        }
        $html .= '</tr></table>';
        $html .= '<div class="small text-center" style="margin-top:6px;">';
        $html .= '<span style="display:inline-block;width:9px;height:9px;background:#0891b2;"></span> Revenus &nbsp;&nbsp;';
        $html .= '<span style="display:inline-block;width:9px;height:9px;background:#c9a961;"></span> Coûts';
        $html .= '</div>';
        $html .= '</div>';

        // ============ PAGE 4 — TOP CLIENTS ============
        $html .= '<div class="page">';
        $html .= '<h2 class="page-title">🏆 Top 10 clients rentables</h2>';
        if (empty($data['top_profitable'])) {
            $html .= '<div class="small">Aucun client rentable sur cette période.</div>';
        } else {
            $html .= self::buildClientsTable($data['top_profitable'], 'good');
        }

        $html .= '<h2 class="page-title" style="margin-top:14px;">🚨 Top 10 clients déficitaires</h2>';
        if (empty($data['top_deficit'])) {
            $html .= '<div class="reco-box good">✅ Aucun client déficitaire sur cette période. Excellente performance commerciale.</div>';
        } else {
            $html .= self::buildClientsTable($data['top_deficit'], 'bad');
        }
        $html .= '</div>';

        // ============ PAGE 5 — ÉQUIPE ============
        $html .= '<div class="page">';
        $html .= '<h2 class="page-title">👥 Performance équipe</h2>';

        if (empty($data['top_collabs'])) {
            $html .= '<div class="small">Données équipe non disponibles. Activez le module rentabilité collaborateurs.</div>';
        } else {
            $html .= '<h3 class="section-title">🏆 Top 5 efficaces</h3>';
            $html .= '<table class="data" cellpadding="0" cellspacing="0">';
            $html .= '<thead><tr>';
            $html .= '<th>#</th><th>Collaborateur</th><th>Rôle</th>';
            $html .= '<th class="text-right">Heures</th>';
            $html .= '<th class="text-center">% Bill.</th>';
            $html .= '<th class="text-right">Marge</th>';
            $html .= '<th class="text-center">Score</th>';
            $html .= '</tr></thead><tbody>';
            foreach ($data['top_collabs'] as $idx => $c) {
                if ($c['efficiency_score'] === 0) continue;
                $medals = ['🥇', '🥈', '🥉', '4', '5'];
                $name = trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? ''));
                $sc = (int)$c['efficiency_score'];
                $scColor = $sc >= 60 ? '#16a34a' : ($sc >= 40 ? '#eab308' : '#f97316');
                $html .= '<tr class="row-good">';
                $html .= '<td><strong>' . ($medals[$idx] ?? ($idx + 1)) . '</strong></td>';
                $html .= '<td><strong>' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</strong></td>';
                $html .= '<td>' . htmlspecialchars($c['role_label'] ?? '—', ENT_QUOTES, 'UTF-8') . '</td>';
                $html .= '<td class="text-right">' . number_format($c['total_hours'], 1, ',', ' ') . 'h</td>';
                $html .= '<td class="text-center">' . number_format($c['billable_pct'], 0, ',', ' ') . '%</td>';
                $html .= '<td class="text-right" style="color:' . ($c['margin_pct'] >= 30 ? '#16a34a' : '#eab308') . ';font-weight:bold;">' . number_format($c['margin_pct'], 1, ',', ' ') . '%</td>';
                $html .= '<td class="text-center"><span style="background:' . $scColor . ';color:#fff;padding:2px 8px;border-radius:8px;font-weight:bold;">' . $sc . '</span></td>';
                $html .= '</tr>';
            }
            $html .= '</tbody></table>';

            if (!empty($data['bottom_collabs'])) {
                $html .= '<h3 class="section-title" style="margin-top:14px;">⚠️ Attention requise</h3>';
                $html .= '<table class="data" cellpadding="0" cellspacing="0">';
                $html .= '<thead><tr>';
                $html .= '<th>Collaborateur</th><th>Rôle</th>';
                $html .= '<th class="text-right">Heures</th>';
                $html .= '<th class="text-center">% Bill.</th>';
                $html .= '<th class="text-right">Marge</th>';
                $html .= '<th class="text-center">Score</th>';
                $html .= '</tr></thead><tbody>';
                foreach ($data['bottom_collabs'] as $c) {
                    $name = trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? ''));
                    $sc = (int)$c['efficiency_score'];
                    $html .= '<tr class="row-bad">';
                    $html .= '<td><strong>' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</strong></td>';
                    $html .= '<td>' . htmlspecialchars($c['role_label'] ?? '—', ENT_QUOTES, 'UTF-8') . '</td>';
                    $html .= '<td class="text-right">' . number_format($c['total_hours'], 1, ',', ' ') . 'h</td>';
                    $html .= '<td class="text-center"><span class="badge-bad">' . number_format($c['billable_pct'], 0, ',', ' ') . '%</span></td>';
                    $html .= '<td class="text-right">' . number_format($c['margin_pct'], 1, ',', ' ') . '%</td>';
                    $html .= '<td class="text-center"><span style="background:#dc2626;color:#fff;padding:2px 8px;border-radius:8px;font-weight:bold;">' . $sc . '</span></td>';
                    $html .= '</tr>';
                }
                $html .= '</tbody></table>';
            }

            $html .= '<div class="small" style="margin-top:8px;"><em>Score d\'efficacité = (% billable × marge %) / 100. Plus c\'est haut, mieux c\'est.</em></div>';
        }
        $html .= '</div>';

        // ============ PAGE 6 — RECOMMANDATIONS ============
        $html .= '<div>';
        $html .= '<h2 class="page-title">💡 Recommandations stratégiques</h2>';
        $html .= self::buildRecommandations($totals, $data);
        $html .= '</div>';

        return $html;
    }

    /**
     * Génère le HTML d'un tableau classement clients.
     */
    private static function buildClientsTable(array $clients, string $type): string
    {
        $html = '<table class="data" cellpadding="0" cellspacing="0">';
        $html .= '<thead><tr>';
        $html .= '<th>#</th><th>Client</th>';
        $html .= '<th class="text-right">Heures</th>';
        $html .= '<th class="text-right">Coût</th>';
        $html .= '<th class="text-right">Revenus</th>';
        $html .= '<th class="text-right">Marge</th>';
        $html .= '<th class="text-center">Marge %</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($clients as $idx => $c) {
            $rowClass = $type === 'good' ? 'row-good' : 'row-bad';
            $marginColor = $c['margin_pct'] >= 30 ? '#16a34a' : ($c['margin_pct'] >= 10 ? '#eab308' : ($c['margin_pct'] >= 0 ? '#f97316' : '#dc2626'));
            $html .= '<tr class="' . $rowClass . '">';
            $html .= '<td>' . ($idx + 1) . '</td>';
            $html .= '<td><strong>' . htmlspecialchars($c['client_name'], ENT_QUOTES, 'UTF-8') . '</strong></td>';
            $html .= '<td class="text-right">' . number_format($c['hours'], 1, ',', ' ') . 'h</td>';
            $html .= '<td class="text-right">' . number_format($c['cost'], 0, ',', ' ') . '</td>';
            $html .= '<td class="text-right" style="color:#0891b2;font-weight:bold;">' . number_format($c['revenue'], 0, ',', ' ') . '</td>';
            $html .= '<td class="text-right" style="color:' . $marginColor . ';font-weight:bold;">' . number_format($c['margin'], 0, ',', ' ') . '</td>';
            $html .= '<td class="text-center"><span style="color:' . $marginColor . ';font-weight:bold;">' . number_format($c['margin_pct'], 1, ',', ' ') . '%</span></td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
        return $html;
    }

    /**
     * Construit l'interprétation textuelle automatique.
     */
    private static function buildInterpretation(array $totals, array $data): string
    {
        $marginPct = (float)$totals['margin_pct'];
        $totalRevenue = (float)$totals['total_revenue'];
        $totalMargin = (float)$totals['total_margin'];
        $nbProfitable = (int)$totals['profitable_clients'];
        $nbDeficit = (int)$totals['deficit_clients'];
        $totalClients = (int)$totals['total_clients'];

        $text = '';

        // Constat global
        if ($marginPct >= 50) {
            $text .= "🚀 <strong>Excellente performance</strong> : votre cabinet a généré " . number_format($totalRevenue, 0, ',', ' ') . " MAD de revenus pour une marge brute de " . number_format($totalMargin, 0, ',', ' ') . " MAD (" . number_format($marginPct, 1, ',', ' ') . "%). ";
        } elseif ($marginPct >= 30) {
            $text .= "✅ <strong>Bonne performance</strong> : votre cabinet a généré " . number_format($totalRevenue, 0, ',', ' ') . " MAD de revenus avec une marge de " . number_format($marginPct, 1, ',', ' ') . "%. ";
        } elseif ($marginPct >= 10) {
            $text .= "🟡 <strong>Performance moyenne</strong> : marge de " . number_format($marginPct, 1, ',', ' ') . "% sur " . number_format($totalRevenue, 0, ',', ' ') . " MAD de revenus. Une marge cible de 25-40% est recommandée. ";
        } else {
            $text .= "🔴 <strong>Performance critique</strong> : marge insuffisante (" . number_format($marginPct, 1, ',', ' ') . "%). Action stratégique urgente requise. ";
        }

        // Mix clients
        if ($nbDeficit > 0) {
            $text .= "Sur " . $totalClients . " clients actifs, <strong>" . $nbDeficit . " sont déficitaires</strong> (vous perdez de l'argent sur ces dossiers). ";
        }
        if ($nbProfitable > 0) {
            $text .= "<strong>" . $nbProfitable . " clients sont rentables.</strong> ";
        }

        // Tendance vs mois précédent
        $trend = $data['monthly_trend'];
        if (count($trend) >= 2) {
            $current = end($trend);
            $previous = $trend[count($trend) - 2];
            if ($previous['revenue'] > 0) {
                $diff = (($current['revenue'] - $previous['revenue']) / $previous['revenue']) * 100;
                if (abs($diff) >= 5) {
                    $arrow = $diff > 0 ? '📈' : '📉';
                    $text .= "$arrow Tendance revenus : <strong>" . ($diff > 0 ? '+' : '') . number_format($diff, 1, ',', ' ') . "%</strong> vs mois précédent.";
                }
            }
        }

        return $text;
    }

    /**
     * Génère les recommandations auto.
     */
    private static function buildRecommandations(array $totals, array $data): string
    {
        $marginPct = (float)$totals['margin_pct'];
        $nbDeficit = (int)$totals['deficit_clients'];
        $nbProfitable = (int)$totals['profitable_clients'];
        $topDeficit = $data['top_deficit'];
        $topProfitable = $data['top_profitable'];

        $html = '';

        // Reco 1 : Clients déficitaires
        if ($nbDeficit > 0) {
            $html .= '<h3 class="section-title">🚨 Action prioritaire — Clients déficitaires</h3>';
            $html .= '<div class="reco-box critical">';
            $html .= '<strong>' . $nbDeficit . ' client(s) génèrent des pertes.</strong> Pour chacun, examinez :<br>';
            $html .= '• <strong>Tarification</strong> : le tarif facturé couvre-t-il vos coûts horaires ?<br>';
            $html .= '• <strong>Temps non-facturable</strong> : trop de réunions, attentes, va-et-vient ?<br>';
            $html .= '• <strong>Allocation des collaborateurs</strong> : seniors sur tâches juniors ?<br>';
            $html .= '• <strong>Décision</strong> : renégocier, réduire le périmètre, ou résilier la mission';
            $html .= '</div>';

            if (!empty($topDeficit[0])) {
                $worst = $topDeficit[0];
                $html .= '<div class="reco-box critical"><strong>Cas le plus urgent : ' . htmlspecialchars($worst['client_name'], ENT_QUOTES, 'UTF-8') . '</strong> — Perte de ' . number_format(abs($worst['margin']), 0, ',', ' ') . ' MAD (' . number_format($worst['margin_pct'], 1, ',', ' ') . '%). Programmez une revue tarifaire immédiate.</div>';
            }
        }

        // Reco 2 : Marge globale
        if ($marginPct < 25) {
            $html .= '<h3 class="section-title">📈 Améliorer la marge globale</h3>';
            $html .= '<div class="reco-box">';
            $html .= 'Votre marge de <strong>' . number_format($marginPct, 1, ',', ' ') . '%</strong> est en dessous de la cible recommandée (25-40%). Pistes :<br>';
            $html .= '• Augmenter les tarifs des nouveaux clients (test à +10%)<br>';
            $html .= '• Standardiser les process pour réduire le temps par dossier<br>';
            $html .= '• Externaliser/automatiser les tâches répétitives<br>';
            $html .= '• Déléguer aux profils juniors quand possible';
            $html .= '</div>';
        }

        // Reco 3 : Capitaliser sur les bons clients
        if (!empty($topProfitable[0])) {
            $top = $topProfitable[0];
            $html .= '<h3 class="section-title">🚀 Capitaliser sur les meilleurs clients</h3>';
            $html .= '<div class="reco-box good">';
            $html .= '<strong>' . htmlspecialchars($top['client_name'], ENT_QUOTES, 'UTF-8') . '</strong> est votre client le plus rentable (' . number_format($top['margin_pct'], 1, ',', ' ') . '% marge, ' . number_format($top['margin'], 0, ',', ' ') . ' MAD). Actions :<br>';
            $html .= '• Renforcer la relation commerciale<br>';
            $html .= '• Identifier les missions complémentaires possibles<br>';
            $html .= '• Demander des recommandations vers des prospects similaires';
            $html .= '</div>';
        }

        // Reco 4 : Performance équipe
        if (!empty($data['bottom_collabs'])) {
            $html .= '<h3 class="section-title">👥 Coaching équipe</h3>';
            $html .= '<div class="reco-box">';
            $html .= count($data['bottom_collabs']) . ' collaborateur(s) ont un score d\'efficacité inférieur à 40. Examinez :<br>';
            $html .= '• Charge de travail (sous/sur-occupation)<br>';
            $html .= '• Type de missions confiées<br>';
            $html .= '• Besoin de formation/accompagnement<br>';
            $html .= '• Saisie des temps (sous-déclaration ?)';
            $html .= '</div>';
        }

        // Reco 5 : Tout va bien
        if ($marginPct >= 30 && $nbDeficit === 0) {
            $html .= '<h3 class="section-title">✨ Bilan positif</h3>';
            $html .= '<div class="reco-box good">';
            $html .= '🎉 <strong>Excellente performance globale</strong> : marge supérieure à 30% et aucun client déficitaire. Recommandations :<br>';
            $html .= '• Maintenir cette qualité opérationnelle<br>';
            $html .= '• Investir dans la croissance (recrutement, marketing)<br>';
            $html .= '• Provisionner pour les imprévus<br>';
            $html .= '• Envisager des hausses tarifaires modérées sur les nouveaux clients';
            $html .= '</div>';
        }

        return $html;
    }

    /**
     * Email body HTML.
     */
    private static function buildEmailBody(array $rapport, ?string $customMessage): string
    {
        $appUrl = self::getBaseUrl();
        $cabName = htmlspecialchars($rapport['cabinet_name'] ?? '', ENT_QUOTES, 'UTF-8');
        $period = htmlspecialchars($rapport['period_label'], ENT_QUOTES, 'UTF-8');
        $revenue = number_format($rapport['total_revenue'], 0, ',', ' ');
        $margin = number_format($rapport['total_margin'], 0, ',', ' ');
        $marginPct = number_format($rapport['margin_pct'], 1, ',', ' ');
        $marginColor = $rapport['margin_pct'] >= 30 ? '#16a34a' : ($rapport['margin_pct'] >= 10 ? '#eab308' : '#dc2626');

        $custom = '';
        if (!empty($customMessage)) {
            $custom = '<div style="background:#f0f9ff;color:#0369a1;padding:12px 16px;border-radius:6px;margin:14px 0;font-size:14px;line-height:1.6;">'
                    . nl2br(htmlspecialchars($customMessage, ENT_QUOTES, 'UTF-8'))
                    . '</div>';
        }

        return "
        <!DOCTYPE html>
        <html lang='fr'>
        <head><meta charset='UTF-8'></head>
        <body style='margin:0;padding:0;font-family:-apple-system,BlinkMacSystemFont,sans-serif;background:#f5f5f5;'>
            <div style='max-width:640px;margin:0 auto;padding:30px 16px;'>
                <div style='background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,.08);'>
                    <div style='background:linear-gradient(135deg,#1a2d4a,#2c4870);color:#fff;padding:24px;'>
                        <div style='font-size:13px;opacity:.85;'>📑 Rapport Rentabilité</div>
                        <div style='font-size:22px;font-weight:700;margin-top:4px;'>$period</div>
                        <div style='font-size:14px;opacity:.85;margin-top:2px;'>$cabName</div>
                    </div>
                    <div style='padding:26px 30px;'>
                        <p style='margin:0 0 16px;color:#333;font-size:15px;line-height:1.6;'>
                            Voici votre rapport de rentabilité pour la période <strong>$period</strong>.
                        </p>
                        $custom
                        <h3 style='color:#1a2d4a;margin:18px 0 10px;font-size:16px;'>📊 Synthèse</h3>
                        <table style='width:100%;border-collapse:collapse;margin:10px 0;'>
                            <tr>
                                <td style='padding:10px 14px;background:#f8fafc;border-left:3px solid #0891b2;'>
                                    <div style='font-size:11px;color:#666;text-transform:uppercase;font-weight:600;'>Revenus</div>
                                    <div style='font-size:20px;font-weight:800;color:#0891b2;margin-top:2px;'>$revenue MAD</div>
                                </td>
                                <td style='width:8px;'></td>
                                <td style='padding:10px 14px;background:#f8fafc;border-left:3px solid $marginColor;'>
                                    <div style='font-size:11px;color:#666;text-transform:uppercase;font-weight:600;'>Marge brute</div>
                                    <div style='font-size:20px;font-weight:800;color:$marginColor;margin-top:2px;'>$margin MAD</div>
                                    <div style='font-size:12px;color:#94a3b8;margin-top:2px;'>$marginPct%</div>
                                </td>
                            </tr>
                        </table>
                        <p style='margin:18px 0 0;color:#666;font-size:13px;'>
                            📎 Le rapport complet (6 pages) est en pièce jointe.
                        </p>
                        <div style='margin:24px 0 0;text-align:center;'>
                            <a href='$appUrl/rapports-rentabilite' style='background:linear-gradient(135deg,#1a2d4a,#2c4870);color:#fff;padding:12px 28px;border-radius:6px;text-decoration:none;font-weight:600;display:inline-block;'>
                                📑 Voir l'historique
                            </a>
                        </div>
                    </div>
                    <div style='background:#f8fafc;border-top:1px solid #e2e8f0;padding:14px 24px;font-size:12px;color:#94a3b8;text-align:center;'>
                        CabExpert · Rapport généré le " . date('d/m/Y H:i') . "
                    </div>
                </div>
            </div>
        </body>
        </html>";
    }

    // ========================================================================
    // HELPERS
    // ========================================================================

    private static function getStoragePath(int $cabinetId): string
    {
        $base = defined('UPLOAD_PATH') ? UPLOAD_PATH : '';
        return $base . '/' . self::STORAGE_SUBDIR . '/' . $cabinetId;
    }

    private static function getTempDir(): string
    {
        $temp = sys_get_temp_dir() . '/mpdf_cabexpert';
        if (!is_dir($temp)) @mkdir($temp, 0755, true);
        return $temp;
    }

    private static function getBaseUrl(): string
    {
        try {
            $appConfig = require CONFIG_PATH . '/app.php';
            return rtrim((string)($appConfig['url'] ?? 'https://app.wibida.com'), '/');
        } catch (Throwable $e) {
            return 'https://app.wibida.com';
        }
    }
}
