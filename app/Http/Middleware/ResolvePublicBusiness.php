<?php

namespace App\Http\Middleware;

use App\Models\Business;
use App\Support\CurrentBusiness;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the current business for public pages from the `{slug}` route parameter.
 * Unknown and inactive businesses are a 404.
 */
class ResolvePublicBusiness
{
    public function __construct(private CurrentBusiness $currentBusiness) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $business = Business::query()
            ->where('slug', $request->route('slug'))
            ->where('is_active', true)
            ->first();

        abort_if($business === null, 404);

        $this->currentBusiness->set($business);

        return $next($request);
    }
}
