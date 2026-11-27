<?php

use App\Http\Controllers\Api\FeedController;
use App\Http\Controllers\Api\InteractionController;
use App\Http\Controllers\Api\ModerationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\PostMediaController;
use App\Models\Hashtag;
use App\Models\Profile;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::get('storage/posts/{filename}', PostMediaController::class)->name('posts.media');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('feed');
    })->name('dashboard');
    Route::get('explore', fn () => Inertia::render('explore'))->name('explore');
    Route::get('create', fn () => Inertia::render('create-post'))->name('posts.create');
    Route::get('notifications', fn () => Inertia::render('notifications'))->name('notifications');
    Route::get('@{username}', function (string $username) {
        $profile = Profile::with('user')->where('username', $username)->firstOrFail();

        return Inertia::render('profile', [
            'username' => $username,
            'profile' => $profile,
        ]);
    })->name('profile.show');
});

Route::prefix('api/v1')->middleware(['auth', 'verified'])->group(function () {
    Route::get('posts', [PostController::class, 'index']);
    Route::post('posts', [PostController::class, 'store']);
    Route::get('posts/{post}', [PostController::class, 'show']);
    Route::put('posts/{post}', [PostController::class, 'update']);
    Route::delete('posts/{post}', [PostController::class, 'destroy']);
    Route::post('posts/{post}/archive', [PostController::class, 'archive']);
    Route::post('posts/{post}/like', [InteractionController::class, 'like']);
    Route::delete('posts/{post}/like', [InteractionController::class, 'unlike']);
    Route::post('posts/{post}/bookmark', [InteractionController::class, 'bookmark']);
    Route::delete('posts/{post}/bookmark', [InteractionController::class, 'unbookmark']);
    Route::get('posts/{post}/comments', [InteractionController::class, 'comments']);
    Route::post('posts/{post}/comments', [InteractionController::class, 'comment']);

    Route::get('feed/following', [FeedController::class, 'following']);
    Route::get('feed/discover', [FeedController::class, 'discover']);
    Route::get('feed/latest', [FeedController::class, 'latest']);

    Route::get('users/{username}', [ProfileController::class, 'show']);
    Route::put('profile', [ProfileController::class, 'update']);
    Route::get('users/{username}/followers', [ProfileController::class, 'followers']);
    Route::get('users/{username}/following', [ProfileController::class, 'following']);
    Route::post('users/{user}/follow', [ProfileController::class, 'follow']);
    Route::delete('users/{user}/follow', [ProfileController::class, 'unfollow']);

    Route::get('explore', [PostController::class, 'explore']);
    Route::get('search', [PostController::class, 'search']);
    Route::get('hashtags/trending', fn () => response()->json([
        'data' => Hashtag::orderByDesc('posts_count')->limit(20)->get(),
    ]));

    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read']);
    Route::post('notifications/read-all', [NotificationController::class, 'readAll']);

    Route::post('reports', [ModerationController::class, 'report']);
    Route::post('users/{user}/block', [ModerationController::class, 'block']);
    Route::delete('users/{user}/block', [ModerationController::class, 'unblock']);
});

require __DIR__.'/settings.php';
