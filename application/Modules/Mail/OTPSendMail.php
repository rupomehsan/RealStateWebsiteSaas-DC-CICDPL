<?php

namespace Modules\Mail;

use App\Support\EmailDesign;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OTPSendMail extends Mailable
{
    use Queueable, SerializesModels, UsesDesign;

    public $otp;

    /**
     * @param bool $platform sent by the platform (signup, a shop admin's password): uses the platform's design
     * @param bool $reset    the code is for a new password, not for a signup
     */
    public function __construct($otp, protected bool $platform = false, protected bool $reset = false)
    {
        $this->otp = $otp;
        if ($platform) {
            $this->locale(EmailDesign::language());
        }
    }

    public function build()
    {
        if ($this->platform) {
            return $this->designed(__('আপনার যাচাই কোড: :code', ['code' => $this->otp]), self::blocks((string) $this->otp, $this->reset));
        }

        return $this->view('emails.otp-mail')
                    ->with(['otp' => $this->otp])
                    ->subject('Your OTP Code');
    }

    public static function blocks(string $otp, bool $reset = false): array
    {
        return [
            'heading' => __('আপনার যাচাই কোড'),
            'lines'   => [$reset ? __('আপনার ওয়েবসাইটের অ্যাডমিন পাসওয়ার্ড বদলাতে এই কোডটি দিন। কোডটি ১০ মিনিট কাজ করবে।') : __('ওয়েবসাইট খোলা শেষ করতে signup পেজে এই কোডটি দিন।')],
            'code'    => $otp,
            'after'   => [__('কোডটি আপনি না চেয়ে থাকলে এই ইমেইল বাদ দিন। কোডটি কাউকে বলবেন না।')],
        ];
    }
}
