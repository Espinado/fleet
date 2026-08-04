<?php

namespace App\Livewire\DriverApp;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use App\Models\Driver;
use App\Notifications\DriverLoggedInNotification;

class Login extends Component
{
    public $pin = '';

    public function login()
    {
        $this->validate([
            'pin' => 'required|digits_between:4,6',
        ], [
            'pin.required' => __('app.driver.login.pin_required'),
            'pin.digits_between' => __('app.driver.login.pin_digits'),
        ]);

        $driver = Driver::whereNotNull('login_pin')
            ->where('login_pin', $this->pin)
            ->first();

        if (!$driver || !$driver->user) {
            $this->addError('pin', __('app.driver.login.pin_invalid'));
            return;
        }

        Auth::guard('driver')->login($driver->user);
        request()->session()->regenerate();

        // Пуш получателю (rvr@arguss.lv): водитель вошёл по PIN
        $email = config('notifications.push_recipient_email');
        if ($email) {
            $recipient = \App\Models\User::where('email', $email)->whereHas('pushSubscriptions')->first();
            if ($recipient) {
                $recipient->notify(new DriverLoggedInNotification($driver));
            }
        }

        return redirect('/driver/dashboard');
    }

    public function render()
    {
         return view('driver-app.pages.login')
        ->layout('driver-app.layouts.auth', [
            'title' => __('app.driver.login.page_title')
        ]);
    }
}
