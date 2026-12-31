<?php

namespace Modules\Management\Auth\Actions;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The three steps of "forgot password" on a shop's admin login, kept in otp_codes:
 *   1. SendOtp        a 6-digit code goes to the mailbox, never into an answer
 *   2. VerifyOtp      the right code is swapped for a one-time token
 *   3. ResetPassword  only that token may set a new password
 * The table holds hashes only.
 */
class PasswordCode
{
    public const MINUTES = 10;
    public const TRIES   = 5;

    /** The rows of this e-mail in this shop; other shops' rows and the signup codes are never in it. */
    public static function rows(string $email): Builder
    {
        return DB::table('otp_codes')->where('tenant_id', tenant()->id)->where('email', $email)->where('type', 'reset');
    }

    public static function store(string $email, string $secret, bool $verified): void
    {
        self::rows($email)->delete();
        DB::table('otp_codes')->insert([
            'tenant_id' => tenant()->id, 'email' => $email, 'type' => 'reset', 'otp' => self::hash($secret), 'verify_status' => $verified,
            'validate_till' => now()->addMinutes(self::MINUTES), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public static function matches(string $email, string $secret, bool $verified): bool
    {
        $row = self::rows($email)->where('verify_status', $verified)->where('validate_till', '>=', now())->first();

        return $row && hash_equals($row->otp, self::hash($secret));
    }

    private static function hash(string $secret): string
    {
        return hash_hmac('sha256', $secret, config('app.key'));
    }
}
