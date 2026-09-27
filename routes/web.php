<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\CrmTicketController;
use App\Http\Controllers\OrderController;

/*
|--------------------------------------------------------------------------
| WhatsApp Webhook (public — Meta calls this directly, no auth/session)
|--------------------------------------------------------------------------
*/
/*
|--------------------------------------------------------------------------
| Storage file server (fallback for when the public/storage symlink
| doesn't get created on Railway's start command — serves files straight
| from storage/app/public via the 'public' disk instead of relying on
| the symlink working)
|--------------------------------------------------------------------------
*/
Route::get('/storage/{path}', function (string $path) {
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    if (! $disk->exists($path)) {
        abort(404);
    }
    $fullPath = $disk->path($path);
    $mime = @mime_content_type($fullPath) ?: 'application/octet-stream';
    return response()->file($fullPath, ['Content-Type' => $mime, 'Cache-Control' => 'public, max-age=31536000']);
})->where('path', '.*')->name('storage.local');

Route::match(['get', 'post'], '/whatsapp-webhook', function (\Illuminate\Http\Request $request) {
    $controller = app(\App\Http\Controllers\WhatsAppWebhookController::class);
    return $request->isMethod('get') ? $controller->verify($request) : $controller->handle($request);
})->name('whatsapp.webhook');

Route::get('/download-app', function () {
    return view('legal.download-app');
})->name('download-app');

Route::get('/privacy-policy', function () {
    $s = \App\Models\InvoiceSetting::getSettings();
    return view('legal.privacy-policy', [
        'company' => [
            'name'    => $s->company_name ?: 'Speedaf Logistics (Pvt) Ltd.',
            'address' => trim(($s->company_address ?: '') . ' ' . ($s->company_city ?: '')),
            'phone'   => $s->company_phone,
            'email'   => $s->company_email,
        ],
    ]);
})->name('privacy-policy');

// Safe diagnostic — shows whether env vars are visible to the running app, never the actual values
Route::get('/whatsapp-webhook-status', function () {
    \App\Models\WhatsappConversation::ensureTables();

    $tok = env('WHATSAPP_TOKEN') ?: config('services.whatsapp.token');
    $pid = env('WHATSAPP_PHONE_NUMBER_ID') ?: config('services.whatsapp.phone_number_id');
    $vt  = env('WHATSAPP_VERIFY_TOKEN') ?: config('services.whatsapp.verify_token');

    $lastMsg = \App\Models\WhatsappMessage::latest()->first();

    $safeCache = function ($key) {
        try { return \Illuminate\Support\Facades\Cache::get($key); } catch (\Throwable $e) { return 'cache_unavailable: ' . $e->getMessage(); }
    };

    return response()->json([
        'WHATSAPP_TOKEN_set'            => !empty($tok),
        'WHATSAPP_TOKEN_length'         => strlen((string) $tok),
        'WHATSAPP_PHONE_NUMBER_ID_set'  => !empty($pid),
        'WHATSAPP_PHONE_NUMBER_ID_value'=> $pid, // not secret, safe to show
        'WHATSAPP_VERIFY_TOKEN_set'     => !empty($vt),
        'WHATSAPP_VERIFY_TOKEN_length'  => strlen((string) $vt),
        'deployed_at_check'             => now()->toDateTimeString(),
        // DB-level diagnostics — do NOT expose message content, just counts/metadata
        'conversations_count'           => \App\Models\WhatsappConversation::count(),
        'messages_count'                => \App\Models\WhatsappMessage::count(),
        'inbound_messages_count'        => \App\Models\WhatsappMessage::where('direction', 'inbound')->count(),
        'outbound_messages_count'       => \App\Models\WhatsappMessage::where('direction', 'outbound')->count(),
        'last_message_at'               => $lastMsg?->created_at?->toDateTimeString(),
        'last_message_direction'        => $lastMsg?->direction,
        // Did a POST from Meta reach our server at all? (set the instant handle() runs, before anything risky)
        'last_webhook_post_hit_at'      => $safeCache('whatsapp_last_webhook_hit_at'),
        'last_webhook_raw_payload'      => $safeCache('whatsapp_last_webhook_raw'),
        'last_webhook_error'            => $safeCache('whatsapp_last_webhook_error'),
    ]);
});

/*
|--------------------------------------------------------------------------
| Public Tracking API (used by cple.pk website — no auth required)
|--------------------------------------------------------------------------
*/
Route::get('/api/track/{number}', [\App\Http\Controllers\TrackingApiController::class, 'track'])
    ->where('number', '[A-Za-z0-9]+')
    ->name('api.track');
