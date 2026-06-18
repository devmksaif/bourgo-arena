# Firebase Integration with Mobile API Endpoints

## Overview

This application uses **Firebase Cloud Messaging (FCM)** to send push notifications to mobile devices (Android/iOS). Firebase Authentication, Firestore, and Realtime Database are **not** actively used — only FCM push notifications are integrated.

The system uses the **legacy FCM HTTP API** (`https://fcm.googleapis.com/fcm/send`) authenticated via a server key, rather than the newer HTTP v1 API with OAuth2.

---

## Architecture

```
Mobile App (Android/iOS)
      │
      │ POST /api/v1/device-token  (register FCM token)
      ▼
API Routes ──→ DeviceTokenController
                   │
                   ▼
              MemberDeviceTokenService
                   │
                   ▼
              MemberDeviceTokenRepository
                   │
                   ▼
              Database: member_device_tokens table
                   
  (later, when a notification is triggered...)
                   
Domain Event (ReservationConfirmed, EventRegistered, etc.)
      │
      ▼
Notification Class (creates MemberNotification record)
      │
      ▼
PushNotificationService ──→ POST https://fcm.googleapis.com/fcm/send
                                   │
                                   ▼
                              Firebase Cloud Messaging
                                   │
                                   ▼
                              Mobile Device
```

---

## Configuration

### Environment Variables (`.env`)

```
FCM_SERVER_KEY=your-fcm-server-key
FCM_PROJECT_ID=bourgo-arena
FIREBASE_PROJECT=bourgo-arena
FIREBASE_CREDENTIALS=storage/app/firebase-auth.json
FIREBASE_CREDENTIALS_BASE64=<base64-encoded-service-account-json>
```

### `config/services.php`

```php
'fcm' => [
    'server_key' => env('FCM_SERVER_KEY'),
    'project_id' => env('FCM_PROJECT_ID'),
],
```

The `kreait/laravel-firebase` package is installed (`^7.2`) but not actively used for sending pushes — it only provides Firebase project configuration. The actual push sending is done via a custom HTTP service using the server key.

---

## Device Token Registration (Mobile API Endpoint)

### Route (`routes/api.php:394`)

```php
Route::middleware(['auth:sanctum', 'verified.account', 'onboarding.completed'])->group(function () {
    Route::post('device-token', [DeviceTokenController::class, 'store'])
        ->name('api.v1.device-token.store');
});
```

The endpoint is protected by three middleware layers:
- `auth:sanctum` — the mobile app authenticates via a Sanctum bearer token
- `verified.account` — the member's account must be verified
- `onboarding.completed` — the member must have completed onboarding

### Request

```
POST /api/v1/device-token
Authorization: Bearer <sanctum-token>
Content-Type: application/json

{
    "token": "fcm-device-token-string",
    "device_type": "android" | "ios" | "web"
}
```

### Controller (`app/Http/Controllers/Api/V1/DeviceTokenController.php`)

```php
class DeviceTokenController extends Controller
{
    public function __construct(
        private readonly MemberDeviceTokenService $memberDeviceTokenService
    ) {}

    public function store(StoreDeviceTokenRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $dto = StoreDeviceTokenDTO::fromRequest($validated);
        $member = $request->user();
        $deviceToken = $this->memberDeviceTokenService->register($member, $dto);

        return $this->success(
            (new DeviceTokenResource($deviceToken))->toArray($request),
            'Device token registered successfully.',
            200
        );
    }
}
```

The flow:
1. Request is validated via `StoreDeviceTokenRequest` (token required, device_type optional with enum validation)
2. A `StoreDeviceTokenDTO` is created from the request data
3. `MemberDeviceTokenService::register()` upserts the token for the authenticated member
4. Returns a `DeviceTokenResource` with HTTP 200

### Database Table (`member_device_tokens`)

```php
Schema::create('member_device_tokens', function (Blueprint $table) {
    $table->id();
    $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
    $table->string('token')->unique();
    $table->string('provider')->default('fcm');
    $table->string('device_type')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamp('last_used_at')->nullable();
    $table->timestamps();
    $table->index(['member_id', 'is_active']);
});
```

Key points:
- Tokens are unique across the system
- `is_active` allows soft-deactivating tokens without deleting them
- `last_used_at` tracks when the token was last registered (updated on every upsert)

---

## Sending Push Notifications

### PushNotificationService (`app/Services/Members/PushNotificationService.php`)

This is the core service that communicates directly with Firebase:

```php
class PushNotificationService
{
    public function send(array $tokens, string $title, string $body, array $data = []): void
    {
        $serverKey = (string) config('services.fcm.server_key');

        if ($serverKey === '' || count($tokens) === 0) {
            return;
        }

        Http::withHeaders([
            'Authorization' => 'key='.$serverKey,
        ])
            ->post('https://fcm.googleapis.com/fcm/send', [
                'registration_ids' => array_values($tokens),
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => $data,
            ])
            ->throw();
    }
}
```

