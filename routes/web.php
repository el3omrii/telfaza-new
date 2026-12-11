<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GeminiController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SourceController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\ChatModerationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// ── Authentication (guest only) ───────────────────────────────────────────────
Auth::routes(['register' => false, 'reset' => false, 'verify' => false]);

// ── Public sitemap endpoints ────────────────────────────────────────────────
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap.xml');
Route::get('/video-sitemap.xml', [SitemapController::class, 'videoSitemap'])->name('video-sitemap.xml');
Route::get('/image-sitemap.xml', [SitemapController::class, 'imageSitemap'])->name('image-sitemap.xml');

// ── Protected application routes (auth required) ──────────────────────────────
Route::middleware('auth')->group(function () {

    Route::redirect('/', '/dashboard');

    // Dashboard (default landing page after login)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Channels (full resource)
    Route::resource('channels', ChannelController::class);

    // Sources — standalone index page + nested CRUD under channels
    Route::get('/sources', [SourceController::class, 'index'])->name('sources.index');
    Route::post('/sources/{source}/toggle', [SourceController::class, 'toggle'])->name('sources.toggle');
    Route::post('/channels/{channel}/sources/reorder', [SourceController::class, 'reorder'])
         ->name('channels.sources.reorder');
    Route::resource('channels.sources', SourceController::class)
         ->only(['create', 'store', 'edit', 'update', 'destroy'])
         ->shallow();

    // Categories (full resource)
    Route::resource('categories', CategoryController::class);

    // Tags — managed inline; extra AJAX endpoint for quick-create from channel form
    Route::resource('tags', TagController::class)
         ->only(['index', 'store', 'update', 'destroy']);
    Route::post('/tags/quick-create', [TagController::class, 'quickCreate'])
         ->name('tags.quick-create');

    // Countries (no show/create/edit pages — managed inline)
    Route::resource('countries', CountryController::class)
         ->only(['index', 'store', 'update', 'destroy']);

    // AI
    Route::post('/ai/generate-description', [GeminiController::class, 'generateDescription'])
         ->name('ai.generate-description');

    // Reports 
    Route::resource('reports', ReportController::class)
         ->only(['index', 'edit', 'update', 'destroy']);

    // Sitemaps
    Route::get('/sitemaps', [SitemapController::class, 'index'])->name('sitemaps.index');
    Route::post('/sitemaps/generate', [SitemapController::class, 'generate'])->name('sitemaps.generate');

    // Profile
    Route::get('/profile',               [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile',               [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password',      [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/profile',            [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Chat moderation
    Route::redirect('/chat', '/admin/chat/messages');
    Route::get('/admin/chat/messages', [ChatModerationController::class, 'messages'])->name('chat.messages.index');
    Route::get('/admin/chat/messages/{message}', [ChatModerationController::class, 'show'])->name('chat.messages.show');
    Route::delete('/admin/chat/messages/bulk', [ChatModerationController::class, 'bulkDestroy'])->name('chat.messages.bulk-destroy');
    Route::delete('/admin/chat/messages/{message}', [ChatModerationController::class, 'destroy'])->name('chat.messages.destroy');
    Route::get('/admin/chat/bans', [ChatModerationController::class, 'bans'])->name('chat.bans.index');
    Route::post('/admin/chat/bans', [ChatModerationController::class, 'ban'])->name('chat.bans.store');
    Route::delete('/admin/chat/bans/{ban}', [ChatModerationController::class, 'unban'])->name('chat.bans.destroy');
    Route::get('/chat', [ChatModerationController::class, 'messages'])->name('chat.index');
});
