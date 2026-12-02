<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\MetaAuthController;
use App\Http\Controllers\Admin\AiProviderController;
use App\Http\Controllers\CaptionController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Auth routes - Google-only login with Turnstile
Route::get('/login', function () {
    return view('auth.login');
})->middleware('guest')->name('login');
Route::post('/auth/google/start', [GoogleLoginController::class, 'start'])
    ->name('google.login.start')
    ->middleware(['guest', 'turnstile.verify']);
Route::get('/auth/google/callback', [GoogleLoginController::class, 'callback'])
    ->name('google.login.callback')
    ->middleware(['guest', 'google.flow']);

Route::post('/logout', LogoutController::class)
    ->name('logout')
    ->middleware('auth');

// Language switcher
Route::get('/locale/{locale}', [LocaleController::class, 'switch'])
    ->name('locale.switch')
    ->where('locale', 'en|bn|hi|hinglish|benglish');

// Simple pages
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/blocked', [PageController::class, 'blocked'])->name('blocked');

// Dashboard - protected by auth, not.disabled, and has.access (for banner)
Route::get('/reelsetu', [DashboardController::class, 'index'])
    ->name('dashboard')
    ->middleware(['auth', 'not.disabled']);

// Meta (Facebook/Instagram) OAuth - for connecting social accounts
Route::get('/reelsetu/auth/meta', [MetaAuthController::class, 'redirect'])
    ->name('meta.auth')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/auth/meta/callback', [MetaAuthController::class, 'callback'])
    ->name('meta.callback')->middleware(['auth', 'not.disabled']);
Route::post('/reelsetu/auth/meta/pages', [MetaAuthController::class, 'selectPages'])
    ->name('meta.pages.select')->middleware(['auth', 'not.disabled']);
Route::delete('/reelsetu/auth/{provider}/{providerId}', [MetaAuthController::class, 'disconnect'])
    ->name('social.disconnect')->middleware(['auth', 'not.disabled'])->where('provider', 'facebook|instagram|youtube');

// Google (YouTube) OAuth - for connecting YouTube channel (separate from login)
Route::get('/reelsetu/connect/google', [GoogleAuthController::class, 'redirect'])
    ->name('connect.google')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/connect/google/callback', [GoogleAuthController::class, 'callback'])
    ->name('connect.google.callback')->middleware(['auth', 'not.disabled']);

// Posts - protected by auth, not.disabled, and has.access
Route::post('/reelsetu/posts', [PostController::class, 'store'])
    ->name('posts.store')
    ->middleware(['auth', 'not.disabled', 'has.access']);

// Comments - protected by auth, not.disabled
Route::post('/reelsetu/comments/{commentId}/reply', [CommentController::class, 'reply'])
    ->name('comments.reply')
    ->middleware(['auth', 'not.disabled']);

// Live YouTube stats & video library
Route::get('/reelsetu/stats', [DashboardController::class, 'stats'])
    ->name('dashboard.stats')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/videos', [DashboardController::class, 'videos'])
    ->name('dashboard.videos')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/comments', [DashboardController::class, 'comments'])
    ->name('dashboard.comments')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/video-comments/{videoId}', [DashboardController::class, 'videoComments'])
    ->name('dashboard.video.comments')->middleware(['auth', 'not.disabled']);

// YouTube Studio API endpoints
Route::get('/reelsetu/studio/overview', [DashboardController::class, 'studioOverview'])
    ->name('studio.overview')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/studio/videos', [DashboardController::class, 'studioVideos'])
    ->name('studio.videos')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/studio/video/{videoId}', [DashboardController::class, 'studioVideoDetail'])
    ->name('studio.video.detail')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/studio/audience', [DashboardController::class, 'studioAudience'])
    ->name('studio.audience')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/studio/traffic', [DashboardController::class, 'studioTraffic'])
    ->name('studio.traffic')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/studio/shorts', [DashboardController::class, 'studioShorts'])
    ->name('studio.shorts')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/studio/categories', [DashboardController::class, 'studioCategories'])
    ->name('studio.categories')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/studio/upload-progress/{uploadId}', [DashboardController::class, 'uploadProgress'])
    ->name('studio.upload.progress')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/account/status', [DashboardController::class, 'accountStatus'])
    ->name('account.status')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/studio/playlists', [DashboardController::class, 'studioPlaylists'])
    ->name('studio.playlists')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/studio/revenue', [DashboardController::class, 'studioRevenue'])
    ->name('studio.revenue')->middleware(['auth', 'not.disabled']);

// Playlists CRUD
Route::post('/reelsetu/studio/playlists', [DashboardController::class, 'storePlaylist'])
    ->name('studio.playlists.store')->middleware(['auth', 'not.disabled', 'throttle:20,1']);
Route::patch('/reelsetu/studio/playlists/{playlistId}', [DashboardController::class, 'updatePlaylist'])
    ->name('studio.playlists.update')->middleware(['auth', 'not.disabled', 'throttle:20,1']);
Route::delete('/reelsetu/studio/playlists/{playlistId}', [DashboardController::class, 'destroyPlaylist'])
    ->name('studio.playlists.destroy')->middleware(['auth', 'not.disabled', 'throttle:20,1']);
Route::post('/reelsetu/studio/playlists/{playlistId}/items', [DashboardController::class, 'addPlaylistItem'])
    ->name('studio.playlists.items.add')->middleware(['auth', 'not.disabled', 'throttle:30,1']);
Route::delete('/reelsetu/studio/playlists/{playlistId}/items/{videoId}', [DashboardController::class, 'removePlaylistItem'])
    ->name('studio.playlists.items.remove')->middleware(['auth', 'not.disabled', 'throttle:30,1']);
