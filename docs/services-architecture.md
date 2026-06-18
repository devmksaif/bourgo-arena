# Bourgo Arena - Services Architecture

## Overview

This document describes every service, its interaction with the API and dashboard, integration points, environment variables, and the classes that handle the logic.

---

## 1. Authentication & User Management

### 1.1 `AuthService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Auth\AuthService` |
| **File** | `app/Services/Auth/AuthService.php` |
| **Purpose** | Login, register, logout, password management, account verification state machine |
| **API Routes** | `POST /api/v1/auth/login`, `POST /api/v1/auth/register`, `POST /api/v1/auth/logout`, `POST /api/v1/auth/complete-registration`, `POST /api/v1/auth/skip-additional-verification`, `PUT /api/v1/user/password` |
| **Dashboard** | Used indirectly via Fortify (web login) |
| **API Controller** | `App\Http\Controllers\Api\V1\AuthController` |
| **Dashboard Integration** | `FortifyServiceProvider` registers views and actions; `AuthDashboardService` builds schedule data |
| **Env Vars** | `AUTH_GUARD`, `AUTH_PASSWORD_BROKER`, `AUTH_MODEL`, `AUTH_PASSWORD_RESET_TOKEN_TABLE`, `AUTH_PASSWORD_TIMEOUT` |
| **Dependencies** | `OtpService`, `AuthRepository` |

**Flow:**
1. API request hits `AuthController` method
2. Controller delegates to `AuthService` methods
3. Auth state machine: `pending_verification` → `pending_additional_verification` → `pending_onboarding` → `active`

---

### 1.2 `AuthOrchestrationService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Auth\AuthOrchestrationService` |
| **File** | `app/Services/Auth/AuthOrchestrationService.php` |
| **Purpose** | Orchestrates the login flow with state machine transitions |
| **API Routes** | Used internally by `AuthService` |
| **Dashboard** | Not directly used |
| **Dependencies** | `AuthService`, state machine logic |

---

### 1.3 `OtpService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Auth\OtpService` |
| **File** | `app/Services/Auth/OtpService.php` |
| **Purpose** | Generate, send (email/SMS), and verify OTP codes |
| **API Routes** | `POST /api/v1/auth/send-otp`, `POST /api/v1/auth/verify-otp`, `POST /api/v1/auth/forgot-password`, `POST /api/v1/auth/reset-password`, `POST /api/v1/auth/request-family-otp` |
| **Dashboard** | Used in member onboarding password flow |
| **API Controller** | `App\Http\Controllers\Api\V1\AuthController`, `App\Http\Controllers\Api\Auth\OtpAuthController` |
| **Integration** | Sends via `SendOtpCode` notification (mail or SMS via Twilio) |
| **Env Vars** | `OTP_EXPIRY` (default 10 min), `OTP_LENGTH` (default 6), `OTP_RESEND_COOLDOWN_SECONDS` (default 60) |
| **Dependencies** | `SmsChannel` (Twilio), `SendOtpCode` notification, `OtpCode` model |

---

### 1.4 `OtpAuthService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Auth\OtpAuthService` |
| **File** | `app/Services/Auth/OtpAuthService.php` |
| **Purpose** | OTP-based login flow (alternative to password) |
| **API Routes** | Used internally by OTP auth endpoints |
| **API Controller** | `App\Http\Controllers\Api\Auth\OtpAuthController` |
| **Dependencies** | `OtpService` |

---

### 1.5 `AuthDashboardService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Auth\AuthDashboardService` |
| **File** | `app/Services/Auth/AuthDashboardService.php` |
| **Purpose** | Builds upcoming schedule and accessible course IDs for the dashboard |
| **Dashboard** | Used by dashboard Livewire components |
| **Livewire Components** | `App\Livewire\Admin\Analytics\Dashboard` |

---

## 2. Payment System

The payment system uses a layered architecture:
- **Strategy Layer**: `PaymentManager` (Laravel Manager pattern) selects the driver
- **Provider Layer**: `KonnectProvider` / `TestingProvider` implement `PaymentProviderInterface`
- **Gateway Layer**: `KonnectGateway` wraps `KonnectPaymentService` for the raw HTTP calls
- **Service Layer**: `PaymentService` orchestrates create/initiate/verify/webhook

