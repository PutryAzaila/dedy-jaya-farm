<?php

namespace App\Support;

use Illuminate\View\ComponentAttributeBag;

/**
 * Splits the attributes passed to an Alpine-powered form control (<x-form.combobox>, <x-form.search>, …).
 *
 * Event listeners (@event / x-on:event) and layout attributes (class, style) belong on a wrapper element
 * OUTSIDE the control's own x-data scope. Otherwise a handler such as @change="pickSaleAnimal(…)" runs inside
 * the control's scope and the parent's method sees the control's state through `this` (for example the
 * combobox's highlighted `active` index instead of the parent's `active` sheet). Everything else (x-model, id,
 * data-*) stays on the control root, where x-modelable needs it.
 */
final class FormControlAttributes
{
    /**
     * @return array{0: ComponentAttributeBag, 1: ComponentAttributeBag} [outer wrapper, control root]
     */
    public static function split(ComponentAttributeBag $attributes): array
    {
        $isOuter = fn (mixed $value, string $key): bool => str_starts_with($key, '@')
            || str_starts_with($key, 'x-on:')
            || in_array($key, ['class', 'style'], true);

        return [
            $attributes->filter($isOuter),
            $attributes->filter(fn (mixed $value, string $key): bool => ! $isOuter($value, $key)),
        ];
    }
}
