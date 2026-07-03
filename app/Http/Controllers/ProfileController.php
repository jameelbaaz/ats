<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    //@desc update profile info
    //@route PUT::request /profile
    public function update(Request $request):RedirectResponse {
        // Get Loggedin User
        $user = Auth::user();

        // Validate data 
        $validateData = $request->validate([
            'name'=>'required|string',
            'email'=>[
                'required',
                'string',
                'email',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone'=>'nullable|string|max:30',
            'avatar'=> 'nullable|image|mimes:png,jpg,jpeg,gif|max:2048'
        ]);

        // Get Username and email
        $user->name = $request->input('name');
        $user->email = $request->input('email');
        $user->phone = $request->input('phone');
      
        // Handle avatar upload
        if($request->hasFile('avatar')){
            // Delete old avatar if exists
            if($user->avatar){
                Storage::delete('public/' . $user->avatar);
            }
            // Store new avatar
            $avatarPath = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $avatarPath;
        }

        // Update User info
        $user->save();

       return redirect()->route('dashboard')->with('success', 'User profile has been updated');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password'      => 'required|string',
            'new_password'          => 'required|string|min:8|confirmed',
        ]);

        $user = Auth::user();

        if (! Hash::check($request->current_password, $user->password)) {
            return redirect()->route('dashboard')
                ->withErrors(['current_password' => 'Current password is incorrect.'])
                ->withFragment('change-password');
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return redirect()->route('dashboard')
            ->with('success_password', 'Password changed successfully.')
            ->withFragment('change-password');
    }
}
