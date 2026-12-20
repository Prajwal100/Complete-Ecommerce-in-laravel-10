<?php

    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Artisan;
    use App\Http\Controllers\AdminController;
    use App\Http\Controllers\Auth\ForgotPasswordController;
    use App\Http\Controllers\FrontendController;
    use App\Http\Controllers\Auth\LoginController;
    use App\Http\Controllers\MessageController;
    use App\Http\Controllers\CartController;
    use App\Http\Controllers\WishlistController;
    use App\Http\Controllers\OrderController;
    use App\Http\Controllers\ProductReviewController;
    use App\Http\Controllers\PostCommentController;
    use App\Http\Controllers\CouponController;
    use App\Http\Controllers\PaypalController;
    use App\Http\Controllers\NotificationController;
    use App\Http\Controllers\HomeController;
    use App\Http\Controllers\ProductAudioController;
    use \UniSharp\LaravelFilemanager\Lfm;
    use App\Http\Controllers\Auth\ResetPasswordController;
    /*
    |--------------------------------------------------------------------------
    | Web Routes
    |--------------------------------------------------------------------------
    |
    | Here is where you can register web routes for your application. These
    | routes are loaded by the RouteServiceProvider within a group which
    | contains the "web" middleware group. Now create something great!
    |
    */

    Auth::routes(['register' => false]);

    Route::get('user/login', [FrontendController::class, 'login'])->name('login.form');
    Route::post('user/login', [FrontendController::class, 'loginSubmit'])->name('login.submit')->middleware('throttle:login');
    Route::post('user/logout', [FrontendController::class, 'logout'])->name('user.logout');

    Route::get('user/register', [FrontendController::class, 'register'])->name('register.form');
    Route::post('user/register', [FrontendController::class, 'registerSubmit'])->name('register.submit')->middleware('throttle:login');

    // Password Reset Routes
    Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email')->middleware('throttle:login');
    Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');

    // Socialite
    Route::get('login/{provider}/', [LoginController::class, 'redirect'])->name('login.redirect');
    Route::get('login/{provider}/callback/', [LoginController::class, 'Callback'])->name('login.callback');

    Route::get('/', [FrontendController::class, 'home'])->name('home');

// Frontend Routes
    Route::get('/home', [FrontendController::class, 'index'])->middleware('auth');
    Route::get('/about-us', [FrontendController::class, 'aboutUs'])->name('about-us');
    Route::get('/contact', [FrontendController::class, 'contact'])->name('contact');
    Route::post('/contact/message', [MessageController::class, 'store'])->name('contact.store')->middleware('throttle:10,1');
    Route::get('product-detail/{slug}', [FrontendController::class, 'productDetail'])->name('product-detail');
    Route::post('product-detail/{slug}/audio', [ProductAudioController::class, 'show'])->name('product.audio')->middleware('throttle:10,1');
    Route::post('/product/search', [FrontendController::class, 'productSearch'])->name('product.search');
    Route::get('/product-cat/{slug}', [FrontendController::class, 'productCat'])->name('product-cat');
    Route::get('/product-sub-cat/{slug}/{sub_slug}', [FrontendController::class, 'productSubCat'])->name('product-sub-cat');
    Route::get('/product-brand/{slug}', [FrontendController::class, 'productBrand'])->name('product-brand');
    Route::get('/product-grids', [FrontendController::class, 'productGrids'])->name('product-grids');
    Route::get('/product-lists', [FrontendController::class, 'productLists'])->name('product-lists');
    Route::match(['get', 'post'], '/filter', [FrontendController::class, 'productFilter'])->name('shop.filter');
// Blog
    Route::get('/blog', [FrontendController::class, 'blog'])->name('blog');
    Route::get('/blog-detail/{slug}', [FrontendController::class, 'blogDetail'])->name('blog.detail');
    Route::get('/blog/search', [FrontendController::class, 'blogSearch'])->name('blog.search');
    Route::post('/blog/filter', [FrontendController::class, 'blogFilter'])->name('blog.filter');
    Route::get('blog-cat/{slug}', [FrontendController::class, 'blogByCategory'])->name('blog.category');
    Route::get('blog-tag/{slug}', [FrontendController::class, 'blogByTag'])->name('blog.tag');

