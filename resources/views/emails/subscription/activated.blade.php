<x-mail.layout>

<div style="font-size: 26px; font-weight: 900; letter-spacing: 0.01em; text-transform: uppercase; line-height: 1.15; color: #ffffff; margin-bottom: 4px;">
  {{ __('Subscription') }}<br>
  <span style="color: #c8f000;">
    {{ __('Activated') }}
  </span>
</div>

<p style="font-size: 13.5px; color: #aaaaaa; line-height: 1.6; margin-top: 14px; margin-bottom: 24px;">
  {{ __('Hello') }},<br>
  @if($isForChild)
    {{ __('Great news! The subscription for :child has been activated and is now active.', ['child' => $childName]) }}
  @else
    {{ __('Great news! Your subscription has been activated and is now active.') }}
  @endif
  {{ __('You can now enjoy all the benefits included in your plan.') }}
</p>

<div style="border-left: 3px solid #c8f000; background-color: #222222; padding: 14px 16px; border-radius: 0 4px 4px 0; margin-bottom: 32px;">
  <div style="font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #ffffff; margin-bottom: 5px;">{{ __('Subscription Details') }}</div>
  <div style="font-size: 13px; color: #999999; line-height: 1.5;">
    <strong style="color: #c8f000;">{{ __('Plan') }}:</strong> {{ $planName }}<br>
    <strong style="color: #c8f000;">{{ __('Status') }}:</strong> {{ __('Active') }}<br>
    @if(isset($startsAt))
    <strong style="color: #c8f000;">{{ __('From') }}:</strong> {{ $startsAt }}
    @endif
  </div>
</div>

<p style="font-size: 12px; color: #777777; line-height: 1.5;">
  {{ __('Thank you for choosing Bourgo Arena. If you did not authorize this subscription, please contact our support team immediately.') }}
</p>

</x-mail.layout>