### 2.1 `PaymentService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\PaymentService` |
| **File** | `app/Services/PaymentService.php` |
| **Purpose** | Creates payments, initiates with gateway, verifies, handles webhooks |
| **API Routes** | `POST /api/v1/payments/initiate`, `POST /api/v1/payments/verify`, `POST /api/v1/payments/webhook/{provider}`, `POST /api/v1/reservations/{reservation}/payment/initiate`, `GET /api/v1/reservations/{reservation}/payment/verify` |
| **Dashboard** | Payment audit logs visible in admin (`/admin/payments/audit`) via `AuditLogs` Livewire component |
| **API Controller** | `App\Http\Controllers\Api\V1\PaymentController`, `App\Http\Controllers\Api\V1\ReservationController` |
| **Admin Controller** | `App\Http\Controllers\Admin\PaymentAuditController` (CSV export) |
| **Livewire Components** | `App\Livewire\Admin\Payments\AuditLogs` |
| **Dependencies** | `KonnectGateway`, `PaymentRepository`, `PaymentAuditService` |

**Env Vars:**

| Variable | Config Key | Default |
|---|---|---|
| `PAYMENT_DRIVER` | `payment.default` | `konnect` |
| `KONNECT_API_KEY` | `payment.providers.konnect.api_key` | - |
| `KONNECT_API_SECRET` | `payment.providers.konnect.api_secret` | - |
| `KONNECT_SANDBOX` | `payment.providers.konnect.sandbox` | `true` |
| `KONNECT_WEBHOOK_SECRET` | `payment.providers.konnect.webhook_secret` | - |
| `PAYMENT_INITIATE_PER_MINUTE` | `payment.initiate_per_minute` | `10` |
| `PENDING_PAYMENT_TIMEOUT_MINUTES` | `payment.subscription.pending_timeout_minutes` | `5` |
| `PAYMENT_WEBHOOK_DISPATCH_SYNC` | `payment.webhooks.dispatch_sync` | `false` |

---

### 2.2 `PaymentManager`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Payment\PaymentManager` |
| **File** | `app/Services/Payment/PaymentManager.php` |
| **Purpose** | Laravel Manager that selects the payment driver (konnect / test) |
| **Binding** | Registered as singleton `'payment'` in `PaymentServiceProvider` |
| **Fallback** | In non-production, if Konnect credentials are missing, auto-falls back to `TestingProvider` |

---

### 2.3 `KonnectProvider`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Payment\Providers\KonnectProvider` |
| **File** | `app/Services/Payment/Providers/KonnectProvider.php` |
| **Purpose** | Implements `PaymentProviderInterface` for Konnect |
| **Implements** | `PaymentProviderInterface` (extends `PaymentGatewayInterface`) |
| **Methods** | `initiatePayment()`, `verifyPayment()`, `validateWebhookSignature()`, `normalizeWebhookPayload()` |
| **API Integration** | Called by `PaymentManager` when driver = `konnect` |
| **Dependencies** | `KonnectPaymentService` |

---

### 2.4 `TestingProvider`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Payment\Providers\TestingProvider` |
| **File** | `app/Services/Payment/Providers/TestingProvider.php` |
| **Purpose** | Test/dummy payment driver (not allowed in production) |
| **Redirection** | Returns a mock gateway URL to `route('payments.mock-gateway')` |
| **API Integration** | Called by `PaymentManager` when driver = `test` (auto-fallback if no Konnect credentials) |

---

### 2.5 `KonnectPaymentService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\PaymentGateway\KonnectPaymentService` |
| **File** | `app/Services/PaymentGateway/KonnectPaymentService.php` |
| **Purpose** | Raw HTTP client for Konnect API (`/payments/init-payment`, `/payments/{id}`) |
| **Endpoints** | Sandbox: `https://api.sandbox.konnect.network/api/v2`, Production: `https://api.konnect.network/api/v2` |
| **Audit** | Logs all requests/responses via `PaymentAuditService` |
| **Dependencies** | `PaymentAuditService` |

---

### 2.6 `KonnectGateway`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\PaymentGateway\KonnectGateway` |
| **File** | `app/Services/PaymentGateway/KonnectGateway.php` |
| **Purpose** | Thin wrapper around `KonnectPaymentService`, throws if credentials missing |
| **Dependencies** | `KonnectPaymentService` |

---

