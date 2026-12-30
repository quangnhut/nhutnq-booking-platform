<?php

namespace App\Support;

use App\Exceptions\MissingCurrentBusiness;
use App\Models\Business;

/**
 * The business (tenant) the current request or job works for.
 *
 * Bound as a scoped singleton, so it resets between requests and queued jobs.
 */
final class CurrentBusiness
{
    private ?Business $business = null;

    public function set(Business $business): void
    {
        $this->business = $business;
    }

    public function has(): bool
    {
        return $this->business !== null;
    }

    public function get(): Business
    {
        return $this->business ?? throw new MissingCurrentBusiness;
    }

    public function id(): string
    {
        return $this->get()->id;
    }
}