Route::options('/api/track/{number}', function () {
    return response()->json([], 204)
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET, OPTIONS')
        ->header('Access-Control-Allow-Headers', 'Content-Type');
})->where('number', '[A-Za-z0-9]+');

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active.user'])->group(function () {

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('/dashboard/chart-data', [DashboardController::class, 'chartData'])->name('dashboard.chart');

    // Customers
    Route::resource('customers', CustomerController::class);
    Route::get('/customers/{customer}/export/excel', [\App\Http\Controllers\CustomerExportController::class, 'exportExcel'])->name('customers.export.excel');
    Route::get('/customers/{customer}/export/pdf',   [\App\Http\Controllers\CustomerExportController::class, 'exportPdf'])->name('customers.export.pdf');
    Route::get('/customers/search', [CustomerController::class, 'search'])->name('customers.search');
    Route::get('/customers/{customer}/export', [CustomerController::class, 'exportPdf'])->name('customers.export');

    // Inquiries
    Route::resource('inquiries', InquiryController::class);
    Route::patch('/inquiries/{inquiry}/status', [InquiryController::class, 'updateStatus'])->name('inquiries.status');
    Route::get('/inquiries/{inquiry}/history', [InquiryController::class, 'history'])->name('inquiries.history');
    Route::get('/inquiries/follow-ups/today', [InquiryController::class, 'todayFollowUps'])->name('inquiries.followups');

    // Quotations
    Route::resource('quotations', QuotationController::class);
    Route::get('/quotations/{quotation}/pdf', [QuotationController::class, 'exportPdf'])->name('quotations.pdf');
    Route::patch('/quotations/{quotation}/status', [QuotationController::class, 'updateStatus'])->name('quotations.status');
    Route::get('/quotations/create/{inquiry}', [QuotationController::class, 'createFromInquiry'])->name('quotations.from-inquiry');

    // Shipments
    Route::resource('shipments', ShipmentController::class);
    Route::patch('/shipments/{shipment}/status', [ShipmentController::class, 'updateStatus'])->name('shipments.status');
    Route::get('/shipments/{shipment}/history', [ShipmentController::class, 'history'])->name('shipments.history');
    Route::get('/shipments/track/{tracking}', [ShipmentController::class, 'track'])->name('shipments.track');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/daily', [ReportController::class, 'daily'])->name('reports.daily');
    Route::get('/reports/weekly', [ReportController::class, 'weekly'])->name('reports.weekly');
    Route::get('/reports/monthly', [ReportController::class, 'monthly'])->name('reports.monthly');
    Route::get('/reports/employee', [ReportController::class, 'employee'])->name('reports.employee');
    Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.excel');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/notifications/count', [NotificationController::class, 'count'])->name('notifications.count');

    // Admin-only routes
    Route::middleware('admin')->group(function () {
        // Maintenance — clears Laravel's compiled Blade view cache. Use this if a view edit
        // isn't showing up live (stale compiled PHP served instead of the current .blade.php
        // source) — e.g. a persistent storage/ volume on the host keeping old compiled views
        // around across deploys.
        // Temporary diagnostic — checks whether storage/app/public survives across deploys
        // (a symptom would be an uploaded file 404ing on /storage/... shortly after upload)
        // and whether the public/storage symlink exists.
        Route::get('/debug-storage', function () {
            $publicStorageLink = public_path('storage');
            $target = storage_path('app/public');
            $dir = storage_path('app/public/invoice-letterheads');
            $files = is_dir($dir) ? array_map(function($f) use ($dir) {
                return ['name' => $f, 'size' => filesize($dir.'/'.$f), 'mtime' => date('Y-m-d H:i:s', filemtime($dir.'/'.$f))];
            }, array_values(array_diff(scandir($dir), ['.', '..']))) : null;
            return response()->json([
                'symlink_exists'    => is_link($publicStorageLink) || is_dir($publicStorageLink),
                'symlink_is_link'   => is_link($publicStorageLink),
                'symlink_target'    => is_link($publicStorageLink) ? readlink($publicStorageLink) : null,
                'storage_app_public_exists' => is_dir($target),
                'letterheads_dir_exists'    => is_dir($dir),
                'letterheads_files' => $files,
                'disk_free_mb'      => round(@disk_free_space(storage_path()) / 1048576, 1),
            ]);
        });

        // One-off fix — recreates the public/storage symlink (missing on this deploy, so
        // every /storage/... URL — logos, letterheads, uploads — 404'd even though the
        // underlying files existed). nixpacks.toml already runs storage:link at container
        // start, but it silences errors (2>/dev/null); this surfaces what actually happens.
        Route::get('/fix-storage-link', function () {
            $out = [];
            try {
                \Illuminate\Support\Facades\Artisan::call('storage:link', ['--force' => true]);
                $out['artisan_output'] = \Illuminate\Support\Facades\Artisan::output();
            } catch (\Throwable $e) {
                $out['artisan_error'] = $e->getMessage();
            }
            $link = public_path('storage');
            return response()->json(array_merge($out, [
                'symlink_exists_now' => is_link($link) || is_dir($link),
                'symlink_is_link'    => is_link($link),
                'symlink_target'     => is_link($link) ? readlink($link) : null,
            ]));
        });

        Route::get('/clear-view-cache', function () {
            // Use the actual configured compiled-view path (respects a VIEW_COMPILED_PATH
            // env override) rather than assuming storage_path('framework/views') — a wrong
            // guess there would silently clear nothing the framework actually reads from.
            $compiledPath = config('view.compiled') ?: storage_path('framework/views');
            $files = glob(rtrim($compiledPath, '/') . '/*') ?: [];
            $cleared = 0;
            foreach ($files as $f) {
                if (is_file($f) && @unlink($f)) $cleared++;
            }
            try { \Illuminate\Support\Facades\Artisan::call('view:clear'); } catch (\Throwable $e) {}
            try { \Illuminate\Support\Facades\Artisan::call('opcache:clear'); } catch (\Throwable $e) {}
            if (function_exists('opcache_reset')) { @opcache_reset(); }
            return response()->json([
                'success'       => true,
                'compiled_path' => $compiledPath,
                'cleared'       => $cleared,
                'opcache_reset' => function_exists('opcache_reset'),
                'checked_at'    => now()->toDateTimeString(),
            ]);
        });

        // Diagnostic — confirms the deployed code version and DB seeding state for email statuses
        Route::get('/email-settings-status', function () {
            \App\Models\EmailNotificationSetting::ensureTable();
            $err = null;
            try {
                \App\Models\EmailNotificationSetting::ensureTable();
            } catch (\Throwable $e) {
                $err = $e->getMessage();
            }
            return response()->json([
                'catalog_has_air_shipment_inbound' => isset(\App\Models\EmailNotificationSetting::$catalog['air']['shipment_inbound']),
                'db_has_air_shipment_inbound_row'  => \App\Models\EmailNotificationSetting::where('shipment_type','air')->where('status','shipment_inbound')->exists(),
                'all_air_statuses_in_db'           => \App\Models\EmailNotificationSetting::where('shipment_type','air')->pluck('status'),
                'all_air_statuses_in_catalog'       => array_keys(\App\Models\EmailNotificationSetting::$catalog['air'] ?? []),
                'ensure_table_error'                => $err,
                'deployed_at_check'                 => now()->toDateTimeString(),
            ]);
        });

        // One-time cleanup: wipe all Air order records (and everything linked to them) so
        // the module can start fresh with new data. Admin-only, logs a summary of what was removed.
        Route::get('/purge-air-orders', function () {
            $summary = [];
            \DB::beginTransaction();
            try {
                $orders = \App\Models\Order::where('shipment_type', 'air')->get(['id', 'invoice_id', 'order_number']);
                $orderIds   = $orders->pluck('id');
                $invoiceIds = $orders->pluck('invoice_id')->filter()->unique();

                $summary['orders_found'] = $orderIds->count();

                $summary['email_logs_deleted'] = \App\Models\EmailLog::where('shipment_type', 'air')
                    ->orWhereIn('order_id', $orderIds)
                    ->delete();

                $summary['order_history_deleted'] = \App\Models\OrderHistory::whereIn('order_id', $orderIds)->delete();

                $summary['order_items_deleted'] = \App\Models\OrderItem::whereIn('order_id', $orderIds)->delete();

                if ($invoiceIds->isNotEmpty()) {
                    $summary['invoice_items_deleted']   = \App\Models\InvoiceItem::whereIn('invoice_id', $invoiceIds)->delete();
                    $summary['invoice_payments_deleted'] = \App\Models\InvoicePayment::whereIn('invoice_id', $invoiceIds)->delete();
                    $summary['invoices_deleted']         = \App\Models\Invoice::whereIn('id', $invoiceIds)->delete();
                } else {
                    $summary['invoice_items_deleted'] = 0;
                    $summary['invoice_payments_deleted'] = 0;
                    $summary['invoices_deleted'] = 0;
                }

                $summary['orders_deleted'] = \App\Models\Order::where('shipment_type', 'air')->delete();

                \DB::commit();
                $summary['success'] = true;
            } catch (\Throwable $e) {
                \DB::rollBack();
                $summary['success'] = false;
                $summary['error']   = $e->getMessage();
            }
            return response()->json($summary);
        });

        // One-time backfill: recompute total_amount (and freight_amount) for sea orders that
        // have a charge_rate/weight/cbm on file but total_amount is still 0/blank — this happens
        // for orders that went through Inbound before the auto-calc fix was deployed.
        Route::get('/backfill-sea-totals', function () {
            $summary = ['updated' => 0, 'skipped_no_basis' => 0, 'rows' => []];
            $orders = \App\Models\Order::where('shipment_type', 'sea')
                ->where(function ($q) {
                    $q->whereNull('total_amount')->orWhere('total_amount', 0);
                })
                ->where('charge_rate', '>', 0)
                ->get();

            foreach ($orders as $order) {
                $rate = floatval($order->charge_rate);
                $basisVal = match ($order->charge_unit) {
                    'cbm'    => floatval($order->total_cbm),
                    'piece'  => floatval($order->total_pieces),
                    'all_in' => 1,
                    default  => floatval($order->total_weight_kg), // kg
                };

                if ($basisVal <= 0) {
                    $summary['skipped_no_basis']++;
                    continue;
                }

                $freight = $order->charge_unit === 'all_in' ? $rate : ($basisVal * $rate);
                $total   = $freight
                    + floatval($order->customs_charges ?? 0)
                    + floatval($order->handling_charges ?? 0)
                    + floatval($order->delivery_charges ?? 0)
                    + floatval($order->additional_charges ?? 0);

                \DB::table('orders')->where('id', $order->id)->update([
                    'freight_amount' => $freight,
                    'total_amount'   => $total,
                ]);

                $summary['updated']++;
                $summary['rows'][] = ['order_number' => $order->order_number, 'charge_unit' => $order->charge_unit, 'rate' => $rate, 'basis' => $basisVal, 'total_amount' => $total];
            }

            return response()->json($summary);
        });

        // One-time fix: some "All In" (flat-rate) sea orders were pushed through the
        // Inbound step before the fix that stopped the per-item weight table from
        // multiplying the flat rate by weight. This recomputes freight_amount/total_amount
        // for every All In sea order back to the flat charge_rate, and clears the
        // per-item rate/freight fields (an All In order isn't priced per item).
        // Safe to re-run — only touches orders whose stored total doesn't match charge_rate.
        // Usage: /fix-all-in-sea-totals
        Route::get('/fix-all-in-sea-totals', function () {
            $summary = ['updated' => 0, 'rows' => []];
            $orders = \App\Models\Order::where('shipment_type', 'sea')
                ->where('charge_unit', 'all_in')
                ->where('charge_rate', '>', 0)
                ->get();

            foreach ($orders as $order) {
                $rate    = floatval($order->charge_rate);
                $freight = $rate;
                $total   = $freight
                    + floatval($order->customs_charges ?? 0)
                    + floatval($order->handling_charges ?? 0)
                    + floatval($order->delivery_charges ?? 0)
                    + floatval($order->additional_charges ?? 0);

                if (floatval($order->freight_amount) == $freight && floatval($order->total_amount) == $total) {
                    continue; // already correct
                }

                \DB::table('orders')->where('id', $order->id)->update([
                    'freight_amount' => $freight,
                    'total_amount'   => $total,
                ]);

                // Clear per-item rate/freight — an All In order is priced as one flat
                // total, not per item, so these stale per-kg values are misleading.
                \DB::table('order_items')->where('order_id', $order->id)->update([
                    'rate_per_kg'    => 0,
                    'rate_per_piece' => 0,
                    'freight_amount' => 0,
                ]);

                $summary['updated']++;
                $summary['rows'][] = [
                    'order_number' => $order->order_number,
                    'charge_rate'  => $rate,
                    'old_total'    => $order->total_amount,
                    'new_total'    => $total,
                ];
            }

            return response()->json($summary);
        });

        // One-off fix: reassign an invoice's customer_id (e.g. when the order's customer
        // was reassigned after the original customer record was accidentally deleted, but
        // the linked invoice still points at the old, now-missing customer id).
        // Only updates customer_id — does not touch invoice items or any other field.
        // Usage: /fix-invoice-customer?invoice_id=82&customer_id=56
        Route::get('/fix-invoice-customer', function (\Illuminate\Http\Request $request) {
            $invoiceId  = $request->query('invoice_id');
            $customerId = $request->query('customer_id');
            if (!$invoiceId || !$customerId) {
                return response()->json(['error' => 'Pass ?invoice_id=X&customer_id=Y']);
            }
            if (!\App\Models\Customer::where('id', $customerId)->exists()) {
                return response()->json(['error' => "Customer $customerId not found"]);
            }
            $invoice = \App\Models\Invoice::find($invoiceId);
            if (!$invoice) {
                return response()->json(['error' => "Invoice $invoiceId not found"]);
            }
            $old = $invoice->customer_id;
            \DB::table('invoices')->where('id', $invoiceId)->update(['customer_id' => $customerId]);
            return response()->json(['invoice_id' => (int)$invoiceId, 'old_customer_id' => $old, 'new_customer_id' => (int)$customerId]);
        });

        // Diagnostic: dump the raw pricing fields for specific sea orders (by order_number,
        // cple_tracking_number, or numeric id) to see why Total Amount stayed blank.
        // Usage: /debug-sea-order?codes=C50000000008,SPD-ORD-2026-093,94
        Route::get('/debug-sea-order', function (\Illuminate\Http\Request $request) {
            $codes = array_filter(array_map('trim', explode(',', (string) $request->query('codes', ''))));
            if (!$codes) {
                return response()->json(['error' => 'Pass ?codes=order_number_or_cple_tracking_or_id,...']);
            }
            $orders = \App\Models\Order::where('shipment_type', 'sea')
                ->where(function ($q) use ($codes) {
                    foreach ($codes as $code) {
                        $q->orWhere('order_number', $code)
                          ->orWhere('cple_tracking_number', $code)
                          ->orWhere('id', is_numeric($code) ? $code : 0);
                    }
                })
                ->get([
                    'id', 'order_number', 'cple_tracking_number', 'sea_status',
                    'charge_unit', 'charge_rate', 'cost_rate',
                    'total_weight_kg', 'total_cbm', 'total_pieces',
                    'freight_amount', 'total_amount',
                    'customs_charges', 'handling_charges', 'delivery_charges', 'additional_charges',
                    'container_number',
                ]);
            return response()->json(['found' => $orders->count(), 'orders' => $orders]);
        });

        // Quick mail config test — sends a real test email via the configured SMTP to confirm it works
        Route::get('/test-mail', function () {
            // Force-refresh the mail config from live env vars, bypassing any stale cached config
            $resendKey = env('RESEND_API_KEY') ?: env('RESEND_KEY');
            if ($resendKey) {
                config(['services.resend.key' => $resendKey]);
            }
            if (env('MAIL_MAILER')) config(['mail.default' => env('MAIL_MAILER')]);
            if (env('MAIL_FROM_ADDRESS')) config(['mail.from.address' => env('MAIL_FROM_ADDRESS')]);
            if (env('MAIL_FROM_NAME')) config(['mail.from.name' => env('MAIL_FROM_NAME')]);

            try {
                \Illuminate\Support\Facades\Mail::raw(
                    "This is a test email from your Speedaf CRM.\n\nIf you're reading this, your mail configuration is working correctly!\n\nSent at: " . now(),
                    function ($msg) {
                        $to = request('to', config('mail.from.address'));
                        $msg->to($to)->subject('Speedaf CRM — Test Email');
                    }
                );
                return response()->json([
                    'success'          => true,
                    'message'          => 'Test email sent successfully via ' . config('mail.default'),
                    'mailer'           => config('mail.default'),
                    'from'             => config('mail.from.address'),
                    'resend_key_set'   => !empty($resendKey),
                    'resend_key_length'=> strlen((string) $resendKey),
                ]);
            } catch (\Throwable $e) {
                return response()->json([
                    'success'          => false,
                    'error'            => $e->getMessage(),
                    'mailer'           => config('mail.default'),
                    'resend_key_set'   => !empty($resendKey),
                    'resend_key_length'=> strlen((string) $resendKey),
                ], 500);
            }
        })->name('test-mail');

        // Employee Management
        Route::resource('employees', EmployeeController::class);
        Route::patch('/employees/{employee}/toggle-status', [EmployeeController::class, 'toggleStatus'])->name('employees.toggle');
        Route::post('/employees/{employee}/reset-password', [EmployeeController::class, 'resetPassword'])->name('employees.reset-password');

        // One-time cleanup: permanently remove old inactive employee accounts that are just
        // stale/test data. Admin-only, never touches the currently logged-in admin or any
        // active/super_admin account. Any linked records (customers/orders/etc created by or
        // assigned to the employee, or other employees reporting to them) are detached first
        // by nulling the FK column, discovered dynamically from information_schema — so this
        // never needs a hardcoded list of every table that references users. Visit this URL
        // once in the browser to run it.
        Route::get('/purge-inactive-employees', function () {
            $summary = ['deleted' => 0, 'skipped_self' => 0, 'skipped' => [], 'rows' => []];
            $me = auth()->id();
            $dbName = \DB::getDatabaseName();

            // Discover every column in every table that has a FK pointing at users.id
            $refs = \DB::select("
                SELECT TABLE_NAME, COLUMN_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE REFERENCED_TABLE_SCHEMA = ?
                  AND REFERENCED_TABLE_NAME = 'users'
                  AND REFERENCED_COLUMN_NAME = 'id'
            ", [$dbName]);

            $employees = \App\Models\User::where('status', 'inactive')
                ->where('role', '!=', 'super_admin')
                ->get(['id', 'name', 'email', 'employee_code', 'status']);

            foreach ($employees as $emp) {
                if ($emp->id === $me) {
                    $summary['skipped_self']++;
                    continue;
                }

                \DB::beginTransaction();
                try {
                    foreach ($refs as $ref) {
                        $table = $ref->TABLE_NAME;
                        $col   = $ref->COLUMN_NAME;
                        if ($table === 'users' && $col === 'id') continue;
                        try {
                            // Prefer detaching (NULL) so the record no longer references this employee at all
                            \DB::table($table)->where($col, $emp->id)->update([$col => null]);
                        } catch (\Throwable $inner) {
                            // Column is NOT NULL (e.g. customers.created_by) — reassign to the
                            // currently logged-in admin instead so the employee can still be removed
                            \DB::table($table)->where($col, $emp->id)->update([$col => $me]);
                        }
                    }
                    $emp->delete();
                    \DB::commit();
                    $summary['rows'][] = ['id' => $emp->id, 'name' => $emp->name, 'email' => $emp->email, 'employee_code' => $emp->employee_code];
                    $summary['deleted']++;
                } catch (\Throwable $e) {
                    \DB::rollBack();
                    $summary['skipped'][] = ['id' => $emp->id, 'name' => $emp->name, 'reason' => $e->getMessage()];
                }
            }

            return response()->json($summary);
        });

        // One-time: assign a proper 92xxxxx employee code to specific existing employees
        // that don't have one yet (created before the auto-code system). Pass ?names=
        // as a comma-separated list of exact employee names. Admin-only.
        Route::get('/assign-employee-codes', function (\Illuminate\Http\Request $request) {
            $names = collect(explode(',', (string) $request->get('names', '')))
                ->map(fn($n) => trim($n))
                ->filter()
                ->values();

            $summary = ['assigned' => [], 'not_found' => [], 'already_had_code' => []];

            foreach ($names as $name) {
                $emp = \App\Models\User::where('name', $name)->whereNull('employee_code')->first();
                if (!$emp) {
                    $existing = \App\Models\User::where('name', $name)->first();
                    if ($existing && $existing->employee_code) {
                        $summary['already_had_code'][] = ['name' => $existing->name, 'employee_code' => $existing->employee_code];
                    } else {
                        $summary['not_found'][] = $name;
                    }
                    continue;
                }
                $emp->employee_code = \App\Models\User::generateEmployeeCode();
                $emp->save();
                $summary['assigned'][] = ['id' => $emp->id, 'name' => $emp->name, 'employee_code' => $emp->employee_code];
            }

            return response()->json($summary);
        });

        // Settings
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/branding', [SettingsController::class, 'updateBranding'])->name('settings.branding');
        Route::post('/settings/backup', [SettingsController::class, 'backup'])->name('settings.backup');
        Route::post('/settings/restore', [SettingsController::class, 'restore'])->name('settings.restore');

        // Audit Logs
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/audit-logs/export', [AuditLogController::class, 'export'])->name('audit-logs.export');
    });

// Invoices
    Route::get('/invoices/unbilled-trackings', [InvoiceController::class, 'unbilledTrackings'])->name('invoices.unbilled-trackings');
    Route::post('/invoices/bulk-delete', [InvoiceController::class, 'bulkDestroy'])->name('invoices.bulk-delete');
    Route::resource('invoices', InvoiceController::class);
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'exportPdf'])->name('invoices.pdf');
    Route::patch('/invoices/{invoice}/status', [InvoiceController::class, 'updateStatus'])->name('invoices.status');
    Route::post('/invoices/{invoice}/payment', [InvoiceController::class, 'addPayment'])->name('invoices.payment');
    Route::post('/invoices/{invoice}/toggle-recurring', [InvoiceController::class, 'toggleRecurring'])->name('invoices.toggle-recurring');
    Route::get('/invoices-recurring', [InvoiceController::class, 'recurringIndex'])->name('invoices.recurring');
    Route::get('/credit-notes', [InvoiceController::class, 'creditNotesIndex'])->name('credit-notes.index');
    Route::post('/credit-notes', [InvoiceController::class, 'creditNotesStore'])->name('credit-notes.store');
    Route::get('/invoice-settings', [InvoiceController::class, 'settingsIndex'])->name('invoices.settings');
    Route::get('/invoice-settings/sample', [InvoiceController::class, 'settingsDownloadSample'])->name('invoices.settings.sample');
    Route::put('/invoice-settings', [InvoiceController::class, 'settingsUpdate'])->name('invoices.settings.update');    

