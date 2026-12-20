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
        $featured=Product::where('status','active')->where('is_featured',1)->orderBy('price','DESC')->limit(2)->get();
        $posts=Post::where('status','active')->orderBy('id','DESC')->limit(3)->get();
        $banners=Banner::where('status','active')->limit(3)->orderBy('id','DESC')->get();
        // return $banner;
        $products=Product::where('status','active')->orderBy('id','DESC')->limit(8)->get();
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
        $product_detail= Product::getProductBySlug($slug);
        // dd($product_detail);
        return view('frontend.pages.product_detail')->with('product_detail',$product_detail);
    }

    public function productGrids(Request $request){
        $products = Product::query();
        
        if ($request->filled('category')) {
            $slug = explode(',', $request->input('category'));
            $cat_ids = Category::select('id')->whereIn('slug', $slug)->pluck('id')->toArray();
            $products->whereIn('cat_id', $cat_ids);
        }
        
        if ($request->filled('brand')) {
            $slugs = explode(',', $request->input('brand'));
            $brand_ids = Brand::select('id')->whereIn('slug', $slugs)->pluck('id')->toArray();
            $products->whereIn('brand_id', $brand_ids);
        }
        
        if ($request->filled('sortBy')) {
            if ($request->input('sortBy') == 'title') {
                $products = $products->where('status', 'active')->orderBy('title', 'ASC');
            }
            if ($request->input('sortBy') == 'price') {
                $products = $products->orderBy('price', 'ASC');
            }
        }

        if ($request->filled('price')) {
            $price = explode('-', $request->input('price'));
            if (count($price) == 2 && is_numeric($price[0]) && is_numeric($price[1])) {
                $products->whereBetween('price', [(float)$price[0], (float)$price[1]]);
            }
        }

        $recent_products = Product::where('status', 'active')->orderBy('id', 'DESC')->limit(3)->get();
        
        $perPage = $request->input('show', 9);
        $perPage = in_array($perPage, [9, 15, 21, 30]) ? (int)$perPage : 9;
        
        $products = $products->where('status', 'active')->paginate($perPage);
      
        return view('frontend.pages.product-grids')
            ->with('products', $products)
            ->with('recent_products', $recent_products);
    }
    public function productLists(Request $request){
        $products = Product::query();
        
        if ($request->filled('category')) {
            $slug = explode(',', $request->input('category'));
            $cat_ids = Category::select('id')->whereIn('slug', $slug)->pluck('id')->toArray();
            $products->whereIn('cat_id', $cat_ids);
        }
        
        if ($request->filled('brand')) {
            $slugs = explode(',', $request->input('brand'));
            $brand_ids = Brand::select('id')->whereIn('slug', $slugs)->pluck('id')->toArray();
            $products->whereIn('brand_id', $brand_ids);
        }
        
        if ($request->filled('sortBy')) {
            if ($request->input('sortBy') == 'title') {
                $products = $products->where('status', 'active')->orderBy('title', 'ASC');
            }
            if ($request->input('sortBy') == 'price') {
                $products = $products->orderBy('price', 'ASC');
            }
        }

        if ($request->filled('price')) {
            $price = explode('-', $request->input('price'));
            if (count($price) == 2 && is_numeric($price[0]) && is_numeric($price[1])) {
                $products->whereBetween('price', [(float)$price[0], (float)$price[1]]);
            }
        }

        $recent_products = Product::where('status', 'active')->orderBy('id', 'DESC')->limit(3)->get();
        
        $perPage = $request->input('show', 6);
        $perPage = in_array($perPage, [6, 9, 15, 21, 30]) ? (int)$perPage : 6;
        
        $products = $products->where('status', 'active')->paginate($perPage);

      
        return view('frontend.pages.product-lists')->with('products',$products)->with('recent_products',$recent_products);
    }
    public function productFilter(Request $request){
            $data= $request->all();
            // return $data;
            $showURL="";
            if(!empty($data['show'])){
                $showURL .='&show='.$data['show'];
            }

            $sortByURL='';
            if(!empty($data['sortBy'])){
                $sortByURL .='&sortBy='.$data['sortBy'];
            }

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

            $brandURL="";
            if(!empty($data['brand'])){
                foreach($data['brand'] as $brand){
                    if(empty($brandURL)){
                        $brandURL .='&brand='.$brand;
                    }
                    else{
                        $brandURL .=','.$brand;
                    }
                }
            }
            // return $brandURL;

            $priceRangeURL="";
            if(!empty($data['price_range'])){
                $priceRangeURL .='&price='.$data['price_range'];
            }
            if(request()->is('e-shop.loc/product-grids')){
                return redirect()->route('product-grids',$catURL.$brandURL.$priceRangeURL.$showURL.$sortByURL);
            }
            else{
                return redirect()->route('product-lists',$catURL.$brandURL.$priceRangeURL.$showURL.$sortByURL);
            }
    }
    public function productSearch(Request $request){
        $recent_products=Product::where('status','active')->orderBy('id','DESC')->limit(3)->get();
        $products=Product::orwhere('title','like','%'.$request->search.'%')
                    ->orwhere('slug','like','%'.$request->search.'%')
                    ->orwhere('description','like','%'.$request->search.'%')
                    ->orwhere('summary','like','%'.$request->search.'%')
                    ->orwhere('price','like','%'.$request->search.'%')
                    ->orderBy('id','DESC')
                    ->paginate('9');
        return view('frontend.pages.product-grids')->with('products',$products)->with('recent_products',$recent_products);
    }

    // Category, sub-category and brand pages: paginated (they used to load
    // every product at once, which made big shops slow, issue #104).
    public function productBrand(Request $request){
        $brand = Brand::where('slug', $request->slug)->firstOrFail();
        return $this->productListing($request, Product::where('brand_id', $brand->id));
    }
    public function productCat(Request $request){
        $category = Category::where('slug', $request->slug)->firstOrFail();
        return $this->productListing($request, Product::where('cat_id', $category->id));
    }
    public function productSubCat(Request $request){
        $category = Category::where('slug', $request->sub_slug)->firstOrFail();
        return $this->productListing($request, Product::where('child_cat_id', $category->id));
    }

    private function productListing(Request $request, $query)
    {
        $grid = $request->query('view') === 'grid';
        $perPage = (int) $request->input('show', $grid ? 9 : 6);
        $perPage = in_array($perPage, [6, 9, 15, 21, 30], true) ? $perPage : ($grid ? 9 : 6);

        $products = $query->where('status', 'active')->orderBy('id', 'DESC')->paginate($perPage)->withQueryString();
        $recent_products = Product::where('status', 'active')->orderBy('id', 'DESC')->limit(3)->get();

        return view($grid ? 'frontend.pages.product-grids' : 'frontend.pages.product-lists')
            ->with('products', $products)
            ->with('recent_products', $recent_products);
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
        $post=Post::getPostBySlug($slug);
        $rcnt_post=Post::where('status','active')->orderBy('id','DESC')->limit(3)->get();
        // return $post;
        return view('frontend.pages.blog-detail')->with('post',$post)->with('recent_posts',$rcnt_post);
    }

    public function blogSearch(Request $request){
        // return $request->all();
        $rcnt_post=Post::where('status','active')->orderBy('id','DESC')->limit(3)->get();
        $posts=Post::orwhere('title','like','%'.$request->search.'%')
            ->orwhere('quote','like','%'.$request->search.'%')
            ->orwhere('summary','like','%'.$request->search.'%')
            ->orwhere('description','like','%'.$request->search.'%')
            ->orwhere('slug','like','%'.$request->search.'%')
            ->orderBy('id','DESC')
            ->paginate(8);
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
        $post=PostCategory::getBlogByCategory($request->slug);
        $rcnt_post=Post::where('status','active')->orderBy('id','DESC')->limit(3)->get();
        return view('frontend.pages.blog')->with('posts',$post->post)->with('recent_posts',$rcnt_post);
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
