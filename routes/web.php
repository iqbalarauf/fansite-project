<?php

use App\Enums\ContentSection;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\AdminSearchController;
use App\Http\Controllers\ConcertEventsController;
use App\Http\Controllers\Content\CategoryController;
use App\Http\Controllers\Content\EditorImageController;
use App\Http\Controllers\Content\EditorStatisticController;
use App\Http\Controllers\Content\GalleryController;
use App\Http\Controllers\Content\MessageBoardController;
use App\Http\Controllers\Content\PostController;
use App\Http\Controllers\Content\TimelineController;
use App\Http\Controllers\Content\TriviaController;
use App\Http\Controllers\CustomPageController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LiveRecordingController;
use App\Http\Controllers\LiveStreamingController;
use App\Http\Controllers\LiveStreamingDashboardController;
use App\Http\Controllers\LiveTranscriptController;
use App\Http\Controllers\MagazineController;
use App\Http\Controllers\MeetGreetEventsController;
use App\Http\Controllers\MerchandiseController;
use App\Http\Controllers\PublicGalleryController;
use App\Http\Controllers\PublicMagazineController;
use App\Http\Controllers\PublicMerchandiseController;
use App\Http\Controllers\PublicMessageBoardController;
use App\Http\Controllers\PublicPhotoboothController;
use App\Http\Controllers\PublicPostController;
use App\Http\Controllers\PublicTimelineController;
use App\Http\Controllers\PublicTriviaController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ShowTeaterCategoriesController;
use App\Http\Controllers\ShowTeaterController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('home');

Route::get('about/fansite', [AboutController::class, 'fansite'])->name('about.fansite');
Route::get('about/{slug?}', [AboutController::class, 'show'])->name('about.show');

Route::get('majalah', [PublicMagazineController::class, 'index'])->middleware(['feature:magazines', 'throttle:60,1'])->name('magazine.index');
Route::get('majalah/{magazine:slug}', [PublicMagazineController::class, 'show'])->middleware(['feature:magazines', 'throttle:60,1'])->name('magazine.show');
Route::get('majalah/{magazine:slug}/download', [PublicMagazineController::class, 'download'])->middleware(['feature:magazines', 'throttle:10,1'])->name('magazine.download');

Route::get('news', [PublicPostController::class, 'index'])->defaults('section', 'news')->middleware('feature:news')->name('news.index');
Route::get('news/{post}', [PublicPostController::class, 'show'])->defaults('section', 'news')->middleware('feature:news')->name('news.show');
Route::get('blog', [PublicPostController::class, 'index'])->defaults('section', 'blog')->middleware('feature:blog')->name('blog.index');
Route::get('blog/{post}', [PublicPostController::class, 'show'])->defaults('section', 'blog')->middleware('feature:blog')->name('blog.show');

Route::get('schedule', ScheduleController::class)->name('schedule.index');

Route::get('galeri', [PublicGalleryController::class, 'index'])->name('gallery.index');

Route::get('timeline', [PublicTimelineController::class, 'index'])->middleware('feature:timeline')->name('timeline.index');

Route::get('trivia', [PublicTriviaController::class, 'index'])->middleware('feature:trivia')->name('trivia.index');

Route::get('message-board', [PublicMessageBoardController::class, 'index'])->middleware(['feature:message_board', 'throttle:60,1'])->name('message-board.index');
Route::post('message-board', [PublicMessageBoardController::class, 'store'])->middleware(['feature:message_board', 'throttle:message-board'])->name('message-board.store');

Route::get('merchandise', [PublicMerchandiseController::class, 'index'])->middleware('feature:merchandise')->name('merchandise.index');
Route::get('merchandise/{merchandiseProduct:slug}', [PublicMerchandiseController::class, 'show'])->middleware('feature:merchandise')->name('merchandise.show');

Route::get('photobooth/{slug?}', [PublicPhotoboothController::class, 'show'])
    ->middleware(['feature:photobooth', 'throttle:30,1'])
    ->name('photobooth.show');

Route::middleware(['auth'])->get('admin/search', AdminSearchController::class)->name('admin.search');

