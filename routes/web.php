<?php

use App\Http\Controllers\FinanceExportController;
use App\Http\Controllers\InvoiceReceiptController;
use App\Livewire\AuditLogs\Index as AuditLogsIndex;
use App\Livewire\Billing\Index as BillingIndex;
use App\Livewire\Billing\PaymentVerification;
use App\Livewire\Dashboard;
use App\Livewire\Emergencies\Index as EmergenciesIndex;
use App\Livewire\Finance\Index as FinanceIndex;
use App\Livewire\Flats\Index as FlatsIndex;
use App\Livewire\Flats\Show as FlatsShow;
use App\Livewire\Meters\Index as MetersIndex;
use App\Livewire\Notices\Index as NoticesIndex;
use App\Livewire\Owner\MyFlats;
use App\Livewire\Rentals\Index as RentalsIndex;
use App\Livewire\Resident\MyDues;
use App\Livewire\Resident\MyRequests;
use App\Livewire\Residents\Index as ResidentsIndex;
use App\Livewire\Society\Profile as SocietyProfile;
use App\Livewire\Water\Index as WaterIndex;
use App\Livewire\WorkRequests\Index as WorkRequestsIndex;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::get('dashboard', Dashboard::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::middleware(['auth', 'verified'])->prefix('modules')->name('modules.')->group(function () {
    Route::get('society', SocietyProfile::class)
        ->middleware('permission:society.view')
        ->name('society');

    Route::get('flats', FlatsIndex::class)
        ->middleware('permission:flats.view')
        ->name('flats');

    Route::get('flats/{flat}', FlatsShow::class)
        ->name('flats.show');

    Route::get('residents', ResidentsIndex::class)
        ->middleware('permission:residents.manage')
        ->name('residents');

    Route::get('billing', BillingIndex::class)
        ->middleware('permission:billing.view')
        ->name('billing');

    Route::get('payments/verify', PaymentVerification::class)
        ->middleware('permission:payments.verify')
        ->name('payments.verify');

    Route::get('invoices/{invoice}/receipt', InvoiceReceiptController::class)
        ->name('invoices.receipt');

    Route::get('finance', FinanceIndex::class)
        ->middleware('permission:finance.view')
        ->name('finance');

    Route::get('finance/export/pdf', [FinanceExportController::class, 'pdf'])
        ->middleware('permission:finance.view')
        ->name('finance.export.pdf');

    Route::get('finance/export/excel', [FinanceExportController::class, 'excel'])
        ->middleware('permission:finance.view')
        ->name('finance.export.excel');

    Route::get('work-requests', WorkRequestsIndex::class)
        ->middleware('permission:work_requests.view_all')
        ->name('work-requests');

    Route::get('emergencies', EmergenciesIndex::class)
        ->middleware('permission:emergencies.trigger')
        ->name('emergencies');

    Route::get('water', WaterIndex::class)
        ->middleware('permission:water.view')
        ->name('water');

    Route::get('meters', MetersIndex::class)
        ->middleware('permission:meters.view')
        ->name('meters');

    Route::get('rentals', RentalsIndex::class)
        ->middleware('permission:rentals.view')
        ->name('rentals');

    Route::get('my-flats', MyFlats::class)
        ->middleware('role:Owner')
        ->name('my-flats');

    Route::get('my-dues', MyDues::class)
        ->middleware('role:Owner|Tenant')
        ->name('my-dues');

    Route::get('my-requests', MyRequests::class)
        ->middleware('role:Owner|Tenant')
        ->name('my-requests');

    Route::get('notices', NoticesIndex::class)
        ->middleware('permission:notices.view')
        ->name('notices');

    Route::get('audit-logs', AuditLogsIndex::class)
        ->middleware('permission:audit.view')
        ->name('audit-logs');
});

require __DIR__.'/auth.php';
