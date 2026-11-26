<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ReceptionController;
use App\Http\Controllers\TestRequestController;
use App\Http\Controllers\CustomerSurveyController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\MailTestController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\TestSpaceController;

// Public routes
Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/survey/{token}', [CustomerSurveyController::class, 'publicForm'])->name('survey.show');
Route::post('/survey/{token}', [CustomerSurveyController::class, 'publicSubmit'])
    ->middleware('throttle:10,1')
    ->name('survey.submit');

Route::get('/test-spaces', [TestSpaceController::class, 'testSpaces']);

// File Service Test Routes
Route::get('/test/files', [\App\Http\Controllers\FileTestController::class, 'showTestPage'])->name('test.files');
Route::post('/test/file-upload', [\App\Http\Controllers\FileTestController::class, 'uploadTest'])->name('test.file-upload');
Route::get('/test/file-operations', [\App\Http\Controllers\FileTestController::class, 'testFileOperations'])->name('test.file-operations');
Route::get('/test/check-file-status', [\App\Http\Controllers\FileTestController::class, 'checkFileStatus'])->name('test.check-file-status');


// Test endpoint for debugging (public)
Route::get('/test-evaluation', [\App\Http\Controllers\TestController::class, 'testEvaluation'])->name('test.evaluation');

// Authentication routes (manual routes instead of Auth::routes())
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register']);

