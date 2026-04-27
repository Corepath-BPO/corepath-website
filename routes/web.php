<?php

use App\Http\Controllers\Admin\CareerController;
use App\Http\Controllers\Admin\ContactRequestController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PartnerLogoController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ContactRequestController as PublicContactRequestController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::inertia('/about', 'public/About')->name('about');
Route::inertia('/services', 'public/Services')->name('services');
Route::inertia('/how-it-works', 'public/HowItWorks')->name('how-it-works');
Route::inertia('/faq', 'public/Faq')->name('faq');
Route::inertia('/contact', 'public/Contact')->name('contact');
Route::post('/contact', [PublicContactRequestController::class, 'store'])
    ->middleware('throttle:3,10')
    ->name('contact.store');

Route::middleware(['auth', 'verified', 'admin'])->group(function () {
    Route::get('dashboard', AdminDashboardController::class)->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('testimonials', [TestimonialController::class, 'index'])->name('testimonials.index');
        Route::post('testimonials', [TestimonialController::class, 'store'])->name('testimonials.store');
        Route::delete('testimonials/{testimonial}', [TestimonialController::class, 'destroy'])->name('testimonials.destroy');
        Route::get('partner-logos', [PartnerLogoController::class, 'index'])->name('partner-logos.index');
        Route::post('partner-logos', [PartnerLogoController::class, 'store'])->name('partner-logos.store');
        Route::put('partner-logos/{partnerLogo}', [PartnerLogoController::class, 'update'])->name('partner-logos.update');
        Route::delete('partner-logos/{partnerLogo}', [PartnerLogoController::class, 'destroy'])->name('partner-logos.destroy');
        Route::get('contact-requests', [ContactRequestController::class, 'index'])->name('contact-requests.index');
        Route::delete('contact-requests/{contactRequest}', [ContactRequestController::class, 'destroy'])->name('contact-requests.destroy');
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('careers', [CareerController::class, 'index'])->name('careers.index');
    });
});

require __DIR__.'/settings.php';
