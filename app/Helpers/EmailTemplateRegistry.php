<?php
/**
 * CabExpert — EmailTemplateRegistry
 *
 * Catalogue centralisé des types de templates email avec :
 *   - Label, icône, description
 *   - Variables supportées par type
 *   - Sujet/corps par défaut
 *   - Regroupement par section
 *   - Helper loadWithFallback() qui sert de filet de sécurité
 *
 * Utilisé par :
 *   - ParametrageController (vue email-templates) pour afficher le sélecteur
 *   - AuthController, EmailOtp, etc. via loadWithFallback()
 */
class EmailTemplateRegistry
{
    /**
     * Sections de regroupement.
     */
    public const SECTIONS = [
        'facturation' => ['label' => '💰 Facturation', 'order' => 1],
        'portail'     => ['label' => '🌐 Portail client', 'order' => 2],
        'fiscal'      => ['label' => '⚖️ Fiscal', 'order' => 3],
        'securite'    => ['label' => '🔐 Sécurité & onboarding', 'order' => 4],
        'workflow'    => ['label' => '📋 Workflow équipe', 'order' => 5],
    ];

    /**
     * Catalogue complet des 16 types de templates.
     */
    public static function all(): array
    {
        return [
            // === Facturation (existants) ===
            'invoice_send' => [
                'label' => 'Envoi facture',
                'icon' => '📤',
                'section' => 'facturation',
                'description' => 'Email envoyé manuellement au client lors de l\'envoi d\'une facture.',
                'variables' => ['client', 'invoice', 'cabinet', 'pdf_link'],
                'has_fallback' => false,
            ],
            'reminder_1' => [
                'label' => 'Relance 1 (J+5)',
                'icon' => '🔔',
                'section' => 'facturation',
                'description' => 'Premier rappel courtois pour une facture impayée.',
                'variables' => ['client', 'invoice', 'cabinet', 'pdf_link'],
                'has_fallback' => false,
            ],
            'reminder_2' => [
                'label' => 'Relance 2 (J+15)',
                'icon' => '⚠️',
                'section' => 'facturation',
                'description' => 'Deuxième rappel, plus ferme.',
                'variables' => ['client', 'invoice', 'cabinet', 'pdf_link'],
                'has_fallback' => false,
            ],
            'reminder_3' => [
                'label' => 'Relance 3 (J+30)',
                'icon' => '🚨',
                'section' => 'facturation',
                'description' => 'Mise en demeure avant action contentieuse.',
                'variables' => ['client', 'invoice', 'cabinet', 'pdf_link'],
                'has_fallback' => false,
            ],
            'quote_send' => [
                'label' => 'Envoi devis',
                'icon' => '📋',
                'section' => 'facturation',
                'description' => 'Email envoyé lors de la proposition commerciale.',
                'variables' => ['client', 'quote', 'cabinet', 'pdf_link'],
                'has_fallback' => false,
            ],
            'payment_confirm' => [
                'label' => 'Confirmation paiement',
                'icon' => '✅',
                'section' => 'facturation',
                'description' => 'Reçu envoyé après réception d\'un paiement.',
                'variables' => ['client', 'invoice', 'cabinet'],
                'has_fallback' => false,
            ],

            // === Portail client (P1) ===
            'document_request' => [
                'label' => 'Demande de pièces au client',
                'icon' => '📨',
                'section' => 'portail',
                'description' => 'Envoyé quand le cabinet demande des documents au client via le portail.',
                'variables' => ['client', 'cabinet', 'document_list', 'deadline', 'portal_link'],
                'has_fallback' => false,
            ],
            'portail_message' => [
                'label' => 'Nouveau message portail',
                'icon' => '💬',
                'section' => 'portail',
                'description' => 'Notification d\'un nouveau message du cabinet vers le client.',
                'variables' => ['client', 'cabinet', 'message_subject', 'message_preview', 'portal_link'],
                'has_fallback' => false,
            ],

            // === Fiscal (P1+P3) ===
            'tax_deadline_alert' => [
                'label' => 'Alerte échéance fiscale (J-7)',
                'icon' => '⏰',
                'section' => 'fiscal',
                'description' => 'Rappel envoyé une semaine avant une échéance fiscale.',
                'variables' => ['client', 'cabinet', 'obligation_name', 'deadline_date', 'days_left'],
                'has_fallback' => false,
            ],
            'tax_deadline_today' => [
                'label' => 'Échéance fiscale du jour',
                'icon' => '📅',
                'section' => 'fiscal',
                'description' => 'Email envoyé le jour-même de l\'échéance.',
                'variables' => ['client', 'cabinet', 'obligation_name', 'deadline_date'],
                'has_fallback' => false,
            ],
            'tax_overdue' => [
                'label' => 'Échéance dépassée',
                'icon' => '🚨',
                'section' => 'fiscal',
                'description' => 'Alerte envoyée quand une échéance fiscale est dépassée.',
                'variables' => ['client', 'cabinet', 'obligation_name', 'deadline_date', 'days_late'],
                'has_fallback' => false,
            ],

            // === Sécurité & onboarding (P1+P2) ===
            'password_reset' => [
                'label' => 'Réinitialisation mot de passe',
                'icon' => '🔐',
                'section' => 'securite',
                'description' => '⚠️ Email critique. Un fallback hardcodé est utilisé si template vide.',
                'variables' => ['user', 'cabinet', 'reset_url', 'reset_validity'],
                'has_fallback' => true, // filet de sécurité
            ],
            'two_factor_code' => [
                'label' => 'Code 2FA par email',
                'icon' => '🔢',
                'section' => 'securite',
                'description' => '⚠️ Email critique. Un fallback hardcodé est utilisé si template vide.',
                'variables' => ['user', 'cabinet', 'otp_code', 'otp_validity'],
                'has_fallback' => true,
            ],
            'user_welcome' => [
                'label' => 'Bienvenue nouvel utilisateur',
                'icon' => '👋',
                'section' => 'securite',
                'description' => 'Envoyé à la création d\'un nouvel utilisateur dans le cabinet.',
                'variables' => ['user', 'cabinet', 'login_url', 'temp_password'],
                'has_fallback' => false,
            ],
            'first_login' => [
                'label' => 'Premier login d\'un utilisateur',
                'icon' => '🎉',
                'section' => 'securite',
                'description' => 'Notification interne quand un utilisateur invité se connecte pour la première fois.',
                'variables' => ['user', 'cabinet', 'login_url'],
                'has_fallback' => false,
            ],

            // === Workflow équipe (P3) ===
            'task_assigned' => [
                'label' => 'Tâche assignée',
                'icon' => '📋',
                'section' => 'workflow',
                'description' => 'Notification envoyée à un collaborateur quand une tâche lui est attribuée.',
                'variables' => ['user', 'cabinet', 'task_title', 'task_deadline', 'task_url', 'client_name'],
                'has_fallback' => false,
            ],
        ];
    }

