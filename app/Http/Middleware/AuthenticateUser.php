<?php

namespace App\Http\Middleware;

use App\Support\Akses;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->session()->get('auth_user_id');

        if (! $id) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $user = DB::table('user')
            ->where('iduser', $id)
            ->where('status', 1)
            ->first();

        if (! $user) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Sesi berakhir atau akun tidak aktif. Silakan login lagi.');
        }

        $role = DB::table('role')
            ->where('idrole', $user->idrole)
            ->where('status', 1)
            ->first();

        if (! $role || ! in_array((int) $user->idrole, Akses::AKTIF, true)) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Role akun ini tidak memiliki akses.');
        }

        $request->session()->put([
            'auth_username' => $user->username,
            'auth_role_id' => (int) $user->idrole,
            'auth_role_name' => $role->nama_role,
        ]);

        return $next($request);
    }
}
