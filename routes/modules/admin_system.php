<?php
// routes/modules/admin_system.php — reports, website content, users & roles, notifications, settings, audit log.
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\GoogleReviewController;
use App\Http\Controllers\Admin\VideoController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth:admin', 'admin'])->group(function () {
    // Reports
    Route::middleware('permission:reports.view')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export/{type}', [ReportController::class, 'export'])->name('reports.export');
    });

    // Website content
    Route::middleware('permission:content.manage')->group(function () {
        Route::resource('banners', BannerController::class)->except('show');
        Route::resource('videos', VideoController::class)->except('show');
        Route::resource('google-reviews', GoogleReviewController::class)->except('show');
        Route::resource('pages', PageController::class)->except('show');
        Route::post('faqs/{faq}/move/{direction}', [FaqController::class, 'move'])->whereIn('direction', ['up', 'down'])->name('faqs.move');
        Route::resource('faqs', FaqController::class)->except('show');
        Route::get('contact-messages', [ContactMessageController::class, 'index'])->name('contact-messages.index');
        Route::get('contact-messages/{contactMessage}', [ContactMessageController::class, 'show'])->name('contact-messages.show');
        Route::post('contact-messages/{contactMessage}/unread', [ContactMessageController::class, 'unread'])->name('contact-messages.unread');
        Route::post('contact-messages/{contactMessage}/handled', [ContactMessageController::class, 'handled'])->name('contact-messages.handled');
        Route::delete('contact-messages/{contactMessage}', [ContactMessageController::class, 'destroy'])->name('contact-messages.destroy');
    });

    // Users & roles
    Route::middleware('permission:users.manage')->group(function () {
        Route::post('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
        Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::resource('users', UserController::class)->except('show');
        Route::resource('roles', RoleController::class)->except('show');
    });

    // Notifications: every staff member manages their own; broadcasting needs notifications.manage
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::delete('notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::post('notifications/broadcast', [NotificationController::class, 'broadcast'])->middleware('permission:notifications.manage')->name('notifications.broadcast');

    // Settings & audit log
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});
