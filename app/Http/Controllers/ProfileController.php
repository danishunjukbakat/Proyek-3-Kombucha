<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function editPassword()
    {
        return view('profile.password');
    }

    public function updatePassword(UpdatePasswordRequest $request)
    {
        $user = $request->user();

        $user->password = Hash::make(
            $request->validated('password')
        );

        $user->save();

        $request->session()->regenerate(true);

        return redirect()
            ->route('profile.password.edit')
            ->with('success', 'Password berhasil diperbarui.');
    }
}