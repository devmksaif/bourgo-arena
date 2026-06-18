# Language Selection — Full Workflow

## Overview

The application supports **English** (`en`) and **French** (`fr`) with translations managed via a JSON translation file. Language preference is stored **in the session only** (not the database) and is applied globally via middleware on every request.

---

## Architecture

```
User selects language in Settings UI
                │
                ▼
  Livewire Component: Language.php
    │  mount(): reads session('locale')
    │  save(): writes session(['locale' => $locale])
    │          sets app()->setLocale($locale)
    │          dispatches toast
    ▼

  Session (key: 'locale')  ── persists for SESSION_LIFETIME (120min)

                │
                ▼  (on every subsequent request)

  SetLocale Middleware
    │  1. Check session → highest priority
    │  2. Fallback to Accept-Language header
    │  3. Fallback to config('app.locale') = 'en'
    │
    ▼

  app()->setLocale($locale)  →  __('...') resolves in correct language
                                HTML <html lang="fr|en">
```

---

## Entry Points

There are two ways to change the language:

### 1. Settings Page (Primary UI)

| Step | Detail |
|---|---|
| **Navigation** | Sidebar → Profile icon → Settings → "Language" in left nav |
| **Route** | `GET /settings/language` → `route('language.edit')` |
| **Middleware** | `auth`, `verified`, `role:admin,manager` |

### 2. Quick URL Switch (Alternative)

```
GET /lang/{locale}
```

Defined in `routes/web.php:17`:

```php
Route::get('/lang/{locale}', function (string $locale) {
    if (in_array($locale, ['en', 'fr'])) {
        session(['locale' => $locale]);
    }
    return back();
})->name('lang.switch');
```

This route is not wired into any UI element but exists as a quick-access mechanism.

---

## Frontend UI

### Route Registration (`routes/settings.php:18`)

```php
Route::middleware(['auth', 'verified', 'role:admin,manager'])->group(function () {
    Route::livewire('settings/language', Language::class)->name('language.edit');
});
```

### Settings Nav Item (`resources/views/components/settings/layout.blade.php`)

```blade
<flux:navlist.item :href="route('language.edit')" wire:navigate>
    {{ __('Language') }}
</flux:navlist.item>
```

### Language Form View (`resources/views/livewire/settings/language.blade.php`)

```blade
<form wire:submit.prevent="save" class="mt-6 flex flex-col gap-6">
    <flux:radio.group wire:model="locale" variant="segmented">
        <flux:radio value="en" icon="language">{{ __('English') }}</flux:radio>
        <flux:radio value="fr" icon="language">{{ __('French') }}</flux:radio>
    </flux:radio.group>

    <div class="flex items-center justify-end w-full mt-4">
        <flux:button variant="primary" type="submit">{{ __('Save Changes') }}</flux:button>
    </div>
</form>
```

A segmented radio button group from Flux UI with two options — no custom JavaScript or Alpine.js is needed.

---

## Livewire Component (`app/Livewire/Settings/Language.php`)

```php
#[Title('Language Settings')]
class Language extends Component
{
    public string $locale = 'en';

    public function mount(): void
    {
        $this->locale = session('locale', config('app.locale'));
    }

    public function save(): void
    {
        $this->validate([
            'locale' => ['required', Rule::in(['en', 'fr'])],
        ]);

        session(['locale' => $this->locale]);
        app()->setLocale($this->locale);

        $this->dispatch('toast',
            message: __('Language updated successfully.'),
            type: 'success'
        );
    }

    public function render()
    {
        return view('livewire.settings.language');
    }
}
```

**What happens on save:**

1. **Validate** — locale must be `en` or `fr`
2. **Store in session** — `session(['locale' => $this->locale])`
3. **Set app locale immediately** — `app()->setLocale($this->locale)` so the toast message translates correctly
4. **Dispatch toast** — `$this->dispatch('toast', ...)` shows a success notification

---

## SetLocale Middleware (`app/Http/Middleware/SetLocale.php`)

Runs on **every** web and API request:

