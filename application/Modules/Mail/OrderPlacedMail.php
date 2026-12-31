<?php

namespace Modules\Mail;

use App\Support\EmailDesign;
use App\Support\ShopMail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;

/** To the shop owner: a customer has placed an order. Carries the shop's name, drawn in the platform's mail design. */
class OrderPlacedMail extends Mailable
{
    use Queueable;

    public function __construct(public $order)
    {
        $this->locale(EmailDesign::language());
    }

    public function build()
    {
        $o     = $this->order;
        $digit = fn ($v) => app()->getLocale() === 'bn' ? bangla_digits($v) : (string) $v;
        $tk    = fn ($v) => '৳' . $digit(rtrim(rtrim(number_format((float) $v, 2), '0'), '.'));
        $rows  = [[__('কাস্টমার'), (string) $o->customer_name], [__('মোবাইল'), (string) $o->customer_phone]];
        $extra = [[__('ইমেইল'), $o->customer_email], [__('ঠিকানা'), $o->delivery_address], [__('নোট'), $o->special_notes]];
        foreach ($extra as [$label, $value]) {
            if (filled($value)) {
                $rows[] = [$label, (string) $value];
            }
        }
        foreach ($o->order_items as $item) {
            $rows[] = [$item->product_name, $digit($item->quantity) . ' × ' . $tk($item->unit_price) . ' = ' . $tk($item->total_price)];
        }
        $rows[] = [__('ডেলিভারি চার্জ'), $tk($o->shipping_charge)];
        if ((float) $o->discount_amount > 0) {
            $rows[] = [__('ছাড়'), '−' . $tk($o->discount_amount) . ($o->promo_code_used ? " ({$o->promo_code_used})" : '')];
        }
        $rows[] = [__('সর্বমোট'), $tk($o->total_amount)];

        $shop = tenancy()->get();
        $data = EmailDesign::data([
            'heading' => __('নতুন অর্ডার') . ' ' . $o->order_number,
            'lines'   => [__('আপনার ওয়েবসাইটে নতুন একটি অর্ডার এসেছে। কাস্টমারকে কল করে অর্ডারটি নিশ্চিত করুন।')],
            'rows'    => $rows,
            'actions' => $shop ? [[__('অর্ডার দেখুন'), tenant_url($shop, '/admin#/order/all')]] : [],
        ]);

        return $this->subject(__('নতুন অর্ডার') . ' ' . $o->order_number . ' · ' . $tk($o->total_amount))
            ->view(EmailDesign::view(), ['brand' => ShopMail::name()] + $data)
            ->text('emails.designs.text');
    }
}
