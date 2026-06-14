<?php

namespace App\Services\Members;

use App\Models\Member;
use App\Rules\TunisianPhone;
use Illuminate\Support\Facades\Http;

class SmsNotificationService
{
    public function sendWelcomeMessage(Member $member): void
    {

        $twilioEndpointTemplate = 'https://api.twilio.com/2010-04-01/Accounts/%s/Messages.json';
        $accountSid = (string) config('services.twilio.account_sid');
        $authToken = (string) config('services.twilio.auth_token');
        $fromNumber = (string) config('services.twilio.from_number');

        $phone = $member->fallback_phone;

        if ($accountSid === '' || $authToken === '' || $fromNumber === '' || $phone === null || $phone === '') {
            return;
        }

        $phone = TunisianPhone::normalize($phone);

        $endpoint = sprintf($twilioEndpointTemplate, $accountSid);

        Http::asForm()
            ->withBasicAuth($accountSid, $authToken)
            ->post($endpoint, [
                'To' => $phone,
                'From' => $fromNumber,
                'Body' => sprintf(
                    'Welcome to Bourgo Arena, %s. Your account was created successfully. Please check your email for onboarding instructions and temporary password details.',
                    $member->name,
                ),
            ])
            ->throw();
    }
}
