<?php

namespace Modules\Mail;

use App\Support\EmailDesign;
use App\Support\SiteContent;

/** A mail from the platform itself, drawn in the design chosen under Admin → Settings. */
trait UsesDesign
{
    protected function designed(string $subject, array $blocks): static
    {
        return $this->from(config('mail.from.address'), SiteContent::name())
            ->subject($subject)
            ->view(EmailDesign::view(), EmailDesign::data($blocks))
            ->text('emails.designs.text');
    }
}
