<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Post;
use Notification;
use App\Models\User;
use App\Notifications\StatusNotification;
use App\Models\PostComment;
class PostCommentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));

        $comments = PostComment::with(['user_info', 'post'])
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($q) => $q->where('comment', 'like', $like)
                    ->orWhereHas('post', fn ($q) => $q->where('title', 'like', $like))
                    ->orWhereHas('user_info', fn ($q) => $q->where('name', 'like', $like)));
            })
            ->when(in_array($request->input('status'), ['active', 'inactive'], true), fn ($q) => $q->where('status', $request->input('status')))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('backend.comment.index', compact('comments'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'comment' => 'required|string|max:2000',
            'parent_id' => 'nullable|integer|exists:post_comments,id',
        ]);
        $post_info = Post::where('slug', $request->route('slug') ?? $request->slug)->where('status', 'active')->firstOrFail();

        PostComment::create([
            'post_id' => $post_info->id,
            'user_id' => $request->user()->id,
            'comment' => $validated['comment'],
            'parent_id' => $validated['parent_id'] ?? null,
            'status' => 'active',
        ]);

        $user=User::where('role','admin')->get();
        $details=[
            'title'=>"New Comment created",
            'actionURL'=>route('blog.detail',$post_info->slug),
            'fas'=>'fas fa-comment'
        ];
        Notification::send($user, new StatusNotification($details));
        request()->session()->flash('success','Thank you for your comment');

        return redirect()->back();
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $comments=PostComment::with(['user_info', 'post'])->find($id);
        if($comments){
            return view('backend.comment.edit')->with('comment',$comments);
        }
        else{
            request()->session()->flash('error','Comment not found');
            return redirect()->back();
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $comment = PostComment::findOrFail($id);
        $validated = $request->validate([
            'comment' => 'required|string|max:2000',
            'status' => 'required|in:active,inactive',
        ]);
        $comment->fill($validated)->save();
        request()->session()->flash('success','Comment successfully updated');

        return redirect()->route('comment.index');
    }

    /**
     * Remove the specified resource from storage.
     * (The route existed but the method was missing, so deleting a comment failed.)
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        PostComment::findOrFail($id)->delete();
        request()->session()->flash('success', 'Comment successfully deleted');

        return redirect()->route('comment.index');
    }
}
