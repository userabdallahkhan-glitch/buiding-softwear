<?php

namespace App\Livewire;

use App\Enums\Locale;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class LanguageSwitcher extends Component
{
    public string $currentLocale = 'en';

    public function mount(): void
    {
        $this->currentLocale = App::getLocale();
    }

    public function switchLocale(string $locale): mixed
    {
        if (Locale::tryFrom($locale) === null) {
            return null;
        }

        session(['locale' => $locale]);

        if (Auth::check()) {
            Auth::user()->update(['locale' => $locale]);
        }

        App::setLocale($locale);
        $this->currentLocale = $locale;

        return $this->redirect(request()->header('Referer', route('dashboard')), navigate: true);
    }

    public function render()
    {
        return view('livewire.language-switcher', [
            'locales' => Locale::cases(),
        ]);
    }
}
