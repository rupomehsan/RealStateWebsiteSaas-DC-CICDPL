<?php

namespace App\Support;

use Illuminate\Http\Request;
use Modules\Management\EstateManagement\Inquiry\Database\Models\Model as Inquiry;

/** Small rules shared by the real estate modules (Modules/Management/EstateManagement) and the website. */
final class Estate
{
    public const CLOSED = ['sold', 'rented'];     // no longer on offer, still shown as done work

    /** A stored gallery (JSON text) as a list of paths. */
    public static function pictures(mixed $gallery): array
    {
        $list = is_array($gallery) ? $gallery : json_decode((string) $gallery, true);

        return array_values(array_filter((array) $list, fn ($path) => is_string($path) && $path !== ''));
    }

    /**
     * What a form says about its gallery: the saved pictures it kept (only ones that were really there) and the new files.
     * Null when the form has no gallery box, so nothing changes.
     */
    public static function galleryFrom(Request $request, string $folder, mixed $old = null): ?string
    {
        if (!$request->hasFile('gallery') && !$request->has('gallery_present')) {
            return null;
        }
        $kept = array_values(array_intersect(self::pictures($old), (array) $request->input('gallery_kept', [])));
        foreach (array_slice((array) $request->file('gallery', []), 0, 30) as $file) {
            $kept[] = uploader($file, $folder);
        }

        return json_encode($kept);
    }

    /** "One per line" boxes come from the text editor as HTML. @return string[] */
    public static function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", PlainText::of($text)))));
    }

    /** Address of an embedded map or a map link, or null. Accepts a whole <iframe …> code. */
    public static function link(?string $text): ?string
    {
        $text = trim(html_entity_decode((string) $text));
        $link = preg_match('~<iframe[^>]+src=["\']([^"\']+)~i', $text, $m) ? $m[1] : trim(strip_tags($text));

        return preg_match('~^https?://\S+$~i', $link) ? $link : null;
    }

    /** Someone wrote from the website: keep it as a new lead and ring the bell. */
    public static function newLead(array $data): Inquiry
    {
        $lead = Inquiry::create($data + ['lead_stage' => 'new', 'status' => 'active']);
        AdminBell::ring(tenancy()->id(), AdminBell::INQUIRY, $lead->slug, $lead->name . ' · ' . mb_substr((string) ($lead->message ?: $lead->phone), 0, 120));

        return $lead;
    }
}
