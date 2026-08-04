<div class="p-4 sm:p-6 max-w-5xl mx-auto space-y-6 bg-gray-50 min-h-screen">

    {{-- ✅ Paziņojumi --}}
    @if (session('success'))
        <div class="bg-green-100 border border-green-400 text-green-800 px-4 py-3 rounded-xl shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl shadow-sm">
            {{ session('error') }}
        </div>
    @endif

    {{-- ❗️ Validācijas kļūdas --}}
    @if ($errors->any())
        <div class="bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl shadow-sm">
            <strong>{{ __('app.truck.edit.validation') }}</strong>
            <ul class="list-disc ml-5 mt-1 text-sm space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    {{-- 🧾 Forma --}}
    <form wire:submit.prevent="save"
      class="bg-white shadow-md rounded-2xl p-4 sm:p-6 space-y-10 relative"
      x-data="{ fileUploading: false, cancelTimeout: null }"
      x-on:livewire-upload-start="fileUploading = true; if(cancelTimeout) { clearTimeout(cancelTimeout); cancelTimeout = null }"
      x-on:livewire-upload-finish="fileUploading = false; if(cancelTimeout) { clearTimeout(cancelTimeout); cancelTimeout = null }"
      x-on:livewire-upload-error="fileUploading = false; if(cancelTimeout) { clearTimeout(cancelTimeout); cancelTimeout = null }"
      x-on:livewire-upload-cancel="fileUploading = false; if(cancelTimeout) { clearTimeout(cancelTimeout); cancelTimeout = null }">

    @include('components.upload-loading-overlay', ['targets' => 'save,tech_passport_photo'])

    {{-- Спиннер сразу при клике «Выбрать файл» --}}
    <div x-show="fileUploading"
         x-cloak
         class="fixed inset-0 z-[200] flex items-center justify-center bg-white/90 dark:bg-gray-900/90 backdrop-blur-sm"
         aria-live="polite">
        @include('components.upload-loading-spinner-box')
    </div>

        {{-- Virsraksts --}}
        <header>
            <h2 class="text-2xl sm:text-3xl font-bold mb-1 text-gray-900">✏️ {{ __('app.truck.edit.title') }}</h2>
            <p class="text-gray-600 text-sm sm:text-base">{{ __('app.truck.edit.subtitle') }}</p>
        </header>


        {{-- ========================================================= --}}
        {{-- 1️⃣ PĀRSKATS --}}
        {{-- ========================================================= --}}
        <section class="space-y-4">
            <h3 class="text-xl font-semibold border-b pb-2">📘 {{ __('app.trucks.col_brand') }}</h3>

            <div class="grid sm:grid-cols-2 gap-4">

                {{-- Marka --}}
                <div>
                    <label class="block mb-1 font-medium">{{ __('app.trucks.col_brand') }} *</label>
                    <input type="text" wire:model.blur="brand"
                           class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('brand') border-red-500 @enderror">
                    @error('brand') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Modelis --}}
                <div>
                    <label class="block mb-1 font-medium">{{ __('app.vehicle.model') }} *</label>
                    <input type="text" wire:model.blur="model"
                           class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('model') border-red-500 @enderror">
                    @error('model') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">

                {{-- Numurzīme --}}
                <div>
                    <label class="block mb-1 font-medium">{{ __('app.trucks.col_plate') }} *</label>
                    <input type="text" wire:model.blur="plate"
                           class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('plate') border-red-500 @enderror">
                    @error('plate') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Gads --}}
                <div>
                    <label class="block mb-1 font-medium">{{ __('app.truck.show.year') }} *</label>
                    <input type="number" wire:model.blur="year"
                           class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('year') border-red-500 @enderror">
                    @error('year') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- VIN --}}
                <div>
                    <label class="block mb-1 font-medium">{{ __('app.vehicle.vin') }} *</label>
                    <input type="text" wire:model.blur="vin"
                           class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('vin') border-red-500 @enderror">
                    @error('vin') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        {{-- ========================================================= --}}
{{-- 🪪 LICENSE (optional) --}}
{{-- ========================================================= --}}
<section class="space-y-4">
    <h3 class="text-xl font-semibold border-b pb-2">🪪 {{ __('app.vehicle.license_section') }}</h3>

    <div class="grid sm:grid-cols-3 gap-4">
        {{-- License number --}}
        <div class="sm:col-span-1">
            <label class="block mb-1 font-medium">{{ __('app.vehicle.license_number') }}</label>
            <input type="text" wire:model.blur="license_number"
                   placeholder="{{ __('app.vehicle.license_number_placeholder') }}"
                   class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('license_number') border-red-500 @enderror">
            @error('license_number') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- License issued --}}
        <div>
            <label class="block mb-1 font-medium">{{ __('app.truck.show.issued') }}</label>
            <input type="date" wire:model.blur="license_issued"
                   class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('license_issued') border-red-500 @enderror">
            @error('license_issued') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- License expired --}}
        <div>
            <label class="block mb-1 font-medium">{{ __('app.truck.show.expires') }}</label>
            <input type="date" wire:model.blur="license_expired"
                   class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('license_expired') border-red-500 @enderror">
            @error('license_expired') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
    </div>

    {{-- Mini hint --}}
    <div class="text-sm text-gray-600 bg-gray-50 border rounded-xl p-3">
        <div class="flex items-start gap-2">
            <span class="mt-0.5">💡</span>
            <div>{{ __('app.vehicle.optional_dates_hint', [
                'expires' => __('app.truck.show.expires'),
                'issued' => __('app.truck.show.issued'),
            ]) }}</div>
        </div>
    </div>
