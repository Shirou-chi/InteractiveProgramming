{{-- Author: TAR UMT FBS team (M1-M4) --}}
@php
    $map = config('breadcrumbs');
    $routeName = request()->route()?->getName();
    $params = request()->route()?->parameters() ?? [];
    $crumbs = [];
    $fromFacility = $routeName === 'booking.event-request' && request('from') === 'facility' ? \App\Models\Facility::find(request('facility')) : null;

    while ($routeName && isset($map[$routeName]) && count($crumbs) < 10) {
        [$label, $parent] = $map[$routeName];
        $route = Route::getRoutes()->getByName($routeName);
        $url = null;

        if ($route) {
            try {
                $url = route($routeName, Arr::only($params, $route->parameterNames()));
            } catch (\Illuminate\Routing\Exceptions\UrlGenerationException $e) {
                $url = null;
            }
        }

        array_unshift($crumbs, ['label' => $label, 'url' => $url]);
        $routeName = $parent;
    }

    if ($fromFacility) {
        $crumbs = [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Facilities', 'url' => route('facility.browse')],
            ['label' => $fromFacility->name, 'url' => route('facility.detail', $fromFacility)],
            ['label' => 'Event request', 'url' => null],
        ];
    }

    $pageTitle = trim(html_entity_decode(View::yieldContent('title'), ENT_QUOTES));
    if ($crumbs && $pageTitle !== '') {
        $crumbs[count($crumbs) - 1]['label'] = $pageTitle;
    }

    $back = collect($crumbs)->slice(0, -1)->whereNotNull('url')->last();
@endphp

@if (count($crumbs) > 1)
    <div class="app-breadcrumbs mb-3 mb-md-4">
        @if ($back)
            <a href="{{ $back['url'] }}" class="app-breadcrumbs-back d-inline-flex d-md-none align-items-center small">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to {{ $back['label'] }}
            </a>
        @endif
        <nav aria-label="breadcrumb" class="d-none d-md-block">
            <ol class="breadcrumb small mb-0">
                @foreach ($crumbs as $crumb)
                    @if ($loop->last)
                        <li class="breadcrumb-item active" aria-current="page">{{ $crumb['label'] }}</li>
                    @elseif ($crumb['url'])
                        <li class="breadcrumb-item"><a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a></li>
                    @else
                        <li class="breadcrumb-item">{{ $crumb['label'] }}</li>
                    @endif
                @endforeach
            </ol>
        </nav>
    </div>
@endif
