<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Comment;
use Illuminate\Http\Request;

class CommentsController extends Controller
{
    /**
     * Create comment (harus login)
     */
    public function store(Request $request, $postId)
    {
        $this->validate($request, [
            'comment' => 'required|string'
        ]);

        $post = Post::find($postId);
        if (!$post) {
            abort(404);
        }

        $comment = Comment::create([
            'comment' => $request->input('comment'),
            'user_id' => $request->user()->id,
            'post_id' => $post->id,
        ]);

        return response()->json($comment, 201);
    }

    /**
     * Get comment berdasarkan post (public)
     */
    public function index($postId)
    {
        $post = Post::find($postId);
        if (!$post) {
            abort(404);
        }

        $comments = Comment::with(['user' => function($query){
            $query->select('id', 'name');
        }])->where('post_id', $postId)->orderBy('id', 'DESC')->get();

        return response()->json($comments, 200);
    }
}