    /**
     * Liste des types existants.
     */
    public static function types(): array
    {
        return array_keys(self::all());
    }

    /**
     * Retourne la définition d'un type.
     */
    public static function get(string $type): ?array
    {
        return self::all()[$type] ?? null;
    }

    /**
     * Types groupés par section.
     */
    public static function bySection(): array
    {
        $grouped = [];
        foreach (self::SECTIONS as $key => $meta) {
            $grouped[$key] = ['meta' => $meta, 'types' => []];
        }
        foreach (self::all() as $type => $def) {
            $section = $def['section'] ?? 'facturation';
            $grouped[$section]['types'][$type] = $def;
        }
        return $grouped;
    }

    /**
     * Sujet et corps par défaut (utilisés comme fallback ET au seed initial).
     */
    public static function defaults(string $type): array
    {
        $defaults = [
            'invoice_send' => [
                'subject' => 'Votre facture {{invoice.ref}} - {{cabinet.name}}',
                'body' => "Bonjour {{client.name}},\n\nVeuillez trouver ci-joint votre facture {{invoice.ref}} d'un montant de {{invoice.total_ttc}}.\n\nÉchéance : {{invoice.date_echeance}}\n\nCordialement,\n{{cabinet.name}}",
            ],
            'reminder_1' => [
                'subject' => 'Rappel : facture {{invoice.ref}} - {{cabinet.name}}',
                'body' => "Bonjour {{client.name}},\n\nSauf erreur de notre part, la facture {{invoice.ref}} d'un montant de {{invoice.total_ttc}} reste impayée à ce jour.\n\nMerci de procéder au règlement dans les meilleurs délais.\n\nCordialement,\n{{cabinet.name}}",
            ],
            'reminder_2' => [
                'subject' => '2ème relance : facture {{invoice.ref}} impayée',
                'body' => "Bonjour {{client.name}},\n\nMalgré notre précédent rappel, la facture {{invoice.ref}} d'un montant de {{invoice.total_ttc}} demeure impayée.\n\nNous vous remercions de régulariser cette situation rapidement.\n\nCordialement,\n{{cabinet.name}}",
            ],
            'reminder_3' => [
                'subject' => 'DERNIÈRE RELANCE : facture {{invoice.ref}}',
                'body' => "Bonjour {{client.name}},\n\nMalgré nos relances successives, la facture {{invoice.ref}} d'un montant de {{invoice.total_ttc}} reste impayée.\n\nSans règlement de votre part sous 8 jours, nous serons contraints de transmettre ce dossier au contentieux.\n\nCordialement,\n{{cabinet.name}}",
            ],
            'quote_send' => [
                'subject' => 'Votre devis {{quote.ref}} - {{cabinet.name}}',
                'body' => "Bonjour {{client.name}},\n\nSuite à notre échange, veuillez trouver ci-joint notre proposition commerciale {{quote.ref}}.\n\nMontant : {{quote.total_ttc}}\nValidité : {{quote.date_validite}}\n\nNous restons à votre disposition pour toute question.\n\nCordialement,\n{{cabinet.name}}",
            ],
            'payment_confirm' => [
                'subject' => 'Confirmation de paiement - {{invoice.ref}}',
                'body' => "Bonjour {{client.name}},\n\nNous accusons réception de votre paiement concernant la facture {{invoice.ref}}.\n\nMontant reçu : {{invoice.total_ttc}}\nDate : {{date_today}}\n\nMerci de votre confiance.\n\nCordialement,\n{{cabinet.name}}",
            ],

            // === Portail client ===
            'document_request' => [
                'subject' => '📨 Documents demandés - {{cabinet.name}}',
                'body' => "Bonjour {{client.name}},\n\nDans le cadre de votre dossier, nous avons besoin des documents suivants :\n\n{{document_list}}\n\nDate limite : {{deadline}}\n\nVous pouvez les déposer directement sur votre portail :\n{{portal_link}}\n\nCordialement,\n{{cabinet.name}}",
            ],
            'portail_message' => [
                'subject' => '💬 Nouveau message de {{cabinet.name}}',
                'body' => "Bonjour {{client.name}},\n\nVous avez reçu un nouveau message :\n\nObjet : {{message_subject}}\n\n{{message_preview}}\n\nConsultez le message complet sur votre portail :\n{{portal_link}}\n\nCordialement,\n{{cabinet.name}}",
            ],

            // === Fiscal ===
            'tax_deadline_alert' => [
                'subject' => '⏰ Échéance fiscale dans {{days_left}} jours - {{obligation_name}}',
                'body' => "Bonjour {{client.name}},\n\nNous vous rappelons que l'échéance suivante approche :\n\n📋 {{obligation_name}}\n📅 Date limite : {{deadline_date}}\n⏳ {{days_left}} jours restants\n\nN'hésitez pas à nous contacter pour toute question.\n\nCordialement,\n{{cabinet.name}}",
            ],
            'tax_deadline_today' => [
                'subject' => "📅 Échéance aujourd'hui : {{obligation_name}}",
                'body' => "Bonjour {{client.name}},\n\n⚠️ ATTENTION : l'échéance suivante est aujourd'hui :\n\n📋 {{obligation_name}}\n📅 Date limite : {{deadline_date}}\n\nMerci de finaliser les démarches au plus vite.\n\nCordialement,\n{{cabinet.name}}",
            ],
            'tax_overdue' => [
                'subject' => '🚨 Échéance dépassée : {{obligation_name}}',
                'body' => "Bonjour {{client.name}},\n\n⚠️ L'échéance suivante est dépassée de {{days_late}} jours :\n\n📋 {{obligation_name}}\n📅 Date limite : {{deadline_date}}\n\nContactez-nous d'urgence pour régulariser la situation.\n\nCordialement,\n{{cabinet.name}}",
            ],

            // === Sécurité ===
            'password_reset' => [
                'subject' => '🔐 Réinitialisation de votre mot de passe - {{cabinet.name}}',
                'body' => "Bonjour {{user.first_name}},\n\nVous avez demandé la réinitialisation de votre mot de passe.\n\nCliquez sur le lien ci-dessous pour définir un nouveau mot de passe :\n\n{{reset_url}}\n\nCe lien expire dans {{reset_validity}}.\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez ce message.\n\nCordialement,\n{{cabinet.name}}",
            ],
            'two_factor_code' => [
                'subject' => '🔢 Votre code de vérification - {{cabinet.name}}',
                'body' => "Bonjour {{user.first_name}},\n\nVoici votre code de vérification :\n\n🔢 {{otp_code}}\n\nCe code est valable pendant {{otp_validity}}.\n\nNe partagez jamais ce code avec personne.\n\nCordialement,\n{{cabinet.name}}",
            ],
            'user_welcome' => [
                'subject' => '👋 Bienvenue chez {{cabinet.name}}',
                'body' => "Bonjour {{user.first_name}},\n\nVotre compte a été créé chez {{cabinet.name}}.\n\nVoici vos accès :\n📧 Email : {{user.email}}\n🔑 Mot de passe temporaire : {{temp_password}}\n\nConnectez-vous ici :\n{{login_url}}\n\n⚠️ Pensez à modifier votre mot de passe lors de votre première connexion.\n\nCordialement,\n{{cabinet.name}}",
            ],
            'first_login' => [
                'subject' => '🎉 {{user.first_name}} {{user.last_name}} vient de se connecter',
                'body' => "{{user.first_name}} {{user.last_name}} ({{user.email}}) vient de se connecter pour la première fois sur {{cabinet.name}}.\n\nDate : {{date_today}}\n\nCabExpert",
            ],

            // === Workflow ===
            'task_assigned' => [
                'subject' => '📋 Nouvelle tâche : {{task_title}}',
                'body' => "Bonjour {{user.first_name}},\n\nUne nouvelle tâche vous a été assignée :\n\n📌 {{task_title}}\n👤 Client : {{client_name}}\n📅 Échéance : {{task_deadline}}\n\nConsultez la tâche :\n{{task_url}}\n\nCordialement,\n{{cabinet.name}}",
            ],
        ];

        return $defaults[$type] ?? ['subject' => '', 'body' => ''];
    }

