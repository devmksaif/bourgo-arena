<x-mail.layout>

<!-- Logo -->
<!-- logo removed per request -->

<!-- Heading -->
<div style="font-size: 26px; font-weight: 900; letter-spacing: 0.01em; text-transform: uppercase; line-height: 1.15; color: #ffffff; margin-bottom: 4px;">
  {{ __('Account') }}<br>
  <span style="color: #c8f000;">{{ __('Reinstated') }}</span>
</div>

<!-- Body text -->
<p style="font-size: 13.5px; color: #aaaaaa; line-height: 1.6; margin-top: 14px; margin-bottom: 24px;">
  {{ __('Hello :name,', ['name' => $user->name]) }}<br>
  {{ __('Your manager account has been reinstated. You can now log in again.') }}
</p>

<!-- CTA -->
<a href="{{ route('login') }}" style="display: block; width: 100%; background-color: #c8f000; color: #111111; font-size: 12.5px; font-weight: 800; letter-spacing: 0.18em; text-transform: uppercase; text-align: center; text-decoration: none; padding: 16px 20px; border-radius: 5px; border: none; box-sizing: border-box;">{{ __('Log In') }}</a>

</x-mail.layout>
