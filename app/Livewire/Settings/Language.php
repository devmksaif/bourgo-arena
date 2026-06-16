<?php

namespace App\Livewire\Settings;

use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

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

        $this->dispatch('toast', message: __('Language updated successfully.'), type: 'success');
    }

    public function render()
    {
        return view('livewire.settings.language');
    }
}
