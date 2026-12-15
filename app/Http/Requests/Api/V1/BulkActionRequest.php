<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\PermissionKey;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rules\Exists;

/**
 * Base request of every bulk action: `ids` is a list of 1..100 distinct integer ids that all
 * exist in the action's scope (one query for the whole list). Subclasses name the permission,
 * the scope, the item noun used in messages and any extra fields.
 */
abstract class BulkActionRequest extends ApiFormRequest
{
    public const int MAX_ITEMS = 100;

    abstract protected function permission(): PermissionKey;

    /**
     * Rows the ids must exist in (e.g. animals that are not in the trash).
     */
    abstract protected function scope(): Exists;

    /**
     * Noun for messages, e.g. "ternak", "jadwal", "QR".
     */
    abstract protected function itemNoun(): string;

    public function authorize(): bool
    {
        return $this->user()?->can($this->permission()->value) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ids' => ['bail', 'required', 'array', 'list', 'min:1', 'max:'.self::MAX_ITEMS, $this->scope()],
            'ids.*' => ['integer', 'min:1', 'distinct'],
            ...$this->extraRules(),
        ];
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function extraRules(): array
    {
        return [];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $noun = $this->itemNoun();

        return [
            'ids.required' => "Pilih minimal satu {$noun}.",
            'ids.array' => "Pilih minimal satu {$noun}.",
            'ids.list' => "Pilih minimal satu {$noun}.",
            'ids.min' => "Pilih minimal satu {$noun}.",
            'ids.max' => 'Paling banyak '.self::MAX_ITEMS." {$noun} sekaligus. Kurangi pilihannya.",
            'ids.exists' => "Sebagian {$noun} yang dipilih sudah tidak ada atau sudah berubah. Muat ulang halaman lalu coba lagi.",
            'ids.*.integer' => "Pilihan {$noun} tidak valid. Muat ulang halaman lalu coba lagi.",
            'ids.*.min' => "Pilihan {$noun} tidak valid. Muat ulang halaman lalu coba lagi.",
            'ids.*.distinct' => "Ada {$noun} yang terpilih dua kali. Muat ulang halaman lalu coba lagi.",
        ];
    }

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_map(intval(...), $this->validated('ids'));
    }
}
