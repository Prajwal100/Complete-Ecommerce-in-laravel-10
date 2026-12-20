<?php

namespace App\Http\Controllers;
use App\Models\Banner;
use App\Models\Product;
use App\Models\Category;
use App\Models\PostTag;
use App\Models\PostCategory;
use App\Models\Post;
use App\Models\Cart;
use App\Models\Brand;
use App\Models\User;
use Auth;
use Session;
use Newsletter;
use DB;
use Hash;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
class FrontendController extends Controller
{
   
    public function index(Request $request){
        return redirect()->route($request->user()->role);
    }

    public function home(){
        $featured=Product::with('cat_info')->where('status','active')->where('is_featured',1)->orderBy('price','DESC')->limit(2)->get();
        $posts=Post::with('cat_info')->where('status','active')->orderBy('id','DESC')->limit(3)->get();
        $banners=Banner::where('status','active')->limit(3)->orderBy('id','DESC')->get();
        // return $banner;
        $products=Product::with('cat_info')->where('status','active')->orderBy('id','DESC')->limit(8)->get();
        $category=Category::where('status','active')->where('is_parent',1)->orderBy('title','ASC')->get();
        // return $category;
        return view('frontend.index')
                ->with('featured',$featured)
                ->with('posts',$posts)
                ->with('banners',$banners)
                ->with('product_lists',$products)
                ->with('category_lists',$category);
    }   

    public function aboutUs(){
        return view('frontend.pages.about-us');
    }

    public function contact(){
        return view('frontend.pages.contact');
    }

    public function productDetail($slug){
        $product_detail = Product::with(['cat_info', 'sub_cat_info', 'brand', 'getReview'])
            ->where('slug', $slug)->where('status', 'active')->firstOrFail();
        return view('frontend.pages.product_detail')->with('product_detail',$product_detail);
    }

    public function productGrids(Request $request){
        return $this->shop($request, 'grid');
    }

    public function productLists(Request $request){
        return $this->shop($request, 'list');
    }

    // Old filter form (POST). The new shop page filters with a plain GET form;
    // this turns old-style requests into the same query string.
    public function productFilter(Request $request){
        $query = array_filter([
            'category' => implode(',', (array) $request->input('category', [])),
            'brand' => implode(',', (array) $request->input('brand', [])),
            'price' => $request->input('price_range'),
            'show' => $request->input('show'),
            'sortBy' => $request->input('sortBy'),
        ], 'filled');

        return redirect()->route('product-grids', $query);
    }

    public function productSearch(Request $request){
        return $this->shop($request, 'grid');
    }

    // Category, sub-category and brand pages: paginated (they used to load
    // every product at once, which made big shops slow, issue #104).
    public function productBrand(Request $request){
        $brand = Brand::where('slug', $request->slug)->firstOrFail();
        return $this->shop($request, 'grid', fn ($query) => $query->where('brand_id', $brand->id), $brand->title);
    }
    public function productCat(Request $request){
        $category = Category::where('slug', $request->slug)->firstOrFail();
        return $this->shop($request, 'grid', fn ($query) => $query->where('cat_id', $category->id), $category->title, $category);
    }
    public function productSubCat(Request $request){
        $parent = Category::where('slug', $request->slug)->firstOrFail();
        $category = Category::where('slug', $request->sub_slug)->firstOrFail();
        return $this->shop($request, 'grid', fn ($query) => $query->where('child_cat_id', $category->id), $category->title, $parent);
    }