    /**
     * Charge un template avec fallback hardcodé en filet de sécurité.
     *
     * Pour les templates marqués 'has_fallback' = true, on garantit qu'un email
     * sera toujours envoyé même si le template BDD est vide ou supprimé.
     *
     * @return array ['subject' => ..., 'body' => ...]
     */
    public static function loadWithFallback(int $cabinetId, string $type): array
    {
        // Tenter de charger depuis la BDD
        $loaded = EmailTemplate::load($cabinetId, $type);
        if ($loaded && !empty($loaded['subject']) && !empty($loaded['body'])) {
            return [
                'subject' => $loaded['subject'],
                'body' => $loaded['body'],
            ];
        }

        // Fallback : utiliser les valeurs par défaut du registre
        return self::defaults($type);
    }

    /**
     * Variables documentées pour chaque type de template.
     */
    public static function variablesFor(string $type): array
    {
        $def = self::get($type);
        if (!$def) return [];

        // Variables génériques toujours disponibles
        $generic = [
            'cabinet.name' => 'Nom du cabinet',
            'cabinet.email' => 'Email du cabinet',
            'cabinet.phone' => 'Téléphone du cabinet',
            'cabinet.address' => 'Adresse du cabinet',
            'date_today' => 'Date du jour (jj/mm/aaaa)',
        ];

        $specific = [];
        foreach ($def['variables'] as $varGroup) {
            $specific = array_merge($specific, self::variableGroup($varGroup));
        }

        return array_merge($specific, $generic);
    }

