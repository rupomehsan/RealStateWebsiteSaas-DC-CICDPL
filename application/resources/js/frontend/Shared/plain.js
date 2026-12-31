/**
 * Words of a text that was typed in the panel's text editor, one line per paragraph. The editor stores HTML
 * ("<p>Hello</p>", "<p><br></p>" when left empty), which must not show up as text in the shop.
 * In templates: {{ $plain(x) }} and v-if="$plain(x)"; use v-html only where formatting is wanted.
 * The same rules as app/Support/PlainText.php.
 */
const ENTITIES = { nbsp: " ", lt: "<", gt: ">", quot: '"', apos: "'", amp: "&", rsquo: "’", lsquo: "‘", rdquo: "”", ldquo: "“", ndash: "–", mdash: "—", hellip: "…", bull: "•" };

export function plain(html) {
    return String(html ?? "")
        .replace(/<br\s*\/?>|<\/(p|div|li|tr|h[1-6]|blockquote)>/gi, "\n")
        .replace(/<\/?[a-z][^>]*>/gi, "")
        .replace(/&(#x[0-9a-f]+|#\d+|[a-z]+);/gi, (all, code) => {
            if (code[0] !== "#") return ENTITIES[code.toLowerCase()] ?? all;
            const n = /^#x/i.test(code) ? parseInt(code.slice(2), 16) : Number(code.slice(1));
            return n > 0 && n <= 0x10ffff ? String.fromCodePoint(n) : all;
        })
        .replace(/[ \t\u00a0]+/g, " ")
        .replace(/ ?\n ?/g, "\n")
        .replace(/\n{3,}/g, "\n\n")
        .trim();
}
