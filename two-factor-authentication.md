# Two-Factor Authentication (2FA) — Dashboard Full Workflow

## Overview

The dashboard uses **TOTP (Time-based One-Time Password)** two-factor authentication via **Laravel Fortify**. Users generate a secret key, link it to an authenticator app (Google Authenticator, Authy, etc.), and provide a 6-digit code at login. Recovery codes are available as a fallback.

---

## Packages Used

| Package | Version | Purpose |
|---|---|---|
| `laravel/fortify` | `^1.34` | Backend 2FA setup, challenge, recovery codes, and rate limiting |
| `livewire/livewire` | `^4` | Reactive UI for enabling/disabling 2FA and the challenge form |
| `fluxui/flux` | `^2` | UI components: `<flux:otp>`, modals, buttons, inputs |
| `pragmarx/google2fa-laravel` | *(Fortify dependency)* | TOTP secret generation & QR code rendering |
| `bacon/bacon-qr-code` | *(Fortify dependency)* | QR code SVG generation |

---

## Architecture

```
                    Dashboard UI (Settings → Security)
                                │
                                ▼
      Livewire: Settings\Security  (enable / disable / confirm)
                                │
                                ▼
     ┌───────────────────────────────────────────┐
     │       Laravel Fortify Actions             │
     │                                           │
     │  EnableTwoFactorAuthentication            │
     │  ConfirmTwoFactorAuthentication           │
     │  DisableTwoFactorAuthentication           │
     │  GenerateNewRecoveryCodes                 │
     └───────────────────────────────────────────┘
                                │
                                ▼
                  ┌─────────────────────┐
                  │     users table     │
                  │                     │
                  │ two_factor_secret   │ ← encrypted TOTP secret
                  │ two_factor_recovery │ ← encrypted recovery codes
                  │ two_factor_confirmed│ ← confirmation timestamp
                  └─────────────────────┘

  (At login, after password verification:)

    POST /login ──→ password check ✓
                          │
                          ▼
            two_factor_challenge view
                          │
                          ▼
              User enters 6-digit TOTP code
                          │
                          ▼
            Fortify validates against secret
                          │
                          ▼
                    Redirect to /admin
```

---

## Configuration

### `config/fortify.php`

```php
'features' => [
    Features::resetPasswords(),
    Features::emailVerification(),
    Features::twoFactorAuthentication([
        'confirm' => true,        // Require code confirmation at setup
        'confirmPassword' => true, // Require password to manage 2FA
    ]),
],
```

### Rate Limiting (`FortifyServiceProvider.php`)

```php
RateLimiter::for('two-factor', function (Request $request) {
    return Limit::perMinute(5)->by($request->session()->get('login.id'));
});
```

Max **5 attempts per minute** for the 2FA challenge page.

---

## Database Schema