```php
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supportedLocales = ['en', 'fr'];
        $locale = config('app.locale');

        // 1. Session preference has highest priority
        if (session()->has('locale') && in_array(session('locale'), $supportedLocales)) {
            $locale = session('locale');
        }
        // 2. Fallback to Accept-Language header
        elseif ($request->hasHeader('Accept-Language')) {
            $headerLocale = substr($request->header('Accept-Language'), 0, 2);
            if (in_array($headerLocale, $supportedLocales)) {
                $locale = $headerLocale;
            }
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
```

### Priority Order

| Priority | Source | Set By |
|---|---|---|
| 1 (highest) | `session('locale')` | Language settings page or `/lang/{locale}` route |
| 2 | `Accept-Language` header | Browser/device language (first-time visits, APIs) |
| 3 (fallback) | `config('app.locale')` | `.env` — `APP_LOCALE=en` |

### Registration (`app/Providers/MiddlewareServiceProvider.php`)

```php
protected static function configureWebMiddleware(Middleware $middleware): void
{
    $middleware->web(append: [
        EnsureUserIsNotBanned::class,
        SetLocale::class,
    ]);
}

protected static function configureApiMiddleware(Middleware $middleware): void
{
    $middleware->api(append: [
        ForceJsonResponse::class,
        SetLocale::class,
    ]);
}
```

---

## Translation System

### File Structure

```
lang/
  fr.json        ← French translations (key-value pairs)
```

No `en.json` — English strings are returned as-is by the `__()` helper.

### Example from `lang/fr.json`

```json
{
    "Saved.": "Enregistr\u00e9.",
    "Settings": "Param\u00e8tres",
    "Language": "Langue",
    "Language updated successfully.": "Langue mise \u00e0 jour avec succ\u00e8s.",
    "Log out": "Se D\u00e9connecter",
    "Save Changes": "Enregistrer les modifications"
}
```

### Usage

```blade
{{ __('Language') }}           <!-- resolves to "Langue" when locale is 'fr' -->
{{ __('Save Changes') }}       <!-- resolves to "Enregistrer les modifications" -->
```

```php
$this->dispatch('toast', message: __('Language updated successfully.'), type: 'success');
```

---

## Session Persistence

| Property | Detail |
|---|---|
| **Storage** | Session only (`SESSION_DRIVER=database`) |
| **Session key** | `locale` |
| **Lifetime** | `SESSION_LIFETIME=120` minutes |
| **Database column?** | No — the `User` model has no `locale` column |
| **On logout** | Session cleared → locale resets to `config('app.locale')` = `'en'` |

---

## Full End-to-End Flow

```
1. User navigates to Settings → Language
       │
2. GET /settings/language
       │
3. SetLocale middleware runs:
       ├─ checks session('locale') → not set yet, uses 'en'
       └─ app()->setLocale('en')
       │
4. Language::mount() → $this->locale = session('locale', 'en') = 'en'
       │
5. Form renders with English selected
       │
6. User selects "French" and clicks "Save Changes"
       │
7. Livewire AJAX POST to Language::save()
       ├─ Validates locale = 'fr' ✅
       ├─ session(['locale' => 'fr'])
       ├─ app()->setLocale('fr')
       ├─ __('Language updated successfully.') → "Langue mise à jour avec succès."
       └─ Dispatches toast notification
       │
8. Toast appears in French ✓
       │
9. User navigates to any other page (e.g. Dashboard)
       │
10. SetLocale middleware runs on next request:
        ├─ session('locale') exists = 'fr'
        └─ app()->setLocale('fr')
        │
11. All __('...') calls resolve to French translations
        ├─ HTML: <html lang="fr">
        ├─ Sidebar labels, page headings, buttons
        └─ Everything reflects the chosen language
```

---

## Key Files

| Category | Path |
|---|---|
| **Livewire Component** | `app/Livewire/Settings/Language.php` |
| **Blade View** | `resources/views/livewire/settings/language.blade.php` |
| **Middleware** | `app/Http/Middleware/SetLocale.php` |
| **Middleware Registration** | `app/Providers/MiddlewareServiceProvider.php` |
| **Settings Route** | `routes/settings.php` |
| **Quick Switch Route** | `routes/web.php:17` |
| **Settings Layout** | `resources/views/components/settings/layout.blade.php` |
| **French Translations** | `lang/fr.json` |
| **Config** | `config/app.php` (lines 81-85) |
| **Environment** | `.env` (`APP_LOCALE`, `APP_FALLBACK_LOCALE`) |