    /**
     * Every product listing (shop, search, category, sub-category, brand) uses this.
     * Filters come from the query string, as comma lists or arrays:
     * ?category=a,b&brand=c&price=10-50&sortBy=price_asc&show=12&search=shirt&view=list
     */
    private function shop(Request $request, string $defaultView, ?\Closure $scope = null, ?string $heading = null, ?Category $category = null)
    {
        $list = fn (string $key) => array_values(array_filter(array_map('trim',
            is_array($request->input($key)) ? $request->input($key) : explode(',', (string) $request->input($key))
        ), 'strlen'));

        $query = Product::with('cat_info')->where('status', 'active');

        if ($scope) {
            $scope($query);
        }

        $search = trim((string) $request->input('search'));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where('title', 'like', $like)
                    ->orWhere('summary', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });
        }

        if ($categories = $list('category')) {
            $query->whereIn('cat_id', Category::whereIn('slug', $categories)->pluck('id'));
        }

        if ($brands = $list('brand')) {
            $query->whereIn('brand_id', Brand::whereIn('slug', $brands)->pluck('id'));
        }

        $min = $request->input('min_price', Str::before((string) $request->input('price'), '-'));
        $max = $request->input('max_price', Str::contains((string) $request->input('price'), '-') ? Str::after((string) $request->input('price'), '-') : null);
        if (is_numeric($min)) {
            $query->where('price', '>=', (float) $min);
        }
        if (is_numeric($max)) {
            $query->where('price', '<=', (float) $max);
        }

        $sort = (string) $request->input('sortBy', 'newest');
        match ($sort) {
            'price', 'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'title' => $query->orderBy('title'),
            default => $query->orderByDesc('id'),
        };

        $view = in_array($request->query('view'), ['grid', 'list'], true) ? $request->query('view') : $defaultView;
        $perPage = (int) $request->input('show', $view === 'grid' ? 12 : 6);
        $perPage = in_array($perPage, [6, 9, 12, 15, 21, 24, 30], true) ? $perPage : ($view === 'grid' ? 12 : 6);

        $products = $query->paginate($perPage)->withQueryString();
        $recent_products = Product::where('status', 'active')->orderBy('id', 'DESC')->limit(3)->get();

        return view($view === 'grid' ? 'frontend.pages.product-grids' : 'frontend.pages.product-lists', [
            'products' => $products,
            'recent_products' => $recent_products,
            'heading' => $heading ?? ($search !== '' ? 'Results for “'.$search.'”' : 'Shop'),
            'currentCategory' => $category,
            'filters' => [
                'category' => $categories,
                'brand' => $brands,
                'min_price' => is_numeric($min) ? $min : null,
                'max_price' => is_numeric($max) ? $max : null,
                'sortBy' => $sort,
                'search' => $search,
            ],
            'layout' => $view,
        ]);
    }

    public function blog(Request $request){
        $post = Post::query();
        
        if ($request->filled('category')) {
            $slug = explode(',', $request->input('category'));
            $cat_ids = PostCategory::select('id')->whereIn('slug', $slug)->pluck('id')->toArray();
            $post->whereIn('post_cat_id', $cat_ids);
        }
        
        if ($request->filled('tag')) {
            $slug = explode(',', $request->input('tag'));
            $tag_ids = PostTag::select('id')->whereIn('slug', $slug)->pluck('id')->toArray();
            $post->whereIn('post_tag_id', $tag_ids);
        }

        $perPage = $request->input('show', 9);
        $perPage = in_array($perPage, [9, 15, 21, 30]) ? (int)$perPage : 9;
        
        $post = $post->where('status', 'active')->orderBy('id', 'DESC')->paginate($perPage);
        $rcnt_post = Post::where('status', 'active')->orderBy('id', 'DESC')->limit(3)->get();
        
        return view('frontend.pages.blog')
            ->with('posts', $post)
            ->with('recent_posts', $rcnt_post);
    }

    public function blogDetail($slug){
        $post=Post::getPostBySlug($slug) ?? abort(404);
        $rcnt_post=Post::where('status','active')->orderBy('id','DESC')->limit(3)->get();
        // return $post;
        return view('frontend.pages.blog-detail')->with('post',$post)->with('recent_posts',$rcnt_post);
    }

    public function blogSearch(Request $request){
        // return $request->all();
        $rcnt_post=Post::where('status','active')->orderBy('id','DESC')->limit(3)->get();
        $search = trim((string) $request->input('search'));
        $like = '%'.addcslashes($search, '%_\\').'%';
        $posts = Post::where('status', 'active')
            ->where(fn ($q) => $q->where('title', 'like', $like)
                ->orWhere('quote', 'like', $like)
                ->orWhere('summary', 'like', $like)
                ->orWhere('description', 'like', $like))
            ->orderBy('id', 'DESC')
            ->paginate(8)->withQueryString();
        return view('frontend.pages.blog')->with('posts',$posts)->with('recent_posts',$rcnt_post);
    }

    public function blogFilter(Request $request){
        $data=$request->all();
        // return $data;
        $catURL="";
        if(!empty($data['category'])){
            foreach($data['category'] as $category){
                if(empty($catURL)){
                    $catURL .='&category='.$category;
                }
                else{
                    $catURL .=','.$category;
                }
            }
        }

        $tagURL="";
        if(!empty($data['tag'])){
            foreach($data['tag'] as $tag){
                if(empty($tagURL)){
                    $tagURL .='&tag='.$tag;
                }
                else{
                    $tagURL .=','.$tag;
                }
            }
        }
        // return $tagURL;
            // return $catURL;
        return redirect()->route('blog',$catURL.$tagURL);
    }

    public function blogByCategory(Request $request){
        $category = PostCategory::where('slug', $request->slug)->firstOrFail();
        $posts = Post::where('post_cat_id', $category->id)->where('status', 'active')->orderBy('id', 'DESC')->paginate(9)->withQueryString();
        $rcnt_post=Post::where('status','active')->orderBy('id','DESC')->limit(3)->get();
        return view('frontend.pages.blog')->with('posts',$posts)->with('recent_posts',$rcnt_post);
    }

    public function blogByTag(Request $request){
        // dd($request->slug);
        $post=Post::getBlogByTag($request->slug);
        // return $post;
        $rcnt_post=Post::where('status','active')->orderBy('id','DESC')->limit(3)->get();
        return view('frontend.pages.blog')->with('posts',$post)->with('recent_posts',$rcnt_post);
    }

    // Login
    public function login(){
        return view('frontend.pages.login');
    }
    public function loginSubmit(Request $request){
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);
        if(Auth::attempt(['email' => $data['email'], 'password' => $data['password'],'status'=>'active'], $request->boolean('remember'))){
            $request->session()->regenerate();
            request()->session()->flash('success','Successfully login');
            return redirect()->intended(route('home'));
        }
        else{
            request()->session()->flash('error','Invalid email and password pleas try again!');
            return redirect()->back()->withInput($request->only('email'));
        }
    }

    public function logout(Request $request){
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        request()->session()->flash('success','Logout successfully');
        return redirect()->route('home');
    }

    public function register(){
        return view('frontend.pages.register');
    }
    public function registerSubmit(Request $request){
        $data = $request->validate([
            'name'=>'string|required|min:2|max:255',
            // issue #137: a real email address, stored lowercase
            'email'=>'required|string|email|max:255|unique:users,email',
            'password'=>['required','confirmed', \Illuminate\Validation\Rules\Password::min(8)],
        ]);
        $user = $this->create($data);
        // Sign the new customer in (the old code only set a session flag, so
        // adding to cart right after registering gave a 500).
        Auth::login($user);
        $request->session()->regenerate();
        request()->session()->flash('success','Successfully registered');
        return redirect()->route('home');
    }
    public function create(array $data){
        $user = new User([
            'name'=>$data['name'],
            'email'=>strtolower(trim($data['email'])),
            'password'=>Hash::make($data['password']),
        ]);
        $user->forceFill(['role'=>'user','status'=>'active'])->save();
        return $user;
    }
    // Reset password
    public function showResetForm(){
        return view('auth.passwords.old-reset');
    }

    public function subscribe(Request $request){
        if(! Newsletter::isSubscribed($request->email)){
                Newsletter::subscribePending($request->email);
                if(Newsletter::lastActionSucceeded()){
                    request()->session()->flash('success','Subscribed! Please check your email');
                    return redirect()->route('home');
                }
                else{
                    Newsletter::getLastError();
                    return back()->with('error','Something went wrong! please try again');
                }
            }
            else{
                request()->session()->flash('error','Already Subscribed');
                return back();
            }
    }
    
}
