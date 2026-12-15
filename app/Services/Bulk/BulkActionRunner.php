<?php

namespace App\Services\Bulk;

use App\Data\Bulk\BulkActionResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Applies a single-item action to every selected item, one by one. Each item runs the regular
 * single-item service method (own transaction + row lock), so one refused item never rolls back
 * the others: business rule failures become "skipped" entries with the rule's message.
 */
class BulkActionRunner
{
    /**
     * @template TModel of Model
     *
     * @param  list<int>  $ids  in the order chosen by the user
     * @param  Collection<int, TModel>  $models  the rows found for those ids (keyed by id)
     * @param  \Closure(TModel): string  $label
     * @param  \Closure(TModel): ?string  $apply  returns a skip reason, or null when the item was processed
     */
    public function run(array $ids, Collection $models, \Closure $label, \Closure $apply, string $missingReason): BulkActionResult
    {
        $processed = [];
        $skipped = [];

        foreach ($ids as $id) {
            $model = $models->get($id);

            if ($model === null) {
                $skipped[] = ['id' => $id, 'label' => "#{$id}", 'reason' => $missingReason];

                continue;
            }

            try {
                $reason = $apply($model);
            } catch (ValidationException $exception) {
                $reason = collect($exception->errors())->flatten()->first() ?? $exception->getMessage();
            } catch (ModelNotFoundException) {
                $reason = $missingReason;
            }

            if ($reason === null) {
                $processed[] = ['id' => $id, 'label' => $label($model)];
            } else {
                $skipped[] = ['id' => $id, 'label' => $label($model), 'reason' => $reason];
            }
        }

        return new BulkActionResult($processed, $skipped);
    }
}