// Protected routes
Route::middleware(['auth'])->group(function () {
    // Dashboard routes
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('admin')->prefix('dashboard/mail-test')->name('dashboard.mail-test.')->group(function () {
        Route::get('/', [MailTestController::class, 'show'])->name('show');
        Route::post('/send', [MailTestController::class, 'send'])->name('send');
    });

    Route::middleware('admin')->prefix('dashboard/users')->name('dashboard.users.')->group(function () {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::post('/', [UserManagementController::class, 'store'])->name('store');
        Route::put('/{user}', [UserManagementController::class, 'update'])->name('update');
        Route::delete('/{user}', [UserManagementController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('admin')->prefix('dashboard/customers/visibility')->name('dashboard.customers.visibility.')->group(function () {
        Route::get('/', [DashboardController::class, 'customerVisibility'])->name('index');
        Route::post('/hide', [DashboardController::class, 'hideCustomers'])->name('hide');
        Route::post('/show', [DashboardController::class, 'unhideCustomers'])->name('show');
    });

    Route::prefix('dashboard/notifications')->name('dashboard.notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
        Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
        Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
    });

    // Update/delete are used from the customer artifacts page by reception.
    // Keep them outside restrict.receptionist.artifacts so reception is not
    // bounced to the dashboard when removing pieces from a customer.
    Route::put('/dashboard/artifacts/{artifact}', [DashboardController::class, 'updateArtifact'])->name('dashboard.artifacts.update');
    Route::delete('/dashboard/artifacts/{artifact}', [DashboardController::class, 'deleteArtifact'])->name('dashboard.artifacts.delete');

    Route::middleware('restrict.receptionist.artifacts')->group(function () {
        Route::get('/dashboard/artifacts/receiving/{testRequest}', [DashboardController::class, 'artifactsForReceiving'])->name('dashboard.artifacts.receiving');
        Route::get('/dashboard/artifacts', [DashboardController::class, 'artifacts'])->name('dashboard.artifacts');
        Route::get('/dashboard/evaluations', [DashboardController::class, 'evaluations'])->name('dashboard.evaluations');
        Route::get('/dashboard/artifacts/{artifact}/evaluate', [\App\Http\Controllers\DashboardController::class, 'evaluate'])->name('dashboard.artifacts.evaluate');
        Route::post('/dashboard/artifacts/{artifact}/evaluate', [\App\Http\Controllers\DashboardController::class, 'storeEvaluation'])->name('dashboard.artifacts.evaluate.store');
        Route::get('/dashboard/artifacts/{artifact}/evaluation', [\App\Http\Controllers\DashboardController::class, 'showEvaluation'])->name('dashboard.artifacts.evaluation.show');
        Route::get('/dashboard/evaluated-artifacts', [\App\Http\Controllers\DashboardController::class, 'evaluatedArtifacts'])->name('dashboard.evaluated-artifacts');
        Route::get('/artifacts/{artifact}/edit-evaluation', [\App\Http\Controllers\DashboardController::class, 'editEvaluation'])->name('artifacts.edit-evaluation');
        Route::put('/artifacts/{artifact}/update-evaluation', [\App\Http\Controllers\DashboardController::class, 'updateEvaluation'])->name('artifacts.update-evaluation');
        Route::get('/diamond-evaluations/{evaluation}/edit', [\App\Http\Controllers\DashboardController::class, 'editDiamondEvaluation'])->name('diamond-evaluations.edit');
        Route::put('/diamond-evaluations/{evaluation}', [\App\Http\Controllers\DashboardController::class, 'updateDiamondEvaluation'])->name('diamond-evaluations.update');
    });

    Route::get('/dashboard/categories', [DashboardController::class, 'categories'])->name('dashboard.categories');
    Route::get('/dashboard/analytics', [DashboardController::class, 'analytics'])->name('dashboard.analytics');
    // Customer routes - Restricted for lab role
    Route::middleware('restrict.lab')->group(function () {
        Route::get('/dashboard/surveys', [CustomerSurveyController::class, 'index'])->name('dashboard.surveys.index');
        Route::get('/dashboard/surveys/report', [CustomerSurveyController::class, 'report'])->name('dashboard.surveys.report');
        Route::get('/dashboard/surveys/{survey}', [CustomerSurveyController::class, 'show'])->name('dashboard.surveys.show');

        Route::get('/dashboard/customers', [DashboardController::class, 'customers'])->name('dashboard.customers');
        Route::post('/dashboard/customers', [DashboardController::class, 'storeCustomer'])->name('dashboard.customers.store');
        Route::post('/dashboard/customers/artifacts', [DashboardController::class, 'storeCustomerArtifact'])->name('dashboard.customers.artifacts.store');
        
        // Customer specific routes (more specific first)
        Route::middleware('customer.visible')->group(function () {
            Route::get('/dashboard/customers/{customer}/artifacts', [DashboardController::class, 'customerArtifacts'])->name('dashboard.customers.artifacts.index');
            Route::get('/dashboard/customers/{customer}/add-artifact', [DashboardController::class, 'showAddArtifact'])->name('dashboard.customers.add-artifact');
            Route::post('/dashboard/customers/{customer}/store-artifact', [DashboardController::class, 'storeArtifactForCustomer'])->name('dashboard.customers.store-artifact');
            Route::get('/dashboard/customers/{customer}/quotes', [DashboardController::class, 'listCustomerQuotes'])->name('dashboard.customers.quotes');
            Route::get('/dashboard/customers/{customer}/create-quote', [DashboardController::class, 'showCreateQuote'])->name('dashboard.customers.create-quote');
            Route::post('/dashboard/customers/{customer}/store-quote', [DashboardController::class, 'storeQuote'])->name('dashboard.customers.store-quote');
            Route::get('/dashboard/customers/{customer}/invoices', [DashboardController::class, 'listCustomerInvoices'])->name('dashboard.customers.invoices');
            Route::get('/dashboard/customers/{customer}/create-invoice', [DashboardController::class, 'showCreateInvoice'])->name('dashboard.customers.create-invoice');
            Route::post('/dashboard/customers/{customer}/store-invoice', [DashboardController::class, 'storeInvoice'])->name('dashboard.customers.store-invoice');
            Route::get('/dashboard/customers/{customer}/invoices/{invoice}', [DashboardController::class, 'showInvoice'])->name('dashboard.customers.invoices.show');
            Route::get('/dashboard/customers/{customer}/invoices/{invoice}/edit', [DashboardController::class, 'editInvoice'])->name('dashboard.customers.invoices.edit');
            Route::get('/dashboard/customers/{customer}/invoices/{invoice}/pdf', [DashboardController::class, 'downloadInvoicePdf'])->name('dashboard.customers.invoices.pdf');
            Route::delete('/dashboard/customers/{customer}/invoices/{invoice}', [DashboardController::class, 'deleteInvoice'])->name('dashboard.customers.invoices.delete');
            
            // Test Request routes
            Route::get('/dashboard/customers/{customer}/test-requests', [TestRequestController::class, 'listAllRequests'])->name('dashboard.customers.test-requests.index');
            Route::get('/dashboard/customers/{customer}/test-requests/create', [TestRequestController::class, 'createNew'])->name('dashboard.customers.test-requests.create');
            
            // Legacy routes for backward compatibility
            Route::get('/dashboard/customers/{customer}/test-request', [TestRequestController::class, 'legacyShow'])->name('dashboard.customers.test-request');
        });
        Route::get('/dashboard/test-requests/{testRequest}', [TestRequestController::class, 'show'])->name('dashboard.test-requests.show');
        Route::post('/dashboard/test-requests/{testRequest}/confirm', [TestRequestController::class, 'confirm'])->name('dashboard.test-requests.confirm');
        Route::post('/dashboard/test-requests/{testRequest}/artifacts', [TestRequestController::class, 'storeArtifact'])->name('dashboard.test-requests.store-artifact');
        Route::put('/dashboard/test-requests/{testRequest}', [TestRequestController::class, 'update'])->name('dashboard.test-requests.update');
        Route::delete('/dashboard/test-requests/{testRequest}', [TestRequestController::class, 'destroy'])->name('dashboard.test-requests.destroy');
        Route::get('/dashboard/test-requests/{testRequest}/download-pdf', [TestRequestController::class, 'downloadPdfDirect'])->name('dashboard.test-requests.download-pdf');
        Route::get('/dashboard/test-requests/{testRequest}/print', [TestRequestController::class, 'showPrintPage'])->name('dashboard.test-requests.print');
        Route::post('/dashboard/test-requests/{testRequest}/upload-signed', [TestRequestController::class, 'uploadSignedDocument'])->name('dashboard.test-requests.upload-signed');
        Route::post('/dashboard/test-requests/{testRequest}/survey', [CustomerSurveyController::class, 'send'])->name('dashboard.test-requests.surveys.send');
        Route::get('/dashboard/test-requests/{testRequest}/print-customer-delivery', [TestRequestController::class, 'showCustomerDeliveryPrint'])->name('dashboard.test-requests.print-customer-delivery');
        Route::post('/dashboard/test-requests/{testRequest}/deliver-to-customer', [TestRequestController::class, 'deliverToCustomer'])->name('dashboard.test-requests.deliver-to-customer');
    });

    // Lab workflows from Items dashboard (print lab file, redelivery batches): allowed for lab + reception + admin (auth only).
    Route::get('/dashboard/test-requests/{testRequest}/print-lab', [TestRequestController::class, 'showLabDeliveryPrint'])->name('dashboard.test-requests.print-lab');
    Route::post('/dashboard/test-requests/{testRequest}/redeliveries', [TestRequestController::class, 'storeRedelivery'])->name('dashboard.test-requests.redeliveries.store');
    Route::get('/dashboard/test-requests/{testRequest}/redeliveries/{redelivery}/print', [TestRequestController::class, 'showRedeliveryPrint'])->name('dashboard.test-requests.redeliveries.print');
    Route::post('/dashboard/test-requests/{testRequest}/redeliveries/{redelivery}/upload-signed', [TestRequestController::class, 'uploadRedeliverySigned'])->name('dashboard.test-requests.redeliveries.upload-signed');
    Route::post('/dashboard/test-requests/{testRequest}/upload-lab-delivery-signed', [TestRequestController::class, 'uploadLabDeliverySigned'])->name('dashboard.test-requests.upload-lab-delivery-signed');

    // Refresh products from Qoyod (clear cache and fetch new)
    Route::post('/dashboard/api/refresh-products', [DashboardController::class, 'refreshProducts'])->name('dashboard.api.refresh-products');
    
    // Test page to view products and prices (for debugging)
    Route::get('/dashboard/api/test-products', function() {
        try {
            $qoyodService = new \App\Services\QoyodService();
            
            // Clear cache and get fresh data
            $qoyodService->clearProductsCache();
            $result = $qoyodService->getProducts();
            
            $products = $result['products'] ?? [];
            
            // Group products by price status
            $withPrices = array_filter($products, fn($p) => $p['price'] > 0);
            $withoutPrices = array_filter($products, fn($p) => $p['price'] == 0);
            
            // Sample products for debugging
            $samples = array_slice($products, 0, 5);
            
            return response()->json([
                'success' => true,
                'total_products' => count($products),
                'products_with_prices' => count($withPrices),
                'products_without_prices' => count($withoutPrices),
                'sample_products' => array_map(function($p) {
                    return [
                        'id' => $p['id'],
                        'name_ar' => $p['name_ar'],
                        'price' => $p['price'],
                        'original_qoyod_price' => $p['original_qoyod_price'],
                        'is_local_pricing' => $p['is_local_pricing']
                    ];
                }, $samples),
                'message' => 'تحقق من storage/logs/laravel.log للمزيد من التفاصيل'
            ], 200, [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500);
        }
    })->name('dashboard.api.test-products');
    
    // Debug route for testing Qoyod connection
    Route::get('/dashboard/api/test-qoyod', function(\Illuminate\Http\Request $request) {
        try {
            $qoyodService = new \App\Services\QoyodService();
            
            $customerId = $request->get('customer_id');
            $allInvoices = $qoyodService->getInvoices();
            
            return response()->json([
                'status' => 'success',
                'customer_id' => $customerId,
                'total_invoices' => count($allInvoices['data'] ?? []),
                'invoices' => $allInvoices['data'] ?? [],
                'meta' => $allInvoices['meta'] ?? []
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);
        }
    })->name('debug.test.qoyod');
    
    // Debug route for testing quotes specifically
    Route::get('/dashboard/api/test-qoyod-quotes', function(\Illuminate\Http\Request $request) {
        try {
            $qoyodService = new \App\Services\QoyodService();
            
            $customerId = $request->get('customer_id') ?: 4;
            $quotes = $qoyodService->getQuotes();
            
            return response()->json([
                'status' => 'success',
                'customer_id' => $customerId,
                'quotes_structure' => array_keys($quotes),
                'all_quotes_count' => count($quotes['quotes'] ?? []),
                'customer_quotes' => array_filter($quotes['quotes'] ?? [], function($quote) use ($customerId) {
                    return isset($quote['contact_id']) && $quote['contact_id'] == $customerId;
                }),
                'sample_customer_quote' => collect($quotes['quotes'] ?? [])->where('contact_id', $customerId)->first(),
                'sample_all_quote' => collect($quotes['quotes'] ?? [])->first()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);
        }
    })->name('debug.test.quotes');
    
    // Qoyod API routes for invoice operations
    Route::get('/api/qoyod/invoices/{id}/pdf', function($id) {
        try {
            $qoyodService = new \App\Services\QoyodService();
            $pdfData = $qoyodService->getInvoicePdf($id);
            
            return response()->json($pdfData);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'status' => 'error'
            ], 500);
        }
    })->name('api.qoyod.invoices.pdf');
    
    Route::delete('/api/qoyod/invoices/{id}', function($id) {
        try {
            $qoyodService = new \App\Services\QoyodService();
            $result = $qoyodService->deleteInvoice($id);
            
            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'status' => 'error'
            ], 500);
        }
    })->name('api.qoyod.invoices.delete');
    
    Route::middleware('customer.visible')->group(function () {
        Route::get('/dashboard/customers/{customer}', [DashboardController::class, 'showCustomer'])->name('dashboard.customers.show');
        Route::put('/dashboard/customers/{customer}', [DashboardController::class, 'updateCustomer'])->name('dashboard.customers.update');
        Route::delete('/dashboard/customers/{customer}', [DashboardController::class, 'deleteCustomer'])->name('dashboard.customers.delete');
    });
    
    // Quote viewing routes
    Route::get('/dashboard/quotes/{quote}', [DashboardController::class, 'showQuote'])->name('dashboard.quotes.show');
    Route::get('/dashboard/quotes/{quote}/print', [DashboardController::class, 'printQuote'])->name('dashboard.quotes.print');
    Route::get('/dashboard/quotes/{quote}/qoyod-pdf', [DashboardController::class, 'getQoyodQuotePdf'])->name('dashboard.quotes.qoyod-pdf');

    // Reception routes - Restricted for lab role
    Route::middleware('restrict.lab')->group(function () {
        Route::get('/reception', [ReceptionController::class, 'index'])->name('reception.index');
        Route::get('/reception/new-client', [ReceptionController::class, 'createClient'])->name('reception.new-client');
        Route::post('/reception/store-client', [ReceptionController::class, 'storeClient'])->name('reception.store-client');
        Route::get('/reception/clients/{client}', [ReceptionController::class, 'showClient'])->name('reception.show-client');
        Route::get('/reception/clients/{client}/add-artifact', [ReceptionController::class, 'createArtifact'])->name('reception.artifact.create');
        Route::post('/reception/clients/{client}/store-artifact', [ReceptionController::class, 'storeArtifact'])->name('reception.artifact.store');
        Route::get('/reception/clients/{client}/edit', [ReceptionController::class, 'editClient'])->name('reception.edit-client');
        Route::put('/reception/clients/{client}', [ReceptionController::class, 'updateClient'])->name('reception.update-client');
        Route::delete('/reception/clients/{client}', [ReceptionController::class, 'deleteClient'])->name('reception.delete-client');
        Route::get('/reception/artifacts/{artifact}/edit', [ReceptionController::class, 'editArtifact'])->name('reception.edit-artifact');
        Route::put('/reception/artifacts/{artifact}', [ReceptionController::class, 'updateArtifact'])->name('reception.update-artifact');
        Route::delete('/reception/artifacts/{artifact}', [ReceptionController::class, 'deleteArtifact'])->name('reception.delete-artifact');
        Route::post('/reception/calculate-price', [ReceptionController::class, 'calculatePrice'])->name('reception.calculate-price');
        Route::get('/reception/test-pricing', [ReceptionController::class, 'testPricing'])->name('reception.test-pricing');
    });
    
    // Certificate routes
    Route::get('/certificates/{certificate}', [\App\Http\Controllers\CertificateController::class, 'show'])->name('certificates.show');
    Route::post('/certificates/{artifact}/generate', [\App\Http\Controllers\CertificateController::class, 'generate'])->name('certificates.generate');
    Route::get('/certificates/certified/list', [\App\Http\Controllers\CertificateController::class, 'certified'])->name('certificates.certified.list');
    
    // New QR and Certificate Upload routes
    Route::get('/artifacts/{artifact}/download-qr', [\App\Http\Controllers\CertificateController::class, 'downloadQR'])->name('artifacts.download-qr');
    Route::post('/artifacts/{artifact}/upload-certificate', [\App\Http\Controllers\CertificateController::class, 'uploadCertificate'])->name('artifacts.upload-certificate');
    Route::delete('/artifacts/{artifact}/delete-certificate', [\App\Http\Controllers\CertificateController::class, 'deleteCertificate'])->name('artifacts.delete-certificate');

    // Public certificate route (no auth required)
    Route::get('/public/certificate/{certificate}', [\App\Http\Controllers\PublicCertificateController::class, 'show'])->name('public.certificate.show');
});

// Public certificate route (no auth required)
Route::get('/public/certificate/{certificate}', [\App\Http\Controllers\PublicCertificateController::class, 'show'])->name('public.certificate.show');

// Public certificate search route (no auth required)
Route::get('/search-certificate', [\App\Http\Controllers\PublicCertificateController::class, 'searchPage'])->name('public.certificate.search');
Route::post('/search-certificate', [\App\Http\Controllers\PublicCertificateController::class, 'searchCertificate'])->name('public.certificate.search.post');

// Public artifact verification route
Route::get('/verify-artifact/{token}', [\App\Http\Controllers\PublicCertificateController::class, 'verifyArtifact'])->name('public.verify-artifact');

// Direct certificate download route
Route::get('/download-certificate/{token}', [\App\Http\Controllers\PublicCertificateController::class, 'downloadUploadedCertificate'])->name('public.download-certificate');

// Custom file access route to avoid 403 errors - now supports Spaces
Route::get('/files/{filename}', function($filename) {
    \Log::info('File access request', ['filename' => $filename]);
    
    // Use FileService to serve the file (checks Spaces first, then local)
    $response = serve_file($filename);
    
    if (!$response) {
        \Log::warning('File not found in any storage', ['filename' => $filename]);
        abort(404, 'File not found or not accessible');
    }
    
    return $response;
})->where('filename', '.*')->name('files.show');

// Alternative file access route using controller method
Route::get('/certificate-file/{filename}', [\App\Http\Controllers\PublicCertificateController::class, 'serveFile'])->where('filename', '.*')->name('certificate.file');

// Quick test route for PDF files (for debugging)
Route::get('/test-pdf-file/{filename}', function($filename) {
    $path = storage_path('app/public/' . $filename);
    
    if (!file_exists($path)) {
        return response()->json([
            'error' => 'File not found',
            'path' => $path,
            'exists' => false
        ], 404);
    }
    
    if (!is_readable($path)) {
        return response()->json([
            'error' => 'File not readable',
            'path' => $path,
            'permissions' => decoct(fileperms($path))
        ], 403);
    }
    
    // Return file info for testing
    return response()->json([
        'success' => true,
        'filename' => $filename,
        'path' => $path,
        'exists' => true,
        'readable' => true,
        'size' => filesize($path),
        'permissions' => decoct(fileperms($path)),
        'url' => url('/certificate-file/' . $filename)
    ]);
})->name('test.pdf.file');

// Language switcher
Route::get('/lang/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'ar'], true)) {
        session(['locale' => $locale]);

        if (auth()->check()) {
            auth()->user()->update(['locale' => $locale]);
        }
    }

    return redirect()->back();
})->name('lang.switch');

// Temporary test route for PDF (remove in production)
Route::get('/test-pdf/{id}', function($id) {
    $certificate = \App\Models\Certificate::find($id);
    if (!$certificate) {
        abort(404);
    }
    
    $data = [
        'certificate' => $certificate->load(['artifact.client', 'generatedBy']),
    ];

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('minimal-test', $data)
        ->setPaper('a4', 'portrait')
        ->setOptions([
            'dpi' => 150,
            'defaultFont' => 'Arial',
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'enable_javascript' => false,
            'debugKeepTemp' => false,
            'chroot' => public_path(),
        ]);
    
    // Test the improved PDF template
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('certificates.pdf', $data)
        ->setPaper('a4', 'portrait');
    
    return $pdf->download("certificate-{$certificate->certificate_number}.pdf");
});
