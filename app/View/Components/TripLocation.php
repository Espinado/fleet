<?php

namespace App\View\Components;

use Illuminate\View\Component;

class TripLocation extends Component
{
    public string $countryId;
    public string $cityId;
    public string $address;
    /** Optional: wire:model name for region (e.g. steps.0.region_id). When set, region dropdown is shown. */
    public ?string $regionId = null;

    public function __construct(string $countryId, string $cityId, string $address, ?string $regionId = null)
    {
        $this->countryId = $countryId;
        $this->cityId = $cityId;
        $this->address = $address;
        $this->regionId = $regionId;
    }

    public function render()
    {
        return view('components.trip-location');
    }
}
