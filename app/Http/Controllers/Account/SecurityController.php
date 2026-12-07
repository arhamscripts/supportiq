<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

class SecurityController extends Controller
{
    /**
     * Display the account security page (two-factor authentication).
     * Profile updates and account deletion live in ProfileController.
     */
    public function show(): Response
    {
        return Inertia::render('Security/Show', [
            'isTwoFactorAuthenticationFeatureEnabled' => Features::enabled(Features::twoFactorAuthentication()),
        ]);
    }
}
