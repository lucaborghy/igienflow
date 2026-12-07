<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Festività nazionali italiane, condivise da tutte le imprese (tabella centrale, senza tenant).
 * Il santo patrono sta sulla sede (sites.patron_day), le chiusure in site_closures.
 */
#[Fillable(['date', 'name'])]
class Holiday extends Model
{
    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    /**
     * Festività nazionali dell'anno, data "Y-m-d" => nome.
     *
     * @return array<string, string>
     */
    public static function italianHolidays(int $year): array
    {
        $easter = self::easterSunday($year);

        $holidays = [
            "{$year}-01-01" => 'Capodanno',
            "{$year}-01-06" => 'Epifania',
            $easter->format('Y-m-d') => 'Pasqua',
            $easter->addDay()->format('Y-m-d') => 'Lunedì dell\'Angelo',
            "{$year}-04-25" => 'Festa della Liberazione',
            "{$year}-05-01" => 'Festa del Lavoro',
            "{$year}-06-02" => 'Festa della Repubblica',
            "{$year}-08-15" => 'Ferragosto',
            "{$year}-11-01" => 'Ognissanti',
            "{$year}-12-08" => 'Immacolata Concezione',
            "{$year}-12-25" => 'Natale',
            "{$year}-12-26" => 'Santo Stefano',
        ];

        // Dal 2026 il 4 ottobre (San Francesco d'Assisi) è di nuovo festa nazionale.
        if ($year >= 2026) {
            $holidays["{$year}-10-04"] = 'San Francesco d\'Assisi';
        }

        ksort($holidays);

        return $holidays;
    }

    /**
     * Domenica di Pasqua (algoritmo gregoriano anonimo), senza l'estensione calendar di PHP.
     */
    public static function easterSunday(int $year): CarbonImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return CarbonImmutable::create($year, $month, $day)->startOfDay();
    }

    /**
     * Inserisce le festività dell'anno se mancano (idempotente).
     */
    public static function ensureYear(int $year): void
    {
        $rows = collect(self::italianHolidays($year))
            ->map(fn (string $name, string $date) => ['date' => $date, 'name' => $name, 'created_at' => now(), 'updated_at' => now()])
            ->values()
            ->all();

        static::query()->insertOrIgnore($rows);
    }

    /**
     * Date festive (Y-m-d) tra due date, assicurandosi che gli anni siano popolati.
     *
     * @return array<string, true>
     */
    public static function datesBetween(CarbonImmutable $from, CarbonImmutable $to): array
    {
        foreach (range($from->year, $to->year) as $year) {
            self::ensureYear($year);
        }

        return static::query()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->pluck('date')
            ->mapWithKeys(fn ($date) => [CarbonImmutable::parse($date)->toDateString() => true])
            ->all();
    }
}
