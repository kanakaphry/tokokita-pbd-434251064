<?php

namespace App\Http\Controllers;

use App\Support\Akses;

class HomeController extends Controller
{
    public function __invoke()
    {
        if (! session()->has('auth_user_id')) {
            return redirect()->route('login');
        }

        $roleId = (int) session('auth_role_id');

        return redirect()->route(Akses::dashboardRoute($roleId));
    }
}
