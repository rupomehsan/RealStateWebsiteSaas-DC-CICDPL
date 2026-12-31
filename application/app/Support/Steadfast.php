<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\SettingManagement\WebsiteSettings\Database\Models\Model as SettingTitle;
use Modules\Management\SettingManagement\WebsiteSettings\Database\Models\SettingValueModel;

/**
 * Steadfast Courier, with the shop's own merchant account. The two keys are kept encrypted in the
 * shop's settings and never leave the server (WebsiteSettings\Controller drops them from its answers).
 * Problems the shop owner can solve are thrown as DomainException with a message for them.
 */
final class Steadfast
{
    public const SECRETS = ['steadfast_api_key', 'steadfast_secret_key'];
    private const URL = 'https://portal.packzy.com/api/v1';

    public static function ready(): bool
    {
        return self::key(self::SECRETS[0]) !== null && self::key(self::SECRETS[1]) !== null;
    }

    /** Last characters of the saved API key, so the owner can recognise it */
    public static function hint(): ?string
    {
        $key = self::key(self::SECRETS[0]);

        return $key ? '••••' . substr($key, -4) : null;
    }

    public static function saveKeys(?string $api, ?string $secret): void
    {
        foreach (array_combine(self::SECRETS, [$api, $secret]) as $title => $value) {
            $row = SettingTitle::firstOrCreate(['title' => $title]);
            SettingValueModel::updateOrCreate(['setting_title_id' => $row->id], ['value' => $value ? Crypt::encryptString($value) : null]);
        }
    }

    /** Current balance; also proves that the keys work. */
    public static function balance(?string $api = null, ?string $secret = null): float
    {
        return (float) (self::call('get', 'get_balance', [], $api, $secret)['current_balance'] ?? 0);
    }

    /** Books the parcel and returns Steadfast's consignment. */
    public static function book(Order $order, float $cod, ?string $note): array
    {
        $phone   = self::phone($order->customer_phone);
        $address = self::address($order);
        if (!$phone) {
            throw new \DomainException(__('কাস্টমারের ফোন নম্বর ঠিক নেই। ০১ দিয়ে শুরু ১১ সংখ্যার নম্বর লাগবে।'));
        }
        if (mb_strlen($address) < 5) {
            throw new \DomainException(__('কাস্টমারের ঠিকানা দেওয়া নেই।'));
        }

        $answer = self::call('post', 'create_order', array_filter([
            'invoice'           => preg_replace('/[^A-Za-z0-9_-]/', '-', $order->order_number ?: 'ORDER-' . $order->id),
            'recipient_name'    => mb_substr($order->customer_name ?: 'Customer', 0, 100),
            'recipient_phone'   => $phone,
            'recipient_address' => mb_substr($address, 0, 250),
            'cod_amount'        => $cod,
            'note'              => mb_substr((string) $note, 0, 400),
        ], fn ($v) => $v !== ''));

        if (empty($answer['consignment']['consignment_id'])) {
            throw new \DomainException(__('Steadfast পার্সেলটা নেয়নি: :reason', ['reason' => self::reason($answer)]));
        }

        return $answer['consignment'];
    }

    public static function status(string $consignment): string
    {
        return (string) (self::call('get', 'status_by_cid/' . rawurlencode($consignment))['delivery_status'] ?? 'unknown');
    }

    /** Reads the parcel's status and moves the order along when the courier has finished with it. */
    public static function refresh(Order $order): void
    {
        $status = self::status($order->courier_consignment_id);
        $change = ['courier_status' => $status, 'courier_checked_at' => now()];

        if ($status === 'delivered' && $order->order_status !== 'delivered') {
            $change += ['order_status' => 'delivered', 'payment_status' => 'completed', 'delivered_date' => now()->toDateString()];
        } elseif ($status === 'cancelled' && !in_array($order->order_status, ['cancelled', 'returned'], true)) {
            $change += ['order_status' => 'returned'];
        }

        $order->update($change);
    }

    /** 01XXXXXXXXX from whatever the customer typed, or null */
    public static function phone(?string $raw): ?string
    {
        $digits = strtr((string) $raw, array_combine(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], range(0, 9)));
        $digits = preg_replace('/^(00)?88(?=01)/', '', preg_replace('/\D/', '', $digits));

        return preg_match('/^01[3-9]\d{8}$/', $digits) ? $digits : null;
    }

    private static function address(Order $order): string
    {
        $address = trim(preg_replace('/\s+/u', ' ', (string) $order->delivery_address));
        foreach (['delivery_village', 'delivery_thana', 'delivery_district'] as $part) {
            $value = trim((string) $order->$part);
            if ($value !== '' && mb_stripos($address, $value) === false) {
                $address .= ($address === '' ? '' : ', ') . $value;
            }
        }

        return $address;
    }

    private static function call(string $method, string $path, array $data = [], ?string $api = null, ?string $secret = null): array
    {
        $api    ??= self::key(self::SECRETS[0]);
        $secret ??= self::key(self::SECRETS[1]);
        if (!$api || !$secret) {
            throw new \DomainException(__('আগে Site settings → Courier-এ Steadfast-এর API Key আর Secret Key দিন।'));
        }

        try {
            $response = Http::withHeaders(['Api-Key' => $api, 'Secret-Key' => $secret])->acceptJson()->asJson()
                ->connectTimeout(8)->timeout(20)->$method(self::URL . '/' . $path, $data);
        } catch (ConnectionException) {
            throw new \DomainException(__('Steadfast-এর সাথে যোগাযোগ করা যায়নি। একটু পর আবার চেষ্টা করুন।'));
        }

        if (in_array($response->status(), [401, 403], true)) {
            throw new \DomainException(__('Steadfast-এর API Key বা Secret Key ঠিক নেই।'));
        }
        if ($response->status() === 429) {
            throw new \DomainException(__('Steadfast এখন আর অনুরোধ নিচ্ছে না। কিছুক্ষণ পর আবার চেষ্টা করুন।'));
        }
        $body = $response->json();
        if (!is_array($body) || $response->failed() || (int) ($body['status'] ?? 200) !== 200) {
            throw new \DomainException(__('Steadfast জানিয়েছে: :reason', ['reason' => self::reason($body)]));
        }

        return $body;
    }

    private static function reason(mixed $body): string
    {
        $errors = is_array($body) ? collect($body['errors'] ?? [])->flatten()->filter(fn ($e) => is_string($e))->join(' ') : '';

        return mb_substr(strip_tags($errors ?: (is_array($body) && is_string($body['message'] ?? null) ? $body['message'] : __('অজানা সমস্যা'))), 0, 300);
    }

    private static function key(string $title): ?string
    {
        $value = get_website_setting($title);
        try {
            return $value ? Crypt::decryptString($value) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
