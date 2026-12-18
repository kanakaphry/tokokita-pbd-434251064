<?php

namespace App\Http\Controllers;

use App\Support\Akses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function show(Request $request)
    {
        if ($request->session()->has('auth_user_id')) {
            return redirect()->route($this->dashboardRoute((int) $request->session()->get('auth_role_id')));
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:45'],
            'password' => ['required', 'string'],
        ]);

        $user = DB::table('user')
            ->where('username', $data['username'])
            ->where('status', 1)
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Username atau password salah, atau akun nonaktif.');
        }

        $role = DB::table('role')
            ->where('idrole', $user->idrole)
            ->where('status', 1)
            ->first();

        if (! $role || ! in_array((int) $user->idrole, Akses::AKTIF, true)) {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Role akun ini belum memiliki akses ke aplikasi.');
        }

        $request->session()->regenerate();
        $request->session()->put([
            'auth_user_id' => (int) $user->iduser,
            'auth_username' => $user->username,
            'auth_role_id' => (int) $user->idrole,
            'auth_role_name' => $role->nama_role,
        ]);

        return redirect()
            ->route($this->dashboardRoute((int) $user->idrole))
            ->with('success', 'Selamat datang, ' . $user->username . '.');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah keluar.');
    }

    private function dashboardRoute(int $roleId): string
    {
        return Akses::dashboardRoute($roleId);
    }
}
