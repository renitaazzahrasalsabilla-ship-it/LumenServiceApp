<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;

class PostImagesController extends Controller
{
    /**
     * Upload image untuk sebuah post (harus login)
     */
    public function store(Request $request, $postId)
    {
        $post = Post::find($postId);

        if (!$post) {
            return response()->json([
                'message' => 'Post not found'
            ], 404);
        }

        if (!$request->hasFile('image')) {
            return response()->json([
                'message' => 'Image is required'
            ], 400);
        }

        $file = $request->file('image');
        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            return response()->json([
                'message' => 'File harus berupa gambar (jpg, jpeg, png, gif, webp)'
            ], 400);
        }

        // nama image: post_{id}_{waktu}.{ekstensi}
        $imageName = 'post_' . $post->id . '_' . time() . '.' . $extension;

        // hapus image lama kalau ada
        if ($post->image) {
            $currentImagePath = storage_path('uploads/image_post') . '/' . $post->image;
            if (file_exists($currentImagePath)) {
                unlink($currentImagePath);
            }
        }

        $file->move(storage_path('uploads/image_post'), $imageName);

        $post->image = $imageName;
        $post->save();

        return response()->json($post, 200);
    }

    /**
     * Tampilkan image post (public)
     */
    public function show($imageName)
    {
        $imageName = basename($imageName);
        $imagePath = storage_path('uploads/image_post') . '/' . $imageName;

        if (is_file($imagePath)) {
            $extension = strtolower(pathinfo($imageName, PATHINFO_EXTENSION));
            $types = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
            ];
            $contentType = isset($types[$extension]) ? $types[$extension] : 'image/jpeg';

            return response(file_get_contents($imagePath), 200)
                ->header('Content-Type', $contentType);
        }

        return response()->json([
            'message' => 'Image not found'
        ], 404);
    }
}