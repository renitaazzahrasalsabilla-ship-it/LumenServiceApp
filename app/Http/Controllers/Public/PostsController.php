<?php

namespace App\Http\Controllers\Public;

use App\Models\Post;
use Illuminate\Http\Request;

class PostsController extends \App\Http\Controllers\Controller
{
    public function index(Request $request)
    {
        $posts = Post::with('user')->OrderBy("id", "DESC")->paginate(10)->toArray();

        $response = [
            "total_count" => $posts["total"],
            "limit" => $posts["per_page"],
            "pagination" => [
                "next_page" => $posts["next_page_url"],
                "current_page" => $posts["current_page"]
            ],
            "data" => $posts["data"],
        ];

        return response()->json($response, 200);
    }

    public function show($postID)
    {
        $post = Post::with([
            'user' => function ($query) {
                // field id harus disertakan agar relasi profile dapat terhubung
                $query->select('id', 'name');
            },
            'user.profile',
            'comments.user'
        ])->find($postID);

        if (!$post) {
            return response()->json([
                'message' => 'Post not found'
            ], 404);
        }

        return response()->json($post, 200);
    }

    public function create(Request $request)
    {
        $input = $request->all();

        $validationRules = [
            'title' => 'required|min:5',
            'content' => 'required|min:10',
            'status' => 'required|in:draft,published',
            'user_id' => 'required|exists:users,id'
        ];

        $validator = \Validator::make($input, $validationRules);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        $post = Post::create($input);

        return response()->json($post, 200);
    }
}