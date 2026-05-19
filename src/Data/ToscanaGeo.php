<?php
declare(strict_types=1);

namespace App\Data;

/**
 * Province + comuni Toscana per cascading select registrazione.
 * Inclusi tutti i comuni chiave del distretto tessile/manifatturiero
 * citati nel PRD (Prato, Montemurlo, Empoli, Campi Bisenzio, ecc.).
 */
final class ToscanaGeo
{
    /** @return array<string, list<string>> provincia => [comuni ordinati] */
    public static function provincesComuni(): array
    {
        return [
            'Arezzo' => [
                'Arezzo', 'Bibbiena', 'Castiglion Fiorentino', 'Cortona',
                'Foiano della Chiana', 'Lucignano', 'Montevarchi', 'Poppi',
                'San Giovanni Valdarno', 'Sansepolcro', 'Subbiano', 'Terranuova Bracciolini',
            ],
            'Firenze' => [
                'Bagno a Ripoli', 'Barberino di Mugello', 'Borgo San Lorenzo',
                'Calenzano', 'Campi Bisenzio', 'Cerreto Guidi', 'Certaldo',
                'Empoli', 'Fiesole', 'Figline e Incisa Valdarno',
                'Firenze', 'Fucecchio', 'Greve in Chianti', 'Impruneta',
                'Lastra a Signa', 'Montelupo Fiorentino', 'Montespertoli',
                'Pontassieve', 'Reggello', 'San Casciano in Val di Pesa',
                'Scandicci', 'Sesto Fiorentino', 'Signa', 'Tavarnelle Val di Pesa',
                'Vinci',
            ],
            'Grosseto' => [
                'Castiglione della Pescaia', 'Cinigiano', 'Follonica', 'Gavorrano',
                'Grosseto', 'Manciano', 'Massa Marittima', 'Monte Argentario',
                'Orbetello', 'Pitigliano', 'Roccastrada', 'Scarlino',
            ],
            'Livorno' => [
                'Bibbona', 'Campiglia Marittima', 'Capraia Isola', 'Castagneto Carducci',
                'Cecina', 'Collesalvetti', 'Livorno', 'Piombino',
                'Portoferraio', 'Rosignano Marittimo', 'San Vincenzo', 'Sassetta',
            ],
            'Lucca' => [
                'Altopascio', 'Borgo a Mozzano', 'Camaiore', 'Capannori',
                'Castelnuovo di Garfagnana', 'Forte dei Marmi', 'Lucca',
                'Massarosa', 'Pietrasanta', 'Porcari', 'Seravezza', 'Viareggio',
            ],
            'Massa-Carrara' => [
                'Aulla', 'Carrara', 'Fivizzano', 'Massa', 'Montignoso',
                'Pontremoli', 'Tresana', 'Villafranca in Lunigiana',
            ],
            'Pisa' => [
                'Bientina', 'Calci', 'Calcinaia', 'Capannoli', 'Casciana Terme Lari',
                'Cascina', 'Castelfranco di Sotto', 'Crespina Lorenzana',
                'Montopoli in Val d\'Arno', 'Peccioli', 'Pisa', 'Pomarance',
                'Ponsacco', 'Pontedera', 'San Giuliano Terme', 'San Miniato',
                'Santa Croce sull\'Arno', 'Santa Maria a Monte', 'Vecchiano', 'Volterra',
            ],
            'Pistoia' => [
                'Abetone Cutigliano', 'Agliana', 'Buggiano', 'Lamporecchio',
                'Larciano', 'Marliana', 'Massa e Cozzile', 'Monsummano Terme',
                'Montale', 'Montecatini Terme', 'Pescia', 'Pieve a Nievole',
                'Pistoia', 'Ponte Buggianese', 'Quarrata', 'Sambuca Pistoiese',
                'San Marcello Piteglio', 'Serravalle Pistoiese', 'Uzzano',
            ],
            'Prato' => [
                'Cantagallo', 'Carmignano', 'Montemurlo', 'Poggio a Caiano',
                'Prato', 'Vaiano', 'Vernio',
            ],
            'Siena' => [
                'Asciano', 'Buonconvento', 'Castelnuovo Berardenga', 'Chiusi',
                'Colle di Val d\'Elsa', 'Monteriggioni', 'Montepulciano',
                'Pienza', 'Poggibonsi', 'San Gimignano', 'San Quirico d\'Orcia',
                'Sarteano', 'Siena', 'Sinalunga', 'Sovicille',
            ],
        ];
    }

    /** Lista solo le province. @return list<string> */
    public static function provinces(): array
    {
        return array_keys(self::provincesComuni());
    }

    /** Comuni di una provincia. @return list<string> */
    public static function comuniOf(string $provincia): array
    {
        $map = self::provincesComuni();
        return $map[$provincia] ?? [];
    }

    /** Validazione: provincia conosciuta. */
    public static function isValidProvincia(string $p): bool
    {
        return array_key_exists($p, self::provincesComuni());
    }

    /** Validazione: comune appartiene a quella provincia. */
    public static function isValidComune(string $provincia, string $comune): bool
    {
        return in_array($comune, self::comuniOf($provincia), true);
    }

    /**
     * Deriva area enum DB (prato|empoli|altro) da provincia+comune.
     * Backward compat con schema attuale `area ENUM`.
     */
    public static function deriveArea(string $provincia, string $comune): string
    {
        if ($provincia === 'Prato') return 'prato';
        if ($provincia === 'Firenze' && $comune === 'Empoli') return 'empoli';
        return 'altro';
    }
}
