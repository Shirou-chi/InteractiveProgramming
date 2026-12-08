@extends('layouts.admin')

@section('title', 'QR check-in')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">QR check-in</h1>
        <p class="text-body-secondary mb-0">Sports Complex counter. Missed check-ins are processed automatically after 15 minutes; you can also process them here.</p>
    </header>

    <div class="row g-4 g-xl-5">
        <div class="col-xl-5 card-stack">
            <section class="card" aria-label="Scanner">
                <div class="card-body d-flex flex-column justify-content-center text-center py-4 py-xl-5">
                    <div class="col-6 mx-auto mb-4 d-none d-xl-block">
                        <div class="ratio ratio-1x1">
                            <div class="d-flex align-items-center justify-content-center border border-3 border-primary rounded-4">
                                <i class="bi bi-qr-code-scan display-4 text-primary" aria-hidden="true"></i>
                            </div>
                        </div>
                    </div>
                    <p class="text-body-secondary">Scan the member's QR or type the code</p>
                    <form class="text-start" action="{{ route('booking.admin.check-in.store') }}" method="post">
                        @csrf
                        <label for="booking-code" class="form-label">Booking code</label>
                        <div class="d-flex flex-wrap gap-2">
                            <input type="text" id="booking-code" name="qr_token" class="form-control font-monospace w-auto flex-grow-1 @error('qr_token') is-invalid @enderror" maxlength="64" value="{{ old('qr_token') }}" required autofocus
                                   @error('qr_token') aria-describedby="checkin-error" @enderror>
                            <button type="submit" class="btn btn-secondary text-nowrap" data-busy-label="Checking in…">Check in</button>
                            <button type="button" id="scan-start" class="btn btn-primary text-nowrap"><i class="bi bi-camera me-1" aria-hidden="true"></i>Scan QR</button>
                        </div>
                    </form>
                    <div id="scan-panel" class="mt-3" hidden>
                        <video id="scan-video" class="w-100 rounded-4 border border-3 border-primary" playsinline muted></video>
                        <canvas id="scan-canvas" hidden></canvas>
                        <div class="d-flex align-items-center justify-content-between gap-2 mt-2">
                            <span class="small text-body-secondary">Point the camera at the member's QR.</span>
                            <button type="button" id="scan-stop" class="btn btn-secondary btn-sm">Stop</button>
                        </div>
                    </div>
                    <div id="scan-error" class="alert alert-danger text-start mt-3 mb-0" role="alert" hidden></div>
                </div>
            </section>
        </div>

        <div class="col-xl-7 card-stack">
            @if (session('status'))
                <div class="alert alert-success mb-0" role="status">{{ session('status') }}</div>
            @endif

            @if ($checkedIn)
                <div class="alert alert-success rounded-4 p-4 mb-0" role="status">
                    <div class="d-flex flex-wrap justify-content-between gap-2 small mb-3">
                        <span class="fw-medium">Checked in at <span class="font-monospace">{{ $checkedIn->checked_in_at->format('H:i') }}</span></span>
                        <span class="font-monospace text-body">BK-{{ str_pad($checkedIn->id, 5, '0', STR_PAD_LEFT) }}</span>
                    </div>
                    <div class="text-body">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="h3 mb-0">{{ $checkedIn->member->user->name }}</span>
                            <x-status-badge :type="$checkedIn->booking_as" />
                        </div>
                        <span class="text-body-secondary">{{ $checkedIn->unit->facility->name }} {{ $checkedIn->unit->name }} · <span class="font-monospace">{{ $checkedIn->starts_at->format('H:i') }}-{{ $checkedIn->ends_at->format('H:i') }}</span> · {{ $checkedIn->bookingParticipants->count() + 1 }} {{ Str::plural('player', $checkedIn->bookingParticipants->count() + 1) }}</span>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger d-flex gap-3 mb-0" role="alert" id="checkin-error">
                    <i class="bi bi-slash-circle fs-5" aria-hidden="true"></i>
                    <div class="text-body">{{ $errors->first() }}</div>
                </div>
            @endif

            <section class="card" aria-labelledby="today-title">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <h2 id="today-title" class="h3 mb-0">Today · {{ today()->format('D j M') }}</h2>
                        @if ($lateCount)
                            <button type="button" class="btn btn-secondary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#no-show-modal">Mark {{ $lateCount }} {{ Str::plural('no-show', $lateCount) }}…</button>
                        @else
                            <span class="small text-body-secondary">No late bookings</span>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col" class="text-body-secondary">Time</th>
                                    <th scope="col" class="text-body-secondary">Member</th>
                                    <th scope="col" class="text-body-secondary d-none d-md-table-cell">Court</th>
                                    <th scope="col" class="text-body-secondary text-end d-none d-md-table-cell">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($today as $booking)
                                    <tr>
                                        <td class="font-monospace">{{ $booking->starts_at->format('H:i') }}</td>
                                        <td>
                                            <span class="d-flex flex-wrap align-items-center column-gap-2">
                                                {{ $booking->member->user->name }}
                                                <x-status-badge :type="str_replace('_', '-', $booking->status)" class="d-md-none" />
                                            </span>
                                            <span class="d-block small text-body-secondary">
                                                <span class="font-monospace text-nowrap">BK-{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}</span>
                                                <span class="d-md-none">· {{ $booking->unit->facility->name }} {{ $booking->unit->name }}</span>
                                            </span>
                                        </td>
                                        <td class="text-nowrap d-none d-md-table-cell">{{ $booking->unit->facility->name }} {{ $booking->unit->name }}</td>
                                        <td class="text-end d-none d-md-table-cell"><x-status-badge :type="str_replace('_', '-', $booking->status)" /></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-body-secondary">No bookings today.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($today->hasPages())
                        <nav class="d-flex align-items-center gap-2 mt-3" aria-label="Today pages">
                            <span class="small text-body-secondary me-auto">{{ $today->firstItem() }}–{{ $today->lastItem() }} of {{ $today->total() }}</span>
                            @if ($today->onFirstPage()) <span class="btn btn-secondary btn-sm disabled">Previous</span>
                            @else <a href="{{ $today->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a> @endif
                            @if ($today->hasMorePages()) <a href="{{ $today->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
                            @else <span class="btn btn-secondary btn-sm disabled">Next</span> @endif
                        </nav>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <section id="no-show-records" class="card mt-4 mt-xl-5" aria-labelledby="no-show-records-title">
        <div class="card-body">
            <h2 id="no-show-records-title" class="h3 mb-1">No-show records</h2>
            <p class="small text-body-secondary mb-3">{{ $noShows->total() }} bookings marked no-show. Open a member to review their account.</p>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col" class="text-body-secondary">Booking</th>
                            <th scope="col" class="text-body-secondary">Member</th>
                            <th scope="col" class="text-body-secondary d-none d-md-table-cell">Facility</th>
                            <th scope="col" class="text-body-secondary">Penalty</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($noShows as $booking)
                            <tr>
                                <td>
                                    <span class="d-block font-monospace text-nowrap">BK-{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}</span>
                                    <small class="text-body-secondary text-nowrap">{{ $booking->starts_at->format('d M Y, H:i') }}</small>
                                </td>
                                <td>
                                    <a href="{{ route('member.admin.user-detail', $booking->member->user) }}" class="link-body-emphasis">{{ $booking->member->user->name }}</a>
                                    <span class="d-block small text-body-secondary">No-show</span>
                                </td>
                                <td class="d-none d-md-table-cell">{{ $booking->unit->facility->name }} {{ $booking->unit->name }}</td>
                                <td>
                                    @if ($booking->penalty)
                                        <span class="d-block">{{ ucfirst($booking->penalty->status) }}</span>
                                        @if ($booking->penalty->ends_at && in_array($booking->penalty->status, ['active', 'appealed']))
                                            <small class="text-body-secondary text-nowrap">Until {{ $booking->penalty->ends_at->format('d M, H:i') }}</small>
                                        @endif
                                    @else
                                        <span class="text-warning">Not issued</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-body-secondary">No no-show records yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($noShows->hasPages())
                <nav class="d-flex align-items-center gap-2 mt-3" aria-label="No-show record pages">
                    <span class="small text-body-secondary me-auto">{{ $noShows->firstItem() }}-{{ $noShows->lastItem() }} of {{ $noShows->total() }}</span>
                    @if ($noShows->onFirstPage()) <span class="btn btn-secondary btn-sm disabled">Previous</span>
                    @else <a href="{{ $noShows->previousPageUrl() }}#no-show-records" class="btn btn-secondary btn-sm">Previous</a> @endif
                    @if ($noShows->hasMorePages()) <a href="{{ $noShows->nextPageUrl() }}#no-show-records" class="btn btn-secondary btn-sm">Next</a>
                    @else <span class="btn btn-secondary btn-sm disabled">Next</span> @endif
                </nav>
            @endif
        </div>
    </section>

    @if ($lateCount)
        <div class="modal fade" id="no-show-modal" tabindex="-1" aria-labelledby="no-show-title" aria-describedby="no-show-text" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" action="{{ route('booking.admin.no-shows') }}" method="post">
                    @csrf
                    <div class="modal-header px-4">
                        <h2 class="modal-title fs-3" id="no-show-title">Mark {{ $lateCount }} {{ Str::plural('booking', $lateCount) }} as no-show?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <p class="modal-body p-4 mb-0" id="no-show-text">{{ $lateCount === 1 ? 'This booking was' : 'These bookings were' }} not scanned within 15 minutes of the start. Processing releases the court and creates a 3-day booking ban for {{ $lateCount === 1 ? 'the booker' : 'each booker' }}.</p>
                    <div class="modal-footer px-4">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep waiting</button>
                        <button type="submit" class="btn btn-danger" data-busy-label="Marking…">Mark {{ $lateCount }} {{ Str::plural('no-show', $lateCount) }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/jsQR.min.js') }}"></script>
    <script>
        var scanStart = document.getElementById('scan-start');
        var scanStop = document.getElementById('scan-stop');
        var scanPanel = document.getElementById('scan-panel');
        var scanVideo = document.getElementById('scan-video');
        var scanCanvas = document.getElementById('scan-canvas');
        var scanError = document.getElementById('scan-error');
        var codeInput = document.getElementById('booking-code');
        var scanStream = null;

        function showScanError(message) {
            scanError.textContent = message;
            scanError.hidden = false;
        }

        function stopScan() {
            if (scanStream) {
                scanStream.getTracks().forEach(function (track) {
                    track.stop();
                });
            }

            scanStream = null;
            scanVideo.srcObject = null;
            scanPanel.hidden = true;
            scanStart.disabled = false;
        }

        function readFrame() {
            if (! scanStream) {
                return;
            }

            if (scanVideo.readyState === scanVideo.HAVE_ENOUGH_DATA) {
                scanCanvas.width = scanVideo.videoWidth;
                scanCanvas.height = scanVideo.videoHeight;

                var context = scanCanvas.getContext('2d', { willReadFrequently: true });
                context.drawImage(scanVideo, 0, 0, scanCanvas.width, scanCanvas.height);

                var image = context.getImageData(0, 0, scanCanvas.width, scanCanvas.height);
                var code = jsQR(image.data, image.width, image.height);

                if (code && code.data) {
                    stopScan();
                    codeInput.value = code.data.trim();
                    codeInput.form.requestSubmit();
                    return;
                }
            }

            requestAnimationFrame(readFrame);
        }

        scanStart.addEventListener('click', function () {
            scanError.hidden = true;

            if (! window.isSecureContext || ! navigator.mediaDevices || ! navigator.mediaDevices.getUserMedia) {
                showScanError('Camera scanning needs HTTPS or localhost. Type the booking code instead.');
                return;
            }

            scanStart.disabled = true;

            navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
                .then(function (stream) {
                    scanStream = stream;
                    scanVideo.srcObject = stream;
                    scanPanel.hidden = false;
                    return scanVideo.play();
                })
                .then(function () {
                    requestAnimationFrame(readFrame);
                })
                .catch(function (error) {
                    stopScan();

                    if (error.name === 'NotAllowedError') {
                        showScanError('Camera permission was denied. Allow it in your browser settings, or type the code.');
                    } else if (error.name === 'NotFoundError') {
                        showScanError('No camera found. Type the booking code instead.');
                    } else {
                        showScanError('The camera could not start. Type the booking code instead.');
                    }
                });
        });

        scanStop.addEventListener('click', stopScan);
    </script>
@endpush