// NewsLetter
    Route::post('/subscribe', [FrontendController::class, 'subscribe'])->name('subscribe')->middleware('throttle:10,1');

// Everything below needs a signed-in customer (or admin).
    Route::middleware('user')->group(function () {
        // Cart
        Route::get('/add-to-cart/{slug}', [CartController::class, 'addToCart'])->name('add-to-cart');
        Route::post('/add-to-cart', [CartController::class, 'singleAddToCart'])->name('single-add-to-cart');
        Route::delete('cart-delete/{id}', [CartController::class, 'cartDelete'])->name('cart-delete');
        Route::post('cart-update', [CartController::class, 'cartUpdate'])->name('cart.update');
        Route::get('/cart', function () {
            return view('frontend.pages.cart');
        })->name('cart');
        Route::get('/checkout', [CartController::class, 'checkout'])->name('checkout');

        // Wishlist
        Route::get('/wishlist', function () {
            return view('frontend.pages.wishlist');
        })->name('wishlist');
        Route::get('/wishlist/{slug}', [WishlistController::class, 'wishlist'])->name('add-to-wishlist');
        Route::delete('wishlist-delete/{id}', [WishlistController::class, 'wishlistDelete'])->name('wishlist-delete');

        // Orders
        Route::post('cart/order', [OrderController::class, 'store'])->name('cart.order');
        Route::get('order/pdf/{id}', [OrderController::class, 'pdf'])->name('order.pdf');
        Route::get('/product/track', [OrderController::class, 'orderTrack'])->name('order.track');
        Route::post('product/track/order', [OrderController::class, 'productTrackOrder'])->name('product.track.order');

        // Coupon
        Route::post('/coupon-store', [CouponController::class, 'couponStore'])->name('coupon-store');

        // Product review and blog comment (creating only; managing them is admin-only)
        Route::post('product/{slug}/review', [ProductReviewController::class, 'store'])->name('review.store');
        Route::post('post/{slug}/comment', [PostCommentController::class, 'store'])->name('post-comment.store');

        // Payment
        Route::get('payment', [PaypalController::class, 'payment'])->name('payment');
        Route::get('cancel', [PaypalController::class, 'cancel'])->name('payment.cancel');
        Route::get('payment/success', [PaypalController::class, 'success'])->name('payment.success');
    });


