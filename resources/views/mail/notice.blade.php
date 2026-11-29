<x-mail::message>
# {{ $noticeHeading }}

@if ($noticeGreeting)
{{ $noticeGreeting }}

@endif
@foreach ($noticeLines as $noticeLine)
{{ $noticeLine }}

@endforeach
@foreach ($noticeDetails as $noticeLabel => $noticeValue)
**{{ $noticeLabel }}:** {{ $noticeValue }}

@endforeach
@if ($noticeButton)
<x-mail::button :url="$noticeButton['url']">
{{ $noticeButton['label'] }}
</x-mail::button>
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
