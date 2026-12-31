<?php

namespace Modules\Management\PromoCodeManagement\PromoCode\Services;

/** Somebody else took the last use of the code while this order was being placed */
class PromoUsedUp extends \RuntimeException
{
}
