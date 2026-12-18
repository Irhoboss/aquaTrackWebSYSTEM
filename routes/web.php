<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContainerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LiveRefreshController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderManagementController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\SupportChatController;
use App\Http\Controllers\UserController;
use App\Models\Product;
use App\Models\Reading;
use App\Support\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/privacy-policy', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/terms-of-service', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/refund-policy', [LegalController::class, 'refunds'])->name('legal.refunds');
Route::get('/cookie-policy', [LegalController::class, 'cookies'])->name('legal.cookies');
Route::get('/contact', fn () => redirect()->to(route('home').'#contact'))->name('contact');
Route::get('/live/version', [LiveRefreshController::class, 'systemVersion'])->name('system.live.version');

// I-serve ang profile photos mula sa Laravel storage kahit walang public/storage symlink sa hosting.
Route::get('/profile-photo/{filename}', function (string $filename) {
    abort_unless(preg_match('/^[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$/i', $filename), 404);

    $path = 'avatars/'.$filename;
    abort_unless(Storage::disk('public')->exists($path), 404);

    return Storage::disk('public')->response($path, null, [
        'Cache-Control' => 'private, max-age=3600',
    ]);
})->middleware(['auth', 'active'])->name('profile.avatar');

Route::get('/', function () {
    // Kapag naka-sign in, ibalik sila sa workspace ng role nila kahit bumalik sa home gamit ang browser history.
    // Sa landing page lang makakarating pagkatapos mag-logout gamit ang POST /logout.
    if ($user = request()->user()) {
        $destination = match ($user->role) {
            'customer' => 'store.index',
            'driver' => 'driver.dashboard',
            'manager' => 'monitoring.index',
            'admin', 'owner', 'staff' => 'dashboard',
            default => null,
        };

        if ($destination) {
            return redirect()->route($destination);
        }
    }

    $products = Product::query()
        ->where('is_active', true)
        ->orderBy('name')
        ->take(4)
        ->get();

    $latestReading = Reading::query()->latest('measured_at')->first();
    $phMin = (float) Setting::get('ph_min');
    $phMax = (float) Setting::get('ph_max');
    $customerFeedback = DB::table('feedback')
        ->join('users', 'users.id', '=', 'feedback.user_id')
        ->whereNotNull('feedback.comment')
        ->where('feedback.comment', '!=', '')
        ->where('feedback.rating', '>=', 4)
        ->latest('feedback.created_at')
        ->limit(3)
        ->get(['feedback.rating', 'feedback.comment', 'users.name']);

    return view('landing', compact('products', 'latestReading', 'phMin', 'phMax', 'customerFeedback'));
})->name('home');

Route::middleware('guest')->group(function () {
    // Para sa guest lang ang login at registration; naka-sign in na? Sa workspace na dapat dumiretso.
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/auth/google/redirect', [AuthController::class, 'redirectToGoogle'])->name('google.redirect');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('google.callback');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendReset'])->middleware('throttle:account-registration')->name('password.email');
    Route::get('/forgot-password/verify', [AuthController::class, 'showResetOtp'])->name('password.otp.form');
    Route::post('/forgot-password/verify', [AuthController::class, 'verifyPasswordReset'])->name('password.otp.verify');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:account-registration')->name('register.store');
    Route::get('/register/verify', [AuthController::class, 'showRegistrationVerification'])->name('register.verify');
    Route::post('/register/verify', [AuthController::class, 'verifyRegistration'])->middleware('throttle:account-registration')->name('register.verify.submit');
    Route::post('/register/verify/resend', [AuthController::class, 'resendRegistrationVerification'])->middleware('throttle:account-registration')->name('register.verify.resend');
});

