<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\CollectorController;
use App\Http\Controllers\AjaxController;
use App\Http\Controllers\Auth\MemberOtpController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\BulkSmsController;
use App\Http\Controllers\DraftController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MissingFlatController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PermissionsController;
use App\Http\Controllers\PlotController;
use App\Http\Controllers\PlotAndUnitController;
use App\Http\Controllers\PlotTypeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoadController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserPermissionController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes();
Route::get('/', function () {
    if (auth()->check()) {
        return auth()->user()->role === 'member'
            ? redirect()->route('member.mypayment')
            : redirect()->route('admin.home');
    }
    return redirect()->route('member.otp.phone');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/clear-cache', function () {
        Artisan::call('optimize:clear');
        Artisan::call('cache:clear');
        Artisan::call('view:clear');

        return 'Cache, optimized files and views cleared successfully.';
    });

    Route::get('/testsms', function () {
        $payload = [
            'apikey' => config('services.sms.apikey'),
            'secretkey' => config('services.sms.secretkey'),
            'callerID' => 'Uttara KS3',
            'toUser' => '8801760440622',
            'messageContent' => 'test message',
        ];

        if (!$payload['apikey'] || !$payload['secretkey']) {
            return response()->json(['message' => 'Test SMS API credentials are missing.'], 500);
        }

        $ch = curl_init('https://sms.covex.com.bd:2765/sendtext');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
        ]);

        $body = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false) {
            return response()->json([
                'http_status' => $httpStatus,
                'error' => $curlError,
            ], 502);
        }

        return response()->json([
            'http_status' => $httpStatus,
            'response' => json_decode($body, true) ?? $body,
        ], $httpStatus >= 200 && $httpStatus < 300 ? 200 : 502);
    });
});

Route::get('/smsbalance', function () {
    abort_unless(auth()->check() && auth()->user()->role === 'admin', 403);

    $apiKey = config('services.sms.apikey');
    $secretKey = config('services.sms.secretkey');

    if (!$apiKey || !$secretKey) {
        return response()->json(['message' => 'SMS balance API credentials are missing.'], 500);
    }

    $ch = curl_init('https://sms.covex.com.bd:2765/api/v3/balance');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'apikey' => $apiKey,
            'secretkey' => $secretKey,
            'clienttransid' => '123456',
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);

    $body = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false) {
        return response()->json([
            'http_status' => $httpStatus,
            'error' => $curlError,
        ], 502);
    }

    return response()->json(
        json_decode($body, true) ?? ['response' => $body],
        $httpStatus >= 200 && $httpStatus < 300 ? 200 : 502
    );
});

Route::middleware('guest')->name('member.')->group(function () {
    Route::get('/member-login', [MemberOtpController::class, 'showPhoneForm'])->name('otp.phone');
    Route::post('/member-login/send-otp', [MemberOtpController::class, 'sendOtp'])->name('otp.send');
    Route::get('/member-login/verify', [MemberOtpController::class, 'showVerifyForm'])->name('otp.verify.form');
    Route::post('/member-login/resend-otp', [MemberOtpController::class, 'resendOtp'])->name('otp.resend');
    Route::post('/member-login/verify', [MemberOtpController::class, 'verifyOtp'])->name('otp.verify');
});

Route::middleware('auth')->prefix('member')->as('member.')->group(function () {
    // Members
    Route::controller(MemberController::class)->group(function () {
        Route::get('my-payments', 'myPayments')->name('mypayment');
        Route::get('/receipt/{id}', 'receipt')->name('receipt');
        Route::get('pay-dues', 'Pay')->name('pay');
        Route::get('payment-report', 'paymentReport')->name('paymentreport');
    });
});

