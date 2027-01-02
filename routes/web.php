<?php

use App\Http\Controllers\AutomationController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\GamehubController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\ThemeAssetController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin;

// Halaman depan game.agusp.id. Tanpa sesi dan cookie; nginx hanya meneruskan "/" dan "/hitung" ke sini.
Route::domain((string) parse_url((string) config('gamehub.url'), PHP_URL_HOST))->withoutMiddleware('web')->group(function () {
    Route::get('/', [GamehubController::class, 'home'])->name('gamehub.home');
    Route::post('/hitung', [GamehubController::class, 'hit'])->middleware('throttle:60,1')->name('gamehub.hit');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:6,1');

    // auth.session: sesi lain otomatis keluar saat kata sandi diganti.
    Route::middleware(['admin', 'auth.session'])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::get('profil', [Admin\AuthController::class, 'editProfile'])->name('profile');
        Route::put('profil', [Admin\AuthController::class, 'updateProfile'])->name('profile.update');

        Route::post('articles/{id}/restore', [Admin\ArticleController::class, 'restore'])->name('articles.restore');
        Route::resource('articles', Admin\ArticleController::class)->except('show');
        Route::resource('pages', Admin\PageController::class)->except('show');
        Route::resource('categories', Admin\CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('tags', Admin\TagController::class)->only(['index', 'update', 'destroy']);

        Route::get('comments', [Admin\CommentController::class, 'index'])->name('comments.index');
        Route::patch('comments/{comment}/approve', [Admin\CommentController::class, 'approve'])->name('comments.approve');
        Route::post('comments/{comment}/reply', [Admin\CommentController::class, 'reply'])->name('comments.reply');
        Route::delete('comments/{comment}', [Admin\CommentController::class, 'destroy'])->name('comments.destroy');

        Route::resource('products', Admin\ProductController::class)->except('show');
        Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');
        Route::patch('customers/{customer}/toggle', [Admin\CustomerController::class, 'toggle'])->name('customers.toggle');
        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
        Route::get('orders/{order}/proof', [Admin\OrderController::class, 'proof'])->name('orders.proof');
        Route::get('themes', [Admin\ThemeController::class, 'index'])->name('themes.index');
        Route::post('themes/activate', [Admin\ThemeController::class, 'activate'])->name('themes.activate');
        Route::put('themes', [Admin\ThemeController::class, 'update'])->name('themes.update');
        Route::post('themes/upload', [Admin\ThemeController::class, 'upload'])->name('themes.upload');
        Route::get('themes/export', [Admin\ThemeController::class, 'export'])->name('themes.export');
        Route::get('themes/sample', [Admin\ThemeController::class, 'sample'])->name('themes.sample');
        Route::post('themes/restore', [Admin\ThemeController::class, 'restore'])->name('themes.restore');
        Route::delete('themes/{key}', [Admin\ThemeController::class, 'destroy'])->name('themes.destroy');
        Route::post('themes/reset', [Admin\ThemeController::class, 'reset'])->name('themes.reset');

        Route::prefix('gamehub')->name('gamehub.')->group(function () {
            Route::get('/', [Admin\GamehubController::class, 'index'])->name('index');
            Route::put('tampilan', [Admin\GamehubController::class, 'update'])->name('update');
            Route::get('game/baru', [Admin\GamehubController::class, 'create'])->name('games.create');
            Route::post('game', [Admin\GamehubController::class, 'store'])->name('games.store');
            Route::get('game/{game}', [Admin\GamehubController::class, 'edit'])->name('games.edit');
            Route::put('game/{game}', [Admin\GamehubController::class, 'save'])->name('games.update');
            Route::patch('game/{game}/tampil', [Admin\GamehubController::class, 'toggle'])->name('games.toggle');
            Route::patch('game/{game}/geser', [Admin\GamehubController::class, 'move'])->name('games.move');
            Route::delete('game/{game}/unggahan', [Admin\GamehubController::class, 'restore'])->name('games.restore');
            Route::delete('game/{game}', [Admin\GamehubController::class, 'destroy'])->name('games.destroy');
        });
        Route::get('iklan', [Admin\AdController::class, 'edit'])->name('ads');
        Route::put('iklan', [Admin\AdController::class, 'update'])->name('ads.update');
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::post('settings/token-otomatisasi', [Admin\SettingController::class, 'automationToken'])->name('settings.automation');
        Route::post('menus/{menu}/items', [Admin\SettingController::class, 'storeMenuItem'])->name('menus.items.store');
        Route::put('menu-items/{item}', [Admin\SettingController::class, 'updateMenuItem'])->name('menus.items.update');
        Route::delete('menu-items/{item}', [Admin\SettingController::class, 'destroyMenuItem'])->name('menus.items.destroy');
    });
});

