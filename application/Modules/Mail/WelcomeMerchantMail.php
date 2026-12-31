<?php

namespace Modules\Mail;

use App\Support\EmailDesign;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;

/** Sent once, when a new shop is ready: its addresses and the owner's login. */
class WelcomeMerchantMail extends Mailable
{
    use Queueable, UsesDesign;

    /** @param ?string $password null: the mail does not show it */
    public function __construct(public Tenant $tenant, protected ?string $password = null)
    {
        $this->locale(EmailDesign::language());
    }

    public function build()
    {
        return $this->designed(__('আপনার ওয়েবসাইট তৈরি হয়েছে: :shop', ['shop' => $this->tenant->name]), self::blocks([
            'name'      => $this->tenant->name,
            'plan'      => $this->tenant->plan?->name,
            'shopUrl'   => tenant_url($this->tenant, '/'),
            'adminUrl'  => tenant_url($this->tenant, '/login'),
            'email'     => $this->tenant->owner_email,
            'password'  => $this->password,
            'trialEnds' => $this->tenant->status === 'trialing' ? $this->tenant->trial_ends_at : null,
            'ownDomain' => $this->tenant->domains()->whereNull('verified_at')->value('domain'),
            'domainUrl' => tenant_url($this->tenant, '/admin#/domains'),
        ]));
    }

    public static function blocks(array $d): array
    {
        $after = [];
        if ($d['trialEnds'] ?? null) {
            $after[] = __('আপনার ফ্রি ট্রায়াল চলবে :date পর্যন্ত।', ['date' => $d['trialEnds']->format('d M Y')]);
        }
        if ($d['ownDomain'] ?? null) {
            $after[] = __('আপনার ডোমেইন :domain যুক্ত করতে কয়েকটি DNS রেকর্ড বসাতে হবে। কী বসাবেন তা এখানে দেওয়া আছে: :url', ['domain' => $d['ownDomain'], 'url' => $d['domainUrl']]);
        }
        $after[] = $d['password']
            ? __('নিরাপত্তার জন্য প্রথমবার লগইন করে পাসওয়ার্ড বদলে নিন, আর এই ইমেইল কাউকে পাঠাবেন না।')
            : __('পাসওয়ার্ড ভুলে গেলে লগইন পেজ থেকে নতুন পাসওয়ার্ড নিতে পারবেন।');

        return [
            'heading' => __('স্বাগতম! :shop তৈরি হয়েছে 🎉', ['shop' => $d['name']]),
            'lines'   => [__('আপনার ওয়েবসাইট চালু হয়ে গেছে। নিচের তথ্য দিয়ে অ্যাডমিন প্যানেলে ঢুকে প্রপার্টি যোগ করুন।')],
            'rows'    => array_values(array_filter([
                [__('ওয়েবসাইটের ঠিকানা'), $d['shopUrl']],
                [__('অ্যাডমিন লগইন'), $d['adminUrl']],
                [__('ইমেইল'), $d['email']],
                [__('পাসওয়ার্ড'), $d['password'] ?: __('ওয়েবসাইট খোলার সময় যেটি দিয়েছিলেন')],
                $d['plan'] ? [__('প্ল্যান'), $d['plan']] : null,
            ])),
            'actions' => [[__('অ্যাডমিন প্যানেল খুলুন'), $d['adminUrl']]],
            'after'   => $after,
        ];
    }
}
