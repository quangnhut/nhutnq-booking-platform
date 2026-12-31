<?php

namespace Tests;

use App\Http\Middleware\SetCurrentBusiness;
use App\Models\Business;
use App\Support\CurrentBusiness;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * Work as the given business: selects it in the session for requests and
     * sets it as the current business for direct model queries in the test.
     */
    protected function withBusiness(Business $business): static
    {
        app(CurrentBusiness::class)->set($business);

        return $this->withSession([SetCurrentBusiness::SESSION_KEY => $business->id]);
    }
}
