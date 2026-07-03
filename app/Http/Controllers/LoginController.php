<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /**
     * @description show login form
     * @route GET /login
     */
    public function login(): View{
        return View('auth.login');
    }

    public function authenticate(Request $request): RedirectResponse{
      
        $credentials = $request->validate([
            'email'=>'required|string|email|max:100',
            'password'=>'required|string',
        ]);

        // Attempt to Authenticate user
        if(Auth::attempt($credentials)){
            //Regenerate fixation to prevent fixation attacks
            $request->session()->regenerate();

            $user = Auth::user();
            if ($user->hasRole('Senior Recruiter') || $user->hasRole('Recruiter')) {
                return redirect()->intended(route('dashboard.recruiter'));
            }

            return redirect()->intended(route('home'));

        }
        // if Auth fails
        return back()->withErrors(['email'=>'Provided credentails do not match our records']
        )->onlyInput('email');

    }

    // 
    public function logout(Request $request):RedirectResponse{
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');

    }
    
}