// Orders
    Route::resource('orders', OrderController::class);
    Route::get('/bulk-scan', [\App\Http\Controllers\BulkScanController::class, 'index'])->name('bulk-scan.index');
    Route::post('/bulk-scan/scan', [\App\Http\Controllers\BulkScanController::class, 'scan'])->name('bulk-scan.scan');
    Route::post('/bulk-scan/scan-batch', [\App\Http\Controllers\BulkScanController::class, 'scanBatch'])->name('bulk-scan.scan-batch');
    Route::patch('/orders/{order}/undo-status', [\App\Http\Controllers\OrderController::class, 'undoStatus'])->name('orders.undo-status');
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('/orders/{order}/items', [OrderController::class, 'addItem'])->name('orders.items.add');
    Route::patch('/orders/{order}/items/{item}/tracking', [OrderController::class, 'assignTracking'])->name('orders.items.tracking');
    Route::delete('/orders/{order}/items/{item}', [OrderController::class, 'removeItem'])->name('orders.items.remove');
    Route::post('/orders/{order}/payment', [OrderController::class, 'recordPayment'])->name('orders.payment');
    Route::get('/orders/{order}/generate-invoice', [OrderController::class, 'generateInvoice'])->name('orders.invoice');
    Route::get('/orders/{order}/china-receive', [OrderController::class, 'chinaReceiveForm'])->name('orders.china.form');
    Route::post('/orders/{order}/china-receive', [OrderController::class, 'chinaReceiveConfirm'])->name('orders.china.confirm');