- Uses the **legacy FCM API** (`fcm/send` endpoint) with `Authorization: key=<server_key>`
- Can send to multiple devices at once via `registration_ids` (up to 1000 tokens per request)
- Sends both a visible `notification` payload and a `data` payload for custom handling
- Throws an exception on failure — callers are responsible for handling errors

### How Notifications Use Push

Domain notifications follow a consistent pattern. Example from `ReservationConfirmedNotification`:

```php
// Inside a notification class:
private function syncToDashboardAndPush(
    Member $member, string $title, string $body, array $data = []
): void {
    // 1. Create in-app notification
    $memberNotification = $this->createMemberNotification($member, $title, $body, $data);

    // 2. Check member's push notification preferences
    if (!$member->notificationPreferences?->push_enabled ||
        !$member->notificationPreferences?->reservations) {
        return;
    }

    // 3. Get active device tokens
    $tokens = $member->deviceTokens()
        ->where('is_active', true)
        ->pluck('token')
        ->toArray();

    if (empty($tokens)) {
        return;
    }

    // 4. Send push via FCM
    app(PushNotificationService::class)->send(
        tokens: $tokens,
        title: $title,
        body: $body,
        data: $data,
    );
}
```

Each notification checks:
1. Whether `push_enabled` is true in the member's notification preferences
2. Whether the specific notification category (e.g. `reservations`, `events`, `subscriptions`) is enabled

### Admin Bulk Push

The admin dashboard can send manual push notifications to all members or specific members. This is handled by:

- **Livewire Component:** `app/Livewire/Admin/Notifications/Dashboard.php`
- **Dispatch Service:** `app/Services/Admin/NotificationDispatchService.php`
- **Job:** `app/Jobs/SendPushNotification.php`

The `SendPushNotification` job:
- Can send to a specific member (single token) or all members (all active tokens)
- Retries up to 3 times within 10 minutes
- Updates the `NotificationLog` status to `sent` or `failed`
- Deduplicates tokens across members

---

## Notification Event Types

| Notification Class | Trigger | Preference Check |
|---|---|---|
| `ReservationConfirmedNotification` | Reservation confirmed | `push_enabled` & `reservations` |
| `EventRegistrationNotification` | Event registration | `push_enabled` & `events` |
| `SubscriptionActivatedNotification` | Subscription activated | `push_enabled` & `subscriptions` |
| `LoyaltyPointsUpdatedNotification` | Loyalty points change | `push_enabled` & `loyalty` |
| `SendMemberWelcomePush` (Job) | New member registered | `push_enabled` & `account_updates` |
| `SendCourseCancelledPush` (Job) | Course session cancelled | `push_enabled` & `courses` |

---

## Key Files

| Category | Path |
|---|---|
| **Route** | `routes/api.php:394` |
| **Controller** | `app/Http/Controllers/Api/V1/DeviceTokenController.php` |
| **Service (Push)** | `app/Services/Members/PushNotificationService.php` |
| **Service (Token)** | `app/Services/Members/MemberDeviceTokenService.php` |
| **Repository** | `app/Repositories/Members/MemberDeviceTokenRepository.php` |
| **Model** | `app/Models/MemberDeviceToken.php` |
| **DTO** | `app/DTOs/StoreDeviceTokenDTO.php` |
| **Request** | `app/Http/Requests/Member/StoreDeviceTokenRequest.php` |
| **Resource** | `app/Http/Resources/Api/V1/DeviceTokenResource.php` |
| **Factory** | `database/factories/MemberDeviceTokenFactory.php` |
| **Migration** | `database/migrations/2026_04_02_105815_create_member_device_tokens_table.php` |
| **Job (Admin Bulk)** | `app/Jobs/SendPushNotification.php` |
| **Job (Welcome)** | `app/Jobs/SendMemberWelcomePush.php` |
| **Job (Cancelled)** | `app/Jobs/SendCourseCancelledPush.php` |
| **Admin Dashboard** | `app/Livewire/Admin/Notifications/Dashboard.php` |
| **Dispatch Service** | `app/Services/Admin/NotificationDispatchService.php` |
| **FCM Config** | `config/services.php` |
| **Firebase Config** | `config/firebase.php` |
| **Credentials** | `storage/app/firebase-auth.json` |

---

## Mobile App Integration Flow

1. **Authentication:** The mobile app authenticates via Sanctum (obtains a bearer token through the login endpoint).

2. **Token Registration:** After successful authentication, the mobile app retrieves its FCM token from Firebase SDK and sends it to `POST /api/v1/device-token`.

3. **Token Refresh:** When FCM rotates the device token, the mobile app should call the same endpoint again — it upserts rather than duplicates.

4. **Receiving Notifications:** When the backend triggers a push notification, Firebase delivers it to the device. The `data` payload can include custom fields (e.g. `notification_log_id`) for deep linking.

5. **Device Type:** The mobile app should pass `device_type` as `android` or `ios` to help with targeting and debugging.
