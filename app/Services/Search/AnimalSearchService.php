<?php

namespace App\Services\Search;

use App\Data\Search\ParsedSearchQuery;
use App\Data\Search\SearchCriteria;
use App\Data\Search\SearchResult;
use App\Data\Search\SearchSuggestions;
use App\Enums\AnimalStatus;
use App\Enums\SearchSort;
use App\Enums\Species;
use App\Repositories\Contracts\SearchRepository;

/**
 * Public smart search: parse → query → (typo correction) → (step-by-step relaxation) → explain.
 * Never a dead end: if nothing matches exactly, similar animals are shown and flagged as such.
 */
class AnimalSearchService
{
    public const int PER_PAGE = 12;

    public const string SHEEP_HINT = 'Kami tidak menjual domba. Kami menjual kambing & sapi — ini kambing yang tersedia.';

    public const string SOLD_HINT = 'Ternak yang sudah terjual ada di halaman "Sudah terjual". Di bawah ini yang masih bisa dibeli.';

    public const string RELAXED_MESSAGE = 'Tidak ada yang persis, ini yang mirip:';

    public function __construct(
        private readonly SearchRepository $repository,
        private readonly SearchVocabulary $vocabulary,
        private readonly SearchInterpretation $interpretation,
    ) {}

    public function search(string $query, int $page = 1, int $perPage = self::PER_PAGE): SearchResult
    {
        $query = trim($query);
        $parser = new SearchQueryParser($this->vocabulary->dictionary());
        $parsed = $parser->parse($query);
        $criteria = SearchCriteria::fromParsed($parsed);
        $animals = $this->repository->search($criteria, $page, $perPage);
        $suggestedQuery = $parsed->suggestedQuery();
        $suggestion = $suggestedQuery === null ? null : ['query' => $suggestedQuery, 'applied' => false];
        $relaxed = false;

        if ($animals->total() === 0 && $suggestedQuery !== null) {
            $correctedParsed = $parser->parse($suggestedQuery);
            $correctedCriteria = SearchCriteria::fromParsed($correctedParsed);
            $corrected = $this->repository->search($correctedCriteria, $page, $perPage);

            if ($corrected->total() > 0) {
                [$parsed, $criteria, $animals] = [$correctedParsed, $correctedCriteria, $corrected];
                $suggestion = ['query' => $suggestedQuery, 'applied' => true];
            }
        }

        if ($animals->total() === 0 && ! $parsed->isEmpty()) {
            foreach ($this->relaxationSteps($criteria) as $looser) {
                $candidate = $this->repository->search($looser, $page, $perPage);

                if ($candidate->total() > 0) {
                    [$criteria, $animals, $relaxed] = [$looser, $candidate, true];

                    break;
                }
            }
        }

        $animals->appends(array_filter(['q' => $query], fn (string $value): bool => $value !== ''));

        return new SearchResult(
            query: $query,
            parsed: $parsed,
            animals: $animals,
            interpretation: $this->interpretation->chips($parsed),
            suggestion: $suggestion,
            relaxed: $relaxed,
            hint: $this->hintFor($parsed),
            facets: $this->facets($criteria),
        );
    }

    public function suggest(string $query, int $limit = 5): SearchSuggestions
    {
        $query = trim($query);
        $dictionary = $this->vocabulary->dictionary();
        $parser = new SearchQueryParser($dictionary);
        $normalized = $parser->normalize($query);

        if (mb_strlen($normalized) < 2) {
            return new SearchSuggestions(query: $query);
        }

        $parsed = $parser->parse($query);
        $animals = $parsed->isEmpty()
            ? []
            : $this->repository->search(SearchCriteria::fromParsed($parsed), 1, $limit)->items();

        return new SearchSuggestions(
            query: $query,
            completions: $this->completions($dictionary, $parser->tokenize($normalized), $limit),
            animals: array_values($animals),
            interpretation: $this->interpretation->chips($parsed),
            suggestion: $parsed->suggestedQuery(),
        );
    }