Route::get('/reelsetu/studio/playlists/{playlistId}/items', [DashboardController::class, 'playlistItems'])
    ->name('studio.playlists.items')->middleware(['auth', 'not.disabled']);
Route::patch('/reelsetu/studio/playlists/{playlistId}/items/{itemId}', [DashboardController::class, 'reorderPlaylistItem'])
    ->name('studio.playlists.items.reorder')->middleware(['auth', 'not.disabled', 'throttle:30,1']);

// Captions
Route::get('/reelsetu/studio/captions', [DashboardController::class, 'studioCaptions'])
    ->name('studio.captions')->middleware(['auth', 'not.disabled']);
Route::post('/reelsetu/studio/captions', [DashboardController::class, 'uploadCaption'])
    ->name('studio.captions.upload')->middleware(['auth', 'not.disabled', 'throttle:10,1']);
Route::post('/reelsetu/studio/captions/{captionId}', [DashboardController::class, 'updateCaption'])
    ->name('studio.captions.update')->middleware(['auth', 'not.disabled', 'throttle:10,1']);
Route::delete('/reelsetu/studio/captions/{captionId}', [DashboardController::class, 'destroyCaption'])
    ->name('studio.captions.destroy')->middleware(['auth', 'not.disabled', 'throttle:10,1']);
Route::get('/reelsetu/studio/captions/{captionId}/download', [DashboardController::class, 'downloadCaption'])
    ->name('studio.captions.download')->middleware(['auth', 'not.disabled']);

// Phase 3: Live + Settings
Route::get('/reelsetu/studio/live', [DashboardController::class, 'studioLive'])
    ->name('studio.live')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/studio/settings', [DashboardController::class, 'studioSettings'])
    ->name('studio.settings')->middleware(['auth', 'not.disabled']);
Route::put('/reelsetu/studio/settings', [DashboardController::class, 'updateSettings'])
    ->name('studio.settings.update')->middleware(['auth', 'not.disabled', 'throttle:10,1']);
Route::get('/reelsetu/studio/live/chat', [DashboardController::class, 'liveChat'])
    ->name('studio.live.chat')->middleware(['auth', 'not.disabled', 'throttle:30,1']);
Route::get('/reelsetu/studio/comments', [DashboardController::class, 'studioComments'])
    ->name('studio.comments')->middleware(['auth', 'not.disabled']);
Route::post('/reelsetu/comments/{commentId}/like', [CommentController::class, 'like'])
    ->name('studio.comments.like')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/studio/sync-logs', [DashboardController::class, 'studioSyncLogs'])
    ->name('studio.sync.logs')->middleware(['auth', 'not.disabled']);
Route::post('/reelsetu/studio/sync', [DashboardController::class, 'studioSync'])
    ->name('studio.sync')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/studio/channels', [DashboardController::class, 'studioChannels'])
    ->name('studio.channels')->middleware(['auth', 'not.disabled']);
Route::post('/reelsetu/studio/switch-channel', [DashboardController::class, 'studioSwitchChannel'])
    ->name('studio.switch.channel')->middleware(['auth', 'not.disabled']);

// Captions (A2 backend)
Route::post('/reelsetu/captions', [CaptionController::class, 'store'])
    ->name('captions.store')->middleware(['auth', 'not.disabled', 'throttle:10,1']);
Route::post('/reelsetu/captions/consent', [CaptionController::class, 'consent'])
    ->name('captions.consent')->middleware(['auth', 'not.disabled', 'throttle:10,1']);
Route::get('/reelsetu/captions/{job}', [CaptionController::class, 'status'])
    ->name('captions.status')->middleware(['auth', 'not.disabled']);
Route::get('/reelsetu/captions/{job}/segments', [CaptionController::class, 'segments'])
    ->name('captions.segments')->middleware(['auth', 'not.disabled']);
Route::patch('/reelsetu/captions/{job}/segments/{segment}', [CaptionController::class, 'updateSegment'])
    ->name('captions.segments.update')->middleware(['auth', 'not.disabled', 'throttle:60,1']);
Route::post('/reelsetu/captions/{job}/segments/{segment}/split', [CaptionController::class, 'splitSegment'])
    ->name('captions.segments.split')->middleware(['auth', 'not.disabled', 'throttle:60,1']);
Route::post('/reelsetu/captions/{job}/segments/{segment}/merge', [CaptionController::class, 'mergeSegment'])
    ->name('captions.segments.merge')->middleware(['auth', 'not.disabled', 'throttle:60,1']);
Route::delete('/reelsetu/captions/{job}/segments/{segment}', [CaptionController::class, 'deleteSegment'])
    ->name('captions.segments.destroy')->middleware(['auth', 'not.disabled', 'throttle:60,1']);

// Admin: AI providers
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/ai-providers', [AiProviderController::class, 'index'])->name('admin.ai.index');
    Route::post('/ai-providers', [AiProviderController::class, 'store'])->name('admin.ai.store');
    Route::patch('/ai-providers/{provider}', [AiProviderController::class, 'update'])->name('admin.ai.update');
    Route::delete('/ai-providers/{provider}', [AiProviderController::class, 'destroy'])->name('admin.ai.destroy');
    Route::post('/ai-providers/{provider}/test', [AiProviderController::class, 'test'])
        ->name('admin.ai.test')->middleware('throttle:10,1');
});

// Redirect old routes
Route::get('/register', fn() => redirect()->route('login'));
Route::get('/password/*', fn() => redirect()->route('login'));