### 2.7 `PaymentAuditService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\PaymentAuditService` |
| **File** | `app/Services/PaymentAuditService.php` |
| **Purpose** | Logs payment audit trails with user/reservation/payload details |
| **Dashboard** | Audit logs viewable in `/admin/payments/audit` via `AuditLogs` Livewire component |
| **Admin Controller** | `PaymentAuditController::exportCsv()` for CSV export |

### Contracts

| Interface | File |
|---|---|
| `PaymentGatewayInterface` | `app/Contracts/PaymentGatewayInterface.php` — defines `initiatePayment()`, `verifyPayment()` |
| `PaymentProviderInterface` | `app/Contracts/PaymentProviderInterface.php` — extends gateway with `validateWebhookSignature()`, `normalizeWebhookPayload()` |

---

## 3. Reservation System

### 3.1 `ReservationService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\ReservationService` |
| **File** | `app/Services/ReservationService.php` |
| **Purpose** | Make/cancel activity reservations with tier-based pricing, stale reservation cleanup |
| **API Routes** | `GET /api/v1/reservations/check-availability`, `GET /api/v1/reservations/ongoing`, `GET /api/v1/reservations/history`, `POST /api/v1/reservations`, `DELETE /api/v1/reservations/{reservation}` |
| **Dashboard** | Reservations managed via `ReservationManager` Livewire component at `/reservations` |
| **API Controller** | `App\Http\Controllers\Api\V1\ReservationController` |
| **Livewire Components** | `App\Livewire\Admin\Reservations\ReservationManager` |
| **Policy** | `App\Policies\ReservationPolicy` |
| **Models** | `App\Models\ApiReservation`, `App\Models\Reservation`, `App\Models\ReservationStateLog` |
| **Dependencies** | `ReservationRepository`, `TierResolutionService`, `LoyaltyCalculatorService` |

---

## 4. Subscription System

### 4.1 `SubscriptionService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\SubscriptionService` |
| **File** | `app/Services/SubscriptionService.php` |
| **Purpose** | Smart stacking enrollment, renewals, upgrades, cancellations, plan validation |
| **API Routes** | `GET /api/v1/member/subscription`, `GET /api/v1/member/subscriptions/history`, `POST /api/v1/subscriptions`, `POST /api/v1/subscriptions/{subscription}/cancel` |
| **Dashboard** | Subscriptions via `SubscriptionTable`, `SubscriptionEnrollmentFlyout`, `SubscriptionSuspension`, `ExpiringSubscriptionsView` Livewire components at `/subscriptions` and `/subscriptions/expiring` |
| **API Controller** | `App\Http\Controllers\Api\V1\SubscriptionController` |
| **Livewire Components** | `App\Livewire\Admin\Subscriptions\SubscriptionTable`, `App\Livewire\Admin\Subscriptions\SubscriptionEnrollmentFlyout`, `App\Livewire\Admin\Subscriptions\SubscriptionSuspension`, `App\Livewire\Admin\Subscriptions\ExpiringSubscriptionsView` |
| **Policy** | `App\Policies\SubscriptionPolicy` |
| **Models** | `App\Models\Subscription`, `App\Models\SubscriptionAuditLog`, `App\Models\Plan` |
| **Actions** | `App\Actions\Subscriptions\ResumeSubscriptionAction`, `App\Actions\Subscriptions\SuspendSubscriptionAction` |

---

## 5. Member Management

### 5.1 `MemberService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Members\MemberService` |
| **File** | `app/Services/Members/MemberService.php` |
| **Purpose** | Update profile, upload/delete avatar, schedule account deletion |
| **API Routes** | `GET /api/v1/member/profile`, `PUT /api/v1/member/profile`, `POST /api/v1/member/profile/avatar`, `DELETE /api/v1/member/profile/avatar`, `GET /api/v1/user/profile`, `PUT /api/v1/user/profile`, `POST /api/v1/user/profile/avatar`, `DELETE /api/v1/user/profile/avatar` |
| **Dashboard** | `MemberTable`, `AddMemberFlyout`, `EditMemberFlyout`, `MemberDetailPanel`, `ManageFamilyFlyout` at `/members` |
| **API Controller** | `App\Http\Controllers\Api\V1\MemberController` |
| **Livewire Components** | `App\Livewire\Admin\Members\MemberTable`, `App\Livewire\Admin\Members\AddMemberFlyout`, `App\Livewire\Admin\Members\EditMemberFlyout`, `App\Livewire\Admin\Members\MemberDetailPanel`, `App\Livewire\Admin\Members\ManageFamilyFlyout` |
| **Policy** | `App\Policies\MemberPolicy` |
| **Dependencies** | `MemberRepository` |

