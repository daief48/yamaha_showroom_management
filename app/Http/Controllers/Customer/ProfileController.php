<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\UpdatePasswordRequest;
use App\Http\Requests\Customer\UpdateProfileRequest;
use App\Services\ImageUploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('customer.profile', [
            'user' => $request->user(),
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->latest()->get(),
        ]);
    }

    public function update(UpdateProfileRequest $request, ImageUploader $uploader)
    {
        $user = $request->user();
        $data = $request->safe()->only(['name', 'email', 'phone']);
        if ($request->hasFile('avatar')) {
            $data['avatar'] = $uploader->store($request->file('avatar'), 'uploads/avatars', $user->avatar, 'avatar');
        }
        $user->update($data);

        return back()->with('success', 'Profile updated.');
    }

    public function password(UpdatePasswordRequest $request)
    {
        $request->user()->update(['password' => $request->validated('password')]);

        return back()->with('success', 'Password changed.');
    }
}
