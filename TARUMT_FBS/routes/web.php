<?php

// Module: Shared | Owner: whole team | Web routes: one Route::view() per screen (frontend only, no controllers yet)
// Route names match the view names (shared screens drop the "shared." prefix).
// Full list with screen IDs and owners: /screens

use Illuminate\Support\Facades\Route;

// ---------- Shared (whole team) ----------
Route::view('/', 'shared.landing')->name('landing');                               // S.01 Landing
Route::view('/home', 'shared.home')->name('home');                                 // S.02 Member home (S.07 member shell)
Route::view('/login', 'shared.login')->name('login');                              // S.03 Login
Route::view('/register', 'shared.register')->name('register');                     // S.04 Register: account type
Route::view('/register/verify', 'shared.register-otp')->name('register-otp');      // S.05 Register: OTP verify
Route::view('/forgot-password', 'shared.forgot-password')->name('forgot-password'); // S.06 Forgot password
Route::view('/admin', 'shared.admin-home')->name('admin-home');                    // S.08 Admin shell landing
Route::view('/screens', 'shared.screens')->name('screens');                        // Index of every screen

// ---------- M1 Member & Access (Pee Yong Qin) ----------
Route::view('/profile', 'member.profile')->name('member.profile');                                   // 1.01
Route::view('/penalties', 'member.penalty')->name('member.penalty');                                 // 1.02
Route::view('/notifications', 'member.notifications')->name('member.notifications');                 // 1.03
Route::view('/admin/users', 'member.admin.users')->name('member.admin.users');                       // 1.04
Route::view('/admin/users/detail', 'member.admin.user-detail')->name('member.admin.user-detail');    // 1.04b
Route::view('/admin/appeals', 'member.admin.appeals')->name('member.admin.appeals');                 // 1.05
Route::view('/admin/audit-log', 'member.admin.audit-log')->name('member.admin.audit-log');           // 1.06

// ---------- M2 Facility & Schedule (Ching Yong Le) ----------
Route::view('/facilities', 'facility.browse')->name('facility.browse');                                         // 2.01
Route::view('/facilities/badminton', 'facility.detail')->name('facility.detail');                               // 2.02
Route::view('/facilities/report-damage', 'facility.report-damage')->name('facility.report-damage');             // 2.03
Route::view('/facilities/equipment', 'facility.equipment')->name('facility.equipment');                         // 2.04
Route::view('/admin/facilities', 'facility.admin.facilities')->name('facility.admin.facilities');               // 2.05
Route::view('/admin/schedule', 'facility.admin.schedule')->name('facility.admin.schedule');                     // 2.06
Route::view('/admin/pricing', 'facility.admin.pricing')->name('facility.admin.pricing');                        // 2.07
Route::view('/admin/closures', 'facility.admin.closures')->name('facility.admin.closures');                     // 2.08
Route::view('/admin/damage-reports', 'facility.admin.damage-reports')->name('facility.admin.damage-reports');   // 2.09
Route::view('/admin/equipment', 'facility.admin.equipment')->name('facility.admin.equipment');                  // 2.10

// ---------- M3 Booking & Queue (Low Jwen Siong) ----------
Route::view('/book/badminton', 'booking.grid')->name('booking.grid');                                     // 3.01
Route::view('/book/badminton/unit', 'booking.book-unit')->name('booking.book-unit');                      // 3.02
Route::view('/book/gym/session', 'booking.book-shared')->name('booking.book-shared');                     // 3.03
Route::view('/book/full', 'booking.alternatives')->name('booking.alternatives');                          // 3.04
Route::view('/book/banned', 'booking.banned')->name('booking.banned');                                    // 3.05
Route::view('/bookings', 'booking.my-bookings')->name('booking.my-bookings');                             // 3.06
Route::view('/bookings/ticket', 'booking.ticket')->name('booking.ticket');                                // 3.07
Route::view('/bookings/manage', 'booking.cancel-reschedule')->name('booking.cancel-reschedule');           // 3.08
Route::view('/events/new', 'booking.event-request')->name('booking.event-request');                       // 3.09
Route::view('/events', 'booking.event-status')->name('booking.event-status');                             // 3.10
Route::view('/matches', 'booking.open-match')->name('booking.open-match');                                // 3.11
Route::view('/matches/post', 'booking.post-spare')->name('booking.post-spare');                           // 3.12
Route::view('/admin/check-in', 'booking.admin.check-in')->name('booking.admin.check-in');                 // 3.13
Route::view('/admin/events', 'booking.admin.event-approval')->name('booking.admin.event-approval');       // 3.14

// ---------- M4 Payment & Reporting (Koh Kai Minn) ----------
Route::view('/checkout', 'payment.checkout')->name('payment.checkout');                                   // 4.01
Route::view('/checkout/gateway', 'payment.gateway')->name('payment.gateway');                             // 4.02
Route::view('/checkout/success', 'payment.success')->name('payment.success');                             // 4.03
Route::view('/split/new', 'payment.split-pick')->name('payment.split-pick');                              // 4.04
Route::view('/split/status', 'payment.split-status')->name('payment.split-status');                       // 4.05
Route::view('/events/payment', 'payment.event-deposit')->name('payment.event-deposit');                   // 4.06
Route::view('/payments', 'payment.history')->name('payment.history');                                     // 4.07
Route::view('/payments/refund', 'payment.refund-request')->name('payment.refund-request');                // 4.08
Route::view('/admin/promo-codes', 'payment.admin.promo-codes')->name('payment.admin.promo-codes');         // 4.09
Route::view('/admin/refunds', 'payment.admin.refunds')->name('payment.admin.refunds');                    // 4.10
Route::view('/admin/reports', 'payment.admin.reports')->name('payment.admin.reports');                    // 4.11