Route::get('/', [BlogController::class, 'home'])->name('home');
Route::get('/artikel', [BlogController::class, 'index'])->name('articles.index');
Route::get('/artikel/{slug}', [BlogController::class, 'show'])->name('article.show');
Route::post('/artikel/{slug}/komentar', [BlogController::class, 'comment'])
    ->middleware('throttle:5,1')->name('article.comment');
Route::get('/pratinjau/{id}', [AutomationController::class, 'preview'])->whereNumber('id')->middleware('signed')->name('article.preview');
Route::get('/kategori/{category}', [BlogController::class, 'category'])->name('category.show');
Route::get('/tag/{tag}', [BlogController::class, 'tag'])->name('tag.show');
Route::get('/cari', [BlogController::class, 'search'])->name('search');
Route::get('/produk', [StoreController::class, 'index'])->name('store.index');
Route::get('/produk/{product}', [StoreController::class, 'show'])->name('store.show');
Route::post('/produk/{product}/beli', [StoreController::class, 'checkout'])->middleware(['auth:customer', 'throttle:10,1'])->name('store.checkout');
Route::post('/pesanan/{code}/bayar', [StoreController::class, 'pay'])->middleware('throttle:10,1')->name('order.pay');
Route::post('/midtrans/notifikasi', [MidtransController::class, 'notify'])->middleware('throttle:60,1')->name('midtrans.notify');

// Akun pembeli
Route::middleware('guest:customer')->group(function () {
    Route::get('/masuk', [CustomerController::class, 'showLogin'])->name('customer.login');
    Route::post('/masuk', [CustomerController::class, 'login'])->middleware('throttle:6,1');
    Route::get('/daftar', [CustomerController::class, 'showRegister'])->name('customer.register');
    Route::post('/daftar', [CustomerController::class, 'register'])->middleware('throttle:5,1');
});
Route::middleware('auth:customer')->group(function () {
    Route::get('/akun', [CustomerController::class, 'account'])->name('customer.account');
    Route::put('/akun', [CustomerController::class, 'updateProfile'])->name('customer.profile');
    Route::post('/keluar', [CustomerController::class, 'logout'])->name('customer.logout');
});
Route::get('/pesanan/{code}', [StoreController::class, 'order'])->name('order.show');
Route::post('/pesanan/{code}/bukti', [StoreController::class, 'uploadProof'])->middleware('throttle:10,1')->name('order.proof');
Route::get('/unduh/{token}', [StoreController::class, 'download'])->name('order.download');
Route::get('/tema/{key}/style.css', [ThemeAssetController::class, 'css'])->where('key', '[a-z0-9-]+')->name('theme.css');
Route::get('/tema/{key}/file/{path?}', [ThemeAssetController::class, 'asset'])->where(['key' => '[a-z0-9-]+', 'path' => '.*'])->name('theme.asset');
Route::get('/sitemap.xml', [BlogController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [BlogController::class, 'robots'])->name('robots');
Route::get('/ads.txt', [BlogController::class, 'adsTxt'])->name('ads.txt');
Route::get('/feed', [BlogController::class, 'feed'])->name('feed');
Route::get('/{slug}', [BlogController::class, 'page'])
    ->where('slug', '[a-z0-9\-]+')->name('page.show');
