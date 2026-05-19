<?php
declare(strict_types=1);

namespace App\Data;

/**
 * Dataset demo per popolare /materiali quando DB e' vuoto o irraggiungibile.
 */
final class SampleMaterials
{
    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return [
            [
                'id'             => 'sample-1',
                'titolo'         => 'Ritagli denim selvedge — assortiti',
                'categoria'      => 'denim',
                'quantita_kg'    => 250,
                'unita'          => 'kg',
                'area'           => 'prato',
                'colore'         => 'indaco',
                'composizione'   => '98% cotone, 2% elastan',
                'descrizione'    => 'Sfridi taglio jeans premium, fasce 8-15 cm, puliti e selezionati per lotti.',
                'ragione_sociale'=> 'Bluetex Industries S.p.A.',
                'email_pubblica' => 'commerciale@bluetex.it',
                'telefono_pubblico' => '+39 0574 123456',
                'prezzo'         => 480,
                'thumb'          => null,
                'approved_at'    => '2026-04-12 09:00:00',
                'is_sample'      => true,
            ],
            [
                'id'             => 'sample-2',
                'titolo'         => 'Filati misti lana riciclata',
                'categoria'      => 'filati',
                'quantita_kg'    => 120,
                'unita'          => 'kg',
                'area'           => 'prato',
                'colore'         => 'grigio melange',
                'composizione'   => '70% lana riciclata, 30% poliestere',
                'descrizione'    => 'Bobine industriali Nm 2/30. Ottimo per maglieria di seconda generazione.',
                'ragione_sociale'=> 'Filatura Bisenzio SRL',
                'email_pubblica' => 'vendite@filaturabisenzio.it',
                'telefono_pubblico' => '+39 0574 654321',
                'prezzo'         => 360,
                'thumb'          => null,
                'approved_at'    => '2026-04-15 14:30:00',
                'is_sample'      => true,
            ],
            [
                'id'             => 'sample-3',
                'titolo'         => 'Tessuti invenduti — collezione FW24',
                'categoria'      => 'tessuti',
                'quantita_kg'    => 480,
                'unita'          => 'kg',
                'area'           => 'empoli',
                'colore'         => 'misto (carta da zucchero, ruggine, oliva)',
                'composizione'   => '60% lana, 30% viscosa, 10% poliammide',
                'descrizione'    => 'Pezze sane in rotolo (8-15 m cadauno). Cappotti e giacche.',
                'ragione_sociale'=> 'Toscana Textiles Group S.p.A.',
                'email_pubblica' => 'stock@toscanatextiles.it',
                'telefono_pubblico' => '+39 0571 887700',
                'prezzo'         => 1450,
                'thumb'          => null,
                'approved_at'    => '2026-04-18 10:15:00',
                'is_sample'      => true,
            ],
            [
                'id'             => 'sample-4',
                'titolo'         => 'Sfridi cotone organico — bianco grezzo',
                'categoria'      => 'ritagli',
                'quantita_kg'    => 95,
                'unita'          => 'kg',
                'area'           => 'prato',
                'colore'         => 'bianco grezzo',
                'composizione'   => '100% cotone organico certificato GOTS',
                'descrizione'    => 'Sfridi confezione magliette, dimensioni 10-30 cm. Adatti a feltro, imbottiture.',
                'ragione_sociale'=> 'Confezioni Etiche Prato SRL',
                'email_pubblica' => 'info@confezionietiche.it',
                'telefono_pubblico' => '+39 0574 999888',
                'prezzo'         => 190,
                'thumb'          => null,
                'approved_at'    => '2026-04-22 08:45:00',
                'is_sample'      => true,
            ],
            [
                'id'             => 'sample-5',
                'titolo'         => 'Surplus T-shirt nere',
                'categoria'      => 'surplus',
                'quantita_kg'    => 320,
                'unita'          => 'pezzi',
                'area'           => 'empoli',
                'colore'         => 'nero',
                'composizione'   => '95% cotone, 5% elastan',
                'descrizione'    => 'Magliette stock invenduto taglie S-XXL. Etichette intatte, mai indossate.',
                'ragione_sociale'=> 'Empoli Knit Co. S.r.l.',
                'email_pubblica' => 'stock@empoliknit.it',
                'telefono_pubblico' => '+39 0571 220033',
                'prezzo'         => 880,
                'thumb'          => null,
                'approved_at'    => '2026-04-25 16:20:00',
                'is_sample'      => true,
            ],
            [
                'id'             => 'sample-6',
                'titolo'         => 'Cascami lana cardata',
                'categoria'      => 'altro',
                'quantita_kg'    => 180,
                'unita'          => 'kg',
                'area'           => 'prato',
                'colore'         => 'marrone naturale',
                'composizione'   => '100% lana vergine cardata',
                'descrizione'    => 'Residui processo cardatura. Materia prima secondaria per pressofeltri e isolanti.',
                'ragione_sociale'=> 'Cardatura Toscana S.p.A.',
                'email_pubblica' => 'vendite@cardaturatoscana.it',
                'telefono_pubblico' => '+39 0574 445566',
                'prezzo'         => 540,
                'thumb'          => null,
                'approved_at'    => '2026-04-28 11:00:00',
                'is_sample'      => true,
            ],
            [
                'id'             => 'sample-7',
                'titolo'         => 'Filati poliestere riciclato (rPET)',
                'categoria'      => 'filati',
                'quantita_kg'    => 410,
                'unita'          => 'kg',
                'area'           => 'prato',
                'colore'         => 'multicolore',
                'composizione'   => '100% rPET (bottiglie riciclate)',
                'descrizione'    => 'Cono 2 kg cadauno. Tonalita\' assortite. Adatto a tessitura tecnica e outdoor.',
                'ragione_sociale'=> 'Greenfil Pratesi S.r.l.',
                'email_pubblica' => 'b2b@greenfil.it',
                'telefono_pubblico' => '+39 0574 778899',
                'prezzo'         => 1230,
                'thumb'          => null,
                'approved_at'    => '2026-05-02 09:30:00',
                'is_sample'      => true,
            ],
            [
                'id'             => 'sample-8',
                'titolo'         => 'Tessuto seta — stock estero',
                'categoria'      => 'tessuti',
                'quantita_kg'    => 60,
                'unita'          => 'metri',
                'area'           => 'empoli',
                'colore'         => 'azzurro polvere',
                'composizione'   => '100% seta naturale',
                'descrizione'    => 'Stoffa per accessori e fasce decorative. Mai utilizzata, deposito climatizzato.',
                'ragione_sociale'=> 'Empoli Silk Studio S.r.l.',
                'email_pubblica' => 'orders@empolisilk.it',
                'telefono_pubblico' => '+39 0571 334455',
                'prezzo'         => 720,
                'thumb'          => null,
                'approved_at'    => '2026-05-05 13:45:00',
                'is_sample'      => true,
            ],
        ];
    }

    public static function filter(array $filters): array
    {
        $cat   = strtolower((string) ($filters['categoria'] ?? ''));
        $area  = strtolower((string) ($filters['area'] ?? ''));
        $q     = mb_strtolower(trim((string) ($filters['q'] ?? '')));

        return array_values(array_filter(self::all(), static function (array $m) use ($cat, $area, $q): bool {
            if ($cat !== '' && (string) $m['categoria'] !== $cat) return false;
            if ($area !== '' && (string) $m['area'] !== $area) return false;
            if ($q !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    (string) $m['titolo'],
                    (string) ($m['descrizione'] ?? ''),
                    (string) ($m['composizione'] ?? ''),
                    (string) ($m['colore'] ?? ''),
                ]));
                if (!str_contains($haystack, $q)) return false;
            }
            return true;
        }));
    }
}
