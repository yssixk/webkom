<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

#[Title('Login - ElSkripsi')]
class Login extends Component
{
    #[Validate('required|email')]
    public $email;
    public $password;
    public function login()
    {
        $key = Str::lower($this->email).'|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            session()->flash('error', 'Too many login attempts. Please try again in 1 minute.');
            return;
        }
        $this->validate([
            'email' => 'required|email',
            'password' => 'required|min:8'
        ]);
        
        $credentials = [
            'email' => $this->email,
            'password' => $this->password,
        ];
        
        if (Auth::attempt($credentials)) {
            RateLimiter::clear($key);
            session()->regenerate();
            if (Auth::user()->role == 2) { // Professor
                return redirect()->route('professor.dashboard');
            } else { // Student
                return redirect()->route('student.dashboard');
            }
        }
        
        // Increment failed attempts
        RateLimiter::hit($key, 60);
        
        session()->flash('error', 'Invalid email or password.');
    }
    
    public function render()
    {
        return view('livewire.auth.login');
    }
}