### 5.2 `AuthenticatedMemberResolver`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Members\AuthenticatedMemberResolver` |
| **File** | `app/Services/Members/AuthenticatedMemberResolver.php` |
| **Purpose** | Resolves `Member` model from the authenticated `User` |

### 5.3 `MemberDeviceTokenService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Members\MemberDeviceTokenService` |
| **File** | `app/Services/Members/MemberDeviceTokenService.php` |
| **Purpose** | Register/deactivate push notification tokens |
| **API Routes** | `POST /api/v1/device-token` |
| **API Controller** | `App\Http\Controllers\Api\V1\DeviceTokenController`, `App\Http\Controllers\Api\Member\MemberDeviceTokenController` |

### 5.4 `MemberNotificationService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Members\MemberNotificationService` |
| **File** | `app/Services/Members/MemberNotificationService.php` |
| **Purpose** | Paginated member notifications |
| **API Routes** | `GET /api/v1/notifications`, `POST /api/v1/notifications/mark-all-read` |
| **API Controller** | `App\Http\Controllers\Api\V1\NotificationController`, `App\Http\Controllers\Api\Member\MemberNotificationController` |

### 5.5 `MemberOnboardingTokenService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Members\MemberOnboardingTokenService` |
| **File** | `app/Services/Members/MemberOnboardingTokenService.php` |
| **Purpose** | Create/resolve/consume onboarding password tokens |
| **Dashboard** | Web route `GET /member/onboarding-password/{token}` |

---

## 6. Family & Children

### 6.1 `FamilyChildService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\FamilyChildService` |
| **File** | `app/Services/FamilyChildService.php` |
| **Purpose** | Child management: profile, subscriptions, bookings, sessions, schedule |
| **API Routes** | Full family CRUD at `/api/v1/family/*` |
| **API Controller** | `App\Http\Controllers\Api\V1\FamilyController` |
| **Dashboard** | `ManageFamilyFlyout` in member detail panel |

### 6.2 `ApiFamilyRepository` / `ApiFamilyService`

| Aspect | Details |
|---|---|
| **Classes** | `App\Services\ApiFamilyRepository`, `App\Services\ApiFamilyService` |
| **Files** | `app/Services/ApiFamilyRepository.php`, `app/Services/ApiFamilyService.php` |
| **Purpose** | Family member ID resolution, CRUD for children, enable/disable family feature |

---

## 7. Loyalty System

### 7.1 `LoyaltyService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\LoyaltyService` |
| **File** | `app/Services/LoyaltyService.php` |
| **Purpose** | Get balance and transaction history |
| **API Routes** | `GET /api/v1/loyalty/balance` |
| **API Controller** | `App\Http\Controllers\Api\V1\LoyaltyController` |

### 7.2 `LoyaltyCalculatorService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\LoyaltyCalculatorService` |
| **File** | `app/Services/LoyaltyCalculatorService.php` |
| **Purpose** | Credits fixed/variable loyalty points, gift/refund points |
| **Config** | `config/loyalty.php`: fixed 250 pts/month renewal, 10 base pts/reservation |
| **Env Vars** | None (config-driven) |
| **Models** | `App\Models\LoyaltyPoint`, `App\Models\LoyaltyAuditLog` |

### 7.3 `LoyaltyPaymentService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\LoyaltyPaymentService` |
| **File** | `app/Services/LoyaltyPaymentService.php` |
| **Purpose** | Pay for reservations/subscriptions using loyalty points |
| **API Routes** | `POST /api/v1/loyalty/pay`, `GET /api/v1/loyalty/payments` |
| **API Controller** | `App\Http\Controllers\Api\V1\LoyaltyPaymentController` |
| **Config** | `config/loyalty.php`: 100 points = 1 TND, min 100 pts, max per transaction |

---

## 8. Tier System

### 8.1 `TierResolutionService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\TierResolutionService` |
| **File** | `app/Services/TierResolutionService.php` |
| **Purpose** | Resolves member tiers (Standard/Plus/Ultra/Max/Family variants) based on active subscription count |
| **API Routes** | `GET /api/v1/member/tier` |
| **API Controller** | `App\Http\Controllers\Api\V1\TierController` (index, show) |

