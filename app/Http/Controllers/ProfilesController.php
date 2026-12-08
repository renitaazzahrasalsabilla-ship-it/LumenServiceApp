<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\Request;

class ProfilesController extends Controller
{
    /* ===================== P11 (dipertahankan) ===================== */

    public function showMine(Request $request)
    {
        $user = User::with('profile')->find(auth()->user()->id);

        return response()->json($user, 200);
    }

    public function storeMine(Request $request)
    {
        $this->validate($request, [
            'phone' => 'nullable|string',
            'address' => 'nullable|string',
            'bio' => 'nullable|string',
        ]);

        $profile = Profile::updateOrCreate(
            ['user_id' => auth()->user()->id],
            $request->only(['phone', 'address', 'bio'])
        );

        return response()->json($profile, 200);
    }

    /* ===================== P12 (upload media) ===================== */

    /**
     * Create atau update profile (bisa sekalian upload image)
     */
    public function store(Request $request)
    {
        $input = $request->all();

        // validation
        $validationRules = [
            'first_name' => 'required|min:2',
            'last_name' => 'required|min:2',
            'summary' => 'required|min:10',
        ];

        $validator = app('validator')->make($input, $validationRules);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }
        // validation end

        $userId = auth()->user()->id;

        // cek apakah profile dengan user_id terkait ada
        $profile = Profile::where('user_id', $userId)->first();

        if (!$profile) {
            $profile = new Profile;
            $profile->user_id = $userId;
        }

        $profile->first_name = $request->input('first_name');
        $profile->last_name = $request->input('last_name');
        $profile->summary = $request->input('summary');

        // jika ada image yang diupload
        if ($request->hasFile('image')) {
            $file = $request->file('image');

            // nama image terdiri dari {user_id}_{first_name}_{last_name}.{ekstensi}
            $firstName = str_replace(' ', '_', $request->input('first_name'));
            $lastName = str_replace(' ', '_', $request->input('last_name'));
            $extension = strtolower($file->getClientOriginalExtension());

            $imageName = $userId . '_' . $firstName . '_' . $lastName . '.' . $extension;

            // hapus image yang sebelumnya jika ada
            if ($profile->image) {
                $currentImagePath = storage_path('uploads/image_profile') . '/' . $profile->image;
                if (file_exists($currentImagePath)) {
                    unlink($currentImagePath);
                }
            }

            $file->move(storage_path('uploads/image_profile'), $imageName);

            $profile->image = $imageName;
        }

        // Save profile
        $profile->save();

        return response()->json($profile, 200);
    }

    /**
     * Display the specified resource.
     */
    public function show($userId)
    {
        $profile = Profile::where('user_id', $userId)->first();

        if (!$profile) {
            return response()->json([
                'message' => 'Profile not found'
            ], 404);
        }

        return response()->json($profile, 200);
    }

    /**
     * Display image profile.
     */
    public function image($imageName)
    {
        $imageName = basename($imageName);
        $imagePath = storage_path('uploads/image_profile') . '/' . $imageName;

        if (is_file($imagePath)) {
            $extension = strtolower(pathinfo($imageName, PATHINFO_EXTENSION));
            $types = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
            ];
            $contentType = $types[$extension] ?? 'image/jpeg';

            return response(file_get_contents($imagePath), 200)
                ->header('Content-Type', $contentType);
        }

        return response()->json([
            'message' => 'Image not found'
        ], 404);
    }
}