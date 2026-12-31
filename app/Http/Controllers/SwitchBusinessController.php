<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetCurrentBusiness;
use App\Models\Business;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SwitchBusinessController extends Controller
{
    public function __invoke(Request $request, Business $business): RedirectResponse
    {
        Gate::authorize('view', $business);

        $request->session()->put(SetCurrentBusiness::SESSION_KEY, $business->id);

        return redirect()->route('dashboard');
    }
}
