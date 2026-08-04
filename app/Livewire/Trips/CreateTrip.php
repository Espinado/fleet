<?php
// app/Livewire/Trips/CreateTrip.php

namespace App\Livewire\Trips;

use Livewire\Component;
use App\Helpers\CalculateTax;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

use App\Enums\OrderStatus;
use App\Models\Company;
use App\Models\TransportOrder;
use App\Models\TripExpense;
use App\Models\{
    Trip,
    TripCargo,
    TripStep,
    Driver,
    Truck,
    Trailer,
    Client
};

class CreateTrip extends Component
{
    /** ============================================================
     *  EXPEDITOR + CARRIER LOGIC
     * ============================================================ */
    public ?int $expeditor_id = null;
    public array $expeditorData = [];
    public ?string $expeditor_type = null;

    /** trips.carrier_company_id */
    public ?int $carrier_company_id = null;

    /** expeditor посредник? */
    public bool $needsCarrierSelect = false;

    /** internal carriers list */
    public $carrierCompanies = [];

    /** External carriers from directory (type=carrier, is_third_party=1) */
    public $externalCarriers = [];

    /** banks decoded from companies.banks_json */
    public array $banks = [];
    public ?string $bank_index = null;

    public array $payers = [];
    public array $taxRates = [0, 5, 10, 21];

    /**
     * Carrier UI select:
     * '' | numeric string company id | '__third_party_new__' (create new in directory)
     */
    public string $carrier_company_select = '';

    /** ============================================================
     *  THIRD PARTY INPUTS
     * ============================================================ */
    public ?string $third_party_name = null;
    public ?string $third_party_country = null;
    public ?string $third_party_reg_nr = null;

    // third party truck
    public ?string $third_party_truck_plate = null;
    public ?string $third_party_truck_brand = null;
    public ?string $third_party_truck_model = null;
    public ?int    $third_party_truck_year = null;

    // third party trailer (optional)
    public ?string $third_party_trailer_plate = null;
    public ?string $third_party_trailer_brand = null;
    public ?int    $third_party_trailer_type_id = null;
    public ?int    $third_party_trailer_year = null;
    public ?string $third_party_trailer_vin = null;

    // fixed payment to third party
    public ?string $third_party_price = null;

    /** ============================================================
     *  GLOBAL STEPS SELECTION FOR ALL CARGOS
     * ============================================================ */
    public array $trip_loading_step_ids = [];
    public array $trip_unloading_step_ids = [];

    /** ============================================================
     *  TRANSPORT (OUR ONLY UI)
     * ============================================================ */
    public ?int $driver_id = null;
    public ?int $truck_id = null;

    public ?int $trailer_id = null;
    public ?int $selected_trailer_type_id = null;

    // container/seal — only for OUR transport + container trailer
    public ?string $cont_nr = null;
    public ?string $seal_nr = null;

    public $drivers = [];
    public $trucks = [];
    public $trailers = [];

    /** When creating trip from order(s): one ID (from_order) or several (from_orders). After save all get trip_id + CONVERTED. */
    public ?int $from_order_id = null;
    /** @var int[] */
    public array $from_order_ids = [];
    /** Выбор заказов в форме (многократный выбор) — по кнопке «Применить» вызывается setOrdersForTrip */
    public array $selected_order_ids_input = [];
    /** Показать зелёное уведомление «Заказ(ы) добавлены» после Apply */
    public bool $showOrderAddedMessage = false;

    /** ============================================================
     *  TRIP
     * ============================================================ */
    public string $currency = 'EUR';
    public $start_date;
    public $end_date;
    public string $status = 'planned';

    // TIR/Customs block
    public bool $customs = false;
    public ?string $customs_address = null;

    /** ============================================================
     *  STEPS
     * ============================================================ */
    public array $steps = [];
    public array $stepCities = [];

    /** ============================================================
     *  CARGOS
     * ============================================================ */
    public array $cargos = [];

    /** ============================================================
     *  MOUNT
     * ============================================================ */
    public function mount(): void
    {
        $this->drivers  = Driver::where('is_active', 1)->get();
        $this->trucks   = Truck::where('is_active', 1)->get();
        $this->trailers = Trailer::where('is_active', 1)->get();

        $this->payers = config('payers', []);

        // internal carriers (Lakna/Padex etc) — exclude third parties
        $this->carrierCompanies = Company::query()
            ->where('is_active', 1)
            ->where(function ($q) {
                $q->where('is_third_party', false)->orWhereNull('is_third_party');
            })
            ->whereIn('type', ['carrier', 'mixed', 'forwarder'])
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        // external carriers from directory (for select + datalist when creating new)
        $this->externalCarriers = Company::query()
            ->where('is_active', 1)
            ->where('type', 'carrier')
            ->where('is_third_party', true)
            ->orderBy('name')
            ->get(['id', 'name', 'country', 'reg_nr']);

        // trailer meta init
        $this->updatedTrailerId($this->trailer_id);

        // Prefill from order(s): from_order=ID or from_orders=1,2,3. Merge steps/cargos from all; link all to trip on save.
        $fromOrderId = request()->query('from_order');
        $fromOrdersParam = request()->query('from_orders');
        $orderIds = [];
        if ($fromOrdersParam && is_string($fromOrdersParam)) {
            $orderIds = array_filter(array_map('intval', explode(',', $fromOrdersParam)));
        }
        if ($fromOrderId && is_numeric($fromOrderId)) {
            $id = (int) $fromOrderId;
            if (!in_array($id, $orderIds, true)) {
                array_unshift($orderIds, $id);
            }
        }
        if (!empty($orderIds)) {
            $this->from_order_ids = array_values(array_unique($orderIds));
            $this->from_order_id = $this->from_order_ids[0];
            $this->selected_order_ids_input = $this->from_order_ids;
            // При создании рейса заказы автоматически считаем подтверждёнными (если были draft/quoted)
            TransportOrder::whereIn('id', $this->from_order_ids)
                ->whereIn('status', ['draft', 'quoted'])
                ->update(['status' => OrderStatus::CONFIRMED->value]);
            $this->prefillFromOrderIds($this->from_order_ids);
        }

        if (empty($this->steps)) {
            $this->addStep();
        }
        if (empty($this->cargos)) {
            $this->addCargo();
        }
    }