    /**
     * Loosen one filter at a time (cumulative): gender → price ±20% → weight → age → qurban →
     * status → code → free words → price (closest prices first) → breed → species. The species
     * is dropped last, so "sapi di bawah 5jt" shows the cheapest cows before it ever shows goats;
     * after the last step nothing is filtered any more (newest stock).
     *
     * @return iterable<SearchCriteria>
     */
    private function relaxationSteps(SearchCriteria $criteria): iterable
    {
        $widen = (float) config('search.relax_price_widen', 0.20);
        $steps = [
            fn (SearchCriteria $c): ?SearchCriteria => $c->gender !== null ? $c->with(['gender' => null]) : null,
            fn (SearchCriteria $c): ?SearchCriteria => $c->hasPrice() ? $c->with([
                'priceMin' => $c->priceMin === null ? null : (int) round($c->priceMin * (1 - $widen)),
                'priceMax' => $c->priceMax === null ? null : (int) round($c->priceMax * (1 + $widen)),
            ]) : null,
            fn (SearchCriteria $c): ?SearchCriteria => $c->hasWeight() ? $c->with(['weightMin' => null, 'weightMax' => null]) : null,
            fn (SearchCriteria $c): ?SearchCriteria => $c->hasAge() ? $c->with(['ageMinMonths' => null, 'ageMaxMonths' => null]) : null,
            fn (SearchCriteria $c): ?SearchCriteria => $c->qurbanOnly ? $c->with(['qurbanOnly' => false]) : null,
            fn (SearchCriteria $c): ?SearchCriteria => count($c->statuses) === 1 ? $c->with(['statuses' => [AnimalStatus::Available, AnimalStatus::Booked]]) : null,
            fn (SearchCriteria $c): ?SearchCriteria => $c->code !== null ? $c->with(['code' => null]) : null,
            fn (SearchCriteria $c): ?SearchCriteria => $c->terms !== [] ? $c->with(['terms' => []]) : null,
            fn (SearchCriteria $c): ?SearchCriteria => $c->hasPrice() ? $c->with([
                'priceMin' => null,
                'priceMax' => null,
                'sort' => $c->sort ?? ($c->priceMax !== null ? SearchSort::PriceAsc : SearchSort::PriceDesc),
            ]) : null,
            fn (SearchCriteria $c): ?SearchCriteria => $c->breedIds !== [] ? $c->with(['breedIds' => []]) : null,
            fn (SearchCriteria $c): ?SearchCriteria => $c->species !== null ? $c->with(['species' => null]) : null,
        ];

        foreach ($steps as $step) {
            $looser = $step($criteria);

            if ($looser !== null) {
                $criteria = $looser;

                yield $criteria;
            }
        }
    }

    private function hintFor(ParsedSearchQuery $parsed): ?string
    {
        return match (true) {
            $parsed->mentionsSheep => self::SHEEP_HINT,
            $parsed->asksForSold => self::SOLD_HINT,
            default => null,
        };
    }

    /**
     * @return list<array{value: string, label: string, count: int}>
     */
    private function facets(SearchCriteria $criteria): array
    {
        $counts = $this->repository->countBySpecies($criteria);

        return array_map(fn (Species $species): array => [
            'value' => $species->value,
            'label' => $species->label(),
            'count' => $counts[$species->value] ?? 0,
        ], Species::cases());
    }

    /**
     * Complete the last (partial) word: "sapi lim" → "sapi limousin".
     *
     * @param  list<string>  $tokens
     * @return list<array{label: string, query: string}>
     */
    private function completions(SearchDictionary $dictionary, array $tokens, int $limit): array
    {
        $last = (string) end($tokens);
        $head = array_slice($tokens, 0, -1);

        if (mb_strlen($last) < 2 || preg_match('/^\p{L}+$/u', $last) !== 1) {
            return [];
        }

        $matches = [];

        foreach ($dictionary->completions() as $completion) {
            foreach ($completion['words'] as $word) {
                if (str_starts_with($word, $last)) {
                    $words = array_values(array_unique([...$head, ...explode(' ', $completion['query'])]));
                    $matches[$completion['label']] = [
                        'label' => $completion['label'],
                        'query' => implode(' ', $words),
                        'rank' => [$word === $last ? 0 : 1, mb_strlen($completion['label'])],
                    ];

                    break;
                }
            }
        }

        usort($matches, fn (array $a, array $b): int => $a['rank'] <=> $b['rank']);

        return array_map(
            fn (array $match): array => ['label' => $match['label'], 'query' => $match['query']],
            array_slice($matches, 0, $limit),
        );
    }
}
