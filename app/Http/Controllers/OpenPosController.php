<?php

namespace App\Http\Controllers;

use App\Support\Permissions;
use Illuminate\Http\Request;

class OpenPosController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $home = $user->isSuperAdmin() ? 'tenants.index' : Permissions::homeRoute($user);

        return redirect()->route($home ?? 'guide');
    }
}
