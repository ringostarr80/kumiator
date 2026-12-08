<?php

declare(strict_types=1);

namespace App\Rules;

/**
 * Kein `ValidationRule`-Objekt, weil die Zeichenklasse auch beim Ausgeben gebraucht wird, nicht nur beim Prüfen.
 */
final class DisplayText
{
    /**
     * Steuerzeichen wirkten im Terminal des Admins, in Mails beendete eine Leerzeile den HTML-Block, und Markdown
     * deutete den Rest. NUL kann PostgreSQL nicht speichern. Bidi-Embeddings, -Overrides und -Isolates ordneten den
     * Rest der Zeile um. Marken wie LRM wirken nur wie ein Buchstabe und bleiben erlaubt.
     */
    public const string CONTROL_CHARACTERS = '\p{Cc}\x{202A}-\x{202E}\x{2066}-\x{2069}';

    /**
     * Positiv formuliert, weil `not_regex` ungültiges UTF-8 durchließe.
     */
    public const string RULE = 'regex:/\A[^' . self::CONTROL_CHARACTERS . ']*\z/u';
}
