<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\CabinetBrandingController;
use App\Http\Controllers\CabinetController;
use App\Http\Controllers\ClinicalActController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DentalActController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PatientDocumentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\TeamMemberController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Redirection de la racine vers le tableau de bord ou la page de bienvenue
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return Inertia::render('Welcome');
});

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

// Routes protégées par authentification et par l'isolation du cabinet (Multi-Tenant)
Route::middleware(['auth', 'verified', 'active', 'cabinet'])->group(function () {
    // Tableau de bord DentiCare & KPIs du jour
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/kpis/today', [DashboardController::class, 'getTodayKpis'])->name('kpis.today');

    // Dossiers Patients & Import CSV
    Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
    Route::post('/patients', [PatientController::class, 'store'])
        ->middleware('freemium.limit')
        ->name('patients.store');
    Route::post('/patients/import', [PatientController::class, 'import'])->name('patients.import');
    Route::get('/patients/{patient}', [PatientController::class, 'show'])->name('patients.show');
    Route::put('/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
    Route::delete('/patients/{patient}', [PatientController::class, 'destroy'])->name('patients.destroy');

    // Agenda & Salle d'attente
    Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::patch('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])->name('appointments.status');
    Route::delete('/appointments/{appointment}', [AppointmentController::class, 'destroy'])->name('appointments.destroy');

    // Actes cliniques & Soins
    Route::get('/clinical-acts', [ClinicalActController::class, 'index'])->name('clinical-acts.index');
    Route::post('/clinical-acts', [ClinicalActController::class, 'store'])->name('clinical-acts.store');
    Route::put('/clinical-acts/{clinicalAct}', [ClinicalActController::class, 'update'])->name('clinical-acts.update');
    Route::delete('/clinical-acts/{clinicalAct}', [ClinicalActController::class, 'destroy'])->name('clinical-acts.destroy');

    // Odontogramme & Actes Dentaires Cliniques
    Route::post('/patients/{patient}/dental-acts', [DentalActController::class, 'store'])->name('dental-acts.store');
    Route::patch('/dental-acts/{dentalAct}/status', [DentalActController::class, 'updateStatus'])->name('dental-acts.status');
    Route::delete('/dental-acts/{dentalAct}', [DentalActController::class, 'destroy'])->name('dental-acts.destroy');

    // Documents & Radiographies Patient
    Route::get('/documents/{document}/download', [PatientDocumentController::class, 'download'])->name('patient-documents.download');
    Route::post('/patients/{patient}/documents', [PatientDocumentController::class, 'store'])->name('patient-documents.store');
    Route::delete('/documents/{document}', [PatientDocumentController::class, 'destroy'])->name('patient-documents.destroy');

    // Encaissements & Règlements
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');

    // Comptabilité & Gestion Financière (Pro / Clinic + permission assistante caisse)
    Route::get('/accounting', [AccountingController::class, 'index'])->name('accounting.index');
    Route::get('/accounting/cash-register', [AccountingController::class, 'cashRegister'])->name('accounting.cash-register');
    Route::post('/accounting/expenses', [AccountingController::class, 'storeExpense'])->name('accounting.expenses.store');
    Route::delete('/accounting/expenses/{expense}', [AccountingController::class, 'destroyExpense'])->name('accounting.expenses.destroy');
    Route::get('/accounting/expenses/{expense}/receipt', [AccountingController::class, 'downloadReceipt'])->name('accounting.expenses.receipt');
    Route::get('/accounting/export-csv', [AccountingController::class, 'exportCsv'])->name('accounting.export-csv');
    Route::get('/accounting/export-pdf', [AccountingController::class, 'exportPdf'])->name('accounting.export-pdf');

    // Gestion de Stock Dentaire (Pro / Clinic + permission can_manage_stock)
    Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
    Route::post('/stock', [StockController::class, 'store'])->name('stock.store');
    Route::post('/stock/seed-defaults', [StockController::class, 'seedDefaults'])->name('stock.seed-defaults');
    Route::post('/stock/{stockItem}/movement', [StockController::class, 'storeMovement'])->name('stock.movement');
    Route::delete('/stock/{stockItem}', [StockController::class, 'destroy'])->name('stock.destroy');

    // Ordonnances Médicales & Médicaments
    Route::get('/medications', [PrescriptionController::class, 'medications'])->name('medications.index');
    Route::post('/patients/{patient}/prescriptions', [PrescriptionController::class, 'store'])->name('prescriptions.store');

    // Impressions PDF (Ordonnance A5, Devis A4, Facture A4, Feuille de soins A4, Reçu A5, Carte de visite 85x55mm)
    Route::get('/prescriptions/{prescription}/pdf', [PdfController::class, 'prescriptionPdf'])->name('pdf.prescription');
    Route::get('/patients/{patient}/quote-pdf', [PdfController::class, 'quotePdf'])->name('pdf.quote');
    Route::get('/patients/{patient}/invoice-pdf', [PdfController::class, 'invoicePdf'])->name('pdf.invoice');
    Route::get('/patients/{patient}/insurance-pdf', [PdfController::class, 'insurancePdf'])->name('pdf.insurance');
    Route::get('/payments/{payment}/receipt-pdf', [PdfController::class, 'receiptPdf'])->name('pdf.receipt');
    Route::get('/cabinet/business-card-pdf', [PdfController::class, 'businessCardPdf'])->name('pdf.business-card');

    // Gestion du Cabinet & Plans SaaS (Maroc)
    Route::get('/cabinet/settings', [CabinetController::class, 'show'])->name('cabinet.settings');
    Route::put('/cabinet/settings', [CabinetController::class, 'update'])->name('cabinet.update');
    Route::post('/subscription/change', [CabinetController::class, 'changeSubscription'])->name('subscription.change');
    Route::post('/cabinet/upgrade-plan', [CabinetController::class, 'updatePlan'])->name('cabinet.plan.update');
    if (app()->environment('local')) {
        Route::post('/cabinet/demo-limit', [CabinetController::class, 'reachFreemiumLimit'])->name('cabinet.demo.limit');
    }

    // Personnalisation des Documents & Identité du Cabinet (Réservé au Chirurgien-Dentiste)
    Route::get('/settings/branding', [CabinetBrandingController::class, 'edit'])->name('settings.branding');
    Route::post('/settings/branding', [CabinetBrandingController::class, 'update'])->name('settings.branding.update');
    Route::post('/settings/branding/translate', [CabinetBrandingController::class, 'translateToArabic'])->name('settings.branding.translate');
    Route::get('/settings/branding/asset/{type}', [CabinetBrandingController::class, 'asset'])->name('settings.branding.asset');
    Route::delete('/settings/branding/asset/{type}', [CabinetBrandingController::class, 'destroyAsset'])->name('settings.branding.asset.destroy');

    // Gestion de l'Équipe & Permissions (Réservé au Chirurgien-Dentiste titulaire)
    Route::get('/settings/team', [TeamMemberController::class, 'index'])->name('team.index');
    Route::post('/settings/team', [TeamMemberController::class, 'store'])->name('team.store');
    Route::patch('/settings/team/{user}/permissions', [TeamMemberController::class, 'updatePermissions'])->name('team.permissions');
    Route::delete('/settings/team/{user}', [TeamMemberController::class, 'destroy'])->name('team.destroy');

    // Profil utilisateur
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Chatbot IA DentiCare Assistant (Darija / Français / Arabe)
    Route::get('/ai-assistant/status', [AiAssistantController::class, 'status'])->name('ai.status');
    Route::get('/ai-assistant/history', [AiAssistantController::class, 'history'])->name('ai.history');
    Route::post('/ai-assistant/chat', [AiAssistantController::class, 'chat'])->middleware('throttle:20,1')->name('ai.chat');
    Route::post('/ai-assistant/reset', [AiAssistantController::class, 'reset'])->name('ai.reset');
});

require __DIR__.'/auth.php';
