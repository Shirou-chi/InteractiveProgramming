<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminAlumniReviewController;
use App\Http\Controllers\AdminAppealController;
use App\Http\Controllers\AdminHomeController;
use App\Http\Controllers\AdminAccountController;
use App\Http\Controllers\AdminPasswordController;
use App\Http\Controllers\MemberProfileController;
use App\Http\Controllers\BookingApiController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingLookupController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\EventPaymentController;
use App\Http\Controllers\EventRequestController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MemberApiController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OpenMatchController;
use App\Http\Controllers\PaymentApiController;
use App\Http\Controllers\PaymentHistoryController;
use App\Http\Controllers\PenaltyController;
use App\Http\Controllers\PromoCodeController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SplitPaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/home', [HomeController::class, 'index'])->middleware(['auth', 'can:access-member'])->name('home');
Route::view('/login', 'shared.login')->name('login');
Route::post('/login', [LoginController::class, 'member'])->middleware('throttle:login')->name('login.submit');
Route::view('/register', 'shared.register')->name('register');
Route::post('/register', [RegistrationController::class, 'sendCode'])->middleware('throttle:registration')->name('register.send-code');
Route::view('/register/verify', 'shared.register-otp')->name('register-otp');
Route::post('/register/verify', [RegistrationController::class, 'verifyCode'])->middleware('throttle:verification')->name('register.verify');
Route::post('/register/resend', [RegistrationController::class, 'resendCode'])->middleware('throttle:registration')->name('register.resend');
Route::view('/register/details', 'shared.register-details')->name('register-details');
Route::post('/register/details', [RegistrationController::class, 'complete'])->middleware('throttle:registration')->name('register.complete');
Route::middleware('guest')->group(function (): void {
    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('forgot-password');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:password-forgot')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:password-reset')->name('password.update');
});
Route::view('/admin/login', 'shared.admin-login')->name('admin-login');
Route::post('/admin/login', [LoginController::class, 'admin'])->middleware('throttle:login')->name('admin-login.submit');
Route::get('/admin', [AdminHomeController::class, 'index'])->middleware(['auth', 'can:access-admin'])->name('admin-home');
Route::get('/admin/password/change', [AdminPasswordController::class, 'edit'])->middleware(['auth', 'can:access-admin'])->name('admin.password.edit');
Route::put('/admin/password/change', [AdminPasswordController::class, 'update'])->middleware(['auth', 'can:access-admin', 'throttle:6,1'])->name('admin.password.update');
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/profile', [MemberProfileController::class, 'show'])->middleware(['auth', 'can:access-member'])->name('member.profile');
Route::patch('/profile', [MemberProfileController::class, 'update'])->middleware(['auth', 'can:access-member'])->name('member.profile.update');
Route::patch('/profile/password', [MemberProfileController::class, 'updatePassword'])->middleware(['auth', 'can:access-member', 'throttle:6,1'])->name('member.profile.password.update');
Route::post('/profile/alumni/resubmit', [MemberProfileController::class, 'resubmitAlumni'])->middleware(['auth', 'can:access-member'])->name('member.profile.alumni.resubmit');
Route::middleware(['auth', 'can:access-member'])->group(function (): void {
    Route::get('/penalties', [PenaltyController::class, 'index'])->name('member.penalty');
    Route::post('/penalties/{id}/appeal', [PenaltyController::class, 'appeal'])->whereNumber('id')->name('member.penalty.appeal');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('member.notifications');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('member.notifications.read-all');
    Route::post('/notifications/preferences', [NotificationController::class, 'savePreferences'])->name('member.notifications.preferences');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->whereNumber('id')->name('member.notifications.read');
});
Route::middleware(['auth', 'can:access-admin'])->group(function (): void {
    Route::get('/admin/users', [AdminUserController::class, 'index'])->name('member.admin.users');
    Route::get('/admin/users/{user}', [AdminUserController::class, 'show'])->name('member.admin.user-detail');
    Route::post('/admin/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('member.admin.users.suspend');
    Route::post('/admin/users/{user}/restore', [AdminUserController::class, 'restore'])->name('member.admin.users.restore');
    Route::post('/admin/users/{user}/alumni/approve', [AdminAlumniReviewController::class, 'approve'])->name('member.admin.alumni.approve');
    Route::post('/admin/users/{user}/alumni/reject', [AdminAlumniReviewController::class, 'reject'])->name('member.admin.alumni.reject');
});
Route::middleware(['auth', 'can:access-admin'])->group(function (): void {
    Route::get('/admin/appeals', [AdminAppealController::class, 'index'])->name('member.admin.appeals');
    Route::post('/admin/appeals/{appeal}/approve', [AdminAppealController::class, 'approve'])->name('member.admin.appeals.approve');
    Route::post('/admin/appeals/{appeal}/reject', [AdminAppealController::class, 'reject'])->name('member.admin.appeals.reject');
    Route::post('/admin/appeals/import-no-shows', [AdminAppealController::class, 'importNoShows'])->name('member.admin.appeals.import-no-shows');
});
Route::get('/admin/audit-log', [AdminUserController::class, 'auditLog'])->middleware(['auth', 'can:access-admin'])->name('member.admin.audit-log');
Route::middleware(['auth', 'can:access-super-admin'])->group(function (): void {
    Route::get('/admin/admins', [AdminAccountController::class, 'index'])->name('member.admin.admins');
    Route::post('/admin/admins', [AdminAccountController::class, 'store'])->name('member.admin.admins.store');
    Route::put('/admin/admins/{admin}', [AdminAccountController::class, 'update'])->name('member.admin.admins.update');
    Route::put('/admin/admins/{admin}/password', [AdminAccountController::class, 'resetPassword'])->middleware('throttle:6,1')->name('member.admin.admins.password.update');
    Route::post('/admin/admins/{admin}/revoke', [AdminAccountController::class, 'revoke'])->name('member.admin.admins.revoke');
    Route::post('/admin/admins/{admin}/restore', [AdminAccountController::class, 'restore'])->name('member.admin.admins.restore');
});

Route::get('/facilities', [\App\Http\Controllers\FacilityController::class, 'index'])->name('facility.browse');
Route::middleware(['auth', 'can:access-member'])->group(function () {
    Route::get('/facilities/report-damage', [\App\Http\Controllers\DamageReportController::class, 'create'])->name('facility.report-damage');
    Route::post('/facilities/report-damage', [\App\Http\Controllers\DamageReportController::class, 'store'])->name('facility.report-damage.store');
    Route::get('/facilities/equipment', [\App\Http\Controllers\RentalController::class, 'index'])->name('facility.equipment');
    Route::post('/facilities/equipment', [\App\Http\Controllers\RentalController::class, 'store'])->name('facility.equipment.store');
});
Route::get('/facilities/{facility?}', [\App\Http\Controllers\FacilityController::class, 'show'])->whereNumber('facility')->name('facility.detail');
Route::get('/facility-photos/{facility}/{photoIndex?}', [\App\Http\Controllers\FacilityController::class, 'photo'])
    ->whereNumber('photoIndex')->name('facility.photo');
Route::get('/api/facility/availability', [\App\Http\Controllers\FacilityApiController::class, 'getAvailability'])->middleware('throttle:60,1')->name('facility.api.availability');
Route::middleware(['auth', 'can:access-admin'])->group(function () {
    Route::get('/admin/facilities', [\App\Http\Controllers\FacilityAdminController::class, 'index'])->name('facility.admin.facilities');
    Route::post('/admin/facilities', [\App\Http\Controllers\FacilityAdminController::class, 'store'])->name('facility.admin.facilities.store');
    Route::put('/admin/facilities/{facility}', [\App\Http\Controllers\FacilityAdminController::class, 'update'])->name('facility.admin.facilities.update');
    Route::patch('/admin/facilities/{facility}/status', [\App\Http\Controllers\FacilityAdminController::class, 'updateStatus'])->name('facility.admin.facilities.status');
    Route::post('/admin/facilities/{facility}/units', [\App\Http\Controllers\UnitController::class, 'store'])->name('facility.admin.units.store');
    Route::put('/admin/units/{unit}', [\App\Http\Controllers\UnitController::class, 'update'])->name('facility.admin.units.update');
    Route::patch('/admin/units/{unit}/status', [\App\Http\Controllers\UnitController::class, 'updateStatus'])->name('facility.admin.units.status');
    Route::get('/admin/schedule', [\App\Http\Controllers\ScheduleController::class, 'index'])->name('facility.admin.schedule');
    Route::put('/admin/schedule/{facility}', [\App\Http\Controllers\ScheduleController::class, 'update'])->name('facility.admin.schedule.update');
    Route::get('/admin/pricing', [\App\Http\Controllers\PricingController::class, 'index'])->name('facility.admin.pricing');
    Route::put('/admin/pricing/{facility}', [\App\Http\Controllers\PricingController::class, 'update'])->name('facility.admin.pricing.update');
    Route::get('/admin/closures', [\App\Http\Controllers\ClosureController::class, 'index'])->name('facility.admin.closures');
    Route::post('/admin/closures', [\App\Http\Controllers\ClosureController::class, 'store'])->name('facility.admin.closures.store');
    Route::put('/admin/closures/{closure}', [\App\Http\Controllers\ClosureController::class, 'update'])->name('facility.admin.closures.update');
    Route::delete('/admin/closures/{closure}', [\App\Http\Controllers\ClosureController::class, 'destroy'])->name('facility.admin.closures.destroy');
    Route::get('/admin/damage-reports', [\App\Http\Controllers\DamageReportAdminController::class, 'index'])->name('facility.admin.damage-reports');
    Route::put('/admin/damage-reports/{damageReport}/assign', [\App\Http\Controllers\DamageReportAdminController::class, 'assign'])->name('facility.admin.damage-reports.assign');
    Route::put('/admin/damage-reports/{damageReport}/resolve', [\App\Http\Controllers\DamageReportAdminController::class, 'resolve'])->name('facility.admin.damage-reports.resolve');
    Route::put('/admin/damage-reports/{damageReport}/dismiss', [\App\Http\Controllers\DamageReportAdminController::class, 'dismiss'])->name('facility.admin.damage-reports.dismiss');
    Route::get('/admin/damage-reports/{damageReport}/photo', [\App\Http\Controllers\DamageReportAdminController::class, 'photo'])->name('facility.admin.damage-reports.photo');
    Route::get('/admin/equipment', [\App\Http\Controllers\EquipmentController::class, 'index'])->name('facility.admin.equipment');
    Route::post('/admin/equipment', [\App\Http\Controllers\EquipmentController::class, 'store'])->name('facility.admin.equipment.store');
    Route::put('/admin/equipment/{equipment}', [\App\Http\Controllers\EquipmentController::class, 'update'])->name('facility.admin.equipment.update');
    Route::delete('/admin/equipment/{equipment}', [\App\Http\Controllers\EquipmentController::class, 'destroy'])->name('facility.admin.equipment.destroy');
    Route::put('/admin/rentals/{rental}/return', [\App\Http\Controllers\EquipmentController::class, 'markReturn'])->name('facility.admin.rentals.return');
});

Route::middleware(['auth', 'can:access-member'])->group(function (): void {
    Route::get('/book/full', [BookingController::class, 'alternatives'])->name('booking.alternatives');
    Route::get('/book/banned', [BookingController::class, 'banned'])->name('booking.banned');
    Route::get('/book/session/{facility?}', [BookingController::class, 'shared'])->whereNumber('facility')->name('booking.book-shared');
    Route::get('/book/unit/{facility?}', [BookingController::class, 'unit'])->whereNumber('facility')->name('booking.book-unit');
    Route::post('/book', [BookingController::class, 'store'])->middleware('throttle:20,1')->name('booking.store');
    Route::get('/book/{facility?}', [BookingController::class, 'grid'])->whereNumber('facility')->name('booking.grid');
    Route::get('/bookings', [BookingController::class, 'index'])->name('booking.my-bookings');
    Route::get('/bookings/ticket', [BookingController::class, 'nextTicket'])->name('booking.ticket');
    Route::get('/bookings/manage', [BookingController::class, 'nextManage'])->name('booking.cancel-reschedule');
    Route::get('/bookings/{booking}/ticket', [BookingController::class, 'ticket'])->whereNumber('booking')->name('booking.show-ticket');
    Route::get('/bookings/{booking}/manage', [BookingController::class, 'manage'])->whereNumber('booking')->name('booking.manage');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->whereNumber('booking')->name('booking.cancel');
    Route::post('/bookings/{booking}/reschedule', [BookingController::class, 'reschedule'])->whereNumber('booking')->name('booking.reschedule');
    Route::get('/events/new', [EventRequestController::class, 'create'])->name('booking.event-request');
    Route::post('/events', [EventRequestController::class, 'store'])->name('booking.event-request.store');
    Route::get('/events', [EventRequestController::class, 'index'])->name('booking.event-status');
    Route::get('/matches', [OpenMatchController::class, 'index'])->name('booking.open-match');
    Route::get('/matches/post', [OpenMatchController::class, 'create'])->name('booking.post-spare');
    Route::post('/matches', [OpenMatchController::class, 'store'])->name('booking.post-spare.store');
    Route::post('/matches/{match}/join', [OpenMatchController::class, 'join'])->whereNumber('match')->name('booking.open-match.join');
});
Route::middleware(['auth', 'can:access-admin'])->group(function (): void {
    Route::get('/admin/check-in', [CheckInController::class, 'index'])->name('booking.admin.check-in');
    Route::post('/admin/check-in', [CheckInController::class, 'store'])->name('booking.admin.check-in.store');
    Route::post('/admin/check-in/no-shows', [CheckInController::class, 'noShows'])->name('booking.admin.no-shows');
    Route::get('/admin/events', [EventRequestController::class, 'pending'])->name('booking.admin.event-approval');
    Route::get('/admin/events/history', [EventRequestController::class, 'history'])->name('booking.admin.event-history');
    Route::get('/admin/events/history/{booking}', [EventRequestController::class, 'historyShow'])->whereNumber('booking')->name('booking.admin.event-history.show');
    Route::post('/admin/events/{booking}/approve', [EventRequestController::class, 'approve'])->whereNumber('booking')->name('booking.admin.event-approve');
    Route::post('/admin/events/{booking}/reject', [EventRequestController::class, 'reject'])->whereNumber('booking')->name('booking.admin.event-reject');
});
Route::get('/api/booking-details', [BookingApiController::class, 'details'])->name('booking.api.details');
Route::get('/api/no-shows', [BookingApiController::class, 'noShows'])->name('booking.api.no-shows');

Route::middleware(['auth', 'can:access-member'])->group(function (): void {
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
    Route::get('/payments/{payment}/calendar.ics', [PaymentHistoryController::class, 'calendar'])->name('payment.calendar');
    Route::get('/payments/booking-lookup', [BookingLookupController::class, 'show'])->name('payment.booking-lookup');
});
Route::middleware(['auth', 'can:access-admin'])->group(function (): void {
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
Route::get('/api/member/eligibility', [MemberApiController::class, 'eligibility'])->middleware('throttle:eligibility')->name('member.api.eligibility');