    /**
     * Prefill trip form from one or more orders: merge steps and cargos, set expeditor/dates from first.
     */
    protected function prefillFromOrderIds(array $orderIds): void
    {
        if (empty($orderIds)) {
            return;
        }
        $orders = TransportOrder::with(['expeditor', 'steps', 'cargos'])
            ->whereIn('id', $orderIds)
            ->orderByRaw('FIELD(id, ' . implode(',', array_map('intval', $orderIds)) . ')')
            ->get();
        if ($orders->isEmpty()) {
            return;
        }
        $first = $orders->first();
        $this->expeditor_id = $first->expeditor_id;
        $this->hydrateExpeditor();
        $dateFrom = $first->requested_date_from?->format('Y-m-d');
        $dateTo = $first->requested_date_to?->format('Y-m-d');
        foreach ($orders as $o) {
            if ($o->requested_date_from && (!$dateFrom || $o->requested_date_from->format('Y-m-d') < $dateFrom)) {
                $dateFrom = $o->requested_date_from->format('Y-m-d');
            }
            if ($o->requested_date_to && (!$dateTo || $o->requested_date_to->format('Y-m-d') > $dateTo)) {
                $dateTo = $o->requested_date_to->format('Y-m-d');
            }
            if ($o->cargos->isNotEmpty()) {
                $fromCargos = $o->cargos->pluck('requested_date_from')->filter()->map(fn ($d) => $d->format('Y-m-d'));
                $toCargos = $o->cargos->pluck('requested_date_to')->filter()->map(fn ($d) => $d->format('Y-m-d'));
                if ($fromCargos->isNotEmpty() && (!$dateFrom || $fromCargos->min() < $dateFrom)) {
                    $dateFrom = $fromCargos->min();
                }
                if ($toCargos->isNotEmpty() && (!$dateTo || $toCargos->max() > $dateTo)) {
                    $dateTo = $toCargos->max();
                }
            }
        }
        $this->start_date = $dateFrom;
        $this->end_date = $dateTo;
        $this->currency = $first->currency ?? 'EUR';
        $this->customs = (bool) $first->customs;
        $this->customs_address = $first->customs_address;

        $this->steps = [];
        $this->stepCities = [];
        $orderNum = 0;
        /** @var array<int, array{loading: string[], unloading: string[]}> step UIDs per order index */
        $orderStepUids = [];
        $allLoadingUids = [];
        $allUnloadingUids = [];
        foreach ($orders as $orderIndex => $order) {
            $orderStepUids[$orderIndex] = ['loading' => [], 'unloading' => []];
            foreach ($order->steps->sortBy('order') as $os) {
                $cities = $os->country_id && function_exists('getCitiesByCountryId')
                    ? (getCitiesByCountryId((int) $os->country_id) ?? [])
                    : [];
                $cityId = $os->city_id;
                if (!$cityId && $os->address && !empty($cities)) {
                    $cityId = $this->resolveCityIdFromAddress($os->address, $cities);
                }
                $uid = (string) Str::uuid();
                $stepType = $os->type ?? 'loading';
                $this->steps[] = [
                    'uid'             => $uid,
                    'type'            => $stepType,
                    'country_id'      => $os->country_id,
                    'city_id'         => $cityId,
                    'address'         => $os->address,
                    'contact_phone_1'  => $os->contact_phone,
                    'contact_phone_2'  => null,
                    'date'            => $os->date?->format('Y-m-d'),
                    'time'            => $os->time,
                    'order'           => ++$orderNum,
                    'notes'           => $os->notes,
                ];
                $this->stepCities[] = ['cities' => $cities];
                if ($stepType === 'loading') {
                    $orderStepUids[$orderIndex]['loading'][] = $uid;
                    $allLoadingUids[] = $uid;
                }
                if ($stepType === 'unloading') {
                    $orderStepUids[$orderIndex]['unloading'][] = $uid;
                    $allUnloadingUids[] = $uid;
                }
            }
        }
        $this->trip_loading_step_ids = $allLoadingUids;
        $this->trip_unloading_step_ids = $allUnloadingUids;

        $this->cargos = [];
        foreach ($orders as $orderIndex => $order) {
            $loadUids = $orderStepUids[$orderIndex]['loading'] ?? [];
            $unloadUids = $orderStepUids[$orderIndex]['unloading'] ?? [];
            if ($loadUids === []) {
                $loadUids = array_slice($allLoadingUids, 0, 1);
            }
            if ($unloadUids === []) {
                $unloadUids = array_slice($allUnloadingUids, 0, 1);
            }
            foreach ($order->cargos as $oc) {
                $price = $oc->quoted_price !== null ? (string) $oc->quoted_price : '';
                $this->cargos[] = [
                    'uid'                      => (string) Str::uuid(),
                    'customer_id'              => $oc->customer_id,
                    'shipper_id'               => $oc->shipper_id ?? $oc->customer_id,
                    'consignee_id'             => $oc->consignee_id ?? $oc->customer_id,
                    'loading_step_ids'         => $loadUids,
                    'unloading_step_ids'       => $unloadUids,
                    'price'                    => $price,
                    'tax_percent'              => 21,
                    'total_tax_amount'        => 0,
                    'price_with_tax'           => 0,
                    'currency'                 => 'EUR',
                    'payment_terms'            => null,
                    'payment_days'             => 30,
                    'payer_type_id'            => null,
                    'commercial_invoice_nr'    => null,
                    'commercial_invoice_amount' => null,
                    'items'                    => [
                        [
                            'uid'             => (string) Str::uuid(),
                            'description'     => $oc->description ?? '',
                            'customs_code'    => $oc->customs_code,
                            'packages'        => $oc->packages,
                            'pallets'         => $oc->pallets,
                            'units'           => $oc->units,
                            'net_weight'      => $oc->net_weight ?? $oc->weight_kg,
                            'gross_weight'    => $oc->gross_weight ?? $oc->weight_kg,
                            'tonnes'          => $oc->tonnes,
                            'volume'          => $oc->volume_m3,
                            'loading_meters'  => $oc->loading_meters,
                            'hazmat'          => $oc->hazmat ?? '',
                            'temperature'     => $oc->temperature ?? '',
                            'stackable'       => (bool) ($oc->stackable ?? false),
                            'instructions'    => $oc->instructions ?? '',
                            'remarks'         => $oc->remarks ?? '',
                        ],
                    ],
                ];
            }
        }
        if (empty($this->cargos)) {
            $this->addCargo();
        } else {
            foreach (array_keys($this->cargos) as $idx) {
                $this->recalcCargoTotals($idx);
            }
        }
    }

    /**
     * Resolve city_id from address when order step has no city_id.
     * E.g. address "Vilnius, noliktava" → find city "Vilnius" in country and return its id.
     */
    protected function resolveCityIdFromAddress(string $address, array $cities): mixed
    {
        $address = trim($address);
        if ($address === '') {
            return null;
        }
        $firstPart = trim(explode(',', $address)[0]);
        if ($firstPart === '') {
            return null;
        }
        $firstLower = mb_strtolower($firstPart);
        foreach ($cities as $id => $city) {
            $name = $city['name'] ?? '';
            if ($name !== '' && mb_strtolower(trim($name)) === $firstLower) {
                return $id;
            }
        }
        return null;
    }

    /** ============================================================
     *  EXPEDITOR (DB + banks_json)
     * ============================================================ */
    protected function decodeBanksJson(mixed $banksJson): array
    {
        if (empty($banksJson)) return [];
        if (is_array($banksJson)) return $banksJson;

        $str = (string) $banksJson;

        $decoded = json_decode($str, true);
        if (is_array($decoded)) return $decoded;

        // sometimes stored as quoted JSON string
        $decoded2 = json_decode(trim($str, "\""), true);
        return is_array($decoded2) ? $decoded2 : [];
    }

    protected function resetExpeditorState(): void
    {
        $this->expeditorData = [];
        $this->banks = [];
        $this->bank_index = null;

        $this->expeditor_type = null;
        $this->needsCarrierSelect = false;
    }

    protected function resetThirdPartyState(): void
    {
        $this->third_party_name = null;
        $this->third_party_country = null;
        $this->third_party_reg_nr = null;

        $this->third_party_truck_plate = null;
        $this->third_party_truck_brand = null;
        $this->third_party_truck_model = null;
        $this->third_party_truck_year = null;

        $this->third_party_trailer_plate = null;
        $this->third_party_trailer_brand = null;
        $this->third_party_trailer_type_id = null;
        $this->third_party_trailer_year = null;
        $this->third_party_trailer_vin = null;

        $this->third_party_price = null;
    }

    protected function hydrateExpeditor(): void
    {
        $id = (int) ($this->expeditor_id ?? 0);

        $this->resetExpeditorState();

        if (!$id) {
            $this->carrier_company_id = null;
            $this->carrier_company_select = '';
            $this->resetThirdPartyState();
            return;
        }

        $exp = Company::query()->find($id);
        if (!$exp) return;

        $this->expeditor_type = $exp->type ?? null;

        $this->banks = $this->decodeBanksJson($exp->banks_json);
        $this->bank_index = null;

        $this->expeditorData = [
            'name'      => $exp->name ?? null,
            'reg_nr'    => $exp->reg_nr ?? null,
            'country'   => $exp->country ?? null,
            'city'      => $exp->city ?? null,
            'address'   => $exp->address ?? null,
            'post_code' => $exp->post_code ?? null,
            'email'     => $exp->email ?? null,
            'phone'     => $exp->phone ?? null,
            'bank'      => null,
            'iban'      => null,
            'bic'       => null,
        ];

        // посредник: company.type == 'expeditor'
        $this->needsCarrierSelect = ($this->expeditor_type === 'expeditor');

        if (!$this->needsCarrierSelect) {
            // обычный кейс: expeditor = carrier
            $this->carrier_company_id = (int) $exp->id;
            $this->carrier_company_select = (string) $this->carrier_company_id;
            $this->resetThirdPartyState();
        } else {
            // посредник: нужно выбрать перевозчика
            $this->carrier_company_id = null;
            $this->carrier_company_select = '';
        }
    }