---

## 9. Activities & Courses

### 9.1 `ActivityService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\ActivityService` |
| **File** | `app/Services/ActivityService.php` |
| **Purpose** | Paginates activities, gets available sessions |
| **API Routes** | `GET /api/v1/activities`, `GET /api/v1/activities/{activity}`, `GET /api/v1/activities/{activity}/slots` |
| **Dashboard** | `ActivityManager`, `ActivitySessionManager`, `ActivitySlotsManager`, `ActivitySessionMasterModal`, `ActivitySessionDetailPanel`, `ActivitySessionCancelModal`, `CreateActivitySessionForm` at `/activities` |
| **API Controller** | `App\Http\Controllers\Api\V1\ActivityController` |
| **Livewire Components** | `App\Livewire\Admin\Activities\ActivityManager` |
| **Models** | `App\Models\Activity`, `App\Models\ActivitySession`, `App\Models\ActivitySlot`, `App\Models\ActivityTimeSlot`, `App\Models\ActivitySessionException` |

### 9.2 `CourseService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\CourseService` |
| **File** | `app/Services/CourseService.php` |
| **Purpose** | Gets upcoming course sessions |
| **API Routes** | `GET /api/v1/courses`, `GET /api/v1/courses/{course}`, `GET /api/v1/courses/{course}/sessions`, `GET /api/v1/courses/{course}/sessions/{session}/booking`, `POST /api/v1/courses/{course}/sessions/{session}/book` |
| **Dashboard** | `CourseManager`, `CourseSessionManager`, `CreateSessionForm`, `SessionDetailPanel`, `CancelSessionModal`, `AssignParticipantsModal`, `MasterScheduleModal` at `/admin/courses` and `/course-sessions` |
| **API Controller** | `App\Http\Controllers\Api\V1\CourseController`, `App\Http\Controllers\Api\V1\CourseBookingController` |
| **Livewire Components** | `App\Livewire\Admin\Courses\CourseManager`, `App\Livewire\Admin\CourseSessions\CourseSessionManager` |
| **Models** | `App\Models\Course`, `App\Models\CourseSession`, `App\Models\CourseSessionException`, `App\Models\CourtSlot`, `App\Models\Booking` |

---

## 10. Events

### 10.1 Event Controllers (API)

| Aspect | Details |
|---|---|
| **API Controller** | `App\Http\Controllers\Api\EventController` |
| **API Participant Controller** | `App\Http\Controllers\Api\EventParticipantController` |
| **API Routes** | `GET /api/v1/events`, `GET /api/v1/events/{event}`, `GET /api/v1/events/{event}/bracket`, `GET /api/v1/user/events`, `POST /api/v1/events/{event}/register`, `POST /api/v1/events/{event}/withdraw`, `POST /api/v1/events/{event}/check-in` |
| **Dashboard** | `EventManager`, `EventParticipants`, `EventBracketManager`, `BracketManager`, `ParticipantManager` at `/admin/events` |
| **Livewire Components** | `App\Livewire\Admin\Events\EventManager`, `App\Livewire\Admin\Events\EventParticipants`, `App\Livewire\Admin\Events\EventBracketManager` |
| **Policy** | `App\Policies\EventPolicy` |
| **Models** | `App\Models\Event`, `App\Models\EventParticipant`, `App\Models\EventMatch` |
| **Actions** | `App\Actions\Events\AdvanceMatchWinnerAction`, `App\Actions\Events\GenerateTournamentBracketAction` |
| **Jobs** | `App\Jobs\GenerateTournamentBracketJob`, `App\Jobs\NotifyBracketPublishedJob` |

---

## 11. Search

### 11.1 `SearchService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\SearchService` |
| **File** | `app/Services/SearchService.php` |
| **Purpose** | Searches activities + courses by query |
| **API Routes** | `GET /api/v1/search` |
| **API Controller** | `App\Http\Controllers\Api\V1\SearchController` |

### 11.2 `GlobalSearchService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\GlobalSearchService` |
| **File** | `app/Services/GlobalSearchService.php` |
| **Purpose** | Searches across members, events, courses, subscriptions, services, plans, activities |
| **Dashboard** | `GlobalSearch` Livewire component at `/search` (admin search bar) |
| **Livewire Components** | `App\Livewire\Shared\GlobalSearch`, `App\Livewire\Admin\Search\SearchResults` |

