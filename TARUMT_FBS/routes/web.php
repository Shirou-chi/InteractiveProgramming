<?php

use App\Http\Controllers\BookingLookupController;
use App\Http\Controllers\BookingServiceStubController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\EventPaymentController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PaymentApiController;
use App\Http\Controllers\PaymentHistoryController;
use App\Http\Controllers\PromoCodeController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SplitPaymentController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'shared.landing')->name('landing');
Route::view('/home', 'shared.home')->name('home');
Route::view('/admin', 'shared.admin-home')->name('admin-home');
Route::view('/screens', 'shared.screens')->name('screens');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'shared.login')->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::view('/admin/login', 'shared.admin-login')->name('admin-login');
    Route::post('/admin/login', [LoginController::class, 'adminStore']);
    Route::get('/login/verify', [LoginController::class, 'showVerify'])->name('login.verify');
    Route::post('/login/verify', [LoginController::class, 'verify']);
    Route::post('/login/verify/resend', [LoginController::class, 'resend'])->name('login.verify.resend');

    Route::view('/register', 'shared.register')->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
    Route::get('/register/verify', [RegisterController::class, 'showVerify'])->name('register-otp');
    Route::post('/register/verify', [RegisterController::class, 'verify']);
    Route::post('/register/verify/resend', [RegisterController::class, 'resend'])->name('register-otp.resend');

    Route::view('/forgot-password', 'shared.forgot-password')->name('forgot-password');
    Route::post('/forgot-password', [PasswordResetController::class, 'store']);
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    Route::view('/profile', 'member.profile')->name('member.profile');
    Route::view('/penalties', 'member.penalty')->name('member.penalty');
    Route::view('/notifications', 'member.notifications')->name('member.notifications');
});

Route::middleware('admin')->group(function () {
    Route::view('/admin/users', 'member.admin.users')->name('member.admin.users');
    Route::view('/admin/users/detail', 'member.admin.user-detail')->name('member.admin.user-detail');
    Route::view('/admin/appeals', 'member.admin.appeals')->name('member.admin.appeals');
    Route::view('/admin/audit-log', 'member.admin.audit-log')->name('member.admin.audit-log');
});

Route::view('/facilities', 'facility.browse')->name('facility.browse');
Route::view('/facilities/badminton', 'facility.detail')->name('facility.detail');
Route::view('/facilities/report-damage', 'facility.report-damage')->name('facility.report-damage');
Route::view('/facilities/equipment', 'facility.equipment')->name('facility.equipment');
Route::view('/admin/facilities', 'facility.admin.facilities')->name('facility.admin.facilities');
Route::view('/admin/schedule', 'facility.admin.schedule')->name('facility.admin.schedule');
Route::view('/admin/pricing', 'facility.admin.pricing')->name('facility.admin.pricing');
Route::view('/admin/closures', 'facility.admin.closures')->name('facility.admin.closures');
Route::view('/admin/damage-reports', 'facility.admin.damage-reports')->name('facility.admin.damage-reports');
Route::view('/admin/equipment', 'facility.admin.equipment')->name('facility.admin.equipment');

Route::view('/book/badminton', 'booking.grid')->name('booking.grid');
Route::view('/book/badminton/unit', 'booking.book-unit')->name('booking.book-unit');
Route::view('/book/gym/session', 'booking.book-shared')->name('booking.book-shared');
Route::view('/book/full', 'booking.alternatives')->name('booking.alternatives');
Route::view('/book/banned', 'booking.banned')->name('booking.banned');
Route::view('/bookings', 'booking.my-bookings')->name('booking.my-bookings');
Route::view('/bookings/ticket', 'booking.ticket')->name('booking.ticket');
Route::view('/bookings/manage', 'booking.cancel-reschedule')->name('booking.cancel-reschedule');
Route::view('/events/new', 'booking.event-request')->name('booking.event-request');
Route::view('/events', 'booking.event-status')->name('booking.event-status');
Route::view('/matches', 'booking.open-match')->name('booking.open-match');
Route::view('/matches/post', 'booking.post-spare')->name('booking.post-spare');
Route::view('/admin/check-in', 'booking.admin.check-in')->name('booking.admin.check-in');
Route::view('/admin/events', 'booking.admin.event-approval')->name('booking.admin.event-approval');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('payment.checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('payment.checkout.store');
Route::get('/checkout/gateway', [CheckoutController::class, 'gateway'])->name('payment.gateway');
Route::post('/checkout/gateway', [CheckoutController::class, 'pay'])->name('payment.gateway.pay');
Route::get('/checkout/success', [CheckoutController::class, 'success'])->name('payment.success');
Route::get('/split/new', [SplitPaymentController::class, 'create'])->name('payment.split-pick');
Route::post('/split', [SplitPaymentController::class, 'split'])->name('payment.split.store');
Route::get('/split/status', [SplitPaymentController::class, 'status'])->name('payment.split-status');
Route::post('/split/shares/{share}/pay', [SplitPaymentController::class, 'payShare'])->name('payment.split.pay-share');
Route::post('/split/pay-rest', [SplitPaymentController::class, 'payRest'])->name('payment.split.pay-rest');
Route::get('/events/payment', [EventPaymentController::class, 'show'])->name('payment.event-deposit');
Route::get('/payments', [PaymentHistoryController::class, 'index'])->name('payment.history');
Route::get('/payments/refund', [RefundController::class, 'create'])->name('payment.refund-request');
Route::post('/payments/refund', [RefundController::class, 'store'])->name('payment.refund-request.store');
Route::get('/payments/{payment}/receipt', [PaymentHistoryController::class, 'receipt'])->name('payment.receipt');
Route::get('/payments/booking-lookup', [BookingLookupController::class, 'show'])->name('payment.booking-lookup');
Route::middleware('admin')->group(function () {
    Route::get('/admin/promo-codes', [PromoCodeController::class, 'index'])->name('payment.admin.promo-codes');
    Route::post('/admin/promo-codes', [PromoCodeController::class, 'store'])->name('payment.admin.promo-codes.store');
    Route::put('/admin/promo-codes/{promoCode}', [PromoCodeController::class, 'update'])->name('payment.admin.promo-codes.update');
    Route::post('/admin/promo-codes/{promoCode}/deactivate', [PromoCodeController::class, 'deactivate'])->name('payment.admin.promo-codes.deactivate');
    Route::get('/admin/refunds', [RefundController::class, 'index'])->name('payment.admin.refunds');
    Route::post('/admin/refunds/{refund}/approve', [RefundController::class, 'approve'])->name('payment.admin.refunds.approve');
    Route::post('/admin/refunds/{refund}/reject', [RefundController::class, 'reject'])->name('payment.admin.refunds.reject');
    Route::get('/admin/reports', [ReportController::class, 'index'])->name('payment.admin.reports');
    Route::get('/admin/reports/export.csv', [ReportController::class, 'export'])->name('payment.admin.reports.export');
});

Route::get('/api/payment-status', [PaymentApiController::class, 'status'])->name('payment.api.status');
Route::get('/api/stub/booking-details', [BookingServiceStubController::class, 'details'])->name('payment.api.stub-booking-details');
