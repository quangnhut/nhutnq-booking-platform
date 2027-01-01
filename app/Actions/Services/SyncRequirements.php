<?php

namespace App\Actions\Services;

use App\Models\Resource;
use App\Models\Service;
use App\Models\ServiceRequirement;
use Illuminate\Validation\ValidationException;

/**
 * Replaces a service's requirements. Call it inside the transaction that saves the service.
 *
 * Every requirement needs enough resources for its quantity, all of them at one location, and a
 * resource can only be in one requirement: it cannot fill two places at once. Only active resources
 * count, unless the service is switched off: that must work after its resources are switched off.
 */
final class SyncRequirements
{
    /**
     * @param  list<array{label: string, quantity: int, resource_ids: list<string>}>  $requirements
     * @return bool whether anything changed
     */
    public function handle(Service $service, array $requirements): bool
    {
        if ($requirements === []) {
            $this->fail('requirements', __('Add at least one requirement.'));
        }

        $requirements = array_map(function (array $requirement) {
            $requirement['resource_ids'] = array_values(array_unique($requirement['resource_ids']));
            sort($requirement['resource_ids']);

            return $requirement;
        }, $requirements);

        $this->ensureValid($service, $requirements);

        $current = $service->requirements()->with('resources')->get()
            ->map(fn (ServiceRequirement $requirement) => [
                'label' => $requirement->label,
                'quantity' => $requirement->quantity,
                'resource_ids' => $requirement->resources->pluck('id')->sort()->values()->all(),
            ])->all();

        if ($current === $requirements) {
            return false;
        }

        $service->requirements()->delete();

        foreach ($requirements as $requirement) {
            $service->requirements()
                ->create(['label' => $requirement['label'], 'quantity' => $requirement['quantity']])
                ->resources()->attach($requirement['resource_ids']);
        }

        return true;
    }

    /**
     * @param  list<array{label: string, quantity: int, resource_ids: list<string>}>  $requirements
     */
    private function ensureValid(Service $service, array $requirements): void
    {
        $ids = array_merge(...array_column($requirements, 'resource_ids'));

        // Locked, in a fixed order, so no resource moves to another location before we commit.
        // The business scope leaves out resources of other businesses.
        $resources = Resource::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $seen = [];

        foreach ($requirements as $index => $requirement) {
            $key = "requirements.{$index}.resourceIds";
            $chosen = $resources->only($requirement['resource_ids']);

            if ($chosen->count() !== count($requirement['resource_ids'])) {
                $this->fail($key, __('One of these resources does not exist.'));
            }

            if (array_intersect($requirement['resource_ids'], $seen) !== []) {
                $this->fail($key, __('A resource can only be in one requirement of a service.'));
            }

            if ($requirement['quantity'] < 1) {
                $this->fail("requirements.{$index}.quantity", __('At least one resource is needed.'));
            }

            $usable = $service->is_active ? $chosen->where('is_active', true) : $chosen;

            if ($usable->count() < $requirement['quantity']) {
                $this->fail($key, $service->is_active
                    ? __('Not enough active resources. Needed: :count.', ['count' => $requirement['quantity']])
                    : __('Not enough resources. Needed: :count.', ['count' => $requirement['quantity']]));
            }

            $seen = [...$seen, ...$requirement['resource_ids']];
        }

        if ($resources->pluck('location_id')->unique()->count() > 1) {
            $this->fail('requirements', __('All resources of a service must be at the same location.'));
        }
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
