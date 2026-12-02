<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\Request;

class ProfilesController extends Controller
{
    /**
     * Lihat profile milik user yang login
     */
    public function show(Request $request)
    {
        $user = User::with('profile')->find(auth()->user()->id);

        return response()->json($user, 200);
    }

    /**
     * Buat atau update profile milik user yang login
     */
    public function store(Request $request)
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
}