// Backend section start

    Route::group(['prefix' => '/admin', 'middleware' => ['auth', 'admin']], function () {
        Route::get('/', [AdminController::class, 'index'])->name('admin');
        Route::get('/file-manager', function () {
            return view('backend.layouts.file-manager');
        })->name('file-manager');
        // Maintenance (POST only, admins only)
        Route::post('cache-clear', function () {
            Artisan::call('optimize:clear');
            request()->session()->flash('success', 'Successfully cache cleared.');
            return redirect()->back();
        })->name('cache.clear');
        Route::post('storage-link', [AdminController::class, 'storageLink'])->name('storage.link');
        // Income chart data
        Route::get('/income', [OrderController::class, 'incomeChart'])->name('product.order.income');
        // user route
        Route::resource('users', 'App\Http\Controllers\UsersController');
        // Banner
        Route::resource('banner', 'App\Http\Controllers\BannerController');
        // Brand
        Route::resource('brand', 'App\Http\Controllers\BrandController');
        // Profile
        Route::get('/profile', [AdminController::class, 'profile'])->name('admin-profile');
        Route::post('/profile', [AdminController::class, 'profileUpdate'])->name('profile-update');
        // Category
        Route::resource('/category', 'App\Http\Controllers\CategoryController');
        // Product
        Route::resource('/product', 'App\Http\Controllers\ProductController');
        // Ajax for sub category
        Route::post('/category/{id}/child', [\App\Http\Controllers\CategoryController::class, 'getChildByParent']);
        // POST category
        Route::resource('/post-category', 'App\Http\Controllers\PostCategoryController');
        // Post tag
        Route::resource('/post-tag', 'App\Http\Controllers\PostTagController');
        // Post
        Route::resource('/post', 'App\Http\Controllers\PostController');
        // Message
        Route::resource('/message', 'App\Http\Controllers\MessageController')->except(['store']);
        Route::get('/message/five', [MessageController::class, 'messageFive'])->name('messages.five');

        // Product reviews and blog comments
        Route::resource('/review', ProductReviewController::class)->only(['index', 'edit', 'update', 'destroy']);
        Route::resource('/comment', PostCommentController::class)->only(['index', 'edit', 'update', 'destroy']);

        // Order
        Route::resource('/order', 'App\Http\Controllers\OrderController')->except(['store', 'create']);
        // Shipping
        Route::resource('/shipping', 'App\Http\Controllers\ShippingController');
        // Coupon
        Route::resource('/coupon', 'App\Http\Controllers\CouponController');
        // Settings
        Route::get('settings', [AdminController::class, 'settings'])->name('settings');
        Route::post('setting/update', [AdminController::class, 'settingsUpdate'])->name('settings.update');

        // Notification
        Route::get('/notification/{id}', [NotificationController::class, 'show'])->name('admin.notification');
        Route::get('/notifications', [NotificationController::class, 'index'])->name('all.notification');
        Route::delete('/notification/{id}', [NotificationController::class, 'delete'])->name('notification.delete');
        // Password Change
        Route::get('change-password', [AdminController::class, 'changePassword'])->name('change.password.form');
        Route::post('change-password', [AdminController::class, 'changPasswordStore'])->name('change.password');
    });


// User section start
    Route::group(['prefix' => '/user', 'middleware' => ['user']], function () {
        Route::get('/', [HomeController::class, 'index'])->name('user');
        // Profile
        Route::get('/profile', [HomeController::class, 'profile'])->name('user-profile');
        Route::post('/profile', [HomeController::class, 'profileUpdate'])->name('user-profile-update');
        //  Order
        Route::get('/order', [HomeController::class, 'orderIndex'])->name('user.order.index');
        Route::get('/order/show/{id}', [HomeController::class, 'orderShow'])->name('user.order.show');
        Route::delete('/order/delete/{id}', [HomeController::class, 'userOrderDelete'])->name('user.order.delete');
        // Product Review
        Route::get('/user-review', [HomeController::class, 'productReviewIndex'])->name('user.productreview.index');
        Route::delete('/user-review/delete/{id}', [HomeController::class, 'productReviewDelete'])->name('user.productreview.delete');
        Route::get('/user-review/edit/{id}', [HomeController::class, 'productReviewEdit'])->name('user.productreview.edit');
        Route::patch('/user-review/update/{id}', [HomeController::class, 'productReviewUpdate'])->name('user.productreview.update');

        // Post comment
        Route::get('user-post/comment', [HomeController::class, 'userComment'])->name('user.post-comment.index');
        Route::delete('user-post/comment/delete/{id}', [HomeController::class, 'userCommentDelete'])->name('user.post-comment.delete');
        Route::get('user-post/comment/edit/{id}', [HomeController::class, 'userCommentEdit'])->name('user.post-comment.edit');
        Route::patch('user-post/comment/udpate/{id}', [HomeController::class, 'userCommentUpdate'])->name('user.post-comment.update');

        // Password Change
        Route::get('change-password', [HomeController::class, 'changePassword'])->name('user.change.password.form');
        Route::post('change-password', [HomeController::class, 'changPasswordStore'])->name('user.change.password');

    });

    // File manager: admins only (uploads are validated, see config/lfm.php)
    Route::group(['prefix' => 'laravel-filemanager', 'middleware' => ['web', 'auth', 'admin']], function () {
        Lfm::routes();
    });
