<?php

namespace App\Http\Middleware;

use App\Models\Cabinet;
use App\Models\Patient;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $cabinet = $user ? $user->cabinet : null;
        $patientCount = $cabinet
            ? Cabinet::runAs($cabinet, fn () => Patient::where('cabinet_id', $cabinet->id)->count())
            : 0;

        $locale = app()->getLocale();
        if (! in_array($locale, ['fr', 'ar', 'en'], true)) {
            $locale = 'fr';
        }

        return [
            ...parent::share($request),
            'locale' => $locale,
            'is_rtl' => $locale === 'ar',
            'available_locales' => ['fr', 'ar', 'en'],
            'translations' => fn () => $this->loadTranslations($locale),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'locale' => $user->locale ?? $locale,
                    'is_active' => (bool) $user->is_active,
                    'is_dentist' => $user->isDentist(),
                    'is_assistant' => $user->isAssistant(),
                    'permissions' => $user->isDentist()
                        ? [
                            'manage_appointments' => true,
                            'manage_patients' => true,
                            'manage_waiting_room' => true,
                            'record_payments' => true,
                            'view_daily_cash' => true,
                            'view_global_revenue' => true,
                            'view_clinical_notes' => true,
                            'can_view_accounting' => true,
                            'can_manage_stock' => true,
                        ]
                        : ($user->permissions ?? \App\Models\User::defaultAssistantPermissions()),
                    'can_delete_patient' => $user->canDeletePatient(),
                    'can_modify_validated_act' => $user->canModifyValidatedAct(),
                    'can_view_global_revenue' => $user->canViewGlobalRevenue(),
                    'can_view_daily_cash' => $user->canViewDailyCash(),
                    'can_view_accounting' => $user->canViewAccounting(),
                    'can_manage_stock' => $user->canManageStock(),
                ] : null,
                'cabinet' => $cabinet ? [
                    'id' => $cabinet->id,
                    'name' => $cabinet->name,
                    'name_ar' => $cabinet->name_ar,
                    'address' => $cabinet->address,
                    'address_ar' => $cabinet->address_ar,
                    'phone' => $cabinet->phone,
                    'city' => $cabinet->city,
                    'city_ar' => $cabinet->city_ar,
                    'email' => $cabinet->email,
                    'website' => $cabinet->website,
                    'specialty' => $cabinet->specialty,
                    'specialty_ar' => $cabinet->specialty_ar,
                    'inpe_number' => $cabinet->inpe_number,
                    'ice_number' => $cabinet->ice_number,
                    'brand_color' => $cabinet->brand_color ?: '#0f4c5c',
                    'secondary_color' => $cabinet->secondary_color ?: '#2a9d8f',
                    'template_style' => $cabinet->template_style ?: 'modern',
                    'document_footer' => $cabinet->document_footer,
                    'plan' => $cabinet->plan,
                    'patient_count' => $patientCount,
                    'is_free' => $cabinet->isFree(),
                    'is_pro' => $cabinet->isPro(),
                    'is_clinic' => $cabinet->isClinic(),
                    'patient_limit' => $cabinet->maxPatients(),
                    'max_patients' => $cabinet->maxPatients(),
                    'has_reached_limit' => $cabinet->hasReachedPatientLimit(),
                    'active_users_count' => $cabinet->activeUsersCount(),
                    'max_users' => $cabinet->maxUsers(),
                    'can_add_team_member' => $cabinet->canAddTeamMember(),
                    'can_export_mutual_forms' => $cabinet->canExportMutualForms(),
                    'can_view_global_stats' => $cabinet->canViewGlobalStats(),
                    'can_view_accounting' => $cabinet->canViewAccounting(),
                    'can_manage_stock' => $cabinet->canManageStock(),
                    'can_manage_lab_orders' => $cabinet->canManageLabOrders(),
                    'can_use_ai_assistant' => $cabinet->canUseAiAssistant(),
                    'max_monthly_ai_messages' => $cabinet->maxMonthlyAiMessages(),
                    'monthly_ai_messages_count' => $cabinet->canUseAiAssistant() ? $cabinet->monthlyAiMessagesCount() : 0,
                    'has_reached_ai_quota' => $cabinet->hasReachedAiQuota(),
                    'subscription_ends_at' => $cabinet->subscription_ends_at?->format('d/m/Y'),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'upgrade_required' => fn () => $request->session()->get('upgrade_required'),
                'arabic_translated' => fn () => $request->session()->get('arabic_translated'),
            ],
        ];
    }

    /**
     * Charge le dictionnaire JSON de la locale active depuis lang/{locale}.json.
     *
     * @return array<string, string>
     */
    protected function loadTranslations(string $locale): array
    {
        $path = lang_path("{$locale}.json");
        if (! is_file($path)) {
            $path = base_path("lang/{$locale}.json");
        }

        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }
}