</section>

        {{-- ========================================================= --}}
        {{-- 🔧 APKOPE / TО (Fleet Maintenance) — neobligāti --}}
        {{-- ========================================================= --}}
        <section class="space-y-4">
            <h3 class="text-xl font-semibold border-b pb-2">🔧 {{ __('app.maintenance.section_title') }}</h3>
            <p class="text-sm text-gray-600">{{ __('app.maintenance.section_hint') }}</p>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block mb-1 font-medium">{{ __('app.maintenance.next_service_km') }}</label>
                    <input type="number" wire:model.blur="next_service_km" min="0" step="1" placeholder="—"
                           class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('next_service_km') border-red-500 @enderror">
                    @error('next_service_km') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block mb-1 font-medium">{{ __('app.maintenance.next_service_date') }}</label>
                    <input type="date" wire:model.blur="next_service_date"
                           class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('next_service_date') border-red-500 @enderror">
                    @error('next_service_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block mb-1 font-medium">{{ __('app.maintenance.service_interval_km') }}</label>
                    <input type="number" wire:model.blur="service_interval_km" min="0" step="1000" placeholder="—"
                           class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('service_interval_km') border-red-500 @enderror">
                    @error('service_interval_km') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block mb-1 font-medium">{{ __('app.maintenance.service_interval_months') }}</label>
                    <input type="number" wire:model.blur="service_interval_months" min="0" max="120" step="1" placeholder="—"
                           class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('service_interval_months') border-red-500 @enderror">
                    @error('service_interval_months') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        {{-- ========================================================= --}}
        {{-- 2️⃣ TEHNISKĀ APSKATE --}}
        {{-- ========================================================= --}}
        <section class="space-y-4">
            <h3 class="text-xl font-semibold border-b pb-2">📝 {{ __('app.truck.show.inspection_title') }}</h3>

           <div class="grid sm:grid-cols-2 gap-4">

    <div>
        <label class="block mb-1 font-medium">{{ __('app.truck.show.issued') }} *</label>
        <input type="date" wire:model.blur="inspection_issued"
               class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('inspection_issued') border-red-500 @enderror">
        @error('inspection_issued') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block mb-1 font-medium">{{ __('app.truck.show.expires') }} *</label>
        <input type="date" wire:model.blur="inspection_expired"
               class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('inspection_expired') border-red-500 @enderror">
        @error('inspection_expired') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>

</div>

        </section>


        {{-- ========================================================= --}}
        {{-- 3️⃣ APDROŠINĀŠANA --}}
        {{-- ========================================================= --}}
        <section class="space-y-4">
            <h3 class="text-xl font-semibold border-b pb-2">💼 {{ __('app.vehicle.insurance_section') }}</h3>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block mb-1 font-medium">{{ __('app.truck.show.ins_company') }} *</label>
                    <input type="text" wire:model.blur="insurance_company"
                           class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('insurance_company') border-red-500 @enderror">
                    @error('insurance_company') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block mb-1 font-medium">{{ __('app.truck.show.ins_number') }} *</label>
                    <input type="text" wire:model.blur="insurance_number"
                           class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('insurance_number') border-red-500 @enderror">
                    @error('insurance_number') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">

                <div>
                    <label class="block mb-1 font-medium">{{ __('app.truck.show.issued') }} *</label>
                    <input type="date" wire:model.live="insurance_issued"
                           class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('insurance_issued') border-red-500 @enderror">
                    @error('insurance_issued') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block mb-1 font-medium">{{ __('app.truck.show.expires') }} *</label>
                    <input type="date" wire:model.live="insurance_expired"
                           class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('insurance_expired') border-red-500 @enderror">
                    @error('insurance_expired') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

            </div>
        </section>


        {{-- ========================================================= --}}
        {{-- 4️⃣ TEHNISKĀ PASE --}}
        {{-- ========================================================= --}}
        <section class="space-y-4">
            <h3 class="text-xl font-semibold border-b pb-2">📗 {{ __('app.truck.show.tech_passport_title') }}</h3>

            {{-- Numurs --}}
            <div>
                <label class="block mb-1 font-medium">{{ __('app.truck.show.tech_number') }} *</label>
                <input type="text" wire:model.blur="tech_passport_nr"
                       class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('tech_passport_nr') border-red-500 @enderror">
                @error('tech_passport_nr') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid sm:grid-cols-2 gap-4">

                <div>
                    <label class="block mb-1 font-medium">{{ __('app.truck.show.issued') }} *</label>
                    <input type="date" wire:model.live="tech_passport_issued"
                           class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('tech_passport_issued') border-red-500 @enderror">
                    @error('tech_passport_issued') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block mb-1 font-medium">{{ __('app.truck.show.expires') }} *</label>
                    <input type="date" wire:model.live="tech_passport_expired"
                           class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('tech_passport_expired') border-red-500 @enderror">
                    @error('tech_passport_expired') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

            </div>

            {{-- Kompānija --}}
            <div>
                <label class="block mb-1 font-medium">{{ __('app.truck.show.company') }} *</label>
                <select wire:model="company_id"
                        class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 @error('company_id') border-red-500 @enderror">
                    <option value="">{{ __('app.driver.create.company_choose') }}</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}">{{ $company->name }}</option>
                    @endforeach
                </select>
                @error('company_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Foto --}}
            <div>
                <label class="block mb-1 font-medium">{{ __('app.truck.show.tech_passport_title') }} foto</label>

                <input type="file" wire:model.live="tech_passport_photo" accept="image/*,application/pdf" capture="environment"
                       class="w-full border rounded-lg px-4 py-3 text-sm @error('tech_passport_photo') border-red-500 @enderror"
                       x-on:click="fileUploading = true; if(cancelTimeout) clearTimeout(cancelTimeout); cancelTimeout = setTimeout(() => { fileUploading = false; cancelTimeout = null }, 15000)">

                @error('tech_passport_photo') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror

                <div class="mt-4">
                    @if($tech_passport_photo)
                        <p class="text-gray-700 mb-2 text-sm">Priekšskatījums (jauns):</p>
                        @if(strtolower($tech_passport_photo->getClientOriginalExtension() ?? '') === 'pdf')
                            <p class="text-sm text-gray-600">📄 PDF</p>
                        @else
                            <img src="{{ $tech_passport_photo->temporaryUrl() }}" class="h-40 rounded-xl shadow">
                        @endif
                    @elseif ($truck->tech_passport_photo_url)
                        <p class="text-gray-700 mb-2 text-sm">Pašreizējais foto:</p>
                        @if(str_ends_with(strtolower($existing_photo ?? ''), '.pdf'))
                            <a href="{{ $truck->tech_passport_photo_url }}" target="_blank" rel="noopener" class="text-sm text-blue-600">📄 PDF</a>
                        @else
                            <img src="{{ $truck->tech_passport_photo_url }}" class="h-40 rounded-xl shadow" alt="">
                        @endif
                    @endif
                </div>
            </div>
        </section>


        {{-- ========================================================= --}}
        {{-- 5️⃣ DARBĪBAS — FIKSĒTA APAKŠĒJĀ JOSLA --}}
        {{-- ========================================================= --}}
        <div class="fixed bottom-0 left-0 right-0 bg-white border-t shadow-lg p-4
                    flex justify-end gap-3 z-50">

            <a href="{{ route('trucks.show', $truck->id) }}"
               class="px-4 py-3 bg-gray-200 rounded-lg hover:bg-gray-300 text-sm transition active:scale-95">
                {{ __('app.truck.edit.cancel') }}
            </a>

            <button type="submit"
                    class="px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 active:scale-95 text-sm transition flex items-center justify-center gap-2"
                    wire:loading.attr="disabled">

                <span wire:loading.remove wire:target="save">💾 {{ __('app.truck.edit.save') }}</span>

                <span wire:loading wire:target="save" class="inline-flex items-center gap-2">
                    <div class="animate-spin h-4 w-4 border-2 border-white border-t-transparent rounded-full"></div>
                    {{ __('app.truck.edit.saving') }}
                </span>

            </button>

        </div>

        {{-- Prevent form overlap --}}
        <div class="h-24"></div>

    </form>
</div>

<script>
    window.addEventListener('scroll-top', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
</script>