    protected function hydrateBank(): void
    {
        if ($this->bank_index === null || $this->bank_index === '') {
            $this->expeditorData['bank'] = null;
            $this->expeditorData['iban'] = null;
            $this->expeditorData['bic']  = null;
            return;
        }

        $key = (string) $this->bank_index;

        if (!array_key_exists($key, $this->banks)) {
            $this->expeditorData['bank'] = null;
            $this->expeditorData['iban'] = null;
            $this->expeditorData['bic']  = null;
            return;
        }

        $bank = $this->banks[$key];

        $this->expeditorData['bank'] = $bank['name'] ?? null;
        $this->expeditorData['iban'] = $bank['iban'] ?? null;
        $this->expeditorData['bic']  = $bank['bic']  ?? null;
    }

    public function updatedExpeditorId($value): void
    {
        $this->expeditor_id = $value ? (int) $value : null;
        $this->hydrateExpeditor();
    }

    public function updatedBankIndex($value = null): void
    {
        $this->bank_index = ($value === '' || $value === null) ? null : (string) $value;

        if (empty($this->expeditorData)) {
            $this->expeditorData = [
                'name' => null, 'reg_nr' => null, 'country' => null, 'city' => null,
                'address' => null, 'post_code' => null, 'email' => null, 'phone' => null,
                'bank' => null, 'iban' => null, 'bic' => null,
            ];
        }

        $this->hydrateBank();
    }

    /**
     * Carrier select changed:
     * - '' => carrier_company_id = null
     * - '__third_party_new__' => carrier_company_id = null (создадим на save)
     * - '123' => carrier_company_id = 123
     */
    public function updatedCarrierCompanySelect($value): void
    {
        $this->carrier_company_select = (string) ($value ?? '');

        // ✅ важнее, чем resetErrorBag() — убирает ошибки скрытых полей корректно
        $this->resetValidation();

        if (!$this->needsCarrierSelect) {
            if ($this->expeditor_id) {
                $this->carrier_company_id = (int) $this->expeditor_id;
                $this->carrier_company_select = (string) $this->carrier_company_id;
            }
            return;
        }

        if ($this->carrier_company_select === '__third_party_new__') {
            $this->carrier_company_id = null;

            // new external => не интересует наш транспорт/контейнер
            $this->driver_id = null;
            $this->truck_id = null;
            $this->trailer_id = null;
            $this->selected_trailer_type_id = null;
            $this->cont_nr = null;
            $this->seal_nr = null;

            $this->start_date = null;
            $this->end_date = null;

            return;
        }

        if ($this->carrier_company_select === '') {
            $this->carrier_company_id = null;
            $this->resetThirdPartyState();
            return;
        }

        if (ctype_digit((string) $this->carrier_company_select)) {
            $this->carrier_company_id = (int) $this->carrier_company_select;
            // If selected company is external (from directory), clear our transport; keep third_party_* for display only when "new"
            $company = Company::find($this->carrier_company_id);
            if ($company && $company->is_third_party) {
                $this->driver_id = null;
                $this->truck_id = null;
                $this->trailer_id = null;
                $this->selected_trailer_type_id = null;
                $this->cont_nr = null;
                $this->seal_nr = null;
                $this->start_date = null;
                $this->end_date = null;
            } else {
                $this->resetThirdPartyState();
            }
            return;
        }

        $this->carrier_company_id = null;
        $this->carrier_company_select = '';
    }

    /** ============================================================
     *  GLOBAL STEP TOGGLES
     * ============================================================ */
    public function toggleTripLoadingStep(string $uid): void
    {
        $arr = $this->trip_loading_step_ids ?? [];
        $this->trip_loading_step_ids = in_array($uid, $arr, true)
            ? array_values(array_diff($arr, [$uid]))
            : array_values(array_unique(array_merge($arr, [$uid])));
    }

    public function toggleTripUnloadingStep(string $uid): void
    {
        $arr = $this->trip_unloading_step_ids ?? [];
        $this->trip_unloading_step_ids = in_array($uid, $arr, true)
            ? array_values(array_diff($arr, [$uid]))
            : array_values(array_unique(array_merge($arr, [$uid])));
    }

    /** ============================================================
     *  HELPERS: NUM NORMALIZATION
     * ============================================================ */
    private function normNumString($v): ?string
    {
        if ($v === null) return null;
        if ($v === '') return null;

        $v = (string) $v;
        $v = str_replace(["\xc2\xa0", ' '], '', $v);
        $v = str_replace(',', '.', $v);

        return $v === '' ? null : $v;
    }

    private function toFloat($v, float $default = 0.0): float
    {
        $v = $this->normNumString($v);
        if ($v === null) return $default;
        if (!is_numeric($v)) return $default;
        return (float) $v;
    }

    private function toInt($v, int $default = 0): int
    {
        if ($v === null || $v === '') return $default;
        $v = (string) $v;
        $v = str_replace(["\xc2\xa0", ' '], '', $v);
        if (!is_numeric($v)) return $default;
        return (int) $v;
    }