    /**
     * Détails de chaque groupe de variables.
     */
    private static function variableGroup(string $group): array
    {
        return match($group) {
            'client' => [
                'client.name' => 'Nom du client',
                'client.email' => 'Email du client',
                'client.phone' => 'Téléphone',
                'client.address' => 'Adresse',
            ],
            'invoice' => [
                'invoice.ref' => 'Référence facture',
                'invoice.total_ttc' => 'Montant TTC',
                'invoice.total_ht' => 'Montant HT',
                'invoice.date_emission' => 'Date d\'émission',
                'invoice.date_echeance' => 'Date d\'échéance',
            ],
            'quote' => [
                'quote.ref' => 'Référence devis',
                'quote.total_ttc' => 'Montant TTC',
                'quote.date_validite' => 'Date de validité',
            ],
            'user' => [
                'user.first_name' => 'Prénom',
                'user.last_name' => 'Nom',
                'user.email' => 'Email',
            ],
            'pdf_link' => ['pdf_link' => 'Lien direct vers le PDF'],
            'portal_link' => ['portal_link' => 'Lien vers le portail client'],
            'login_url' => ['login_url' => 'URL de connexion'],
            'reset_url' => ['reset_url' => 'URL de réinitialisation'],
            'reset_validity' => ['reset_validity' => 'Durée de validité du lien'],
            'otp_code' => ['otp_code' => 'Code OTP à 6 chiffres'],
            'otp_validity' => ['otp_validity' => 'Durée de validité du code'],
            'temp_password' => ['temp_password' => 'Mot de passe temporaire'],
            'document_list' => ['document_list' => 'Liste des documents demandés'],
            'deadline' => ['deadline' => 'Date limite'],
            'message_subject' => ['message_subject' => 'Objet du message'],
            'message_preview' => ['message_preview' => 'Aperçu du message'],
            'obligation_name' => ['obligation_name' => 'Nom de l\'obligation fiscale'],
            'deadline_date' => ['deadline_date' => 'Date limite (jj/mm/aaaa)'],
            'days_left' => ['days_left' => 'Nombre de jours restants'],
            'days_late' => ['days_late' => 'Nombre de jours de retard'],
            'task_title' => ['task_title' => 'Titre de la tâche'],
            'task_deadline' => ['task_deadline' => 'Échéance de la tâche'],
            'task_url' => ['task_url' => 'URL vers la tâche'],
            'client_name' => ['client_name' => 'Nom du client lié'],
            default => [],
        };
    }
}