2FA data is stored on the `users` table (managed by Fortify's migration):

| Column | Type | Purpose |
|---|---|---|
| `two_factor_secret` | `text` | Encrypted TOTP secret key |
| `two_factor_recovery_codes` | `text` | Encrypted JSON array of recovery codes |
| `two_factor_confirmed_at` | `timestamp` | When the user confirmed 2FA setup |

All fields are encrypted at rest by Fortify.

---

## Enabling 2FA — Full Flow

### Step 1: Navigate to Security Settings

```
Sidebar → Profile icon → Settings → "Security" in left nav
Route: GET /settings/security → route('security.edit')
```

The `Security` Livewire component mounts and checks:
- `canManageTwoFactor` — whether the feature is enabled in config
- `twoFactorEnabled` — whether the user already has 2FA active
- `requiresConfirmation` — whether `confirm` option is enabled (it is)

If Fortify requires confirmation but no `two_factor_confirmed_at` is set, it cleans up stale data:
```php
if (Fortify::confirmsTwoFactorAuthentication() && is_null(auth()->user()->two_factor_confirmed_at)) {
    $disableTwoFactorAuthentication(auth()->user());
}
```

### Step 2: Click "Enable 2FA"

```
Blade: <flux:button wire:click="enable"> → Enable 2FA</flux:button>
```

Triggers the Livewire action:

```php
public function enable(EnableTwoFactorAuthentication $enableTwoFactorAuthentication): void
{
    $enableTwoFactorAuthentication(auth()->user());  // Fortify action

    $this->loadSetupData();  // QR code + manual key

    $this->showModal = true;  // Opens setup modal
}
```

### Step 3: View QR Code & Setup Key

Fortify's `EnableTwoFactorAuthentication` action:
1. Generates a TOTP secret via `PragmaRX\Google2FA`
2. Encrypts and stores it in `users.two_factor_secret`
3. Generates recovery codes (encrypted in `users.two_factor_recovery_codes`)

The Livewire component decrypts and loads:

```php
private function loadSetupData(): void
{
    $user = auth()->user();

    $this->qrCodeSvg = $user->twoFactorQrCodeSvg();
    $this->manualSetupKey = decrypt($user->two_factor_secret);
}
```

The modal shows:
- **QR code** — rendered inline as SVG, with dark mode inversion
- **Manual setup key** — an alphanumeric string with a copy-to-clipboard button (Alpine.js)

### Step 4: Confirm with Authenticator Code (Confirmation Step)

The user enters the 6-digit code from their authenticator app into a `<flux:otp>` component and clicks "Confirm":

```php
public function confirmTwoFactor(ConfirmTwoFactorAuthentication $confirmTwoFactorAuthentication): void
{
    $this->validate();  // required|string|size:6

    $confirmTwoFactorAuthentication(auth()->user(), $this->code);

    $this->closeModal();

    $this->twoFactorEnabled = true;
}
```

Fortify's `ConfirmTwoFactorAuthentication` action:
1. Decrypts the stored secret
2. Verifies the provided code using `Google2FA::verifyKey()`
3. On success: sets `two_factor_confirmed_at = now()`

### Step 5: 2FA Enabled

On the Security page, the UI switches to show:
- A "Disable 2FA" button (danger variant)
- The **Recovery Codes** section (click "View recovery codes" to reveal, toggle visibility with Alpine.js)

---

## Recovery Codes

### Component: `app/Livewire/Settings/TwoFactor/RecoveryCodes.php`

```php
class RecoveryCodes extends Component
{
    public array $recoveryCodes = [];

    public function mount(): void
    {
        $this->loadRecoveryCodes();  // Decrypt from user record
    }

    public function regenerateRecoveryCodes(GenerateNewRecoveryCodes $generateNewRecoveryCodes): void
    {
        $generateNewRecoveryCodes(auth()->user());

        $this->loadRecoveryCodes();
    }

    private function loadRecoveryCodes(): void
    {
        $user = auth()->user();

        if ($user->hasEnabledTwoFactorAuthentication() && $user->two_factor_recovery_codes) {
            $this->recoveryCodes = json_decode(decrypt($user->two_factor_recovery_codes), true);
        }
    }
}
```

- Each recovery code can be used **once**
- After use, Fortify removes it from the encrypted list
- Users can regenerate codes at any time (old codes are invalidated)

---

## Login Challenge Flow

### Step 1: Password Verification

User submits `POST /login`. Fortify's `authenticateUsing` callback (in `FortifyServiceProvider.php`) checks credentials.

### Step 2: 2FA Challenge Redirect

If the user has 2FA enabled (`two_factor_confirmed_at` is set), Fortify redirects to the challenge view instead of the dashboard.

### Step 3: Two-Factor Challenge View

`resources/views/livewire/auth/two-factor-challenge.blade.php`

```blade
<form method="POST" action="{{ route('two-factor.login.store') }}">

    <!-- TOTP code input -->
    <flux:otp x-model="code" length="6" name="code" />

    <!-- Recovery code input (toggled via Alpine.js) -->
    <flux:input type="text" name="recovery_code" x-ref="recovery_code" />

    <flux:button type="submit">{{ __('Continue') }}</flux:button>

    <!-- Toggle between code and recovery -->
    <span @click="toggleInput()">{{ __('login using a recovery code') }}</span>

</form>
```

Two modes, toggled via Alpine.js (`x-data` with `showRecoveryInput`):
- **Authentication code**: A `<flux:otp>` component for the 6-digit TOTP code
- **Recovery code**: A text input for emergency recovery codes

### Step 4: Fortify Verification

- **TOTP code**: Verified against the encrypted `two_factor_secret` using `Google2FA::verifyKey()`
- **Recovery code**: Checked against the encrypted `two_factor_recovery_codes` list; if matched, the code is removed (single-use)

### Step 5: Rate Limiting

If 5 failed attempts within a minute (keyed by `session('login.id')`), the user is locked out for 1 minute.

### Step 6: Redirect

On success → redirect to `/admin` (`Fortify::home`).

---

## Disabling 2FA

```php
public function disable(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
{
    $disableTwoFactorAuthentication(auth()->user());

    $this->twoFactorEnabled = false;
}
```

Fortify's action clears `two_factor_secret`, `two_factor_recovery_codes`, and `two_factor_confirmed_at` on the user record. The user must also provide their current password (`confirmPassword: true` in config).

---

## Route Protection

### Settings Route (`routes/settings.php`)

```php
Route::livewire('settings/security', Security::class)
    ->middleware(when(
        Features::canManageTwoFactorAuthentication()
        && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
        ['password.confirm'],
        [],
    ))
    ->name('security.edit');
```

If `confirmPassword` is enabled, the user must re-enter their password before accessing the security settings page.

---

## Key Files

| Category | Path |
|---|---|
| **Fortify Config** | `config/fortify.php` |
| **Fortify Service Provider** | `app/Providers/FortifyServiceProvider.php` |
| **Security Component** | `app/Livewire/Settings/Security.php` |
| **Security View** | `resources/views/livewire/settings/security.blade.php` |
| **Recovery Codes Component** | `app/Livewire/Settings/TwoFactor/RecoveryCodes.php` |
| **Recovery Codes View** | `resources/views/livewire/settings/two-factor/recovery-codes.blade.php` |
| **Challenge View** | `resources/views/livewire/auth/two-factor-challenge.blade.php` |
| **Settings Route** | `routes/settings.php` |

## Key Packages

| Package | File |
|---|---|
| `laravel/fortify` | `composer.json` |
| `livewire/livewire` | `composer.json` |
| `fluxui/flux` | `composer.json` |
