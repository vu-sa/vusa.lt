<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RepresentativesController extends AdminController
{
    public function show(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->can('view', $user)) {
            return redirect()->route('users.show', $user);
        }

        return redirect()->route('dashboard.atstovavimas');
    }
}