---

## 12. Services (Plans)

### 12.1 Plan / Service Management

| Aspect | Details |
|---|---|
| **API Controller** | `App\Http\Controllers\Api\V1\ServiceController` (index/show), `App\Http\Controllers\Api\V1\PlanController` (index/show) |
| **API Routes** | `GET /api/v1/services`, `GET /api/v1/services/{service}`, `GET /api/v1/plans`, `GET /api/v1/plans/{plan}` |
| **Dashboard** | `ServiceManager` at `/admin/services`, `PlanTable` at `/admin/plans` |
| **Livewire Components** | `App\Livewire\Admin\Services\ServiceManager`, `App\Livewire\Admin\Plans\PlanTable` |
| **Policy** | `App\Policies\PlanPolicy` |
| **Models** | `App\Models\Service`, `App\Models\Plan` |

---

## 13. Notifications

### 13.1 `NotificationService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\NotificationService` |
| **File** | `app/Services/NotificationService.php` |
| **Purpose** | Mark all notifications as read for a member/user |
| **API Routes** | `POST /api/v1/notifications/mark-all-read` |
| **API Controller** | `App\Http\Controllers\Api\V1\NotificationController` |

### 13.2 `NotificationDispatchService` (Admin)

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Admin\NotificationDispatchService` |
| **File** | `app/Services/Admin/NotificationDispatchService.php` |
| **Purpose** | Dispatches bulk notifications via push/email/sms channels to selected or all members |
| **Dashboard** | `App\Livewire\Admin\Notifications\Dashboard` at `/admin/notifications` |
| **Jobs** | `SendPushNotification`, `SendEmailNotification`, `SendSmsNotification` |
| **Models** | `App\Models\NotificationLog`, `App\Models\NotificationType` |

---

## 14. Push Notifications (FCM)

### 14.1 `PushNotificationService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Members\PushNotificationService` |
| **File** | `app/Services/Members/PushNotificationService.php` |
| **Purpose** | Sends FCM push notifications via HTTP POST to `https://fcm.googleapis.com/fcm/send` |
| **Integration** | Uses Firebase Cloud Messaging legacy HTTP API |
| **Env Vars** | `FCM_SERVER_KEY`, `FCM_PROJECT_ID` |
| **Config** | `config/services.php` → `services.fcm.*` |
| **Dependencies** | Laravel HTTP client |
| **Jobs** | `App\Jobs\SendPushNotification`, `App\Jobs\SendMemberWelcomePush` |

---

## 15. SMS (Twilio)

### 15.1 `SmsChannel`

| Aspect | Details |
|---|---|
| **Class** | `App\Channels\SmsChannel` |
| **File** | `app/Channels/SmsChannel.php` |
| **Purpose** | Custom Laravel notification channel for SMS via Twilio |
| **Env Vars** | `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`, `TWILIO_FROM_NUMBER` |
| **Config** | `config/services.php` → `services.twilio.*` |
| **Package** | `twilio/sdk` |

### 15.2 `SmsNotificationService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\Members\SmsNotificationService` |
| **File** | `app/Services/Members/SmsNotificationService.php` |
| **Purpose** | Sends Twilio SMS welcome messages to new members |
| **Jobs** | `App\Jobs\SendMemberWelcomeSms`, `App\Jobs\SendSmsNotification` |

---

## 16. Email (Resend)

### 16.1 `ResendApiTransport`

