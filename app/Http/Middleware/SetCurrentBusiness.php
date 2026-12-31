<?php

namespace App\Http\Middleware;

use App\Models\Business;
use App\Models\User;
use App\Support\CurrentBusiness;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the current business for the admin area from the session, after checking membership.
 * Falls back to the user's first business, or sends a user without one to onboarding.
 */
class SetCurrentBusiness
{
    public const SESSION_KEY = 'current_business_id';

    public function __construct(private CurrentBusiness $currentBusiness) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User $user */
        $user = $request->user();
        $sessionId = $request->session()->get(self::SESSION_KEY);

        $business = is_string($sessionId) ? $user->businesses()->whereKey($sessionId)->first() : null;
        $business ??= $user->businesses()->orderBy('business_user.id')->first();

        if (! $business instanceof Business) {
            return redirect()->route('onboarding');
        }

        $request->session()->put(self::SESSION_KEY, $business->id);
        $this->currentBusiness->set($business);

        return $next($request);
    }
}
