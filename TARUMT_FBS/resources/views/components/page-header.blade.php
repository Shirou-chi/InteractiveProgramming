{{-- Module: Shared | Owner: whole team | Component: page title block (section number + overline, H1, optional lead/actions) --}}
{{-- Use: <x-page-header number="01" overline="My bookings" title="Your bookings">
            <a href="#" class="btn btn-primary">Book a court</a>
         </x-page-header>
     Anything inside goes under the title: a short lead paragraph and/or the page's main action. --}}
@props(['number' => '01', 'overline', 'title'])
<header {{ $attributes->merge(['class' => 'mb-4 mb-md-5']) }}>
    <x-section-heading :number="$number" :overline="$overline" />
    <h1 class="mb-3">{{ $title }}</h1>
    @if ($slot->isNotEmpty())
        <div class="d-flex flex-wrap align-items-center gap-3">{{ $slot }}</div>
    @endif
</header>
