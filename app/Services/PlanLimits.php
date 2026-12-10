<?php

namespace App\Services;

class PlanLimits
{
    public const FREE_PATIENTS_LIMIT = 50;

    /**
     * Grille Tarifaire Réelle Adaptée au Marché Dentaire Marocain.
     */
    public const PLANS = [
        'free' => [
            'id' => 'free',
            'name' => 'DentiCare Gratuit',
            'subtitle' => 'Pour démarrer votre cabinet',
            'price_dh' => 0,
            'price_formatted' => '0 DH',
            'period' => '/ mois',
            'max_patients' => 50,
            'max_users' => 1,
            'can_export_mutual_forms' => false,
            'can_view_global_stats' => false,
            'can_view_accounting' => false,
            'can_manage_stock' => false,
            'can_manage_lab_orders' => false,
            'can_use_ai_assistant' => false,
            'max_ai_messages' => 0,
            'popular' => false,
            'features' => [
                [
                    'text' => 'Jusqu\'à 50 dossiers patients',
                    'included' => true,
                    'dynamic_count' => true,
                    'bold' => true,
                ],
                [
                    'text' => '1 seul compte utilisateur (Praticien uniquement)',
                    'included' => true,
                ],
                [
                    'text' => 'Agenda, Salle d\'attente & Odontogramme de base',
                    'included' => true,
                ],
                [
                    'text' => 'Ordonnances & Encaissement journalier',
                    'included' => true,
                ],
                [
                    'text' => 'Comptes assistantes & gestion des permissions',
                    'included' => false,
                ],
                [
                    'text' => 'Feuilles de soins CNSS / CNOPS & Devis PDF',
                    'included' => false,
                ],
                [
                    'text' => 'Chiffre d\'affaires & Statistiques globales',
                    'included' => false,
                ],
            ],
        ],
        'pro' => [
            'id' => 'pro',
            'name' => 'DentiCare Pro',
            'subtitle' => 'Pour les cabinets en plein exercice',
            'price_dh' => 199,
            'price_formatted' => '199 DH',
            'period' => '/ mois',
            'max_patients' => null,
            'max_users' => 2,
            'can_export_mutual_forms' => true,
            'can_view_global_stats' => true,
            'can_view_accounting' => true,
            'can_manage_stock' => true,
            'can_manage_lab_orders' => false,
            'can_use_ai_assistant' => true,
            'max_ai_messages' => 100,
            'popular' => true,
            'badge' => 'Populaire',
            'features' => [
                [
                    'text' => 'Dossiers patients ILLIMITÉS',
                    'included' => true,
                    'bold' => true,
                ],
                [
                    'text' => 'Jusqu\'à 2 comptes (1 Praticien + 1 Assistante avec permissions)',
                    'included' => true,
                ],
                [
                    'text' => 'Suivi des reliquats, Devis & Journal de caisse',
                    'included' => true,
                ],
                [
                    'text' => 'Feuilles de soins CNSS / CNOPS & Mutuelles pré-remplies',
                    'included' => true,
                ],
                [
                    'text' => 'Rappels RDV WhatsApp en 1-clic & Import CSV',
                    'included' => true,
                ],
                [
                    'text' => 'Chiffre d\'affaires, Statistiques & Sauvegarde sécurisée (Loi 09-08)',
                    'included' => true,
                ],
            ],
        ],
        'clinic' => [
            'id' => 'clinic',
            'name' => 'DentiCare Clinic',
            'subtitle' => 'Centres dentaires & cliniques multi-fauteuils',
            'price_dh' => 499,
            'price_formatted' => '499 DH',
            'period' => '/ mois',
            'max_patients' => null,
            'max_users' => null,
            'can_export_mutual_forms' => true,
            'can_view_global_stats' => true,
            'can_view_accounting' => true,
            'can_manage_stock' => true,
            'can_manage_lab_orders' => true,
            'can_use_ai_assistant' => true,
            'max_ai_messages' => null,
            'popular' => false,
            'features' => [
                [
                    'text' => 'Tout le plan DentiCare Pro inclus',
                    'included' => true,
                    'bold' => true,
                ],
                [
                    'text' => 'Praticiens & Assistantes ILLIMITÉS (multi-fauteuils)',
                    'included' => true,
                    'bold' => true,
                ],
                [
                    'text' => 'Agenda multi-praticiens & Gestion des prothésistes (Labo)',
                    'included' => true,
                ],
                [
                    'text' => 'Upload illimité de radios panoramiques & documents patients',
                    'included' => true,
                ],
                [
                    'text' => 'Support dédié prioritaire WhatsApp & Téléphone 7j/7',
                    'included' => true,
                ],
            ],
        ],
    ];

    public static function maxPatients(?string $plan): ?int
    {
        $planKey = $plan ?? 'free';
        if (! array_key_exists($planKey, self::PLANS)) {
            return 50;
        }

        return self::PLANS[$planKey]['max_patients'];
    }

    public static function maxUsers(?string $plan): ?int
    {
        $planKey = $plan ?? 'free';
        if (! array_key_exists($planKey, self::PLANS)) {
            return 1;
        }

        return self::PLANS[$planKey]['max_users'];
    }

    public static function canExportMutualForms(?string $plan): bool
    {
        return self::PLANS[$plan ?? 'free']['can_export_mutual_forms'] ?? false;
    }

    public static function canViewGlobalStats(?string $plan): bool
    {
        return self::PLANS[$plan ?? 'free']['can_view_global_stats'] ?? false;
    }

    public static function canViewAccounting(?string $plan): bool
    {
        return self::PLANS[$plan ?? 'free']['can_view_accounting'] ?? false;
    }

    public static function canManageStock(?string $plan): bool
    {
        return self::PLANS[$plan ?? 'free']['can_manage_stock'] ?? false;
    }

    public static function canManageLabOrders(?string $plan): bool
    {
        return self::PLANS[$plan ?? 'free']['can_manage_lab_orders'] ?? false;
    }

    public static function canUseAiAssistant(?string $plan): bool
    {
        return self::PLANS[$plan ?? 'free']['can_use_ai_assistant'] ?? false;
    }

    public static function maxMonthlyAiMessages(?string $plan): ?int
    {
        $planKey = $plan ?? 'free';
        if (! array_key_exists($planKey, self::PLANS)) {
            return 0;
        }

        return self::PLANS[$planKey]['max_ai_messages'];
    }

    public static function getPlanDetails(string $plan): array
    {
        return self::PLANS[$plan] ?? self::PLANS['free'];
    }
}