    private function normalizeInputsForValidation(): void
    {
        foreach ($this->cargos as $ci => $cargo) {
            $this->cargos[$ci]['price'] = $this->normNumString($cargo['price'] ?? null);

            $this->cargos[$ci]['tax_percent'] =
                $this->normNumString($cargo['tax_percent'] ?? null) ?? ($cargo['tax_percent'] ?? null);

            $this->cargos[$ci]['commercial_invoice_amount'] =
                $this->normNumString($cargo['commercial_invoice_amount'] ?? null);

            foreach (($cargo['items'] ?? []) as $ii => $item) {
                foreach (['packages','pallets','units','gross_weight','net_weight','tonnes','volume','loading_meters'] as $f) {
                    $this->cargos[$ci]['items'][$ii][$f] = $this->normNumString($item[$f] ?? null);
                }
            }
        }

        $this->third_party_price = $this->normNumString($this->third_party_price);

        // ✅ Нормализация шагов: типы и форматы для валидации
        foreach ($this->steps as $si => $step) {
            $date = isset($step['date']) ? trim((string) $step['date']) : '';
            if ($date !== '') {
                if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $date, $m)) {
                    $this->steps[$si]['date'] = sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
                } else {
                    $this->steps[$si]['date'] = $date;
                }
            }
            $this->steps[$si]['time'] = isset($step['time']) ? trim((string) $step['time']) : null;
            $this->steps[$si]['address'] = isset($step['address']) ? trim((string) $step['address']) : '';
            $cid = $step['country_id'] ?? null;
            $this->steps[$si]['country_id'] = ($cid !== null && $cid !== '') ? (int) $cid : null;
            $cityId = $step['city_id'] ?? null;
            $this->steps[$si]['city_id'] = ($cityId !== null && $cityId !== '') ? (int) $cityId : null;
            $ord = $step['order'] ?? null;
            $this->steps[$si]['order'] = ($ord !== null && $ord !== '') ? (int) $ord : ($si + 1);
        }
    }

    /** ============================================================
     *  ✅ DATES: auto fill from steps
     * ============================================================ */
    private function autofillTripDatesFromSteps(bool $force = false): void
    {
        $dates = [];

        foreach (($this->steps ?? []) as $s) {
            $d = $s['date'] ?? null;
            if (!$d) continue;
            $dates[] = (string) $d; // expected Y-m-d
        }

        if (empty($dates)) return;

        sort($dates);

        if ($force || empty($this->start_date)) {
            $this->start_date = $dates[0];
        }
        if ($force || empty($this->end_date)) {
            $this->end_date = $dates[count($dates) - 1];
        }
    }

    /** ============================================================
     *  STEPS
     * ============================================================ */
    public function addStep(): void
    {
        $this->steps[] = [
            'uid'        => (string) Str::uuid(),
            'type'       => 'loading',
            'country_id' => null,
            'city_id'    => null,
            'address'    => null,
            'contact_phone_1' => null,
            'contact_phone_2' => null,
            'date'       => null,
            'time'       => null,
            'order'      => count($this->steps) + 1,
            'notes'      => null,
        ];

        $this->stepCities[] = ['cities' => []];
    }

    public function removeStep($index): void
    {
        $removedUid = $this->steps[$index]['uid'] ?? null;

        unset($this->steps[$index], $this->stepCities[$index]);
        $this->steps = array_values($this->steps);
        $this->stepCities = array_values($this->stepCities);

        if ($removedUid) {
            // remove from GLOBAL selections
            $this->trip_loading_step_ids = array_values(array_filter(
                $this->trip_loading_step_ids ?? [],
                fn ($v) => (string)$v !== (string)$removedUid
            ));

            $this->trip_unloading_step_ids = array_values(array_filter(
                $this->trip_unloading_step_ids ?? [],
                fn ($v) => (string)$v !== (string)$removedUid
            ));

            // remove from cargos (safety)
            foreach ($this->cargos as $ci => $cargo) {
                $this->cargos[$ci]['loading_step_ids'] = array_values(array_filter(
                    $cargo['loading_step_ids'] ?? [],
                    fn ($v) => (string)$v !== (string)$removedUid
                ));

                $this->cargos[$ci]['unloading_step_ids'] = array_values(array_filter(
                    $cargo['unloading_step_ids'] ?? [],
                    fn ($v) => (string)$v !== (string)$removedUid
                ));
            }
        }

        $this->autofillTripDatesFromSteps(false);
    }

    public function updatedSteps($value, $key): void
    {
        $parts = explode('.', $key);
        $stepIndex = (int)($parts[0] ?? 0);
        $field = $parts[1] ?? null;

        if ($field === 'country_id') {
            $this->stepCities[$stepIndex]['cities'] = getCitiesByCountryId((int)$value) ?? [];
            $this->steps[$stepIndex]['city_id'] = null;
        }

        if ($field === 'date') {
            $this->autofillTripDatesFromSteps(false);
        }
    }

    /**
     * Вызов из JS (input+datalist «Страна»): установить страну шага и подгрузить города.
     * updatedSteps при $wire.set() может не сработать для вложенного свойства.
     */
    public function setStepCountry(int $stepIndex, $countryId): void
    {
        if (!isset($this->steps[$stepIndex])) {
            return;
        }
        $id = $countryId !== null && $countryId !== '' ? (int) $countryId : null;
        $this->steps[$stepIndex]['country_id'] = $id;
        $this->stepCities[$stepIndex]['cities'] = $id !== null ? (getCitiesByCountryId($id) ?? []) : [];
        $this->steps[$stepIndex]['city_id'] = null;
        $this->autofillTripDatesFromSteps(false);
    }

    private function normalizeTripStepSelectionsToUids(): void
    {
        foreach (['trip_loading_step_ids', 'trip_unloading_step_ids'] as $field) {
            $vals = (array)($this->{$field} ?? []);
            $out = [];

            foreach ($vals as $v) {
                if ($v === null || $v === '') continue;

                // old mode: numeric index -> uid
                if (is_numeric($v)) {
                    $idx = (int)$v;
                    $uid = $this->steps[$idx]['uid'] ?? null;
                    if ($uid) $out[] = (string)$uid;
                    continue;
                }

                $out[] = (string)$v;
            }

            $this->{$field} = array_values(array_unique($out));
        }
    }

    private function normalizeCargoStepSelectionsToUids(): void
    {
        foreach ($this->cargos as $ci => $cargo) {
            foreach (['loading_step_ids', 'unloading_step_ids'] as $field) {
                $vals = $cargo[$field] ?? [];
                $out = [];

                foreach ((array)$vals as $v) {
                    if ($v === null || $v === '') continue;

                    if (is_numeric($v)) {
                        $idx = (int)$v;
                        $uid = $this->steps[$idx]['uid'] ?? null;
                        if ($uid) $out[] = (string)$uid;
                        continue;
                    }

                    $out[] = (string)$v;
                }

                $this->cargos[$ci][$field] = array_values(array_unique($out));
            }
        }
    }

    private function stepPositionByToken($token): ?int
    {
        if (is_numeric($token)) {
            return isset($this->steps[(int)$token]) ? (int)$token : null;
        }

        $token = (string)$token;
        foreach ($this->steps as $i => $s) {
            if (($s['uid'] ?? null) === $token) return $i;
        }
        return null;
    }

    private function applyGlobalStepsToAllCargos(): void
    {
        foreach ($this->cargos as $ci => $cargo) {
            $this->cargos[$ci]['loading_step_ids'] = $this->trip_loading_step_ids ?? [];
            $this->cargos[$ci]['unloading_step_ids'] = $this->trip_unloading_step_ids ?? [];
        }
    }

    /** ============================================================
     *  CARGOS
     * ============================================================ */
    public function addCargo(): void
    {
        $this->cargos[] = [
            'uid'                => (string) Str::uuid(),

            'customer_id'        => null,
            'shipper_id'         => null,
            'consignee_id'       => null,

            // init from GLOBAL selection
            'loading_step_ids'   => $this->trip_loading_step_ids ?? [],
            'unloading_step_ids' => $this->trip_unloading_step_ids ?? [],

            'price'            => '',
            'tax_percent'      => 21,
            'total_tax_amount' => 0,
            'price_with_tax'   => 0,
            'currency'         => 'EUR',
            'payment_terms'    => null,
            'payment_days'     => 30,
            'payer_type_id'    => null,

            'commercial_invoice_nr'     => null,
            'commercial_invoice_amount' => null,

            'items' => [
                [
                    'uid'             => (string) Str::uuid(),
                    'description'     => '',
                    'customs_code'    => null,

                    'packages'        => null,
                    'pallets'         => null,
                    'units'           => null,
                    'net_weight'      => null,
                    'gross_weight'    => null,
                    'tonnes'          => null,
                    'volume'          => null,
                    'loading_meters'  => null,

                    'hazmat'          => '',
                    'temperature'     => '',
                    'stackable'       => false,
                    'instructions'    => '',
                    'remarks'         => '',
                ],
            ],
        ];
    }

    public function removeCargo($index): void
    {
        unset($this->cargos[$index]);
        $this->cargos = array_values($this->cargos);
    }

    public function addItem($cargoIndex): void
    {
        $this->cargos[$cargoIndex]['items'][] = [
            'uid'             => (string) Str::uuid(),
            'description'     => '',
            'customs_code'    => null,

            'packages'        => null,
            'pallets'         => null,
            'units'           => null,
            'net_weight'      => null,
            'gross_weight'    => null,
            'tonnes'          => null,
            'volume'          => null,
            'loading_meters'  => null,

            'hazmat'          => '',
            'temperature'     => '',
            'stackable'       => false,
            'instructions'    => '',
            'remarks'         => '',
        ];
    }

    public function removeItem($cargoIndex, $itemIndex): void
    {
        unset($this->cargos[$cargoIndex]['items'][$itemIndex]);
        $this->cargos[$cargoIndex]['items'] = array_values($this->cargos[$cargoIndex]['items']);
    }

    public function updatedCustoms($value): void
    {
        $this->customs = (bool) $value;
        if (!$this->customs) {
            $this->customs_address = null;
        }
    }

    /** ============================================================
     *  TAX
     * ============================================================ */
    public function updated($name): void
    {
        if (preg_match('/^cargos\.(\d+)\.(price|tax_percent)$/', $name, $m)) {
            $idx = (int) $m[1];
            $this->recalcCargoTotals($idx);
        }
    }

    public function recalcCargoTotals($idx): void
    {
        $p = $this->toFloat($this->cargos[$idx]['price'] ?? null, 0.0);
        $t = $this->toFloat($this->cargos[$idx]['tax_percent'] ?? null, 0.0);

        $tax = CalculateTax::calculate($p, $t);

        $this->cargos[$idx]['total_tax_amount'] = $tax['tax_amount'];
        $this->cargos[$idx]['price_with_tax']   = $tax['price_with_tax'];
    }

    /** ============================================================
     *  THIRD PARTY CREATE (Company + Truck + Trailer)
     * ============================================================ */
    private function ensureThirdPartyCarrierCompany(): Company
    {
        $name = trim((string)($this->third_party_name ?? ''));

        $existing = Company::query()
            ->where('is_active', 1)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing) return $existing;

        $slug = Str::slug($name) ?: 'third-party';
        $base = $slug;
        $i = 2;

        while (Company::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i;
            $i++;
        }

        return Company::create([
            'slug'           => $slug,
            'name'           => $name,
            'type'           => 'carrier',
            'reg_nr'         => $this->third_party_reg_nr,
            'country'        => $this->third_party_country,
            'is_third_party' => true,
            'is_system'      => 0,
            'is_active'      => 1,
        ]);
    }

    private function ensureThirdPartyTruck(int $companyId): Truck
    {
        $plate = trim((string)($this->third_party_truck_plate ?? ''));

        $existing = Truck::query()
            ->where('company_id', $companyId)
            ->whereRaw('LOWER(plate) = ?', [mb_strtolower($plate)])
            ->first();

        if ($existing) return $existing;

        // Третья сторона: в БД пишем только номер (plate), остальное nullable
        $brand = trim((string)($this->third_party_truck_brand ?? ''));
        $model = trim((string)($this->third_party_truck_model ?? ''));

        return Truck::create([
            'company_id'    => $companyId,
            'plate'         => $plate,
            'brand'         => $brand !== '' ? $brand : null,
            'model'         => $model !== '' ? $model : null,
            'year'          => $this->third_party_truck_year ? (int)$this->third_party_truck_year : null,
            'vin'           => null,
            'can_available' => 0,
            'status'        => 1,
            'is_active'     => 1,
        ]);
    }

    private function ensureThirdPartyTrailer(int $companyId): ?Trailer
    {
        $plate = trim((string)($this->third_party_trailer_plate ?? ''));

        if ($plate === '') return null;

        $existing = Trailer::query()
            ->where('company_id', $companyId)
            ->whereRaw('LOWER(plate) = ?', [mb_strtolower($plate)])
            ->first();

        if ($existing) return $existing;

        // Третья сторона: в БД пишем только номер (plate), остальное nullable, VIN не нужен
        $brand = trim((string)($this->third_party_trailer_brand ?? ''));

        return Trailer::create([
            'company_id' => $companyId,
            'plate'      => $plate,
            'brand'      => $brand !== '' ? $brand : null,
            'type_id'    => $this->third_party_trailer_type_id ?: null,
            'year'       => $this->third_party_trailer_year ? (int)$this->third_party_trailer_year : null,
            'vin'        => null,
            'status'     => 1,
            'is_active'  => 1,
        ]);
    }

    /** ============================================================
     *  SAVE
     * ============================================================ */
    public function save(): void
    {
        $this->normalizeInputsForValidation();

        // normalize global selections
        $this->normalizeTripStepSelectionsToUids();

        // apply GLOBAL to all cargos (always)
        $this->applyGlobalStepsToAllCargos();

        // normalize cargo selections (safety)
        $this->normalizeCargoStepSelectionsToUids();

        // currency always EUR
        $this->currency = 'EUR';

        // expeditor not посредник => carrier = expeditor
        if (!$this->needsCarrierSelect && $this->expeditor_id) {
            $this->carrier_company_id = (int) $this->expeditor_id;
            $this->carrier_company_select = (string) $this->carrier_company_id;
        }

        // посредник: sync carrier_company_id
        if ($this->needsCarrierSelect) {
            if ($this->carrier_company_select === '__third_party_new__') {
                $this->carrier_company_id = null;
            } elseif (ctype_digit((string)$this->carrier_company_select)) {
                $this->carrier_company_id = (int) $this->carrier_company_select;
            } else {
                $this->carrier_company_id = null;
            }
        }

        $selectedExternalFromDirectory = $this->needsCarrierSelect && $this->carrier_company_id
            && Company::find($this->carrier_company_id)?->is_third_party;
        $isNewThirdParty = $this->needsCarrierSelect && $this->carrier_company_select === '__third_party_new__';
        $isThirdPartyFlow = $isNewThirdParty || $selectedExternalFromDirectory;

        // ✅ CRITICAL: third party — СБРОСИТЬ хвосты ДО валидации
        if ($isThirdPartyFlow) {
            $this->driver_id  = null;
            $this->truck_id   = null;
            $this->trailer_id = null;

            $this->selected_trailer_type_id = null;
            $this->cont_nr = null;
            $this->seal_nr = null;

            // даты рейса берём из steps
            $this->autofillTripDatesFromSteps(true);
        }

        // container/seal required ONLY when our transport + container trailer
        $needsContainerFields = (!$isThirdPartyFlow && $this->isContainerTrailer);

        // third party => container fields not used
        if ($isThirdPartyFlow) {
            $this->cont_nr = null;
            $this->seal_nr = null;
        }

        $rules = [
            'expeditor_id' => 'required|integer|exists:companies,id',
            'bank_index'   => empty($this->banks) ? 'nullable' : 'required',

            // carrier select
            'carrier_company_select' => $this->needsCarrierSelect ? 'required' : 'nullable',

            // carrier id
            'carrier_company_id' => ($this->needsCarrierSelect && !$isThirdPartyFlow)
                ? 'required|integer|exists:companies,id'
                : 'nullable|integer|exists:companies,id',

            // third party (name only when creating new; truck/price when any external)
            'third_party_name'          => $isNewThirdParty ? 'required|string|max:255' : 'nullable|string|max:255',
            'third_party_country'       => 'nullable|string|max:191',
            'third_party_reg_nr'        => 'nullable|string|max:191',
            'third_party_truck_plate'   => $isThirdPartyFlow ? 'required|string|max:191' : 'nullable|string|max:191',
            'third_party_trailer_plate' => 'nullable|string|max:191',
            'third_party_price'         => $isThirdPartyFlow ? 'required|numeric|min:0' : 'nullable|numeric|min:0',

            // ✅ FIX: third party — НЕ проверяем exists, потому что truck/driver создаются позже
            'driver_id'  => $isThirdPartyFlow ? 'nullable' : 'required|integer|exists:drivers,id',
            'truck_id'   => $isThirdPartyFlow ? 'nullable' : 'required|integer|exists:trucks,id',
            'trailer_id' => $isThirdPartyFlow ? 'nullable' : 'nullable|integer|exists:trailers,id',

            // ✅ FIX: third party -> nullable (и мы автозаполняем из steps)
            'start_date' => $isThirdPartyFlow ? 'nullable|date' : 'required|date',
            'end_date'   => $isThirdPartyFlow ? 'nullable|date' : 'required|date',

            // container/seal
            'cont_nr' => $needsContainerFields ? 'required|string|max:50' : 'nullable|string|max:50',
            'seal_nr' => $needsContainerFields ? 'required|string|max:50' : 'nullable|string|max:50',

            // customs
            'customs'         => 'nullable|boolean',
            'customs_address' => $this->customs ? 'required|string|max:255' : 'nullable|string|max:255',

            // steps
            'steps'              => 'required|array|min:1',
            'steps.*.uid'        => 'required|string',
            'steps.*.type'       => 'required|string|in:loading,unloading',
            'steps.*.country_id' => 'required|integer',
            'steps.*.city_id'    => 'required|integer',
            'steps.*.address'    => 'required|string',
            'steps.*.contact_phone_1' => 'nullable|string|max:50',
            'steps.*.contact_phone_2' => 'nullable|string|max:50',
            'steps.*.date'       => 'required|date',
            'steps.*.time'       => 'nullable',
            'steps.*.order'      => 'required|integer',

            // ✅ GLOBAL selection
            'trip_loading_step_ids'   => 'required|array|min:1',
            'trip_unloading_step_ids' => 'required|array|min:1',

            // cargos
            'cargos'                      => 'required|array|min:1',
            'cargos.*.customer_id'        => 'required|integer',
            'cargos.*.shipper_id'         => 'required|integer',
            'cargos.*.consignee_id'       => 'required|integer',
            'cargos.*.price'              => 'required|numeric',
            'cargos.*.payment_days'       => 'nullable|integer|in:7,14,21,30',
            'cargos.*.tax_percent'        => 'required|numeric',

            // ✅ invoice nr is STRING (letters+digits allowed)
            'cargos.*.commercial_invoice_nr'     => 'nullable|string|max:64',
            'cargos.*.commercial_invoice_amount' => 'nullable|numeric|min:0',

            'cargos.*.items'                => 'required|array|min:1',
            'cargos.*.items.*.customs_code' => 'nullable|string|max:32',
            'cargos.*.items.*.description'  => 'nullable|string|max:255',
        ];

        $messages = [
            'expeditor_id.required'           => __('app.trip.validation.expeditor_required'),
            'bank_index.required'              => __('app.trip.validation.bank_required'),
            'carrier_company_select.required' => __('app.trip.validation.carrier_select_required'),
            'carrier_company_id.required'     => __('app.trip.validation.carrier_id_required'),

            'third_party_name.required'        => __('app.trip.validation.third_party_name_required'),
            'third_party_truck_plate.required'=> __('app.trip.validation.third_party_truck_required'),
            'third_party_price.required'      => __('app.trip.validation.third_party_price_required'),

            'driver_id.required'               => __('app.trip.validation.driver_required'),
            'truck_id.required'                => __('app.trip.validation.truck_required'),
            'start_date.required'               => __('app.trip.validation.start_date_required'),
            'end_date.required'                 => __('app.trip.validation.end_date_required'),
            'cont_nr.required'                 => __('app.trip.validation.cont_nr_required'),
            'seal_nr.required'                 => __('app.trip.validation.seal_nr_required'),
            'customs_address.required'         => __('app.trip.validation.customs_address_required'),
            'trip_loading_step_ids.required'   => __('app.trip.validation.loading_steps_required'),
            'trip_unloading_step_ids.required' => __('app.trip.validation.unloading_steps_required'),
            'steps.*.type.required'            => __('app.trip.validation.step_type_required'),
            'steps.*.country_id.required'      => __('app.trip.validation.step_country_required'),
            'steps.*.city_id.required'         => __('app.trip.validation.step_city_required'),
            'steps.*.address.required'         => __('app.trip.validation.step_address_required'),
            'steps.*.date.required'            => __('app.trip.validation.step_date_required'),
            'steps.*.order.required'           => __('app.trip.validation.step_order_required'),
            'cargos.*.customer_id.required'    => __('app.trip.validation.cargo_customer_required'),
            'cargos.*.shipper_id.required'     => __('app.trip.validation.cargo_shipper_required'),
            'cargos.*.consignee_id.required'   => __('app.trip.validation.cargo_consignee_required'),
            'cargos.*.price.required'          => __('app.trip.validation.cargo_price_required'),
            'cargos.*.tax_percent.required'     => __('app.trip.validation.cargo_tax_required'),
            'cargos.*.items.required'          => __('app.trip.validation.cargo_items_required'),
        ];

        $data = [
            'expeditor_id' => $this->expeditor_id,
            'bank_index'   => $this->bank_index,

            'carrier_company_select' => $this->carrier_company_select,
            'carrier_company_id'     => $this->carrier_company_id,

            'third_party_name'          => $this->third_party_name,
            'third_party_country'       => $this->third_party_country,
            'third_party_reg_nr'        => $this->third_party_reg_nr,
            'third_party_truck_plate'   => $this->third_party_truck_plate,
            'third_party_trailer_plate' => $this->third_party_trailer_plate,
            'third_party_price'         => $this->third_party_price,

            'driver_id'  => $this->driver_id,
            'truck_id'   => $this->truck_id,
            'trailer_id' => $this->trailer_id,

            'start_date' => $this->start_date,
            'end_date'   => $this->end_date,

            'customs'         => $this->customs,
            'customs_address' => $this->customs_address,

            'steps'  => $this->steps,
            'cargos' => $this->cargos,

            'cont_nr' => $this->cont_nr,
            'seal_nr' => $this->seal_nr,

            'trip_loading_step_ids'   => $this->trip_loading_step_ids,
            'trip_unloading_step_ids' => $this->trip_unloading_step_ids,
        ];

        // ✅ extra safety: third party — не допускаем старые id в валидатор
        if ($isThirdPartyFlow) {
            $data['driver_id'] = null;
            $data['truck_id'] = null;
            $data['trailer_id'] = null;
        }

        $validator = Validator::make($data, $rules, $messages);

        $validator->after(function ($validator) use ($isThirdPartyFlow) {
            // ✅ если third party — и вдруг start/end пустые, а steps есть — подстрахуемся
            if ($isThirdPartyFlow && (empty($this->start_date) || empty($this->end_date))) {
                $this->autofillTripDatesFromSteps(true);
            }

            if ($isThirdPartyFlow && (empty($this->start_date) || empty($this->end_date))) {
                $validator->errors()->add('start_date', __('app.trip.validation.err_dates_third_party'));
            }

            // carrier type check for internal carrier
            if ($this->needsCarrierSelect && !$isThirdPartyFlow && $this->carrier_company_id) {
                $type = Company::whereKey($this->carrier_company_id)->value('type');
                if (!in_array($type, ['carrier', 'mixed', 'forwarder'], true)) {
                    $validator->errors()->add('carrier_company_id', __('app.trip.validation.err_carrier_type'));
                }
            }

            // если НЕ контейнерный — чистим
            if (!$isThirdPartyFlow && !$this->isContainerTrailer) {
                $this->cont_nr = null;
                $this->seal_nr = null;
            }

            // item: at least one field (description, customs_code or any measurement)
            foreach ($this->cargos as $cargoIndex => $cargo) {
                foreach (($cargo['items'] ?? []) as $itemIndex => $item) {
                    $hasDescOrCode = trim((string)($item['description'] ?? '')) !== '' || trim((string)($item['customs_code'] ?? '')) !== '';
                    $hasMeasurement =
                        ($this->toFloat($item['packages'] ?? null, 0) > 0) ||
                        ($this->toFloat($item['pallets'] ?? null, 0) > 0) ||
                        ($this->toFloat($item['units'] ?? null, 0) > 0) ||
                        ($this->toFloat($item['net_weight'] ?? null, 0) > 0) ||
                        ($this->toFloat($item['gross_weight'] ?? null, 0) > 0) ||
                        ($this->toFloat($item['tonnes'] ?? null, 0) > 0) ||
                        ($this->toFloat($item['volume'] ?? null, 0) > 0) ||
                        ($this->toFloat($item['loading_meters'] ?? null, 0) > 0);

                    if (!$hasDescOrCode && !$hasMeasurement) {
                        $validator->errors()->add(
                            "cargos.$cargoIndex.items.$itemIndex.measurements",
                            __('app.trip.validation.err_item_measure', ['n' => $itemIndex + 1])
                        );
                    }
                }
            }

            // Один рейс = одна машина = один водитель. Не допускаем пересечение дат.
            if (!$isThirdPartyFlow && $this->start_date) {
                if ($this->driver_id && Trip::hasOverlappingDriver((int) $this->driver_id, $this->start_date, $this->end_date, null)) {
                    $validator->errors()->add('driver_id', __('app.trip.validation.err_driver_overlap'));
                }
                if ($this->truck_id && Trip::hasOverlappingTruck((int) $this->truck_id, $this->start_date, $this->end_date, null)) {
                    $validator->errors()->add('truck_id', __('app.trip.validation.err_truck_overlap'));
                }
            }
        });

        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());
            $this->dispatch('scroll-to-first-error');
            return;
        }

        /** ============================================================
         *  ✅ GLOBAL steps validation
         *  - allow: L→U→L→U
         *  - forbid: unloading before the first loading
         *  - forbid: same step in both roles
         * ============================================================ */
        $intersection = array_values(array_intersect(
            (array)($this->trip_loading_step_ids ?? []),
            (array)($this->trip_unloading_step_ids ?? [])
        ));

        if (!empty($intersection)) {
            $this->addError('trip_unloading_step_ids', __('app.trip.edit.err_same_step'));
            $this->dispatch('scroll-to-first-error');
            return;
        }

        $loadingPositions = [];
        $unloadingPositions = [];

        foreach (($this->trip_loading_step_ids ?? []) as $lToken) {
            $pos = $this->stepPositionByToken($lToken);
            if ($pos === null) {
                $this->addError("trip_loading_step_ids", __('app.trip.validation.err_steps_invalid'));
                $this->dispatch('scroll-to-first-error');
                return;
            }
            $loadingPositions[] = $pos;
        }

        foreach (($this->trip_unloading_step_ids ?? []) as $uToken) {
            $pos = $this->stepPositionByToken($uToken);
            if ($pos === null) {
                $this->addError("trip_unloading_step_ids", __('app.trip.validation.err_steps_invalid'));
                $this->dispatch('scroll-to-first-error');
                return;
            }
            $unloadingPositions[] = $pos;
        }

        if (!empty($loadingPositions) && !empty($unloadingPositions)) {
            $minL = min($loadingPositions);
            $minU = min($unloadingPositions);

            if ($minU <= $minL) {
                $this->addError("trip_unloading_step_ids", __('app.trip.validation.err_unload_after_load'));
                $this->dispatch('scroll-to-first-error');
                return;
            }
        }

        DB::beginTransaction();

        try {
            $thirdPartyCompany = null;

            // third party flow: create company only when "new"; always create/find truck + trailer for external carrier
            if ($isThirdPartyFlow) {
                if ($isNewThirdParty) {
                    $thirdPartyCompany = $this->ensureThirdPartyCarrierCompany();
                    $this->carrier_company_id = (int) $thirdPartyCompany->id;
                } else {
                    $thirdPartyCompany = Company::find($this->carrier_company_id);
                }

                if ($thirdPartyCompany) {
                    $thirdPartyTruck = $this->ensureThirdPartyTruck($thirdPartyCompany->id);
                    $this->truck_id = (int) $thirdPartyTruck->id;

                    $thirdPartyTrailer = $this->ensureThirdPartyTrailer($thirdPartyCompany->id);
                    $this->trailer_id = $thirdPartyTrailer ? (int) $thirdPartyTrailer->id : null;
                }

                $this->cont_nr = null;
                $this->seal_nr = null;
                $this->autofillTripDatesFromSteps(true);
            }

            $trip = Trip::create([
                'expeditor_id'        => $this->expeditor_id,
                'expeditor_name'      => $this->expeditorData['name']      ?? null,
                'expeditor_reg_nr'    => $this->expeditorData['reg_nr']    ?? null,
                'expeditor_country'   => $this->expeditorData['country']   ?? null,
                'expeditor_city'      => $this->expeditorData['city']      ?? null,
                'expeditor_address'   => $this->expeditorData['address']   ?? null,
                'expeditor_post_code' => $this->expeditorData['post_code'] ?? null,
                'expeditor_email'     => $this->expeditorData['email']     ?? null,
                'expeditor_phone'     => $this->expeditorData['phone']     ?? null,

                'customs'         => (bool) $this->customs,
                'customs_address' => $this->customs ? $this->customs_address : null,

                'carrier_company_id' => $this->carrier_company_id,

                'expeditor_bank_id' => $this->bank_index !== null ? (int) $this->bank_index : null,
                'expeditor_bank'    => $this->expeditorData['bank'] ?? null,
                'expeditor_iban'    => $this->expeditorData['iban'] ?? null,
                'expeditor_bic'     => $this->expeditorData['bic']  ?? null,

                // our flow requires driver, third party -> null
                'driver_id'  => $isThirdPartyFlow ? null : $this->driver_id,
                'truck_id'   => $this->truck_id,
                'trailer_id' => $this->trailer_id,

                'start_date' => $this->start_date,
                'end_date'   => $this->end_date,

                'currency'   => 'EUR',
                'status'     => $this->status,

                'cont_nr'    => $this->cont_nr,
                'seal_nr'    => $this->seal_nr,
            ]);

            // Стоимость услуг 3. стороны по этому рейсу → TripExpense
            if ($isThirdPartyFlow && $thirdPartyCompany) {
                $amount = $this->toFloat($this->third_party_price, 0.0);
                TripExpense::create([
                    'trip_id'             => $trip->id,
                    'supplier_company_id' => $thirdPartyCompany->id,
                    'category'            => 'other',
                    'description'         => 'Оплата третьей стороне: ' . ($thirdPartyCompany->name ?? ''),
                    'amount'              => $amount,
                    'currency'            => 'EUR',
                    'expense_date'        => $this->start_date,
                ]);
            }

            // uid -> db id
            $stepUidToId = [];

            foreach ($this->steps as $i => $s) {
                $dbStep = TripStep::create([
                    'trip_id'    => $trip->id,
                    'order'      => $i + 1,
                    'type'       => $s['type'],
                    'country_id' => $s['country_id'],
                    'city_id'    => $s['city_id'],
                    'address'    => $s['address'],
                    'contact_phone_1' => $s['contact_phone_1'] ?? null,
                    'contact_phone_2' => $s['contact_phone_2'] ?? null,
                    'date'       => $s['date'],
                    'time'       => $s['time'] ?? null,
                    'notes'      => $s['notes'] ?? null,
                ]);

                if (!empty($s['uid'])) {
                    $stepUidToId[(string)$s['uid']] = $dbStep->id;
                }
            }

            foreach ($this->cargos as $cargoData) {
                $price = $this->toFloat($cargoData['price'] ?? null, 0.0);
                $taxPercent = $this->toFloat($cargoData['tax_percent'] ?? null, 0.0);

                $tax = CalculateTax::calculate($price, $taxPercent);

                $commercialInvoiceAmountRaw = $cargoData['commercial_invoice_amount'] ?? null;
                $commercialInvoiceAmount = ($commercialInvoiceAmountRaw !== null && $commercialInvoiceAmountRaw !== '')
                    ? $this->toFloat($commercialInvoiceAmountRaw, 0.0)
                    : null;

                $cargo = TripCargo::create([
                    'trip_id'      => $trip->id,
                    'customer_id'  => $cargoData['customer_id'],
                    'shipper_id'   => $cargoData['shipper_id'],
                    'consignee_id' => $cargoData['consignee_id'],

                    'price'            => $price,
                    'tax_percent'      => $taxPercent,
                    'total_tax_amount' => $tax['tax_amount'],
                    'price_with_tax'   => $tax['price_with_tax'],

                    'currency'      => 'EUR',
                    'payment_terms' => null,
                    'payment_days'  => in_array((int)($cargoData['payment_days'] ?? 30), [7, 14, 21, 30], true) ? (int)$cargoData['payment_days'] : 30,
                    'payer_type_id' => $cargoData['payer_type_id'] ?? null,

                    'commercial_invoice_nr'     => $cargoData['commercial_invoice_nr'] ?? null,
                    'commercial_invoice_amount' => $commercialInvoiceAmount,
                ]);

                foreach (($cargoData['items'] ?? []) as $item) {
                    $cargo->items()->create([
                        'description'  => $item['description'] ?? '',
                        'customs_code' => $item['customs_code'] ?? null,

                        'packages'       => $this->toInt($item['packages'] ?? null, 0),
                        'pallets'        => $this->toInt($item['pallets'] ?? null, 0),
                        'units'          => $this->toInt($item['units'] ?? null, 0),

                        'net_weight'     => $this->toFloat($item['net_weight'] ?? null, 0.0),
                        'gross_weight'   => $this->toFloat($item['gross_weight'] ?? null, 0.0),
                        'tonnes'         => $this->toFloat($item['tonnes'] ?? null, 0.0),
                        'volume'         => $this->toFloat($item['volume'] ?? null, 0.0),
                        'loading_meters' => $this->toFloat($item['loading_meters'] ?? null, 0.0),

                        'hazmat'       => $item['hazmat'] ?? '',
                        'temperature'  => $item['temperature'] ?? '',
                        'stackable'    => (bool)($item['stackable'] ?? false),
                        'instructions' => $item['instructions'] ?? '',
                        'remarks'      => $item['remarks'] ?? '',
                    ]);
                }

                // pivot steps (GLOBAL selections)
                $pivot = [];

                foreach (($this->trip_loading_step_ids ?? []) as $uid) {
                    $uid = (string)$uid;
                    if ($uid && isset($stepUidToId[$uid])) {
                        $pivot[$stepUidToId[$uid]] = ['role' => 'loading'];
                    }
                }

                foreach (($this->trip_unloading_step_ids ?? []) as $uid) {
                    $uid = (string)$uid;
                    if ($uid && isset($stepUidToId[$uid])) {
                        $stepId = $stepUidToId[$uid];
                        if (isset($pivot[$stepId])) continue;
                        $pivot[$stepId] = ['role' => 'unloading'];
                    }
                }

                if ($pivot) {
                    $cargo->steps()->attach($pivot);
                }
            }

            DB::commit();

            $orderIdsToLink = !empty($this->from_order_ids) ? $this->from_order_ids : ($this->from_order_id ? [$this->from_order_id] : []);
            if (!empty($orderIdsToLink)) {
                TransportOrder::whereIn('id', $orderIdsToLink)->update([
                    'trip_id' => $trip->id,
                    'status'  => OrderStatus::CONVERTED->value,
                ]);
            }

            $this->redirectRoute('trips.show', $trip->id);
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('CreateTrip ERROR', [
                'msg'  => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);

            $this->addError('error', __('app.trip.validation.err_create'));
        }
    }

    /** ============================================================
     *  RENDER
     * ============================================================ */
    /** Apply selected order IDs (from multi-select): merge into trip form (adds to existing, does not replace). */
    public function setOrdersForTrip(): void
    {
        $selected = array_values(array_unique(array_filter(array_map('intval', $this->selected_order_ids_input ?? []))));
        $existing = array_values(array_filter(array_map('intval', $this->from_order_ids ?? [])));
        $ids = array_values(array_unique(array_merge($existing, $selected)));
        if (empty($ids)) {
            return;
        }
        TransportOrder::whereIn('id', $ids)
            ->whereIn('status', ['draft', 'quoted'])
            ->update(['status' => OrderStatus::CONFIRMED->value]);
        $this->from_order_ids = $ids;
        $this->from_order_id = $ids[0];
        $this->prefillFromOrderIds($this->from_order_ids);
        $this->selected_order_ids_input = $this->from_order_ids;
        $this->showOrderAddedMessage = true;
    }

    /** Remove one order from the trip (form updates; order becomes available for other trips). */
    public function removeOrderFromTrip(int $orderId): void
    {
        $orderId = (int) $orderId;
        if (!in_array($orderId, $this->from_order_ids, true)) {
            return;
        }
        TransportOrder::where('id', $orderId)->update([
            'trip_id' => null,
            'status'  => OrderStatus::CONFIRMED->value,
        ]);
        $this->from_order_ids = array_values(array_filter($this->from_order_ids, fn ($id) => (int) $id !== $orderId));
        $this->from_order_id = $this->from_order_ids[0] ?? null;
        if (!empty($this->from_order_ids)) {
            $this->prefillFromOrderIds($this->from_order_ids);
            $this->selected_order_ids_input = $this->from_order_ids;
        } else {
            $this->steps = [];
            $this->stepCities = [];
            $this->cargos = [];
            $this->addStep();
            $this->addCargo();
            $this->selected_order_ids_input = [];
        }
        $this->showOrderAddedMessage = false;
    }

    public function render()
    {
        $expeditors = Company::query()
            ->where('is_active', 1)
            ->where(function ($q) {
                $q->where('is_third_party', false)->orWhereNull('is_third_party');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        $availableOrdersQuery = TransportOrder::with(['expeditor', 'customer', 'steps', 'cargos.shipper', 'cargos.consignee'])
            ->whereIn('status', ['draft', 'quoted', 'confirmed'])
            ->whereNull('trip_id')
            ->orderBy('order_date')
            ->orderBy('id');
        if (!empty($this->from_order_ids)) {
            $availableOrdersQuery->whereNotIn('id', $this->from_order_ids);
        }
        $availableOrders = $availableOrdersQuery->get();

        $attachedOrders = collect();
        if (!empty($this->from_order_ids)) {
            $attachedOrders = TransportOrder::with(['steps', 'cargos.shipper', 'cargos.consignee', 'customer'])
                ->whereIn('id', $this->from_order_ids)
                ->orderByRaw('FIELD(id, ' . implode(',', array_map('intval', $this->from_order_ids)) . ')')
                ->get();
        }

        return view('livewire.trips.create-trip', [
            'clients'            => Client::orderBy('company_name')->get(),
            'countries'          => app(\App\Services\Location\LocationRepository::class)->getCountries(),
            'expeditors'         => $expeditors,
            'carrierCompanies'   => $this->carrierCompanies,
            'externalCarriers'   => $this->externalCarriers,
            'needsCarrierSelect' => $this->needsCarrierSelect,
            'payers'             => $this->payers,
            'taxRates'           => $this->taxRates,
            'availableOrders'    => $availableOrders,
            'attachedOrders'     => $attachedOrders,

            // trailer meta / container flag
            'isContainerTrailer' => $this->isContainerTrailer,
            'trailerTypeMeta'    => $this->trailerTypeMeta,
        ])->layout('layouts.app', [
            'title' => 'Create trip',
        ]);
    }

    /** ============================================================
     *  TRAILER TYPE HELPERS
     * ============================================================ */
    private function containerTypeId(): int
    {
        $types = config('trailer-types.types', []);
        $id = array_search('container', $types, true);

        // ✅ IMPORTANT: array_search may return 0; treat only false as "not found"
        if ($id === false) {
            return 2; // fallback
        }

        return (int) $id;
    }

    public function getIsContainerTrailerProperty(): bool
    {
        return (int)($this->selected_trailer_type_id ?? 0) === (int)$this->containerTypeId();
    }

    public function updatedTrailerId($value): void
    {
        $this->trailer_id = $value ? (int)$value : null;

        $this->selected_trailer_type_id = $this->trailer_id
            ? (int) Trailer::whereKey($this->trailer_id)->value('type_id')
            : null;

        if (!$this->isContainerTrailer) {
            $this->cont_nr = null;
            $this->seal_nr = null;
        }
    }

    public function getTrailerTypeMetaProperty(): ?array
    {
        if (!$this->selected_trailer_type_id) return null;

        $types  = config('trailer-types.types', []);
        $labels = config('trailer-types.labels', []);
        $icons  = config('trailer-types.icons', []);

        $key = $types[$this->selected_trailer_type_id] ?? null;
        if (!$key) return null;

        return [
            'id'    => $this->selected_trailer_type_id,
            'key'   => $key,
            'label' => $labels[$key] ?? $key,
            'icon'  => $icons[$key] ?? '🚚',
        ];
    }
}
