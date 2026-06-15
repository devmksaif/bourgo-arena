<x-mail.layout>

<div style="font-size: 26px; font-weight: 900; letter-spacing: 0.01em; text-transform: uppercase; line-height: 1.15; color: #ffffff; margin-bottom: 4px;">
  {{ __('Event') }}<br>
  <span style="color: #c8f000;">
    {{ __('Registration') }}
  </span>
</div>

<p style="font-size: 13.5px; color: #aaaaaa; line-height: 1.6; margin-top: 14px; margin-bottom: 24px;">
  {{ __('Hello') }},<br>
  @if($isForChild)
    {{ __(':child has been registered for the event.', ['child' => $childName]) }}
  @else
    {{ __('You have been registered for the event.') }}
  @endif
  @if($status === 'waitlisted')
    <br><strong style="color: #c8f000;">{{ __('Note: the event is currently full. You have been placed on the waitlist.') }}</strong>
  @endif
</p>

<div style="border-left: 3px solid #c8f000; background-color: #222222; padding: 14px 16px; border-radius: 0 4px 4px 0; margin-bottom: 32px;">
  <div style="font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #ffffff; margin-bottom: 5px;">{{ __('Event Details') }}</div>
  <div style="font-size: 13px; color: #999999; line-height: 1.5;">
    <strong style="color: #c8f000;">{{ __('Event') }}:</strong> {{ $eventName }}<br>
    <strong style="color: #c8f000;">{{ __('Status') }}:</strong> {{ $status === 'waitlisted' ? __('Waitlisted') : __('Registered') }}<br>
    @if(isset($eventDate))
    <strong style="color: #c8f000;">{{ __('Starts') }}:</strong> {{ $eventDate }}
    @endif
  </div>
</div>

<p style="font-size: 12px; color: #777777; line-height: 1.5;">
  @if($status === 'waitlisted')
    {{ __('We will notify you if a spot opens up. You can withdraw from the waitlist at any time.') }}
  @else
    {{ __('Please check in on the day of the event if required. We look forward to seeing you!') }}
  @endif
</p>

</x-mail.layout>
