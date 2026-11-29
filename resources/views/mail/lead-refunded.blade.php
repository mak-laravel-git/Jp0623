<x-mail::message>
# Your return was approved

Hi {{ $refund->user->name }},

@if ($cardRefundSettled)
We approved your return of lead **{{ $report->lead_reference }}**{{ $report->lead_city ? ' ('.$report->lead_city.')' : '' }} and refunded **${{ $refund->total_amount }}**.
@else
We approved your return of lead **{{ $report->lead_reference }}**{{ $report->lead_city ? ' ('.$report->lead_city.')' : '' }} for a refund of **${{ $refund->total_amount }}**.
@endif

<x-mail::table>
| | |
|:--|:--|
@if ($refund->credit_amount > 0)
| Credits added | {{ $refund->credit_amount }} Credits |
@endif
@if ($refund->card_amount > 0 && $cardRefundSettled)
| Back to your card | ${{ $refund->card_amount }} (can take 5-10 business days) |
@elseif ($refund->card_amount > 0 && ! $cardRefundFailed)
| Card refund | ${{ $refund->card_amount }}, being processed (can take 5-10 business days) |
@elseif ($refund->card_amount > 0)
| Card refund | ${{ $refund->card_amount }}, not sent yet |
@endif
</x-mail::table>

@if ($cardRefundFailed)
The card refund could not be completed yet. Our team has been told and will send it; we will email you when it is done.
@endif

@if ($refund->credit_amount > 0)
You can use your Credits when you buy your next lead.
@endif

@if ($refund->admin_note)
**Note from our team**

{{ $refund->admin_note }}
@endif

<x-mail::button :url="$refundsUrl">
View refund history
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
