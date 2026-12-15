<?php

namespace App\Services\Search;

use App\Data\Search\ParsedSearchQuery;
use App\Data\Search\SearchBreed;

/**
 * Turns a parsed query into removable chips ("Sapi", "Limousin", "Rp 25 – 30 jt"), each with
 * the query that remains when the chip is removed.
 */
final class SearchInterpretation
{
    /**
     * @return list<array{key: string, label: string, remove_query: string}>
     */
    public function chips(ParsedSearchQuery $parsed): array
    {
        $chips = [];
        $add = function (string $key, ?string $label, string $role) use (&$chips, $parsed): void {
            if ($label !== null && $label !== '') {
                $chips[] = ['key' => $key, 'label' => $label, 'remove_query' => $parsed->withoutRole($role)];
            }
        };

        $add('species', $parsed->species?->label(), 'species');
        $add('breed', $parsed->breeds === [] ? null : implode(', ', array_map(fn (SearchBreed $breed): string => $breed->name, $parsed->breeds)), 'breed');
        $add('gender', $parsed->gender?->label(), 'gender');
        $add('status', $parsed->status?->label(), 'status');
        $add('qurban', $parsed->wantsQurban ? 'Siap qurban' : null, 'qurban');
        $add('price', $this->priceLabel($parsed), 'price');
        $add('weight', $this->weightLabel($parsed->weightMin, $parsed->weightMax), 'weight');
        $add('age', $this->ageLabel($parsed->ageMinMonths, $parsed->ageMaxMonths), 'age');
        $add('code', $parsed->codeLabel === null ? null : 'Nomor '.$parsed->codeLabel, 'code');
        $add('sort', $parsed->sort?->label(), 'sort');

        $seenTerms = [];

        foreach ($parsed->tokens as $index => $token) {
            if ($token['role'] !== ParsedSearchQuery::ROLE_TERM || isset($seenTerms[$token['text']])) {
                continue;
            }

            $seenTerms[$token['text']] = true;
            $chips[] = ['key' => 'term:'.$index, 'label' => '“'.$token['text'].'”', 'remove_query' => $parsed->withoutToken($index)];
        }

        return $chips;
    }

    public function priceLabel(ParsedSearchQuery $parsed): ?string
    {
        $min = $parsed->priceMin;
        $max = $parsed->priceMax;

        if ($min === null && $max === null) {
            return null;
        }

        if ($parsed->priceIsApproximate && $min !== null && $max !== null) {
            return 'Sekitar Rp '.self::shortRupiah((int) round(($min + $max) / 2));
        }

        if ($min !== null && $max !== null) {
            return 'Rp '.self::shortRupiahRange($min, $max);
        }

        return $max !== null ? 'Maks. Rp '.self::shortRupiah($max) : 'Mulai Rp '.self::shortRupiah((int) $min);
    }

    public function weightLabel(?float $min, ?float $max): ?string
    {
        $format = fn (float $kg): string => self::trimNumber($kg, 1).' kg';

        return match (true) {
            $min !== null && $max !== null => 'Bobot '.self::trimNumber($min, 1).' – '.$format($max),
            $max !== null => 'Bobot maks. '.$format($max),
            $min !== null => 'Bobot mulai '.$format($min),
            default => null,
        };
    }

    public function ageLabel(?int $min, ?int $max): ?string
    {
        if ($min === null && $max === null) {
            return null;
        }

        if ($min !== null && $max !== null) {
            if ($min % 12 === 0 && $max === $min + 11) {
                return 'Umur '.($min / 12).' tahun';
            }

            if ($min % 12 === 0 && ($max + 1) % 12 === 0) {
                return 'Umur '.($min / 12).' – '.(($max - 11) / 12).' tahun';
            }

            return 'Umur '.self::months($min).' – '.self::months($max);
        }

        return $max !== null ? 'Umur sampai '.self::months($max) : 'Umur mulai '.self::months((int) $min);
    }

    /**
     * 25000000 → "25 jt", 2500000 → "2,5 jt", 750000 → "750 rb", 900 → "900".
     */
    public static function shortRupiah(int $amount): string
    {
        return match (true) {
            $amount >= 1_000_000 => self::trimNumber(floor($amount / 10_000) / 100, 2).' jt',
            $amount >= 1_000 => self::trimNumber(floor($amount / 100) / 10, 1).' rb',
            default => number_format($amount, 0, ',', '.'),
        };
    }

    /**
     * "25 – 30 jt" when both sides share a unit, otherwise "500 rb – 1 jt".
     */
    public static function shortRupiahRange(int $min, int $max): string
    {
        $low = self::shortRupiah($min);
        $high = self::shortRupiah($max);
        [$lowNumber, $lowUnit] = array_pad(explode(' ', $low, 2), 2, '');
        [, $highUnit] = array_pad(explode(' ', $high, 2), 2, '');

        return $lowUnit !== '' && $lowUnit === $highUnit ? $lowNumber.' – '.$high : $low.' – '.$high;
    }

    private static function months(int $months): string
    {
        return $months >= 12 && $months % 12 === 0 ? ($months / 12).' tahun' : $months.' bulan';
    }

    private static function trimNumber(float $value, int $decimals): string
    {
        $formatted = number_format($value, $decimals, ',', '.');

        return str_contains($formatted, ',') ? rtrim(rtrim($formatted, '0'), ',') : $formatted;
    }
}
