<?php

namespace App\Actions\Businesses;

use App\Models\Business;
use App\Support\CurrentBusiness;
use Illuminate\Support\Facades\DB;

/**
 * Marks that something free slots depend on has changed. The version is part of the
 * availability cache key, so cached slots are no longer used.
 *
 * Runs after the surrounding transaction commits: a rolled-back change does not count, and
 * the business row is not locked while other rows are.
 */
final class IncrementBusinessVersion
{
    public function __construct(private CurrentBusiness $currentBusiness) {}

    public function handle(): void
    {
        $id = $this->currentBusiness->id();

        DB::afterCommit(fn () => Business::whereKey($id)->toBase()->increment('version'));
    }
}
