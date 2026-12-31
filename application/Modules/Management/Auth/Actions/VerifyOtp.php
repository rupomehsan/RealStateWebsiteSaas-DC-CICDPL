<?php

namespace Modules\Management\Auth\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class VerifyOtp
{
    public static function execute(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:150', 'code' => 'required|digits:6']);

        // Counted per address, not per visitor: many machines together get no more tries
        if (RateLimiter::tooManyAttempts(self::triesKey($data['email']), PasswordCode::TRIES)) {
            return messageResponse('Too many wrong codes. Ask for a new one.', [], 429, 'error');
        }
        if (!PasswordCode::matches($data['email'], $data['code'], false)) {
            RateLimiter::hit(self::triesKey($data['email']), PasswordCode::MINUTES * 60);

            return messageResponse('Invalid OTP', [], 400, 'error');
        }

        $token = Str::random(64);
        PasswordCode::store($data['email'], $token, true);

        return messageResponse('Your OTP successfully matched', ['token' => $token]);
    }

    public static function triesKey(string $email): string
    {
        return 'password-code|' . tenant()->id . '|' . Str::lower($email);
    }
}
