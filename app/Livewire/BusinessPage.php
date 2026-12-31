<?php

namespace App\Livewire;

use App\Models\Business;
use App\Support\CurrentBusiness;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * An admin page tied to the business it was opened for. When the user switches business in
 * another tab, later requests from this page are refused instead of changing the wrong business.
 */
abstract class BusinessPage extends Component
{
    #[Locked]
    public ?string $businessId = null;

    /**
     * Runs on the first load and before every later request's updates and actions.
     */
    public function boot(): void
    {
        $this->businessId ??= $this->business()->id;

        abort_if(
            $this->business()->id !== $this->businessId,
            409,
            __('You switched to another business. Reload this page to continue.'),
        );
    }

    protected function business(): Business
    {
        return app(CurrentBusiness::class)->get();
    }
}
