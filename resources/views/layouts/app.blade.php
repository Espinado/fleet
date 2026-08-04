<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    {{-- PWA for Admin (НЕ laravelPWA) --}}
    <link rel="manifest" href="/admin/manifest.webmanifest">

    {{-- Apple PWA meta --}}
    <link rel="apple-touch-icon" href="/images/icons/fleet-512.png">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Fleet Management') }} - @yield('title')</title>

    {{-- jQuery + Select2 (для всех select2-полей в админке) --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    {{-- Livewire styles --}}
    @livewireStyles

    {{-- Vite (только админские ассеты) --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-100 h-screen flex overflow-hidden relative">

    {{-- Глобальный спиннер при переходах (до полной загрузки новой страницы) --}}
    <div id="global-navigate-overlay" class="fixed inset-0 z-[9999] flex items-center justify-center bg-white/90 backdrop-blur-sm hidden" aria-live="polite" aria-label="{{ __('app.please_wait') }}">
        <div class="flex flex-col items-center gap-4 p-8 rounded-2xl bg-white shadow-xl border border-gray-200">
            <svg class="animate-spin h-12 w-12 text-indigo-600 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
            <span class="font-semibold text-gray-800 text-lg">{{ __('app.please_wait') }}</span>
        </div>
    </div>

    {{-- ===== Мобильная подложка ===== --}}
    <div id="overlay"
         class="fixed inset-0 bg-black/50 z-30 hidden opacity-0 transition-opacity duration-300 md:hidden"></div>

    {{-- ===== Sidebar ===== --}}
    <aside id="sidebar"
           class="w-64 bg-white shadow-md fixed md:static inset-y-0 left-0 transform -translate-x-full md:translate-x-0 transition-transform duration-300 z-40">
        <div class="p-4 border-b flex justify-between items-center gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <img src="{{ asset('images/icons/fleet.png') }}" alt="" class="rounded-lg shrink-0 object-cover w-8 h-8 md:w-10 md:h-10">
                <span class="text-lg font-bold text-gray-800 truncate">{{ config('app.name', 'Fleet Management') }}</span>
            </div>
            <button id="closeSidebar" class="md:hidden text-gray-500 hover:text-gray-700 text-xl shrink-0">✖</button>
        </div>

        @php
            $navBase   = 'block px-3 py-2 rounded transition';
            $navIdle   = 'text-gray-700 hover:bg-gray-200';
            $navActive = 'bg-blue-50 text-blue-700 font-semibold ring-1 ring-blue-200';

            // Stats dropdown behavior + active states
            $statsOpen          = request()->routeIs('stats.*');
            $statsOverviewActive = request()->routeIs('stats.index');
            $statsOwnerActive   = request()->routeIs('stats.owner');
            $statsEventsActive   = request()->routeIs('stats.events') || request()->routeIs('stats.events.*');
            $statsClientsActive   = request()->routeIs('stats.clients');
            $statsDowntimeActive   = request()->routeIs('stats.downtime');
            $transportOpen = request()->routeIs('drivers.*') || request()->routeIs('trucks.*') || request()->routeIs('trailers.*') || request()->routeIs('map.*') || request()->routeIs('maintenance.*');
            $tripsOrdersOpen = request()->routeIs('orders.*') || request()->routeIs('trips.*');
            $trucksActive = request()->routeIs('trucks.*');
            $trailersActive = request()->routeIs('trailers.*');
            $driversActive = request()->routeIs('drivers.*');
            $mapActive = request()->routeIs('map.*');
            $ordersActive = request()->routeIs('orders.*');
            $tripsActive = request()->routeIs('trips.*');
        @endphp

        <nav class="p-4 space-y-2">
            <a href="{{ route('dashboard') }}" wire:navigate
               @class([$navBase, request()->routeIs('dashboard') ? $navActive : $navIdle])>
                📊 {{ __('app.nav.dashboard') }}
            </a>

            <details class="rounded" @if($transportOpen) open @endif>
                <summary
                    class="{{ $navBase }} cursor-pointer list-none flex items-center justify-between
                           {{ $transportOpen ? $navActive : $navIdle }}"
                >
                    <span>🚚 {{ __('app.nav.transport') }}</span>
                    <span class="text-xs opacity-70">
                        @if($transportOpen) ▲ @else ▼ @endif
                    </span>
                </summary>

                <div class="mt-1 ml-3 space-y-1">
                    <a href="{{ route('drivers.index') }}" wire:navigate
                       @class([$navBase, $driversActive ? $navActive : $navIdle])>
                        👨‍✈️ {{ __('app.nav.drivers') }}
                    </a>

                    <a href="{{ route('trucks.index') }}" wire:navigate
                       @class([$navBase, $trucksActive ? $navActive : $navIdle])>
                        🚛 {{ __('app.nav.trucks') }}
                    </a>

                    <a href="{{ route('trailers.index') }}" wire:navigate
                       @class([$navBase, $trailersActive ? $navActive : $navIdle])>
                        🚚 {{ __('app.nav.trailers') }}
                    </a>

                    <a href="{{ route('carriers.index') }}" wire:navigate
                       @class([$navBase, request()->routeIs('carriers.*') ? $navActive : $navIdle])>
                        🚛 {{ __('app.nav.carriers') }}
                    </a>

                    <a href="{{ route('map.index') }}" wire:navigate
                       @class([$navBase, $mapActive ? $navActive : $navIdle])>
                        🗺️ {{ __('app.nav.map') }}
                    </a>

                    <a href="{{ route('maintenance.index') }}" wire:navigate
                       @class([$navBase, request()->routeIs('maintenance.*') ? $navActive : $navIdle])>
                        🔧 {{ __('app.nav.maintenance') }}
                    </a>
                </div>
            </details>

            <details class="rounded" @if($tripsOrdersOpen) open @endif>
                <summary
                    class="{{ $navBase }} cursor-pointer list-none flex items-center justify-between
                           {{ $tripsOrdersOpen ? $navActive : $navIdle }}"
                >
                    <span>📋 {{ __('app.nav.trips_and_orders') }}</span>
                    <span class="text-xs opacity-70">
                        @if($tripsOrdersOpen) ▲ @else ▼ @endif
                    </span>
                </summary>

                <div class="mt-1 ml-3 space-y-1">
                    <a href="{{ route('orders.index') }}" wire:navigate
                       @class([$navBase, $ordersActive ? $navActive : $navIdle])>
                        📋 {{ __('app.nav.orders') }}
                    </a>
                    <a href="{{ route('trips.index') }}" wire:navigate
                       @class([$navBase, $tripsActive ? $navActive : $navIdle])>
                        🧭 {{ __('app.nav.trips') }}
                    </a>
                </div>
            </details>

            <a href="{{ route('clients.index') }}" wire:navigate
               @class([$navBase, request()->routeIs('clients.*') ? $navActive : $navIdle])>
                🏢 {{ __('app.nav.clients') }}
            </a>

            {{-- ✅ STATS (dropdown) --}}
            <details class="rounded" @if($statsOpen) open @endif>
                <summary
                    class="{{ $navBase }} cursor-pointer list-none flex items-center justify-between
                           {{ $statsOpen ? $navActive : $navIdle }}"
                >
                    <span>📊 {{ __('app.nav.stats') }}</span>
                    <span class="text-xs opacity-70">@if($statsOpen) ▲ @else ▼ @endif</span>
                </summary>

                <div class="mt-1 ml-3 space-y-1">
                    <a href="{{ route('stats.owner') }}" wire:navigate
                       @class([$navBase, $statsOwnerActive ? $navActive : $navIdle])>
                        📋 {{ __('app.nav.stats_owner') }}
                    </a>
                    {{-- существующий stats.index -> внутрь как Overview --}}
                    <a href="{{ route('stats.index') }}" wire:navigate
                       @class([$navBase, $statsOverviewActive ? $navActive : $navIdle])>
                        📈 {{ __('app.nav.stats_overview') }}
                    </a>

                    {{-- новое подменю --}}
                    <a href="{{ route('stats.events') }}" wire:navigate
                       @class([$navBase, $statsEventsActive ? $navActive : $navIdle])>
                        🧾 {{ __('app.nav.stats_events') }}
                    </a>

                    <a href="{{ route('stats.clients') }}" wire:navigate
                       @class([$navBase, $statsClientsActive ? $navActive : $navIdle])>
                        🏢 {{ __('app.nav.stats_clients') }}
                    </a>

                    <a href="{{ route('stats.downtime') }}" wire:navigate
                       @class([$navBase, $statsDowntimeActive ? $navActive : $navIdle])>
                        ⏱ {{ __('app.nav.stats_downtime') }}
                    </a>
                </div>
            </details>

            <a href="{{ route('invoices.index') }}" wire:navigate
               @class([$navBase, request()->routeIs('invoices.*') ? $navActive : $navIdle])>
                💶 {{ __('app.nav.invoices') }}
            </a>

            @if(config('webpush.vapid.public_key'))
            <div class="mt-4 pt-4 border-t border-gray-200">
                <button type="button" id="btn-enable-push"
                        class="{{ $navBase }} {{ $navIdle }} w-full text-left flex items-center gap-2">
                    {{ __('app.push.enable') }}
                </button>
                <p id="push-status" class="text-xs text-gray-500 mt-1 px-3 hidden" role="status" aria-live="polite"></p>
            </div>
            @endif
        </nav>
    </aside>

    {{-- ===== Main content ===== --}}
    <div class="flex-1 flex flex-col min-h-0 w-0 min-w-0">

        {{-- ===== Header ===== --}}
        <header class="h-16 bg-white shadow flex items-center justify-between px-6 relative z-40 md:z-auto shrink-0">
            <button id="openSidebar" type="button" class="md:hidden text-gray-600 hover:text-gray-900 text-2xl focus:outline-none shrink-0">
                ☰
            </button>

            <h1 class="text-lg font-semibold">{{ $title ?? __('app.nav.dashboard') }}</h1>

            <div class="relative group">
                <button class="flex items-center space-x-2 text-gray-700 hover:text-gray-900 focus:outline-none">
                    <span>{{ __('app.nav.hello', ['name' => Auth::user()->name]) }}</span>
                    <svg class="w-4 h-4 text-gray-500 group-hover:text-gray-700"
                         fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <div class="absolute right-0 mt-2 w-40 bg-white border rounded-xl shadow-xl
                            opacity-0 group-hover:opacity-100 transition ease-out duration-200 z-50">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="block w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                            {{ __('app.nav.logout') }}
                        </button>
                    </form>
                </div>
            </div>
        </header>

        {{-- ===== Page Content ===== --}}
        <main class="flex-1 overflow-y-auto p-6">
            {{ $slot ?? '' }}
            @yield('content')
        </main>
    </div>

    {{-- Sidebar JS: делегирование кликов, чтобы кнопка работала после Livewire morph (таблицы и др.) --}}
    <script>
        (function() {
            function openSidebarMenu() {
                var sidebar = document.getElementById('sidebar');
                var overlay = document.getElementById('overlay');
                if (sidebar) sidebar.classList.remove('-translate-x-full');
                if (overlay) {
                    overlay.classList.remove('hidden');
                    requestAnimationFrame(function() { overlay.classList.add('opacity-100'); });
                }
            }
            function closeSidebarMenu() {
                var sidebar = document.getElementById('sidebar');
                var overlay = document.getElementById('overlay');
                if (sidebar) sidebar.classList.add('-translate-x-full');
                if (overlay) {
                    overlay.classList.remove('opacity-100');
                    overlay.addEventListener('transitionend', function() { overlay.classList.add('hidden'); }, { once: true });
                }
            }
            document.addEventListener('click', function(e) {
                if (e.target.closest('#openSidebar')) {
                    e.preventDefault();
                    e.stopPropagation();
                    openSidebarMenu();
                    return;
                }
                if (e.target.closest('#closeSidebar') || e.target.id === 'overlay') {
                    closeSidebarMenu();
                }
            });

            // Аккордеон: при открытии одного подменю закрывать остальные
            var nav = document.querySelector('#sidebar nav');
            if (nav) {
                nav.addEventListener('toggle', function(e) {
                    if (e.target.tagName !== 'DETAILS' || !e.target.open) return;
                    var allDetails = nav.querySelectorAll('details');
                    allDetails.forEach(function(d) {
                        if (d !== e.target) d.removeAttribute('open');
                    });
                }, true);
            }
        })();
    </script>

    {{-- При 419 (Page expired) редирект на логин — перехват до загрузки Livewire --}}
    <script>
    (function() {
        window.__loginRedirectUrl = @json(route('login'));
        var f = window.fetch;
        if (typeof f !== 'function') return;
        window.fetch = function() {
            return f.apply(this, arguments).then(function(r) {
                if (r.status === 419) {
                    var url = r.headers.get('X-Redirect-To') || window.__loginRedirectUrl || '/login';
                    window.location.href = url;
                    return Promise.reject(new Error('Session expired'));
                }
                return r;
            });
        };
    })();
    </script>

    {{-- Livewire scripts --}}
    @livewireScripts

    <script>
    (function() {
        var overlay = document.getElementById('global-navigate-overlay');
        if (!overlay) return;
        var pending = 0;
        function showOverlay() { overlay.classList.remove('hidden'); }
        function hideOverlay() { overlay.classList.add('hidden'); }
        function done() { pending--; if (pending <= 0) { pending = 0; hideOverlay(); } }
        document.addEventListener('livewire:navigate', function() { pending++; showOverlay(); });
        document.addEventListener('livewire:navigated', done);
        document.addEventListener('livewire:init', function() {
            if (!window.Livewire || typeof window.Livewire.hook !== 'function') return;

            window.Livewire.hook('request', function({ succeed, fail }) {
                var finalized = false;
                var finalize = function() {
                    if (finalized) return;
                    finalized = true;
                    done();
                };

                succeed(finalize);
                fail(finalize);
            });
        });
        document.addEventListener('submit', function(e) {
            var form = e.target;
            if (form && form.tagName === 'FORM' && form.action && form.action.indexOf('logout') !== -1) {
                pending++;
                showOverlay();
            }
        });
        document.addEventListener('click', function(e) {
            var a = e.target.closest('a');
            if (a && a.href) {
                if (a.target !== '_blank' && a.getAttribute('href') !== '#' && (a.getAttribute('href') || '').indexOf('javascript:') !== 0) {
                    try {
                        if (new URL(a.href).origin === window.location.origin) {
                            pending++;
                            showOverlay();
                        }
                    } catch (_) {}
                }
                return;
            }
            var btn = e.target.closest('button[type="submit"], input[type="submit"], [data-loading-overlay]');
            if (btn) {
                var form = btn.closest('form');
                if (form && (form.getAttribute('wire:submit') || form.getAttribute('wire:submit.prevent') || btn.getAttribute('data-loading-overlay'))) {
                    pending++;
                    showOverlay();
                }
            }
        });
        document.addEventListener('change', function(e) {
            if (e.target && e.target.tagName === 'INPUT' && e.target.type === 'file' && e.target.files && e.target.files.length > 0) {
                pending++;
                showOverlay();
            }
        });
    })();
    </script>

    {{-- Select2 init (работает и с Livewire). После каждого обновления Livewire (morph) переинициализируем Select2. Маленький спиннер у поля при отправке значения. --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const initSelect2 = () => {
                $('.js-select2').each(function () {
                    const $el = $(this);
                    const el = $el[0];
                    if (!el || !document.body.contains(el)) return;

                    // Если Select2 уже инициализирован — уничтожаем только если элемент ещё в DOM (после смены страны опции обновились, виджет пересоздаём)
                    if ($el.data('select2')) {
                        try {
                            $el.off('change.lwSelect2');
                            $el.select2('destroy');
                        } catch (e) {}
                        $el.removeData('select2');
                        $el.removeData('lw-select2-bound');
                    }

                    const $parent =
                        $el.closest('.select2-parent').length
                            ? $el.closest('.select2-parent')
                            : $('body');

                    $el.select2({
                        width: 'resolve',
                        placeholder: $el.data('placeholder') || undefined,
                        allowClear: !!$el.data('allow-clear'),
                        tags: !!$el.data('tags'),
                        dropdownParent: $parent
                    });

                    // Синхронизация с Livewire при смене значения + маленький спиннер у поля
                    if (window.Livewire) {
                        $el.off('change.lwSelect2').on('change.lwSelect2', function (e) {
                            const target = e.target;
                            const model =
                                target.getAttribute('wire:model.live') ||
                                target.getAttribute('wire:model') ||
                                target.getAttribute('wire:model.defer') ||
                                target.getAttribute('wire:model.blur');

                            if (!model) return;

                            const componentRoot = target.closest('[wire\\:id]');
                            if (!componentRoot) return;

                            const componentId = componentRoot.getAttribute('wire:id');
                            if (!componentId) return;

                            const component = window.Livewire.find(componentId);
                            if (!component || typeof component.set !== 'function') return;

                            var wrapper = target.closest('div');
                            if (wrapper && !wrapper.classList.contains('select2-spinner-wrapper')) {
                                wrapper.classList.add('select2-spinner-wrapper', 'relative');
                                var spinner = wrapper.querySelector('.select2-inline-spinner');
                                if (!spinner) {
                                    spinner = document.createElement('span');
                                    spinner.className = 'select2-inline-spinner absolute right-2 top-1/2 -translate-y-1/2 h-4 w-4 border-2 border-gray-200 border-t-blue-500 rounded-full animate-spin pointer-events-none';
                                    spinner.setAttribute('aria-hidden', 'true');
                                    wrapper.appendChild(spinner);
                                }
                                spinner.classList.remove('hidden');
                            }

                            component.set(model, $el.val());
                            if (target.blur) target.blur();
                        });
                    }
                });
                document.querySelectorAll('.select2-inline-spinner').forEach(function(el) { el.classList.add('hidden'); });
            };

            const scheduleSelect2 = () => {
                setTimeout(initSelect2, 0);
            };

            initSelect2();

            if (window.Livewire && typeof window.Livewire.hook === 'function') {
                window.Livewire.hook('morphed', scheduleSelect2);
            }
        });
    </script>

    {{-- Push: VAPID key + script (для подписки на пуши) --}}
    @if(config('webpush.vapid.public_key'))
    <script>
        window.VAPID_PUBLIC_KEY = @json(config('webpush.vapid.public_key'));
        window.fleetPushMessage = function (msg) {
            var el = document.getElementById('push-status');
            if (el) { el.textContent = msg; el.classList.remove('hidden'); }
        };
    </script>
    <script src="/pwa/push.js"></script>
    @endif

    {{-- Общая карта (страница /map): Leaflet или Google Maps в зависимости от MAP_PROVIDER --}}
    @php
        $mapI18n = [
            'standing' => __('app.map.standing'),
            'speed_unit' => __('app.map.speed_unit'),
        ];
    @endphp
    <script>
    (function() {
        var mapI18n = @json($mapI18n);
        var leafletUrl = @json(config('mapon.use_local_leaflet') ? asset('vendor/leaflet/leaflet.js') : config('mapon.leaflet_js_url'));
        function addMarkersToLayer(layer, units) {
            if (!layer || !units || !units.length) return;
            var movingColor = '#22c55e';
            var standingColor = '#6b7280';
            for (var i = 0; i < units.length; i++) {
                var u = units[i];
                var latlng = L.latLng(u.lat, u.lng);
                var isMoving = (u.state_name || '') === 'moving';
                var color = isMoving ? movingColor : standingColor;
                var marker = L.marker(latlng, {
                    icon: L.divIcon({
                        className: 'fleet-map-circle-marker',
                        html: '<span style="width:20px;height:20px;border-radius:50%;background:' + color + ';border:2px solid #fff;display:block;box-sizing:border-box;"></span>',
                        iconSize: [20, 20],
                        iconAnchor: [10, 10]
                    })
                }).addTo(layer);
                if (u.tooltip) {
                    marker.bindTooltip(u.tooltip, { permanent: true, direction: 'top', offset: [0, -14], className: 'fleet-marker-tooltip' });
                }
            }
        }
        function fleetMapLabelText(u) {
            var num = (u.number || '').trim();
            var moving = (u.state_name || '') === 'moving';
            if (moving && u.speed != null && !isNaN(u.speed)) {
                return num + ' · ' + Math.round(u.speed) + ' ' + mapI18n.speed_unit;
            }
            return num + ' · ' + mapI18n.standing;
        }
        function fleetMapEscapeHtml(s) {
            var div = document.createElement('div');
            div.textContent = s;
            return div.innerHTML;
        }
        function fleetMapMarkerIcon(isMoving) {
            if (typeof google === 'undefined' || !google.maps) return null;
            var color = isMoving ? '#22c55e' : '#6b7280';
            var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 22 22"><circle cx="11" cy="11" r="10" fill="' + color + '" stroke="#fff" stroke-width="2"/></svg>';
            return { url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg), scaledSize: new google.maps.Size(22, 22), anchor: new google.maps.Point(11, 11) };
        }
        function FleetMapLabelOverlay(position, content, map) {
            this.position = position;
            this.content = content;
            this.map = map;
            this.div = null;
            this.setMap(map);
        }
        function FleetMapLabelOverlayInitProto() {
            if (typeof google === 'undefined' || !google.maps || !google.maps.OverlayView) return false;
            if (FleetMapLabelOverlay.prototype._fleetMapInited) return true;
            FleetMapLabelOverlay.prototype = new google.maps.OverlayView();
            FleetMapLabelOverlay.prototype._fleetMapInited = true;
            FleetMapLabelOverlay.prototype.onAdd = function() {
            this.div = document.createElement('div');
            this.div.className = 'fleet-marker-tooltip fleet-map-google-label';
            this.div.style.cssText = 'position:absolute;white-space:nowrap;font-weight:600;font-size:12px;padding:2px 6px;border-radius:4px;background:#fff;border:1px solid #e5e7eb;box-shadow:0 1px 2px rgba(0,0,0,0.1);pointer-events:none;';
            this.div.innerHTML = this.content;
            var panes = this.getPanes();
            if (panes && panes.overlayMouseTarget) panes.overlayMouseTarget.appendChild(this.div);
        };
        FleetMapLabelOverlay.prototype.draw = function() {
            if (!this.div || !this.position) return;
            var proj = this.getProjection();
            if (!proj) return;
            var point = proj.fromLatLngToDivPixel(this.position);
            if (!point) return;
            this.div.style.left = (point.x - this.div.offsetWidth / 2) + 'px';
            this.div.style.top = (point.y - 28) + 'px';
        };
        FleetMapLabelOverlay.prototype.onRemove = function() {
            if (this.div && this.div.parentNode) this.div.parentNode.removeChild(this.div);
            this.div = null;
        };
        }
        function updateFleetMapMarkers() {
            var dataEl = document.getElementById('fleet-map-data');
            if (!dataEl) return;
            var data = { units: [] };
            try {
                var raw = (dataEl.textContent || dataEl.innerText || '').trim();
                if (raw) data = JSON.parse(raw);
            } catch (e) { return; }
            var units = data.units || [];
            if (window.__fleetMapGoogleMarkers) {
                if (typeof google === 'undefined' || !google.maps) return;
                var i;
                for (i = 0; i < window.__fleetMapGoogleMarkers.length; i++) {
                    window.__fleetMapGoogleMarkers[i].setMap(null);
                }
                window.__fleetMapGoogleMarkers = [];
                if (window.__fleetMapGoogleLabels) {
                    for (i = 0; i < window.__fleetMapGoogleLabels.length; i++) {
                        window.__fleetMapGoogleLabels[i].setMap(null);
                    }
                    window.__fleetMapGoogleLabels = [];
                }
                var map = window.__fleetMapInstance;
                var labelsOk = FleetMapLabelOverlayInitProto();
                if (map && typeof map.addListener === 'function') {
                    for (var j = 0; j < units.length; j++) {
                        var u = units[j];
                        var isMoving = (u.state_name || '') === 'moving';
                        var icon = fleetMapMarkerIcon(isMoving);
                        var m = new google.maps.Marker({
                            position: { lat: u.lat, lng: u.lng },
                            map: map,
                            title: u.tooltip || '',
                            icon: icon || undefined
                        });
                        window.__fleetMapGoogleMarkers.push(m);
                        if (labelsOk) {
                            try {
                                var label = new FleetMapLabelOverlay(new google.maps.LatLng(u.lat, u.lng), fleetMapEscapeHtml(fleetMapLabelText(u)), map);
                                if (!window.__fleetMapGoogleLabels) window.__fleetMapGoogleLabels = [];
                                window.__fleetMapGoogleLabels.push(label);
                            } catch (e) {}
                        }
                    }
                }
                return;
            }
            var layer = window.__fleetMapMarkersLayer;
            if (!window.__fleetMapInstance || !layer) return;
            layer.clearLayers();
            addMarkersToLayer(layer, units);
        }
        function initGoogleFleetMap(el, data) {
            if (typeof google === 'undefined' || !google.maps) return;
            var units = data.units || [];
            if (units.length === 0) return;
            var labelsOk = FleetMapLabelOverlayInitProto();
            var map = new google.maps.Map(el, {
                center: { lat: units[0].lat, lng: units[0].lng },
                zoom: 6,
                mapTypeControl: true,
                streetViewControl: false,
                fullscreenControl: true,
                zoomControl: true
            });
            var markers = [];
            var labels = [];
            for (var i = 0; i < units.length; i++) {
                var u = units[i];
                var isMoving = (u.state_name || '') === 'moving';
                var icon = fleetMapMarkerIcon(isMoving);
                var m = new google.maps.Marker({
                    position: { lat: u.lat, lng: u.lng },
                    map: map,
                    title: u.tooltip || '',
                    icon: icon || undefined
                });
                markers.push(m);
                if (labelsOk) {
                    try {
                        var label = new FleetMapLabelOverlay(new google.maps.LatLng(u.lat, u.lng), fleetMapEscapeHtml(fleetMapLabelText(u)), map);
                        labels.push(label);
                    } catch (e) {}
                }
            }
            if (labelsOk && labels.length > 0) {
                google.maps.event.addListener(map, 'projection_changed', function() {
                    for (var l = 0; l < labels.length; l++) if (labels[l].draw) labels[l].draw();
                });
                google.maps.event.addListener(map, 'zoom_changed', function() {
                    setTimeout(function() { for (var l = 0; l < labels.length; l++) if (labels[l].draw) labels[l].draw(); }, 50);
                });
            }
            if (units.length > 1) {
                var bounds = new google.maps.LatLngBounds();
                for (var k = 0; k < units.length; k++) {
                    bounds.extend({ lat: units[k].lat, lng: units[k].lng });
                }
                map.fitBounds(bounds, { top: 40, right: 40, bottom: 40, left: 40 });
                var listener = google.maps.event.addListener(map, 'idle', function() {
                    if (map.getZoom() > 12) map.setZoom(12);
                    google.maps.event.removeListener(listener);
                    if (labels.length > 0) { for (var l = 0; l < labels.length; l++) if (labels[l].draw) labels[l].draw(); }
                });
            }
            window.__fleetMapInstance = map;
            window.__fleetMapGoogleMarkers = markers;
            window.__fleetMapGoogleLabels = labels;
            window.__fleetMapFocusOn = function(lat, lng) {
                if (window.__fleetMapInstance && typeof lat === 'number' && typeof lng === 'number') {
                    window.__fleetMapInstance.setCenter({ lat: lat, lng: lng });
                    window.__fleetMapInstance.setZoom(15);
                }
            };
        }
        function runFleetMapInit() {
            var el = document.getElementById('fleet-map-container');
            var dataEl = document.getElementById('fleet-map-data');
            if (!el || !dataEl) return;
            if (!el.offsetWidth || !el.offsetHeight) {
                setTimeout(tryFleetMap, 100);
                return;
            }
            var data = { units: [], tile_url: '', tile_attribution: '', map_provider: 'leaflet' };
            try {
                var raw = (dataEl.textContent || dataEl.innerText || '').trim();
                if (raw) data = JSON.parse(raw);
            } catch (e) { return; }
            var units = data.units || [];
            if (units.length === 0) {
                setTimeout(tryFleetMap, 400);
                return;
            }
            if (window.__fleetMapInstance) {
                var container = window.__fleetMapInstance.getContainer ? window.__fleetMapInstance.getContainer() : null;
                if (container && container === el) {
                    updateFleetMapMarkers();
                    return;
                }
                if (window.__fleetMapGoogleMarkers) {
                    for (var g = 0; g < window.__fleetMapGoogleMarkers.length; g++) {
                        window.__fleetMapGoogleMarkers[g].setMap(null);
                    }
                    window.__fleetMapGoogleMarkers = null;
                }
                if (window.__fleetMapGoogleLabels) {
                    for (var g = 0; g < window.__fleetMapGoogleLabels.length; g++) {
                        window.__fleetMapGoogleLabels[g].setMap(null);
                    }
                    window.__fleetMapGoogleLabels = null;
                }
                try { if (window.__fleetMapInstance.remove) window.__fleetMapInstance.remove(); } catch (e) {}
                window.__fleetMapInstance = null;
                window.__fleetMapMarkersLayer = null;
                el._fleetMapInited = false;
            }
            if (el._fleetMapInited) return;
            if (data.map_provider === 'google' && data.google_api_key) {
                el._fleetMapInited = true;
                if (window.google && window.google.maps) {
                    initGoogleFleetMap(el, data);
                } else {
                    var cb = '__fleetMapGoogleCb_' + Date.now();
                    window[cb] = function() {
                        delete window[cb];
                        initGoogleFleetMap(el, data);
                    };
                    var s = document.createElement('script');
                    s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(data.google_api_key) + '&callback=' + cb;
                    s.async = true;
                    s.defer = true;
                    document.head.appendChild(s);
                }
                return;
            }
            if (typeof L === 'undefined') {
                var s = document.createElement('script');
                s.src = leafletUrl;
                s.onload = function() { runFleetMapInit(); };
                document.head.appendChild(s);
                return;
            }
            el._fleetMapInited = true;
            var tileUrl = (data.tile_url || '').trim() || 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
            var tileAttribution = (data.tile_attribution || '').trim();
            var map = L.map(el).setView([units[0].lat, units[0].lng], 6);
            if (map.invalidateSize) map.invalidateSize();
            L.tileLayer(tileUrl, { attribution: tileAttribution }).addTo(map);
            var markersLayer = L.layerGroup();
            window.__fleetMapMarkersLayer = markersLayer;
            window.__fleetMapInstance = map;
            map.whenReady(function() {
                if (window.__fleetMapInstance !== map) return;
                map.addLayer(markersLayer);
                addMarkersToLayer(markersLayer, units);
                if (units.length > 1) {
                    var bounds = L.latLngBounds();
                    for (var i = 0; i < units.length; i++) bounds.extend([units[i].lat, units[i].lng]);
                    map.fitBounds(bounds, { padding: [40, 40], maxZoom: 12 });
                }
            });
            window.__fleetMapFocusOn = function(lat, lng) {
                if (window.__fleetMapInstance && typeof lat === 'number' && typeof lng === 'number') {
                    window.__fleetMapInstance.setView([lat, lng], 15);
                }
            };
        }
        function tryFleetMap() {
            if (document.getElementById('fleet-map-container') && document.getElementById('fleet-map-data')) {
                runFleetMapInit();
            }
        }
        function scheduleFleetMapRetries() {
            tryFleetMap();
            setTimeout(tryFleetMap, 150);
            setTimeout(tryFleetMap, 500);
            setTimeout(tryFleetMap, 900);
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', scheduleFleetMapRetries);
        } else {
            scheduleFleetMapRetries();
        }
        document.addEventListener('livewire:navigated', scheduleFleetMapRetries);
        document.addEventListener('livewire:initialized', function() {
            scheduleFleetMapRetries();
        });
        document.addEventListener('fleet-map-dom-ready', function() {
            scheduleFleetMapRetries();
        });
        document.addEventListener('livewire:init', function() {
            if (window.Livewire && typeof window.Livewire.hook === 'function') {
                window.Livewire.hook('morph.updated', function() {
                    if (document.getElementById('fleet-map-container') && document.getElementById('fleet-map-data')) tryFleetMap();
                });
            }
            if (window.Livewire && typeof window.Livewire.on === 'function') {
                window.Livewire.on('fleet-map-refreshed', function() {
                    setTimeout(updateFleetMapMarkers, 50);
                    setTimeout(updateFleetMapMarkers, 250);
                });
            }
        });
        window.__fleetMapFocusOn = function() {};
    })();
    </script>
    <script>
    document.addEventListener('alpine:init', function() {
        if (window.Alpine && window.Alpine.data) {
            window.Alpine.data('fleetMapSearch', function() {
                return {
                    units: [],
                    query: '',
                    filtered: [],
                    init: function() {
                        var el = document.getElementById('fleet-map-data');
                        if (el) {
                            try {
                                var d = JSON.parse((el.textContent || '').trim() || '{}');
                                this.units = d.units || [];
                            } catch (e) {}
                        }
                    },
                    filter: function() {
                        var q = (this.query || '').trim().toLowerCase();
                        if (!q) { this.filtered = []; return; }
                        this.filtered = this.units.filter(function(u) {
                            return (u.number || '').toLowerCase().indexOf(q) >= 0;
                        });
                    },
                    focusOn: function(u) {
                        if (window.__fleetMapFocusOn && u && typeof u.lat === 'number' && typeof u.lng === 'number') {
                            window.__fleetMapFocusOn(u.lat, u.lng);
                        }
                        this.query = '';
                        this.filtered = [];
                    }
                };
            });
        }
    });
    </script>

    @stack('scripts')

    {{-- Root SW (scope /) — для Web Push на /dashboard и всех страницах --}}
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/serviceworker.js', { scope: '/' })
                .then(function () { console.log("Push SW (root) registered"); })
                .catch(function (e) { console.warn("Push SW error:", e); });
        }
    </script>
    {{-- Кнопка «Включить уведомления» — делегирование + обновление актуальных элементов из DOM --}}
    @if(config('webpush.vapid.public_key'))
    @php
        $pushI18n = [
            'enable' => __('app.push.enable'),
            'checking' => __('app.push.checking'),
            'enabled' => __('app.push.enabled'),
            'done' => __('app.push.done'),
            'error_script' => __('app.push.error_script'),
            'error_prefix' => __('app.push.error_prefix'),
            'error_permission' => __('app.push.error_permission'),
        ];
    @endphp
    <script>
        (function() {
            var i18n = @json($pushI18n);
            function updateUi(btnText, statusText) {
                var btn = document.getElementById('btn-enable-push');
                var statusEl = document.getElementById('push-status');
                if (btn) { btn.textContent = btnText; btn.disabled = false; }
                if (statusEl) { statusEl.textContent = statusText || ''; statusEl.classList.remove('hidden'); }
            }
            function runSubscribe(btn) {
                if (!btn || !window.subscribeForPush) {
                    updateUi(i18n.enable, i18n.error_script);
                    return;
                }
                var origText = btn.textContent;
                btn.disabled = true;
                updateUi(i18n.checking, '');
                window.fleetPushStatus = function (s) { updateUi(s || origText, s || ''); };
                window.fleetPushMessage = function (s) { updateUi(document.getElementById('btn-enable-push') ? document.getElementById('btn-enable-push').textContent : origText, s || ''); };
                window.fleetPushSuccess = function () { updateUi(i18n.enabled, i18n.done); };
                window.subscribeForPush().then(function (ok) {
                    if (ok) {
                        updateUi(i18n.enabled, i18n.done);
                    } else {
                        var statusEl = document.getElementById('push-status');
                        var msg = (statusEl && statusEl.textContent) ? statusEl.textContent : i18n.error_permission;
                        updateUi(i18n.enable, msg);
                    }
                }).catch(function (err) {
                    var errMsg = (err && err.message) ? err.message : String(err);
                    console.error('Push subscribe error', err);
                    updateUi(i18n.enable, i18n.error_prefix + ' ' + errMsg);
                });
            }
            document.body.addEventListener('click', function (e) {
                var btn = e.target && (e.target.id === 'btn-enable-push' ? e.target : e.target.closest && e.target.closest('#btn-enable-push'));
                if (btn) {
                    e.preventDefault();
                    runSubscribe(btn);
                }
            });
        })();
    </script>
    @endif

</body>
</html>
