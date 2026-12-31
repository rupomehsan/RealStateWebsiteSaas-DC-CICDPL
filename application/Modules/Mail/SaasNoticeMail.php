<?php

namespace Modules\Mail;

use App\Support\EmailDesign;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;

/**
 * Generic short notice to a merchant (trial ending, payment due, payment
 * received, shop suspended…).
 */
class SaasNoticeMail extends Mailable
{
    use Queueable, UsesDesign;

    /**
     * Texts: ['Bangla text with :name', ['name' => …]] is translated when the mail is made, a plain string stays as it is.
     *
     * @param array<int, array{0: string|array, 1: string|array}> $rows label and value
     */
    public function __construct(public string|array $heading, public string|array $body, public ?string $actionUrl = null, public string|array|null $actionText = null, public array $rows = [])
    {
        $this->locale(EmailDesign::language());
    }

    public function build()
    {
        $t = fn ($text) => $text === null ? null : EmailDesign::text($text);

        return $this->designed($t($this->heading), self::blocks($t($this->heading), $t($this->body), $this->actionUrl, $t($this->actionText),
            array_map(fn ($row) => array_map($t, $row), $this->rows)));
    }

    public static function blocks(string $heading, string $body, ?string $url = null, ?string $action = null, array $rows = []): array
    {
        return [
            'heading' => $heading,
            'lines'   => preg_split('/\R/u', $body, -1, PREG_SPLIT_NO_EMPTY),
            'rows'    => $rows,
            'actions' => $url ? [[$action ?? __('খুলুন'), $url]] : [],
        ];
    }
}
