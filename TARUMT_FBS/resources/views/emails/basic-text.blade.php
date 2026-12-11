{{-- Author: TAR UMT FBS team (M1-M4) --}}
TAR UMT Facility Booking

{!! $heading !!}
@if ($badge)
Status: {!! $badge !!}
@endif

{!! $messageText !!}
@if ($code)

Code: {!! $code !!}
@endif
@if (count($details) > 0)

@foreach ($details as $label => $value)
{!! $label !!}: {!! $value !!}
@endforeach
@endif
@if ($reference)

Ref {!! $reference !!}
@endif
@if ($buttonText && $buttonUrl)

{!! $buttonText !!}: {!! $buttonUrl !!}
@endif
@if ($footnote)

{!! $footnote !!}
@endif

TAR UMT Facility Booking System
This is an automated email, please do not reply.
