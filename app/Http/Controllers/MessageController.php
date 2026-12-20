<?php

namespace App\Http\Controllers;
use Auth;
use Illuminate\Http\Request;
use App\Models\Message;
use App\Events\MessageSent;
class MessageController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));

        $messages = Message::query()
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($q) => $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('subject', 'like', $like));
            })
            ->when($request->input('read') === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when($request->input('read') === 'read', fn ($q) => $q->whereNotNull('read_at'))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('backend.message.index', compact('messages'));
    }
    public function messageFive()
    {
        $message=Message::whereNull('read_at')->limit(5)->get();
        return response()->json($message);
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
        $data = $request->validate([
            'name' => 'required|string|min:2|max:100',
            'email' => 'required|email|max:255',
            'phone' => ['required', 'string', 'max:25', 'regex:/^\+?[0-9][0-9\s\-().]{5,22}[0-9]$/'],
            'subject' => 'required|string|max:150',
            'message' => 'required|string|min:20|max:2000',
        ], [
            'phone.regex' => 'Please enter a valid phone number (digits, spaces, + and - are allowed).',
        ]);

        // Works for guests too (it used to read the signed-in user's photo and crash).
        $message = Message::create($data + ['photo' => $request->user()?->photo]);

        try {
            event(new MessageSent([
                'url' => route('message.show', $message->id),
                'date' => $message->created_at->format('F d, Y h:i A'),
                'name' => $message->name,
                'email' => $message->email,
                'phone' => $message->phone,
                'message' => $message->message,
                'subject' => $message->subject,
                'photo' => $message->photo,
            ]));
        } catch (\Throwable $e) {
            // The message is saved; a broadcasting problem must not fail the request.
            report($e);
        }

        $notice = 'Thank you! Your message has been sent. We will get back to you soon.';

        return $request->expectsJson()
            ? response()->json(['message' => $notice])
            : back()->with('success', $notice);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request,$id)
    {
        $message=Message::find($id);
        if($message){
            $message->read_at=\Carbon\Carbon::now();
            $message->save();
            return view('backend.message.show')->with('message',$message);
        }
        else{
            return back();
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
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
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $message=Message::findOrFail($id);
        $status=$message->delete();
        if($status){
            request()->session()->flash('success','Successfully deleted message');
        }
        else{
            request()->session()->flash('error','Error occurred please try again');
        }
        return back();
    }
}
