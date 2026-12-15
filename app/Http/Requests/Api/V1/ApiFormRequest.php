<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Base of every API form request. The only difference from the framework request is the message
 * for fields the request does not accept: Laravel builds it with the raw input key ("Details.is
 * lactating tidak boleh dikirim"), here it uses the readable attribute name from
 * lang/id/validation.php ("Status menyusui tidak boleh dikirim").
 */
abstract class ApiFormRequest extends FormRequest
{
    protected function validateNoUnknownFields(ValidatorContract $validator): void
    {
        $allowedKeys = array_keys($this->validationRules());
        $input = $this->isJson() ? $this->json()->all() : $this->request->all();
        $input = array_diff_key($input, ['_token' => true, '_method' => true]);

        foreach ($this->dotInputKeys($input) as $inputKey) {
            if ($this->isKnownField($inputKey, $allowedKeys)) {
                continue;
            }

            $inputKey = str_replace('\.', '.', $inputKey);
            $name = $validator instanceof Validator ? $validator->getDisplayableAttribute($inputKey) : str_replace('_', ' ', $inputKey);

            $validator->errors()->add($inputKey, trans('validation.prohibited', [
                'attribute' => $name === str_replace('_', ' ', $inputKey) ? 'isian "'.$inputKey.'"' : $name,
            ]));
        }
    }
}
