{{-- Author: TAR UMT FBS team (M1-M4) --}}
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    @include('layouts.partials.head')
</head>
<body>
    <div class="container-fluid">
        <div class="row min-vh-100">
            <aside class="col-lg-6 auth-aside d-none d-lg-flex flex-column p-5">
                <a href="{{ route('landing') }}" class="d-flex align-items-center gap-2 text-body text-decoration-none">
                    <span class="brand-mark">T</span>
                    <span class="lh-sm"><strong class="d-block small">TAR UMT</strong><small class="text-body-secondary">Facility Booking</small></span>
                </a>

                <div class="my-auto py-5">
                    <p class="display-2 mb-4">@yield('aside-title', 'Your campus courts, a week ahead.')</p>
                    <p class="text-body-secondary mb-0 col-xl-10">@yield('aside-text', 'Sign in once with your TAR UMT email. We remember your role and Alumni ID.')</p>
                </div>

                <div class="col-xl-10">
                    <div class="score-row">
                        <span class="score-num">18</span>
                        <span class="text-end small"><span class="d-block">facilities</span><span class="text-body-secondary">KL Setapak</span></span>
                    </div>
                    <div class="score-row">
                        <span class="score-num text-primary">7</span>
                        <span class="text-end small"><span class="d-block">days ahead</span><span class="text-body-secondary">new day at 21:30</span></span>
                    </div>
                </div>
            </aside>

            <main id="main" class="col-lg-6 px-4 px-lg-5">
                <div class="d-flex align-items-center pt-4">
                    <a href="{{ route('landing') }}" class="d-flex d-lg-none align-items-center gap-2 text-body text-decoration-none">
                        <span class="brand-mark">T</span>
                        <span class="lh-sm"><strong class="d-block small">TAR UMT</strong><small class="text-body-secondary">Facility Booking</small></span>
                    </a>
                    <button type="button" class="btn btn-secondary rounded-circle icon-btn ms-auto px-2 py-1" data-theme-toggle aria-label="Toggle colour theme">
                        <i class="bi bi-sun" aria-hidden="true"></i>
                        <i class="bi bi-moon" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="auth-form mx-auto mx-lg-0 ms-lg-5 py-5">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