Route::middleware(['auth', 'role:admin,collector'])->prefix('admin')->as('admin.')->group(function () {

    Route::view('user-manual', 'admin.user_manual.index')->name('user-manual');

    // Dashboard
    Route::controller(HomeController::class)->group(function () {
        Route::get('dashboard', 'index')->name('home');
        Route::get('notifications', 'notifications')->name('notifications');
        Route::get('notifications/all', 'allNotifications')->name('notifications.all');
        Route::post('notifications/read', 'markNotificationRead')->name('notifications.read');
        Route::get('profile', 'profile')->name('profile');
        Route::put('update-password', 'updatePassword')->name('password.update');
        Route::put('profile', 'updateProfile')->name('profile.update');
    });

    // Ajax Routes
    Route::controller(AjaxController::class)->prefix('ajax')->name('ajax.')->group(function () {
        Route::get('/member-details/{id}', 'memberdetails')->name('memberdetails');
    });

    // Permissions
    Route::controller(PermissionsController::class)->prefix('permissions')->name('permissions.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('store', 'store')->name('store');
        Route::get('{id}/edit', 'edit')->name('edit');
        Route::put('{id}', 'update')->name('update');
        Route::delete('{id}/destroy', 'destroy')->name('destroy');
        Route::post('reorder', 'reorder')->name('reorder');
    });

    // Activities
    Route::controller(ActivityController::class)->prefix('activities')->name('activities.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('store', 'store')->name('store');
        Route::get('{id}/edit', 'edit')->name('edit');
        Route::put('{id}', 'update')->name('update');
        Route::delete('{id}/destroy', 'destroy')->name('destroy');
    });

    // Roads
    Route::controller(RoadController::class)->prefix('roads')->name('roads.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('store', 'store')->name('store');
        Route::get('{id}/edit', 'edit')->name('edit');
        Route::get('{id}', 'show')->name('show');
        Route::put('{id}', 'update')->name('update');
        Route::delete('{id}/destroy', 'destroy')->name('destroy');
    });

    // Roles
    Route::controller(RoleController::class)->prefix('roles')->name('roles.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('store', 'store')->name('store');
        Route::get('{id}/edit', 'edit')->name('edit');
        Route::put('{id}', 'update')->name('update');
        Route::delete('{id}/destroy', 'destroy')->name('destroy');
    });

    // Users
    Route::controller(UserController::class)->prefix('users')->name('users.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('store', 'store')->name('store');
        Route::get('{id}/edit', 'edit')->name('edit');
        Route::put('{id}', 'update')->name('update');
        Route::delete('{id}/destroy', 'destroy')->name('destroy');
    });

    // Role Permissions
    Route::controller(RolePermissionController::class)->prefix('role-permissions')->name('role-permissions.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'update')->name('update');
        Route::get('get', 'getRolePermissions')->name('get');
    });

    // User Permissions
    Route::controller(UserPermissionController::class)->prefix('user-permissions')->name('user-permissions.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('get', 'getUserPermissions')->name('get');
        Route::post('update', 'update')->name('update');
    });

    // Plot and Units
    Route::controller(MissingFlatController::class)->prefix('missing-flats')->name('missing-flats.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{plot}/edit', 'edit')->name('edit');
        Route::put('{plot}', 'update')->name('update');
    });

    Route::middleware(['role:admin'])->controller(PlotController::class)->prefix('plots')->name('plots.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{plot}', 'show')->name('show');
    });

    Route::controller(PlotAndUnitController::class)->prefix('plot-and-units')->name('plot-and-units.')->group(function () {

        Route::get('bulk-upload', 'bulkUpload')->name('bulk-upload');
        Route::post('bulk-upload', 'bulkUploadStore')->name('bulk-upload.store');
        Route::get('bulk-upload/progress', 'getBulkUploadProgress')->name('bulk-upload.progress');

        Route::get('/', 'index')->name('index');
        Route::get('create', 'create')->name('create');
        Route::post('store', 'store')->name('store');
        Route::get('{id}', 'show')->name('show');
        Route::get('{id}/edit', 'edit')->name('edit');
        Route::put('{id}', 'update')->name('update');
        Route::delete('{id}/destroy', 'destroy')->name('destroy');
    });

    // Plote Types
    Route::controller(PlotTypeController::class)->prefix('plot-type')->name('plot_type.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('store', 'store')->name('store');
        Route::get('{id}/edit', 'edit')->name('edit');
        Route::put('{id}', 'update')->name('update');
        Route::patch('change-status/{id}', 'changeStatus')->name('change.status');
        Route::delete('{id}/destroy', 'destroy')->name('destroy');
    });

    // SMS Managements
    Route::controller(BulkSmsController::class)->prefix('bulksms')->name('bulksms.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/store', 'store')->name('store');
        Route::get('/sms-history', 'SMSHistory')->name('smshistory');
    });

    // Draft Managements
    Route::controller(DraftController::class)->prefix('draft')->name('draft.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/store', 'store')->name('store');
        Route::get('/{id}/edit', 'edit')->name('edit');
        Route::put('/{id}', 'update')->name('update');
        Route::delete('/{id}/destroy', 'destroy')->name('destroy');
    });

    // Collectors
    Route::controller(CollectorController::class)->prefix('collectors')->name('collectors.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}/payment-history', 'paymentHistory')->name('payment-history');
        Route::put('{id}', 'update')->name('update');
        Route::patch('change-status/{id}', 'changeStatus')->name('change.status');
        Route::get('assign-road/{id}', 'assignRoad')->name('assign.road');
        Route::put('assign-road/{id}', 'updateRoad')->name('update.road');
        Route::delete('{id}/destroy', 'destroy')->name('destroy');
    });

    // Report Managements
    Route::controller(ReportController::class)->prefix('report')->name('report.')->group(function () {
        Route::get('/plot-management', 'plotManagement')->name('plotmanagement');
        Route::get('/bill-collections', 'billCollections')->name('billcollections');
        Route::get('/due-defaulters', 'dueDefaulters')->name('dues');
        Route::get('/road-summary', 'roadSummary')->name('roadsummary');
        Route::get('/bulk-sms', 'bulkSms')->name('bulksms');
    });

    // Settings
    Route::controller(SettingController::class)->prefix('settings')->name('settings.')->group(function () {
        Route::get('edit', 'edit')->name('edit');
        Route::put('basic-update', 'basicUpdate')->name('basic.update');
        Route::put('email-update', 'emailUpdate')->name('email.update');
        Route::put('password-update', 'passwordUpdate')->name('password.update');
    });

    // Billing Engine Routes
    Route::controller(BillController::class)->prefix('bills')->name('bills.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('generate', 'generate')->name('generate');
        Route::post('send-messages', 'sendMessage')->name('send.messages');
        Route::post('{bill}/pay', 'pay')->name('pay');
    });

    Route::get('/collections', [PaymentController::class, 'index'])->name('payments.index');
});

Route::group(['middleware' => ['auth']], function () {
    // Payment Routes for bKash
    Route::get('/bkash/payment', [App\Http\Controllers\BkashTokenizePaymentController::class, 'index']);
    Route::get('/bkash/create-payment', [App\Http\Controllers\BkashTokenizePaymentController::class, 'createPayment'])->name('bkash-create-payment');
    Route::get('/bkash/callback', [App\Http\Controllers\BkashTokenizePaymentController::class, 'callBack'])->name('bkash-callBack');

    // Admin-only bKash search and refund routes
    Route::middleware(['role:admin'])->group(function () {
        Route::get('/bkash/search/{trxID}', [App\Http\Controllers\BkashTokenizePaymentController::class, 'searchTnx'])->name('bkash-serach');
        Route::get('/bkash/refund', [App\Http\Controllers\BkashTokenizePaymentController::class, 'refund'])->name('bkash-refund');
        Route::get('/bkash/refund/status', [App\Http\Controllers\BkashTokenizePaymentController::class, 'refundStatus'])->name('bkash-refund-status');
    });
});
