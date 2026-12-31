<?php

use App\Http\Controllers\Admin\EditorJsUploadController;
use App\Http\Controllers\BundleEnrollmentController;
use App\Http\Controllers\ChallengeEnrollmentController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DocController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicProfileController;
use App\Livewire\ChallengeIndex;
use App\Livewire\ChallengeShow;
use App\Livewire\Dashboard;
use App\Livewire\EnrolledChallenge;
use App\Livewire\HallOfFame;
use App\Livewire\MedalRequest;
use App\Livewire\NotificationCenter;
use App\Livewire\PuzzlePlayer;
use App\Models\Bundle;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Review;
use App\Support\Legal;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $challenges = Challenge::available()->freeFirstWhilePaymentsClosed()->withCount('puzzles')->take(6)->get();
    $bundles = Bundle::available()->with('challenges')->take(3)->get();

    $reviews = Review::submitted()->public()
        ->whereHas('challenge', fn ($query) => $query->available())
        ->whereNotNull('body')->where('body', '!=', '')
        ->with(['user:id,name', 'challenge:id,name'])
        ->orderByDesc('is_featured')->latest('submitted_at')
        ->take(6)->get();

    // The puzzle's next step. Looked up apart from the six cards, which may not include it.
    $freeChallenge = Challenge::firstFreeAvailable(auth()->user());

    return view('landing.welcome-v2', compact('challenges', 'bundles', 'reviews', 'freeChallenge'));
})->name('home');

Route::redirect('/new', '/', 301)->name('landing.new');

Route::get('/challenges', ChallengeIndex::class)->name('challenges.index');
Route::get('/challenges/{challenge:slug}', ChallengeShow::class)->name('challenges.show');
Route::get('/challenges/{challenge:slug}/enroll', ChallengeEnrollmentController::class)->name('challenges.enroll');
Route::get('/bundles/{bundle:slug}/enroll', BundleEnrollmentController::class)->name('bundles.enroll');

foreach (array_keys(Legal::PAGES) as $page) {
    Route::get("/{$page}", [LegalController::class, 'show'])->defaults('page', $page)->name("legal.{$page}");
}

Route::middleware(['auth', 'staff'])->group(function () {
    Route::get('/docs', [DocController::class, 'index'])->name('docs.index');
    Route::get('/docs/{path}', [DocController::class, 'show'])->where('path', '.+')->name('docs.show');
});

Route::get('/dashboard', Dashboard::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/u/{user:username}', [PublicProfileController::class, 'show'])->name('profile.show');

Route::middleware('auth')->group(function () {
    Route::get('/checkout/{order}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{order}/pay', [CheckoutController::class, 'pay'])->name('checkout.pay');

    Route::get('/play/{enrollment}', PuzzlePlayer::class)->name('play');
    Route::get('/enrollments/{enrollment}', EnrolledChallenge::class)->name('enrollments.show');
    Route::get('/medal-request/{enrollment}', MedalRequest::class)->name('medal-request');
    Route::get('/hall-of-fame', HallOfFame::class)->name('hall-of-fame');
    Route::get('/notifications', NotificationCenter::class)->name('notifications.index');
    Route::get('/orders/{enrollment}', fn (Enrollment $enrollment) => redirect()->route('enrollments.show', $enrollment, 301))->name('orders.track');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'staff'])->prefix('admin/editorjs')->group(function () {
    Route::post('/image', [EditorJsUploadController::class, 'storeImage']);
    Route::post('/image-by-url', [EditorJsUploadController::class, 'storeImageUrl']);
    Route::post('/attaches', [EditorJsUploadController::class, 'storeAttaches']);
});

require __DIR__.'/auth.php';
