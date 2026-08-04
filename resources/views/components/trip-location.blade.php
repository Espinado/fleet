<div class="space-y-3">
    {{-- Country --}}
    <div>
        <label class="block font-medium">Country *</label>
        <select wire:model="{{ $countryId }}" class="w-full border rounded p-2">
            <option value="">Select country</option>
            @foreach(getCountries() as $id => $country)
                <option value="{{ $id }}">{{ $country['name'] }}</option>
            @endforeach
        </select>
        @error($countryId) <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
    </div>

    @if($regionId ?? null)
    {{-- Region (optional) --}}
    <div>
        <label class="block font-medium">{{ __('app.trip.edit.region') }}</label>
        @php
            $country = $this->{$countryId} ?? null;
            $regions = $country && function_exists('getRegionsByCountryId') ? getRegionsByCountryId((int) $country) : [];
        @endphp
        <select wire:model="{{ $regionId }}" class="w-full border rounded p-2">
            <option value="">—</option>
            @foreach($regions as $id => $region)
                <option value="{{ $id }}">{{ is_array($region) ? ($region['name'] ?? '') : $region }}</option>
            @endforeach
        </select>
        @error($regionId) <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
    </div>
    @endif

    {{-- City --}}
    <div>
        <label class="block font-medium">City *</label>
        @php
            $countryVal = $this->{$countryId} ?? null;
            $cities = $countryVal ? getCitiesByCountryId((int) $countryVal) : [];
        @endphp

        <select wire:model="{{ $cityId }}" class="w-full border rounded p-2" @disabled(empty($cities))>
            <option value="">Select city</option>
            @foreach($cities as $id => $city)
                <option value="{{ $id }}">{{ is_array($city) ? ($city['display_name'] ?? $city['name'] ?? '') : $city }}</option>
            @endforeach
        </select>
        @error($cityId) <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
    </div>

    {{-- Address --}}
    <div>
        <label class="block font-medium">Address</label>
        <input type="text" wire:model="{{ $address }}" class="w-full border rounded p-2" placeholder="Street, building...">
        @error($address) <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
    </div>
</div>