| Aspect | Details |
|---|---|
| **Class** | `App\Mail\Transports\ResendApiTransport` |
| **File** | `app/Mail/Transports/ResendApiTransport.php` |
| **Purpose** | Custom Symfony mail transport for Resend API |
| **Env Vars** | `RESEND_API_KEY`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` |
| **Config** | `config/mail.php` → `mailers.resend`, `mailers.resend-api` |
| **Registration** | Registered in `AppServiceProvider::boot()` |
| **Default mailer** | `resend` |

**Mailable classes** (all in `app/Mail/`):

| Mailable | Purpose |
|---|---|
| `AccountDeletionScheduledMail` | Scheduled account deletion notice |
| `AdminNotificationMail` | Admin alerts |
| `BanNotification` | User banned notification |
| `EventRegistrationMail` | Event registration confirmation |
| `LoyaltyUpdateMail` | Loyalty points change |
| `ManagerWelcomeEmail` | Welcome new manager |
| `MemberWelcomeEmailMail` | Welcome new member |
| `QueuedResetPasswordMail` | Password reset link |
| `ReservationConfirmedMail` | Reservation confirmation |
| `SendOtpCodeMail` | OTP code delivery |
| `SubscriptionActivatedMail` | Subscription activated |
| `SubscriptionNotificationMail` | Subscription notifications |
| `UnbanNotification` | User unbanned notification |

---

## 17. Device Attestation

### 17.1 `DeviceAttestationService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\DeviceAttestationService` |
| **File** | `app/Services/DeviceAttestationService.php` |
| **Purpose** | Verifies device integrity (Play Integrity for Android, App Attest for iOS, dev bypass) |
| **API Routes** | `POST /api/v1/device/register`, `POST /api/v1/device/refresh`, `POST /api/v1/device/link`, `POST /api/v1/device/logout` |
| **API Controller** | `App\Http\Controllers\Api\V1\DeviceRegistrationController` |
| **Env Vars** | `PLAY_INTEGRITY_PROJECT_NUMBER`, `PLAY_INTEGRITY_SERVICE_ACCOUNT_JSON`, `APP_ATTEST_TEAM_ID`, `APP_ATTEST_BUNDLE_ID`, `DEV_INTEGRITY_BYPASS_TOKEN`, `DEVICE_BYPASS`, `MIN_ANDROID_VERSION`, `MIN_IOS_VERSION`, `API_WEB_PLATFORM_ENABLED` |
| **Config** | `config/app.php` → `app.dev_integrity_bypass_token`, `app.device_bypass`, `app.min_app_version.*`, `app.api_web_platform_enabled` |
| **Models** | `App\Models\DeviceAccessToken` |

---

## 18. Analytics & KPIs

### 18.1 `AnalyticsService`

| Aspect | Details |
|---|---|
| **Class** | `App\Services\AnalyticsService` |
| **File** | `app/Services/AnalyticsService.php` |
| **Purpose** | KPI data, revenue trends, member growth, occupancy, subscription distribution |
| **Dashboard** | `App\Livewire\Admin\Analytics\Dashboard` at `/dashboard` |
| **Policy** | `App\Policies\AnalyticsPolicy` |
| **Models** | `App\Models\RevenueSnapshot`, `App\Models\OccupancyHourlyAggregate` |
| **Console Commands** | `App\Console\Commands\AggregateDailyRevenue` (runs daily at 03:00) |

---

## 19. Audit Logging

### 19.1 `AdminAuditLog`

| Aspect | Details |
|---|---|
| **Model** | `App\Models\AdminAuditLog` |
| **Listener** | `App\Listeners\LogAdminAction` — logs on `EventCanceled`, `EventDeleted` |

---

## 20. Third-Party Service Summary

| Service | Package | Env Vars | Config File | Implementation |
|---|---|---|---|---|
| **Konnect** (Payment) | Custom HTTP | `KONNECT_API_KEY`, `KONNECT_API_SECRET`, `KONNECT_SANDBOX`, `KONNECT_WEBHOOK_SECRET` | `config/payment.php` | `KonnectPaymentService` → `KonnectGateway` → `KonnectProvider` |
| **Resend** (Email) | `resend/resend-php`, `symfony/resend-mailer` | `RESEND_API_KEY` | `config/mail.php` | `ResendApiTransport` |
| **Twilio** (SMS) | `twilio/sdk` | `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`, `TWILIO_FROM_NUMBER` | `config/services.php` | `SmsChannel`, `SmsNotificationService` |
| **FCM** (Push) | None (HTTP) | `FCM_SERVER_KEY`, `FCM_PROJECT_ID` | `config/services.php` | `PushNotificationService` |
| **Firebase Admin** | `kreait/laravel-firebase` | `FIREBASE_PROJECT`, `FIREBASE_CREDENTIALS`, `FIREBASE_CREDENTIALS_BASE64`, `FIREBASE_DATABASE_URL`, `FIREBASE_STORAGE_DEFAULT_BUCKET`, `FIREBASE_AUTH_TENANT_ID` | `config/firebase.php` | SDK auto-discovery |
| **Play Integrity** | N/A | `PLAY_INTEGRITY_PROJECT_NUMBER`, `PLAY_INTEGRITY_SERVICE_ACCOUNT_JSON` | `config/services.php` | `DeviceAttestationService` (stub) |
| **App Attest** | N/A | `APP_ATTEST_TEAM_ID`, `APP_ATTEST_BUNDLE_ID` | `config/services.php` | `DeviceAttestationService` (stub) |

---

## 21. Dashboard Livewire Components Index

| URL | Component | File |
|---|---|---|
| `/dashboard` | `Admin\Analytics\Dashboard` | `app/Livewire/Admin/Analytics/Dashboard.php` |
| `/members` | `Admin\Members\MemberTable` | `app/Livewire/Admin/Members/MemberTable.php` |
| `/members` (add flyout) | `Admin\Members\AddMemberFlyout` | `app/Livewire/Admin/Members/AddMemberFlyout.php` |
| `/reservations` | `Admin\Reservations\ReservationManager` | `app/Livewire/Admin/Reservations/ReservationManager.php` |
| `/subscriptions` | `Admin\Subscriptions\SubscriptionTable` | `app/Livewire/Admin/Subscriptions/SubscriptionTable.php` |
| `/subscriptions/expiring` | `Admin\Subscriptions\ExpiringSubscriptionsView` | `app/Livewire/Admin/Subscriptions/ExpiringSubscriptionsView.php` |
| `/activities` | `Admin\Activities\ActivityManager` | `app/Livewire/Admin/Activities/ActivityManager.php` |
| `/activities/{id}/sessions` | `Admin\Activities\ActivitySessionManager` | `app/Livewire/Admin/Activities/ActivitySessionManager.php` |
| `/activities/{id}/slots` | `Admin\Activities\ActivitySlotsManager` | `app/Livewire/Admin/Activities/ActivitySlotsManager.php` |
| `/course-sessions` | `Admin\CourseSessions\CourseSessionManager` | `app/Livewire/Admin/CourseSessions/CourseSessionManager.php` |
| `/admin/courses` | `Admin\Courses\CourseManager` | `app/Livewire/Admin/Courses/CourseManager.php` |
| `/admin/events` | `Admin\Events\EventManager` | `app/Livewire/Admin/Events/EventManager.php` |
| `/admin/events/{id}/participants` | `Admin\Events\EventParticipants` | `app/Livewire/Admin/Events/EventParticipants.php` |
| `/admin/events/{id}/bracket` | `Admin\Events\EventBracketManager` | `app/Livewire/Admin/Events/EventBracketManager.php` |
| `/admin/services` | `Admin\Services\ServiceManager` | `app/Livewire/Admin/Services/ServiceManager.php` |
| `/admin/plans` | `Admin\Plans\PlanTable` | `app/Livewire/Admin/Plans/PlanTable.php` |
| `/admin/managers` | `Admin\Managers\Index` | `app/Livewire/Admin/Managers/Index.php` |
| `/admin/payments/audit` | `Admin\Payments\AuditLogs` | `app/Livewire/Admin/Payments/AuditLogs.php` |
| `/admin/notifications` | `Admin\Notifications\Dashboard` | `app/Livewire/Admin/Notifications/Dashboard.php` |
| `/search` | `Shared\GlobalSearch` | `app/Livewire/Shared/GlobalSearch.php` |
| `/search` (results) | `Admin\Search\SearchResults` | `app/Livewire/Admin/Search/SearchResults.php` |

---

## 22. Console Commands

| Command | Class | Schedule |
|---|---|---|
| `analytics:aggregate-revenue` | `AggregateDailyRevenue` | Daily at 03:00 |
| `app:cleanup-unverified-accounts` | `CleanupUnverifiedAccounts` | Daily |
| `app:process-account-deletions` | `ProcessAccountDeletions` | Hourly |
| `app:cleanup-expired-pending-payments` | `CleanupExpiredPendingPayments` | Every minute |

---

## 23. Event-Listener Map

| Event | Listeners |
|---|---|
| `EventCanceled` | `LogAdminAction`, `HandleEventCancellation` |
| `EventDeleted` | `LogAdminAction` |
| `PaymentPaid` | `ProcessSuccessfulPayment` (triggers subscription/reservation fulfillment) |