// CRM Tickets
    Route::get('/mobile', [\App\Http\Controllers\MobileController::class, 'dashboard'])->name('mobile.dashboard');
    Route::get('/mobile/new-order', [\App\Http\Controllers\MobileController::class, 'newOrder'])->name('mobile.new-order');
    Route::get('/mobile/officeboy', [\App\Http\Controllers\MobileController::class, 'officeBoyDashboard'])->name('mobile.officeboy');
    Route::get('/mobile/orders', [\App\Http\Controllers\MobileController::class, 'orders'])->name('mobile.orders');
    Route::get('/mobile/track', [\App\Http\Controllers\MobileController::class, 'track'])->name('mobile.track');
    Route::prefix('sea')->name('sea.')->group(function() {
        Route::get('/',        [\App\Http\Controllers\SeaOrderController::class, 'index'])->name('index');
        Route::get('/create',  [\App\Http\Controllers\SeaOrderController::class, 'create'])->name('create');
        Route::post('/',       [\App\Http\Controllers\SeaOrderController::class, 'store'])->name('store');
        Route::get('/{sea}',   [\App\Http\Controllers\SeaOrderController::class, 'show'])->name('show');
        Route::patch('/{sea}/status', [\App\Http\Controllers\SeaOrderController::class, 'updateStatus'])->name('status');
        Route::get('/{sea}/edit',     [\App\Http\Controllers\SeaOrderController::class, 'edit'])->name('edit');
        Route::get('/{sea}/recalc-totals', [\App\Http\Controllers\SeaOrderController::class, 'recalcTotals'])->name('recalc-totals');
        Route::put('/{sea}',          [\App\Http\Controllers\SeaOrderController::class, 'update'])->name('update');
        Route::delete('/{sea}',       [\App\Http\Controllers\SeaOrderController::class, 'destroy'])->name('destroy');
        Route::patch('/{sea}/undo',   [\App\Http\Controllers\SeaOrderController::class, 'undoStatus'])->name('undo');
    });
    // Operations
    Route::prefix('operations')->name('operations.')->group(function() {
        Route::get('/scanner',                   [\App\Http\Controllers\ScannerController::class, 'index'])->name('scanner');
        Route::post('/scanner/lookup',            [\App\Http\Controllers\ScannerController::class, 'lookup'])->name('scanner.lookup');
        Route::post('/scanner/lookup-container',  [\App\Http\Controllers\ScannerController::class, 'lookupContainer'])->name('scanner.lookup-container');
    });
    // Containers
    Route::prefix('containers')->name('containers.')->group(function() {
        Route::get('/',                [\App\Http\Controllers\ContainerController::class, 'index'])->name('index');
        Route::get('/inbound-orders',  [\App\Http\Controllers\ContainerController::class, 'inboundOrders'])->name('inbound-orders');
        Route::post('/update-details', [\App\Http\Controllers\ContainerController::class, 'updateDetails'])->name('update-details');
        Route::post('/advance-status', [\App\Http\Controllers\ContainerController::class, 'advanceStatus'])->name('advance-status');
        Route::post('/undo-status', [\App\Http\Controllers\ContainerController::class, 'undoStatus'])->name('undo-status');
        Route::post('/delete', [\App\Http\Controllers\ContainerController::class, 'deleteContainer'])->name('delete');
    });
    // Exports
    Route::get('/export/air/pdf',   [\App\Http\Controllers\ExportController::class, 'airPdf'])->name('export.air.pdf');
    Route::get('/export/air/excel', [\App\Http\Controllers\ExportController::class, 'airExcel'])->name('export.air.excel');
    Route::get('/export/sea/pdf',   [\App\Http\Controllers\ExportController::class, 'seaPdf'])->name('export.sea.pdf');
    Route::get('/export/sea/excel', [\App\Http\Controllers\ExportController::class, 'seaExcel'])->name('export.sea.excel');
    Route::get('/export/containers/pdf',   [\App\Http\Controllers\ExportController::class, 'containersPdf'])->name('export.containers.pdf');
    Route::get('/export/containers/excel', [\App\Http\Controllers\ExportController::class, 'containersExcel'])->name('export.containers.excel');
    Route::get('/export/queries/{type}/pdf', [\App\Http\Controllers\ExportController::class, 'queriesPdf'])->name('export.queries.pdf')->where('type','air|sea');
    Route::get('/export/queries/{type}/excel', [\App\Http\Controllers\ExportController::class, 'queriesExcel'])->name('export.queries.excel')->where('type','air|sea');
    Route::get('/export/complaints/pdf', [\App\Http\Controllers\ExportController::class, 'complaintsPdf'])->name('export.complaints.pdf');
    Route::get('/export/complaints/excel', [\App\Http\Controllers\ExportController::class, 'complaintsExcel'])->name('export.complaints.excel');

    Route::prefix('expenses')->name('expenses.')->group(function() {
        Route::get('/',         [\App\Http\Controllers\ExpenseController::class, 'index'])->name('index');
        Route::get('/create',   [\App\Http\Controllers\ExpenseController::class, 'create'])->name('create');
        Route::post('/',        [\App\Http\Controllers\ExpenseController::class, 'store'])->name('store');
        Route::get('/{expense}/edit',   [\App\Http\Controllers\ExpenseController::class, 'edit'])->name('edit');
        Route::put('/{expense}',        [\App\Http\Controllers\ExpenseController::class, 'update'])->name('update');
        Route::delete('/{expense}',     [\App\Http\Controllers\ExpenseController::class, 'destroy'])->name('destroy');
        Route::patch('/{expense}/approve', [\App\Http\Controllers\ExpenseController::class, 'approve'])->name('approve');
        Route::patch('/{expense}/reject',  [\App\Http\Controllers\ExpenseController::class, 'reject'])->name('reject');
        Route::post('/{expense}/toggle-recurring', [\App\Http\Controllers\ExpenseController::class, 'toggleRecurring'])->name('toggle-recurring');

        Route::get('/budgets/list',   [\App\Http\Controllers\ExpenseController::class, 'budgets'])->name('budgets');
        Route::post('/budgets',       [\App\Http\Controllers\ExpenseController::class, 'storeBudget'])->name('budgets.store');
        Route::get('/cash-flow/view', [\App\Http\Controllers\ExpenseController::class, 'cashFlow'])->name('cash-flow');

        Route::get('/advances/list',  [\App\Http\Controllers\ExpenseController::class, 'advances'])->name('advances');
        Route::post('/advances',      [\App\Http\Controllers\ExpenseController::class, 'storeAdvance'])->name('advances.store');
        Route::delete('/advances/{advance}', [\App\Http\Controllers\ExpenseController::class, 'destroyAdvance'])->name('advances.destroy');
    });
    Route::prefix('queries')->name('queries.')->group(function() {
        Route::post('/batch-assign', [\App\Http\Controllers\QueryController::class, 'batchAssign'])->name('batch-assign');
        Route::get('/{type}',         [\App\Http\Controllers\QueryController::class, 'index'])->name('index')->where('type','air|sea');
        Route::get('/{type}/create',  [\App\Http\Controllers\QueryController::class, 'create'])->name('create')->where('type','air|sea');
        Route::post('/{type}',        [\App\Http\Controllers\QueryController::class, 'store'])->name('store')->where('type','air|sea');
        Route::get('/show/{query}',   [\App\Http\Controllers\QueryController::class, 'show'])->name('show');
        Route::patch('/{query}/status', [\App\Http\Controllers\QueryController::class, 'updateStatus'])->name('status');
        Route::delete('/{query}',     [\App\Http\Controllers\QueryController::class, 'destroy'])->name('destroy');
    });
    Route::middleware('admin')->prefix('branches')->name('branches.')->group(function() {
        Route::get('/',          [\App\Http\Controllers\BranchController::class, 'index'])->name('index');
        Route::post('/',         [\App\Http\Controllers\BranchController::class, 'store'])->name('store');
        Route::get('/{branch}',  [\App\Http\Controllers\BranchController::class, 'show'])->name('show');
        Route::get('/{branch}/export/pdf', [\App\Http\Controllers\BranchController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/{branch}/export/excel', [\App\Http\Controllers\BranchController::class, 'exportExcel'])->name('export.excel');
        Route::get('/{branch}/edit', [\App\Http\Controllers\BranchController::class, 'edit'])->name('edit');
        Route::put('/{branch}',  [\App\Http\Controllers\BranchController::class, 'update'])->name('update');
        Route::patch('/{branch}/toggle', [\App\Http\Controllers\BranchController::class, 'toggleStatus'])->name('toggle');
        Route::delete('/{branch}', [\App\Http\Controllers\BranchController::class, 'destroy'])->name('destroy');
    });
    Route::prefix('lead-import')->name('lead-import.')->group(function() {
        Route::get('/',        [\App\Http\Controllers\LeadImportController::class, 'index'])->name('index');
        Route::post('/settings', [\App\Http\Controllers\LeadImportController::class, 'saveSettings'])->name('settings');
        Route::post('/sync',   [\App\Http\Controllers\LeadImportController::class, 'sync'])->name('sync');
        Route::post('/backfill', [\App\Http\Controllers\LeadImportController::class, 'backfillWeights'])->name('backfill');
        Route::post('/backfill', [\App\Http\Controllers\LeadImportController::class, 'backfillWeights'])->name('backfill');
    });

    Route::get('/customer-lookup', [\App\Http\Controllers\CustomerLookupController::class, 'index'])->name('customer-lookup.index');
    Route::post('/customer-lookup', [\App\Http\Controllers\CustomerLookupController::class, 'search'])->name('customer-lookup.search');

    Route::get('/tracking', [\App\Http\Controllers\TrackingController::class, 'index'])->name('tracking.index');
    Route::post('/tracking', [\App\Http\Controllers\TrackingController::class, 'search'])->name('tracking.search');
    Route::get('/tracking/{order}/pdf', [\App\Http\Controllers\TrackingController::class, 'exportPdf'])->name('tracking.export-pdf');

    Route::prefix('complaints')->name('complaints.')->group(function() {
        Route::get('/',        [\App\Http\Controllers\ComplaintController::class, 'index'])->name('index');
        Route::get('/create',  [\App\Http\Controllers\ComplaintController::class, 'create'])->name('create');
        Route::post('/',       [\App\Http\Controllers\ComplaintController::class, 'store'])->name('store');
        Route::get('/{complaint}',   [\App\Http\Controllers\ComplaintController::class, 'show'])->name('show');
        Route::patch('/{complaint}/status', [\App\Http\Controllers\ComplaintController::class, 'updateStatus'])->name('status');
        Route::delete('/{complaint}', [\App\Http\Controllers\ComplaintController::class, 'destroy'])->name('destroy');
    });
    Route::get('/alerts', [\App\Http\Controllers\AlertsController::class, 'index'])->name('alerts.index');
    Route::get('/alerts/count', [\App\Http\Controllers\AlertsController::class, 'count'])->name('alerts.count');
    Route::prefix('lead-import')->name('lead-import.')->group(function() {
        Route::get('/',        [\App\Http\Controllers\LeadImportController::class, 'index'])->name('index');
        Route::post('/settings', [\App\Http\Controllers\LeadImportController::class, 'saveSettings'])->name('settings');
        Route::post('/sync',   [\App\Http\Controllers\LeadImportController::class, 'sync'])->name('sync');
        Route::post('/backfill', [\App\Http\Controllers\LeadImportController::class, 'backfillWeights'])->name('backfill');
        Route::post('/backfill', [\App\Http\Controllers\LeadImportController::class, 'backfillWeights'])->name('backfill');
    });

    Route::get('/customer-lookup', [\App\Http\Controllers\CustomerLookupController::class, 'index'])->name('customer-lookup.index');
    Route::post('/customer-lookup', [\App\Http\Controllers\CustomerLookupController::class, 'search'])->name('customer-lookup.search');

    Route::get('/sales-performance', [\App\Http\Controllers\SalesReportController::class, 'index'])->name('sales.performance');
    Route::resource('crm-tickets', CrmTicketController::class)->only(['index','create','store','show']);
    Route::prefix('sea-costing')->name('sea-costing.')->group(function () {
        Route::get('/', [\App\Http\Controllers\SeaCostingController::class, 'index'])->name('index');
        Route::get('/lookup', [\App\Http\Controllers\SeaCostingController::class, 'lookup'])->name('lookup');
        Route::get('/workspace', [\App\Http\Controllers\SeaCostingController::class, 'workspace'])->name('workspace');
        Route::get('/create', [\App\Http\Controllers\SeaCostingController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\SeaCostingController::class, 'store'])->name('store');
        Route::get('/{seaCosting}', [\App\Http\Controllers\SeaCostingController::class, 'show'])->name('show');
        Route::post('/{seaCosting}/save-costing', [\App\Http\Controllers\SeaCostingController::class, 'saveCosting'])->name('save-costing');
        Route::post('/{seaCosting}/mark-info-incomplete', [\App\Http\Controllers\SeaCostingController::class, 'markInfoIncomplete'])->name('mark-info-incomplete');
        Route::post('/{seaCosting}/resubmit', [\App\Http\Controllers\SeaCostingController::class, 'resubmit'])->name('resubmit');
        Route::post('/{seaCosting}/mark-ready-to-give', [\App\Http\Controllers\SeaCostingController::class, 'markReadyToGive'])->name('mark-ready-to-give');
        Route::post('/{seaCosting}/convert', [\App\Http\Controllers\SeaCostingController::class, 'convert'])->name('convert');
        Route::get('/{seaCosting}/pdf', [\App\Http\Controllers\SeaCostingController::class, 'pdf'])->name('pdf');
    });

    Route::prefix('emails')->name('emails.')->group(function () {
        Route::get('/', [\App\Http\Controllers\EmailController::class, 'index'])->name('index');
        Route::get('/export', [\App\Http\Controllers\EmailController::class, 'export'])->name('export');
        Route::get('/settings', [\App\Http\Controllers\EmailController::class, 'settings'])->name('settings');
        Route::post('/settings', [\App\Http\Controllers\EmailController::class, 'updateSettings'])->name('settings.update');
        Route::post('/settings/{setting}/toggle', [\App\Http\Controllers\EmailController::class, 'toggleSetting'])->name('settings.toggle');
        Route::post('/settings/{setting}/reset', [\App\Http\Controllers\EmailController::class, 'resetSetting'])->name('settings.reset');
        Route::post('/logo', [\App\Http\Controllers\EmailController::class, 'updateLogo'])->name('logo');
    });
    Route::prefix('whatsapp')->name('whatsapp.')->group(function () {
        Route::get('/', [\App\Http\Controllers\WhatsAppInboxController::class, 'index'])->name('index');
        Route::get('/analytics', [\App\Http\Controllers\WhatsAppInboxController::class, 'analytics'])->name('analytics');
        Route::get('/settings', [\App\Http\Controllers\WhatsAppInboxController::class, 'settings'])->name('settings');
        Route::post('/settings', [\App\Http\Controllers\WhatsAppInboxController::class, 'updateSettings'])->name('settings.update');
        Route::get('/canned-replies', [\App\Http\Controllers\WhatsAppInboxController::class, 'cannedReplies'])->name('canned-replies');
        Route::post('/canned-replies', [\App\Http\Controllers\WhatsAppInboxController::class, 'storeCannedReply'])->name('canned-replies.store');
        Route::delete('/canned-replies/{cannedReply}', [\App\Http\Controllers\WhatsAppInboxController::class, 'deleteCannedReply'])->name('canned-replies.delete');
        Route::post('/tags', [\App\Http\Controllers\WhatsAppInboxController::class, 'storeTag'])->name('tags.store');
        Route::post('/{conversation}/send', [\App\Http\Controllers\WhatsAppInboxController::class, 'send'])->name('send');
        Route::post('/{conversation}/assign', [\App\Http\Controllers\WhatsAppInboxController::class, 'assign'])->name('assign');
        Route::post('/{conversation}/status', [\App\Http\Controllers\WhatsAppInboxController::class, 'updateStatus'])->name('status');
        Route::post('/{conversation}/link-customer', [\App\Http\Controllers\WhatsAppInboxController::class, 'linkCustomer'])->name('link-customer');
        Route::post('/{conversation}/tag', [\App\Http\Controllers\WhatsAppInboxController::class, 'toggleTag'])->name('toggle-tag');
        Route::post('/{conversation}/note', [\App\Http\Controllers\WhatsAppInboxController::class, 'addNote'])->name('add-note');
    });
    Route::post('/crm-tickets/{crmTicket}/reply', [CrmTicketController::class, 'reply'])->name('crm-tickets.reply');
    Route::post('/crm-tickets/{crmTicket}/assign', [CrmTicketController::class, 'assign'])->name('crm-tickets.assign');
    Route::post('/crm-tickets/{crmTicket}/status', [CrmTicketController::class, 'updateStatus'])->name('crm-tickets.status');
    Route::post('/crm-tickets/{crmTicket}/escalate', [CrmTicketController::class, 'escalate'])->name('crm-tickets.escalate');
    Route::post('/crm-tickets/{crmTicket}/merge', [CrmTicketController::class, 'merge'])->name('crm-tickets.merge');
    Route::post('/crm-tickets/{crmTicket}/rate', [CrmTicketController::class, 'rate'])->name('crm-tickets.rate');
    Route::post('/crm-tickets/{crmTicket}/tasks', [CrmTicketController::class, 'addTask'])->name('crm-tickets.tasks.add');
    Route::post('/crm-ticket-tasks/{task}/toggle', [CrmTicketController::class, 'toggleTask'])->name('crm-tickets.tasks.toggle');
// Profile
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
    Route::post('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/password', [AuthController::class, 'updatePassword'])->name('profile.password');
});
