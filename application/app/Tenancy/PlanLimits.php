<?php

namespace App\Tenancy;

/**
 * What the current shop's plan opens (plans.limits JSON): on/off features only.
 * Products, orders, users and storage have no limit on any plan.
 */
class PlanLimits
{
    /** Boolean features: custom_domain, sms_notifications… */
    public static function feature(string $key): bool
    {
        return (bool) (tenant()?->plan?->limits[$key] ?? false);
    }
}