Route::middleware(['auth', 'active'])->group(function () {
    // Kailangan naka-sign in at active ang account; chine-check pa rin bawat route ayon sa role.
    Route::get('/live/{section}/version', [LiveRefreshController::class, 'version'])
        ->whereIn('section', ['orders', 'alerts', 'containers'])
        ->name('live.version');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::middleware('can:products.manage')->prefix('products/manage')->name('products.')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::get('/create', [ProductController::class, 'create'])->name('create');
        Route::post('/', [ProductController::class, 'store'])->name('store');
        Route::get('/{product}/edit', [ProductController::class, 'edit'])->name('edit');
        Route::put('/{product}', [ProductController::class, 'update'])->name('update');
    });
    Route::get('/shop', [StorefrontController::class, 'index'])->middleware('can:shop.view')->name('store.index');
    Route::middleware('can:shop.view')->group(function () {
        Route::get('/cart', [StorefrontController::class, 'cart'])->name('cart.index');
        Route::post('/cart/{product}', [StorefrontController::class, 'addToCart'])->name('cart.add');
        Route::patch('/cart/{product}', [StorefrontController::class, 'updateCart'])->name('cart.update');
        Route::delete('/cart/{product}', [StorefrontController::class, 'removeFromCart'])->name('cart.remove');
        Route::get('/checkout', [StorefrontController::class, 'checkout'])->name('checkout.index');
        Route::post('/checkout', [StorefrontController::class, 'placeOrder'])->middleware('throttle:order-placement')->name('checkout.store');
        Route::get('/my-orders', [StorefrontController::class, 'orders'])->name('orders.index');
        Route::get('/my-orders/{order}/receipt', [StorefrontController::class, 'receipt'])->name('orders.receipt');
        Route::get('/my-orders/{order}', [StorefrontController::class, 'showOrder'])->name('orders.show');
    });
    Route::get('/support-chat', [SupportChatController::class, 'index'])->name('support-chat.index');
    Route::get('/support-chat/updates', [SupportChatController::class, 'updates'])->name('support-chat.updates');
    Route::post('/support-chat', [SupportChatController::class, 'store'])->name('support-chat.store');

    Route::middleware('can:driver.access')->prefix('driver')->name('driver.')->group(function () {
        Route::get('/', [DriverController::class, 'index'])->name('dashboard');
        Route::get('/scan', [DriverController::class, 'scan'])->name('scan');
        Route::get('/orders/{order}/receipt', [DriverController::class, 'receipt'])->name('orders.receipt');
        Route::post('/scan/order', [DriverController::class, 'updateOrder'])->name('scan.order');
        Route::post('/scan/container', [DriverController::class, 'updateContainer'])->name('scan.container');
    });

    Route::middleware('can:orders.manage')->prefix('orders/manage')->name('operations.orders.')->group(function () {
        Route::get('/', [OrderManagementController::class, 'index'])->name('index');
        Route::get('/{order}/receipt', [StorefrontController::class, 'staffReceipt'])->name('receipt');
        Route::patch('/{order}/status', [OrderManagementController::class, 'update'])->name('status');
    });
    Route::middleware('can:orders.assign_driver')->patch('/orders/manage/{order}/rider', [OrderManagementController::class, 'assignRider'])->name('operations.orders.rider');

    // Profile routes na available sa lahat ng naka-sign in.
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/duty', [ProfileController::class, 'updateDuty'])->name('profile.duty.update');
    Route::put('/profile/delivery-address', [ProfileController::class, 'saveDeliveryAddress'])->name('profile.delivery-address.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::post('/profile/password/otp/verify', [ProfileController::class, 'verifyPasswordOtp'])->name('profile.password.otp.verify');
    Route::post('/profile/password/otp/resend', [ProfileController::class, 'resendPasswordOtp'])->name('profile.password.otp.resend');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.remove');
    Route::delete('/profile/account', [ProfileController::class, 'destroyAccount'])
        ->middleware('throttle:account-deletion')
        ->name('profile.account.destroy');

    // Pagtingin at pag-update ng notifications ng kasalukuyang user.
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readall');
    Route::get('/notifications/summary', [NotificationController::class, 'summary'])->name('notifications.summary');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // Dashboard access para sa admin, owner, manager, at staff.
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/stats', [DashboardController::class, 'stats'])
        ->middleware('can:dashboard.view')
        ->name('dashboard.stats');

    // Live readings at history ng pH sensor.
    Route::middleware('can:monitoring.view')->group(function () {
        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
        Route::get('/monitoring/live', [MonitoringController::class, 'live'])->name('monitoring.live');
        Route::get('/readings', [MonitoringController::class, 'history'])->name('readings.index');
        Route::get('/readings/export', [MonitoringController::class, 'export'])->name('readings.export');
        Route::get('/readings/print', [MonitoringController::class, 'print'])->name('readings.print');
        Route::get('/readings/{reading}', [MonitoringController::class, 'show'])->name('readings.show');
    });

    // Pagtingin at pag-handle ng alerts ayon sa role permissions.
    Route::middleware('can:alerts.view')->get('/alerts', [AlertController::class, 'index'])->name('alerts.index');
    Route::middleware('can:alerts.manage')->group(function () {
        Route::post('/alerts/{alert}/acknowledge', [AlertController::class, 'acknowledge'])->name('alerts.acknowledge');
        Route::post('/alerts/{alert}/resolve', [AlertController::class, 'resolve'])->name('alerts.resolve');
    });

    // Container records, inspections, at replacement tracking.
    Route::middleware('can:containers.view')->group(function () {
        Route::get('/containers', [ContainerController::class, 'index'])->name('containers.index');
        Route::get('/containers-export', [ContainerController::class, 'export'])->name('containers.export');
    });
    Route::middleware('can:containers.manage')->group(function () {
        Route::get('/containers/create', [ContainerController::class, 'create'])->name('containers.create');
        Route::post('/containers', [ContainerController::class, 'store'])->name('containers.store');
        Route::get('/containers/{container}/edit', [ContainerController::class, 'edit'])->name('containers.edit');
        Route::put('/containers/{container}', [ContainerController::class, 'update'])->name('containers.update');
        Route::post('/containers/{container}/maintenance', [ContainerController::class, 'maintenance'])->name('containers.maintenance');
    });
    Route::middleware('can:containers.view')->get('/containers/{container}', [ContainerController::class, 'show'])->name('containers.show');
    Route::middleware('can:inspections.record')->post('/containers/{container}/inspections', [ContainerController::class, 'inspect'])->name('containers.inspect');

    // Reports at audit trail ng mga system action.
    Route::middleware('can:reports.view')->get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::middleware('can:attendance.view')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.check-in');
        Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.check-out');
    });
    Route::middleware('can:audit.view')->get('/audit', [AuditController::class, 'index'])->name('audit.index');

    // Mga setting at user/device management na para lang sa admin o owner.
    Route::middleware('can:users.manage')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset');
    });
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
    Route::middleware('can:devices.manage')->group(function () {
        Route::post('/settings/devices', [SettingController::class, 'storeDevice'])->name('devices.store');
        Route::post('/settings/devices/{device}/regenerate', [SettingController::class, 'regenerate'])->name('devices.regenerate');
        Route::post('/settings/devices/{device}/toggle', [SettingController::class, 'toggle'])->name('devices.toggle');
    });
});
