<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;


use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    /**
     * @description show register form
     * @route GET /register
     */
    public function register(): View{
        return View('auth.register');
    }


    /**
     * @description show register form
     * @route Post /register
     */
    public function store(Request $request): RedirectResponse{
       
        $validatedData = $request->validate([
            'name'=>'required|string|max:100',
            'email'=>'required|string|email|max:100|unique:users',
            'phone'=>'required|string|max:30',
            'password'=>'required|string|min:8|confirmed',
        ]);

        // Hash Password 
        $validatedData['password']= Hash::make($validatedData['password']);

        // Create the User
        User::create($validatedData);
        return redirect()->route('login')->with('success', 'You are registered and can login');
    }
}
