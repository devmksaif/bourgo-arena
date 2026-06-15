<x-mail.layout>

<div style="font-size: 26px; font-weight: 900; letter-spacing: 0.01em; text-transform: uppercase; line-height: 1.15; color: #ffffff; margin-bottom: 4px;">
  {{ __('Reservation') }}<br>
  <span style="color: #c8f000;">
    {{ __('Confirmed') }}
  </span>
</div>

<p style="font-size: 13.5px; color: #aaaaaa; line-height: 1.6; margin-top: 14px; margin-bottom: 24px;">
  {{ __('Hello') }},<br>
  @if($isForChild)
    {{ __('The reservation for :child has been confirmed.', ['child' => $childName]) }}
  @else
    {{ __('Your reservation has been confirmed.') }}
  @endif
</p>

<div style="border-left: 3px solid #c8f000; background-color: #222222; padding: 14px 16px; border-radius: 0 4px 4px 0; margin-bottom: 32px;">
  <div style="font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #ffffff; margin-bottom: 5px;">{{ __('Reservation Details') }}</div>
  <div style="font-size: 13px; color: #999999; line-height: 1.5;">
    <strong style="color: #c8f000;">{{ __('Activity') }}:</strong> {{ $activityTitle }}<br>
    <strong style="color: #c8f000;">{{ __('Date') }}:</strong> {{ $dateFormatted }}<br>
    <strong style="color: #c8f000;">{{ __('Time') }}:</strong> {{ $timeFormatted }}
  </div>
</div>

<p style="font-size: 12px; color: #777777; line-height: 1.5;">
  {{ __('Please arrive on time. If you need to cancel, do so at least 24 hours before the reservation.') }}
</p>

</x-mail.layout>
