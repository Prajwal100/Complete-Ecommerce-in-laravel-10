<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Order;
use App\Models\ProductReview;
use App\Models\PostComment;
use App\Rules\MatchOldPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * The signed-in customer's own area. Every record is looked up through the
 * current user, so one customer can never see or change another's data.
 */
class HomeController extends Controller
{
    public function index(){
        return view('user.index');
    }

    public function profile(){
        $profile=auth()->user();
        return view('user.users.profile')->with('profile',$profile);
    }

    public function profileUpdate(Request $request){
        $validated = $request->validate([
            'name' => 'required|string|min:2|max:255',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $user = $request->user();
        $user->name = $validated['name'];

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('photos/avatars', 'public');
            $user->photo = '/storage/'.$path;
        }

        if ($user->save()) {
            request()->session()->flash('success','Successfully updated your profile');
        } else {
            request()->session()->flash('error','Please try again!');
        }

        return redirect()->back();
    }

    // Order
    public function orderIndex(){
        $orders=Order::orderBy('id','DESC')->where('user_id',auth()->id())->paginate(10);
        return view('user.order.index')->with('orders',$orders);
    }

    public function userOrderDelete($id)
    {
        $order = $this->ownOrder($id);

        if (in_array($order->status, ['process', 'delivered', 'cancel'], true) || $order->payment_status === 'paid') {
            return redirect()->back()->with('error','You can not delete this order now');
        }

        $order->delete();
        request()->session()->flash('success','Order Successfully deleted');

        return redirect()->route('user.order.index');
    }

    public function orderShow($id)
    {
        $order = $this->ownOrder($id);
        return view('user.order.show')->with('order',$order);
    }

    // Product Review
    public function productReviewIndex(){
        $reviews=ProductReview::getAllUserReview();
        return view('user.review.index')->with('reviews',$reviews);
    }

    public function productReviewEdit($id)
    {
        $review = $this->ownReview($id);
        return view('user.review.edit')->with('review',$review);
    }

    public function productReviewUpdate(Request $request, $id)
    {
        $review = $this->ownReview($id);
        $validated = $request->validate([
            'rate' => 'sometimes|integer|min:1|max:5',
            'review' => 'nullable|string|max:2000',
        ]);

        $review->fill($validated)->save();
        request()->session()->flash('success','Review Successfully updated');

        return redirect()->route('user.productreview.index');
    }

    public function productReviewDelete($id)
    {
        $this->ownReview($id)->delete();
        request()->session()->flash('success','Successfully deleted review');

        return redirect()->route('user.productreview.index');
    }

    public function userComment()
    {
        $comments=PostComment::getAllUserComments();
        return view('user.comment.index')->with('comments',$comments);
    }

    public function userCommentDelete($id){
        $this->ownComment($id)->delete();
        request()->session()->flash('success','Post Comment successfully deleted');

        return back();
    }

    public function userCommentEdit($id)
    {
        return view('user.comment.edit')->with('comment',$this->ownComment($id));
    }

    public function userCommentUpdate(Request $request, $id)
    {
        $comment = $this->ownComment($id);
        $validated = $request->validate([
            'comment' => 'required|string|max:2000',
        ]);

        $comment->fill($validated)->save();
        request()->session()->flash('success','Comment successfully updated');

        return redirect()->route('user.post-comment.index');
    }

    public function changePassword(){
        return view('user.layouts.userPasswordChange');
    }

    public function changPasswordStore(Request $request)
    {
        $request->validate([
            'current_password' => ['required', new MatchOldPassword],
            'new_password' => ['required', Password::min(8)],
            'new_confirm_password' => ['same:new_password'],
        ]);

        $user = $request->user();
        $user->password = Hash::make($request->new_password);
        $user->save();

        return redirect()->route('user')->with('success','Password successfully changed');
    }

    private function ownOrder($id): Order
    {
        return Order::where('user_id', auth()->id())->findOrFail($id);
    }

    private function ownReview($id): ProductReview
    {
        return ProductReview::where('user_id', auth()->id())->findOrFail($id);
    }

    private function ownComment($id): PostComment
    {
        return PostComment::where('user_id', auth()->id())->findOrFail($id);
    }
}
