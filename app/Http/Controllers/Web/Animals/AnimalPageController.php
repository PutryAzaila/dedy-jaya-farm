<?php

namespace App\Http\Controllers\Web\Animals;

use App\Enums\ArchiveReason;
use App\Enums\Gender;
use App\Enums\GoatEarType;
use App\Enums\Species;
use App\Http\Controllers\Controller;
use App\Models\Animal;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * Blade shells of the dashboard "Ternak" pages. Data is loaded by the page modules from /api/v1.
 */
class AnimalPageController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Animal::class);

        return view('pages.dashboard.animals.index');
    }

    public function create(): View
    {
        Gate::authorize('create', Animal::class);

        return view('pages.dashboard.animals.form', ['animal' => null, 'options' => $this->formOptions()]);
    }

    public function edit(Animal $animal): View
    {
        Gate::authorize('update', $animal);

        return view('pages.dashboard.animals.form', ['animal' => $animal, 'options' => $this->formOptions()]);
    }

    public function show(Animal $animal): View
    {
        Gate::authorize('viewAny', Animal::class);

        return view('pages.dashboard.animals.show', [
            'animal' => $animal,
            'archiveReasons' => collect(ArchiveReason::cases())->mapWithKeys(fn (ArchiveReason $reason): array => [$reason->value => $reason->label()])->all(),
        ]);
    }

    public function trash(): View
    {
        Gate::authorize('viewTrash', Animal::class);

        return view('pages.dashboard.animals.trash');
    }

    /**
     * Static choices of the animal form (labels from the enums).
     *
     * @return array{species: array<string, array{label: string, max_weight: int}>, genders: array<string, string>, ear_types: array<string, string>}
     */
    private function formOptions(): array
    {
        return [
            'species' => collect(Species::cases())->mapWithKeys(fn (Species $species): array => [
                $species->value => ['label' => $species->label(), 'max_weight' => $species->maxWeightKg()],
            ])->all(),
            'genders' => collect(Gender::cases())->mapWithKeys(fn (Gender $gender): array => [$gender->value => $gender->label()])->all(),
            'ear_types' => collect(GoatEarType::cases())->mapWithKeys(fn (GoatEarType $type): array => [$type->value => $type->label()])->all(),
        ];
    }
}
