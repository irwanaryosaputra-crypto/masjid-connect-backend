<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;

class LoginController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        try {
            $response = Http::post('http://127.0.0.1:8000/api/login', [
                'email' => $request->email,
                'password' => $request->password,
            ]);

            $result = $response->json();

            if (!$response->successful() || !($result['success'] ?? false)) {
                return back()
                    ->withInput($request->only('email'))
                    ->with('error', $result['message'] ?? 'Login gagal.');
            }

            Session::regenerate();

            Session::put('api_token', $result['token']);
            Session::put('user', $result['data']);

            return redirect('/dashboard');

        } catch (\Exception $e) {
            return back()->with('error', 'Backend tidak dapat dihubungi.');
        }
    }

    public function logout(Request $request)
    {
        Session::forget(['api_token', 'user']);
        Session::invalidate();
        Session::regenerateToken();

        return redirect('/');
    }
}
