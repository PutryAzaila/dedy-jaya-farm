<?php

namespace Tests\Feature\Validation;

use App\Models\Animal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Validation\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class IndonesianAttributeNamesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: list<string>}>
     */
    public static function formRequestRuleKeys(): array
    {
        $cases = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 3).'/app/Http/Requests'));

        foreach ($files as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php' || $file->getFilename() === 'ApiFormRequest.php') {
                continue;
            }

            $source = (string) file_get_contents($file->getPathname());
            preg_match_all("/^\s+'([a-z_]+(?:\.[a-z_*]+)*)' => (?:\[|\\\$)/m", $source, $matches);
            $keys = array_values(array_unique($matches[1]));

            if ($keys !== []) {
                $cases[$file->getFilename()] = [$source, $keys];
            }
        }

        return $cases;
    }

    /**
     * @param  list<string>  $keys
     */
    #[DataProvider('formRequestRuleKeys')]
    public function test_every_form_request_rule_key_has_a_readable_indonesian_attribute_name(string $source, array $keys): void
    {
        $this->app->setLocale('id');
        $translated = trans('validation.attributes');
        $attributesMethod = str_contains($source, 'function attributes') ? substr($source, (int) strpos($source, 'function attributes')) : '';
        $missing = [];

        foreach ($keys as $key) {
            if (str_contains($key, '.') && method_exists(Validator::class, 'validate'.str_replace('_', '', ucwords(substr($key, (int) strrpos($key, '.') + 1), '_')))) {
                continue;
            }

            $hasGlobalName = is_string($translated[$key] ?? null) || is_string(Arr::get($translated, $key));
            $hasLocalName = $attributesMethod !== '' && str_contains($attributesMethod, "'{$key}'");

            if (! $hasGlobalName && ! $hasLocalName) {
                $missing[] = $key;
            }
        }

        $this->assertSame([], $missing, 'Rule keys without an Indonesian attribute name (lang/id/validation.php attributes).');
    }

    public function test_goat_details_sent_for_a_cow_use_readable_indonesian_names(): void
    {
        $cow = Animal::factory()->cow()->create();
        $payload = [
            'tag_number' => $cow->tag_number,
            'breed_id' => $cow->breed_id,
            'gender' => $cow->gender->value,
            'arrived_at' => $cow->arrived_at->toDateString(),
            'details' => ['is_lactating' => true, 'ear_type' => 'lurus'],
        ];

        $response = $this->actingAs(User::factory()->owner()->create())
            ->putJson("/api/v1/animals/{$cow->id}", $payload)
            ->assertUnprocessable();

        $errors = $response->json('errors');
        $text = implode(' ', Arr::flatten($errors));

        $this->assertStringNotContainsStringIgnoringCase('Details.', $text);
        $this->assertStringNotContainsString('is lactating', $text);
        $this->assertStringContainsStringIgnoringCase('status menyusui', $text);
    }

    public function test_nested_array_fields_use_readable_names_in_messages(): void
    {
        $owner = User::factory()->owner()->create();

        $response = $this->actingAs($owner)
            ->postJson('/api/v1/roles', ['name' => 'Peran Uji', 'permissions' => [123]])
            ->assertUnprocessable();

        $text = implode(' ', Arr::flatten($response->json('errors')));
        $this->assertStringNotContainsString('permissions.0', $text);
        $this->assertStringNotContainsString('permissions.', $text);
    }
}
