<?php

namespace App\Support;

/** Long texts are typed in the panel's text editor, which stores HTML ("<p>Hello</p>", and "<p><br></p>" for an empty box). */
final class PlainText
{
    /** The words of an editor value, one line per paragraph. The same rules as frontend/Shared/plain.js. */
    public static function of(?string $html): string
    {
        $text = preg_replace('~<br\s*/?>|</(p|div|li|tr|h[1-6]|blockquote)>~i', "\n", (string) $html);
        $text = html_entity_decode(preg_replace('~</?[a-z][^>]*>~i', '', $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace(['~[ \t\x{00A0}]+~u', '~ ?\n ?~', '~\n{3,}~'], [' ', "\n", "\n\n"], $text);

        return trim((string) $text);
    }

    /** The same on one line (page descriptions, short texts on cards). */
    public static function line(?string $html): string
    {
        return trim(preg_replace('~\s+~u', ' ', self::of($html)));
    }

    /** True for what the editor leaves behind in an empty box. Pictures, videos and tables count as content. */
    public static function isBlankHtml(mixed $value): bool
    {
        return is_string($value) && strlen($value) < 2000 && str_contains($value, '<')
            && preg_match('~^(\s|&nbsp;|\x{00A0}|</?(p|br|div|span|b|i|u|strong|em|font)(\s[^>]*)?/?>)*$~iu', $value) === 1;
    }
}
