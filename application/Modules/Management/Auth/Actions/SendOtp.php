<?php

namespace Modules\Management\Auth\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Mail\OTPSendMail;
use Modules\Management\UserManagement\User\Database\Models\Model as User;

class SendOtp
{
    public static function execute(Request $request)
    {
        $email = $request->validate(['email' => 'required|email|max:150'])['email'];
        $user  = User::where('status', 'active')->where('email', $email)->first();

        if ($user) {
            $code = (string) random_int(100000, 999999);
            PasswordCode::store($email, $code, false);
            RateLimiter::clear(VerifyOtp::triesKey($email));

            try {
                Mail::to($user->email)->send(new OTPSendMail($code, platform: true, reset: true));
            } catch (\Throwable $e) {
                report($e);

                return messageResponse('The e-mail could not be sent. Try again later.', [], 503, 'error');
            }
        }

        // The same answer for an unknown address: nobody can find out who works here
        return messageResponse('If this e-mail belongs to this shop, a code has been sent.', ['email' => $email]);
    }
}