Route::middleware(['auth', 'block-view-only-writes'])->group(function () {
    Route::middleware('role:super_admin,view_only,bank_data_admin')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Show Teater
        Route::get('show-teater', [ShowTeaterController::class, 'index'])->name('show-teater.index');
        Route::get('show-teater/export', [ShowTeaterController::class, 'export'])->name('show-teater.export');
        Route::post('show-teater', [ShowTeaterController::class, 'store'])->name('show-teater.store');
        Route::put('show-teater/{id}', [ShowTeaterController::class, 'update'])->name('show-teater.update');
        Route::post('show-teater/{id}/confirm', [ShowTeaterController::class, 'confirmMemberShow'])->name('show-teater.confirm');
        Route::post('show-teater/{id}/reject', [ShowTeaterController::class, 'rejectMemberShow'])->name('show-teater.reject');
        Route::post('show-teater/fetch', [ShowTeaterController::class, 'fetchManually'])->name('show-teater.fetch-manually');
        Route::post('show-teater/predictor', [ShowTeaterController::class, 'savePredictor'])->name('show-teater.predictor');

        // Show Teater Categories
        Route::get('show-teater/categories', [ShowTeaterCategoriesController::class, 'index'])->name('show-teater.categories.index');
        Route::post('show-teater/categories', [ShowTeaterCategoriesController::class, 'store'])->name('show-teater.categories.store');
        Route::put('show-teater/categories/{id}', [ShowTeaterCategoriesController::class, 'update'])->name('show-teater.categories.update');
        Route::post('show-teater/categories/{id}/toggle-status', [ShowTeaterCategoriesController::class, 'toggleStatus'])->name('show-teater.categories.toggle-status');

        // Meet & Greet Events
        Route::get('meet-greet-events', [MeetGreetEventsController::class, 'index'])->name('meet-greet-events.index');
        Route::get('meet-greet-events/export', [MeetGreetEventsController::class, 'export'])->name('meet-greet-events.export');
        Route::post('meet-greet-events', [MeetGreetEventsController::class, 'store'])->name('meet-greet-events.store');
        Route::put('meet-greet-events/{meetGreetEvent}', [MeetGreetEventsController::class, 'update'])->name('meet-greet-events.update');
        Route::delete('meet-greet-events/{meetGreetEvent}', [MeetGreetEventsController::class, 'destroy'])->name('meet-greet-events.destroy');

        // Concerts Events
        Route::get('concert-events', [ConcertEventsController::class, 'index'])->name('concert-events.index');
        Route::get('concert-events/export', [ConcertEventsController::class, 'export'])->name('concert-events.export');
        Route::post('concert-events', [ConcertEventsController::class, 'store'])->name('concert-events.store');
        Route::put('concert-events/{concertEvent}', [ConcertEventsController::class, 'update'])->name('concert-events.update');
        Route::delete('concert-events/{concertEvent}', [ConcertEventsController::class, 'destroy'])->name('concert-events.destroy');

        // Live Streaming
        Route::get('live-streaming', [LiveStreamingController::class, 'index'])->name('live-streaming.index');
        Route::get('live-transcript', [LiveTranscriptController::class, 'index'])->middleware('feature:live_transcript')->name('live-transcript.index');
        Route::get('live-streaming/export', [LiveStreamingController::class, 'export'])->name('live-streaming.export');
        Route::post('live-streaming', [LiveStreamingController::class, 'store'])->name('live-streaming.store');
        Route::post('live-streaming/fetch', [LiveStreamingController::class, 'fetchManually'])->name('live-streaming.fetch-manually');
        Route::put('live-streaming/{liveStreaming}', [LiveStreamingController::class, 'update'])->name('live-streaming.update');
        Route::get('live-streaming/{liveStreaming}/transcript', [LiveTranscriptController::class, 'show'])->middleware('feature:live_transcript')->name('live-streaming.transcript.show');
        Route::post('live-streaming/{liveStreaming}/transcript/upload', [LiveTranscriptController::class, 'upload'])->middleware('feature:live_transcript')->name('live-streaming.transcript.upload');
        Route::post('live-streaming/{liveStreaming}/transcript/transcribe', [LiveTranscriptController::class, 'transcribe'])->middleware('feature:live_transcript')->name('live-streaming.transcript.transcribe');

        // Live Recording management
        Route::delete('live-recordings/{recording}', [LiveRecordingController::class, 'destroy'])->middleware('feature:live_recording')->name('live-recordings.destroy');
    });

    Route::middleware('role:super_admin,view_only,bank_data_admin,content_creator')->group(function () {
        Route::get('live-streaming/dashboard', [LiveStreamingDashboardController::class, 'index'])->name('live-streaming.dashboard');
        Route::middleware('feature:live_recording')->group(function (): void {
            Route::get('live-recordings', [LiveRecordingController::class, 'index'])->name('live-recordings.index');
            Route::get('live-recordings/{recording}/download', [LiveRecordingController::class, 'download'])->name('live-recordings.download');
            Route::get('live-recordings/{recording}', [LiveRecordingController::class, 'preview'])->name('live-recordings.preview');
        });
    });

    Route::middleware('role:super_admin,view_only')->group(function () {
        Route::get('pages', [CustomPageController::class, 'index'])->name('pages.index');
        Route::view('pages/create', 'custom-pages.admin')->name('pages.create');
        Route::get('pages/{customPage}/edit', [CustomPageController::class, 'edit'])->name('pages.edit');
        Route::post('pages/{customPage}/duplicate', [CustomPageController::class, 'duplicate'])->name('pages.duplicate');
        Route::delete('pages/{customPage}', [CustomPageController::class, 'destroy'])->name('pages.destroy');

        // Majalah
        Route::middleware('feature:magazines')->group(function (): void {
            Route::get('magazines', [MagazineController::class, 'index'])->name('magazines.index');
            Route::post('magazines', [MagazineController::class, 'store'])->name('magazines.store');
            Route::put('magazines/{magazine}', [MagazineController::class, 'update'])->name('magazines.update');
            Route::post('magazines/{magazine}/main', [MagazineController::class, 'setMain'])->name('magazines.set-main');
            Route::delete('magazines/{magazine}', [MagazineController::class, 'destroy'])->name('magazines.destroy');
        });

        Route::prefix('content/news')->name('content.news.')->middleware('feature:news')->group(function (): void {
            Route::get('/', [PostController::class, 'index'])->defaults('section', ContentSection::News->value)->name('index');
            Route::get('create', [PostController::class, 'create'])->defaults('section', ContentSection::News->value)->name('create');
            Route::post('/', [PostController::class, 'store'])->defaults('section', ContentSection::News->value)->name('store');
            Route::get('{id}/edit', [PostController::class, 'edit'])->defaults('section', ContentSection::News->value)->name('edit');
            Route::put('{id}', [PostController::class, 'update'])->defaults('section', ContentSection::News->value)->name('update');
            Route::delete('{id}', [PostController::class, 'destroy'])->defaults('section', ContentSection::News->value)->name('destroy');
        });

        Route::middleware('feature:timeline')->group(function (): void {
            Route::get('content/timeline', [TimelineController::class, 'index'])->name('content.timeline.index');
            Route::post('content/timeline', [TimelineController::class, 'store'])->name('content.timeline.store');
            Route::put('content/timeline/{timeline}', [TimelineController::class, 'update'])->name('content.timeline.update');
            Route::delete('content/timeline/{timeline}', [TimelineController::class, 'destroy'])->name('content.timeline.destroy');
        });

        Route::middleware('feature:trivia')->group(function (): void {
            Route::get('content/trivia', [TriviaController::class, 'index'])->name('content.trivia.index');
            Route::post('content/trivia', [TriviaController::class, 'store'])->name('content.trivia.store');
            Route::put('content/trivia/{trivia}', [TriviaController::class, 'update'])->name('content.trivia.update');
            Route::delete('content/trivia/{trivia}', [TriviaController::class, 'destroy'])->name('content.trivia.destroy');
        });
    });

    Route::middleware('role:super_admin,view_only,content_creator')->group(function () {
        Route::post('content/editor/image', EditorImageController::class)->name('content.editor.image');
        Route::post('content/editor/image/remote', [EditorImageController::class, 'importRemote'])->name('content.editor.image.remote');
        Route::post('content/editor/statistic', EditorStatisticController::class)->name('content.editor.statistic');

        Route::prefix('content/blog')->name('content.blog.')->middleware('feature:blog')->group(function (): void {
            Route::get('/', [PostController::class, 'index'])->defaults('section', ContentSection::Blog->value)->name('index');
            Route::get('create', [PostController::class, 'create'])->defaults('section', ContentSection::Blog->value)->name('create');
            Route::post('/', [PostController::class, 'store'])->defaults('section', ContentSection::Blog->value)->name('store');
            Route::get('{id}/edit', [PostController::class, 'edit'])->defaults('section', ContentSection::Blog->value)->name('edit');
            Route::put('{id}', [PostController::class, 'update'])->defaults('section', ContentSection::Blog->value)->name('update');
            Route::delete('{id}', [PostController::class, 'destroy'])->defaults('section', ContentSection::Blog->value)->name('destroy');
        });

        Route::prefix('content/categories')->name('content.categories.')->middleware('feature:news,blog')->group(function (): void {
            Route::get('/', [CategoryController::class, 'index'])->name('index');
            Route::post('/', [CategoryController::class, 'store'])->name('store');
            Route::put('{id}', [CategoryController::class, 'update'])->name('update');
            Route::delete('{id}', [CategoryController::class, 'destroy'])->name('destroy');
        });

        Route::get('content/gallery', [GalleryController::class, 'index'])->name('content.gallery.index');
        Route::post('content/gallery/photos', [GalleryController::class, 'storePhoto'])->name('content.gallery.photos.store');
        Route::put('content/gallery/photos/{galleryPhoto}', [GalleryController::class, 'updatePhoto'])->name('content.gallery.photos.update');
        Route::delete('content/gallery/photos/{galleryPhoto}', [GalleryController::class, 'destroyPhoto'])->name('content.gallery.photos.destroy');
        Route::post('content/gallery/videos', [GalleryController::class, 'storeVideo'])->name('content.gallery.videos.store');
        Route::put('content/gallery/videos/{galleryVideo}', [GalleryController::class, 'updateVideo'])->name('content.gallery.videos.update');
        Route::delete('content/gallery/videos/{galleryVideo}', [GalleryController::class, 'destroyVideo'])->name('content.gallery.videos.destroy');
    });

    Route::middleware('role:super_admin')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->middleware('throttle:30,1')->name('users.store');
        Route::put('users/{user}', [UserController::class, 'update'])->middleware('throttle:30,1')->name('users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('throttle:30,1')->name('users.destroy');

        Route::livewire('content/about', 'pages::about.manage')->name('about.edit');

        Route::middleware('feature:message_board')->group(function (): void {
            Route::get('content/message-board', [MessageBoardController::class, 'index'])->name('content.message-board.index');
            Route::delete('content/message-board/{messageBoardMessage}', [MessageBoardController::class, 'destroy'])->name('content.message-board.destroy');
        });

        // Merchandise (katalog produk)
        Route::prefix('merch/manage')->name('merchandise.admin.')->middleware('feature:merchandise')->group(function (): void {
            Route::get('/', [MerchandiseController::class, 'index'])->name('index');
            Route::post('/', [MerchandiseController::class, 'store'])->name('store');
            Route::put('{merchandiseProduct}', [MerchandiseController::class, 'update'])->name('update');
            Route::delete('{merchandiseProduct}', [MerchandiseController::class, 'destroy'])->name('destroy');
        });

        Route::livewire('sheet-integration', 'pages::sheet-integration.comparison')->middleware('sheet-integration')->name('sheet-integration.comparison');
    });
});

require __DIR__.'/settings.php';

Route::get('{customPage:slug}', [CustomPageController::class, 'show'])->name('custom-pages.show');
