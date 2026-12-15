<?php

namespace Tests\Feature\Views;

use Tests\TestCase;

/**
 * G2 for animals, records and breeds: every crucial action asks first through the confirm store.
 * (The dialog itself is covered by ConfirmDialogTest.)
 */
class CrucialActionConfirmationTest extends TestCase
{
    private function js(string $path): string
    {
        return (string) file_get_contents(resource_path("js/pages/dashboard/{$path}"));
    }

    /**
     * Source of one method from its declaration up to the next method-level declaration.
     */
    private function method(string $source, string $name): string
    {
        $source = $this->normalize($source);
        $this->assertMatchesRegularExpression("/\\b{$name}\\s*\\(/", $source, "{$name} is missing");
        preg_match("/(?:async\\s+)?\\b{$name}\\s*\\([^)]*\\)\\s*\\{(.*?)\\n        \\},?\\n/s", $source, $matches);

        return $matches[1] ?? '';
    }

    public function test_animal_archive_unarchive_trash_publish_and_restore_are_confirmed(): void
    {
        $summary = $this->normalize($this->js('animals/tabs/summary.js'));

        foreach (['togglePublish', 'submitArchive', 'unarchive', 'moveToTrash'] as $method) {
            $this->assertStringContainsString("store('confirm').ask", $this->method($summary, $method), "{$method} must ask first");
        }
    }

    private function normalize(string $source): string
    {
        return str_replace("\r\n", "\n", $source);
    }

    public function test_trash_restore_is_confirmed(): void
    {
        $this->assertStringContainsString("store('confirm').ask", $this->js('animals/trash.js'));
    }

    public function test_photo_delete_is_confirmed(): void
    {
        $this->assertStringContainsString("store('confirm').ask", $this->js('animals/tabs/photos.js'));
    }

    public function test_weight_and_health_record_deletes_are_confirmed(): void
    {
        $this->assertStringContainsString('confirm.ask', $this->js('records/shared/weight-form.js'));
        $this->assertStringContainsString('confirm.ask', $this->js('records/shared/health-form.js'));
    }

    public function test_reopening_a_done_health_task_by_hand_is_confirmed_in_every_list(): void
    {
        $actions = $this->normalize($this->js('records/shared/task-actions.js'));
        $this->assertStringContainsString('export async function confirmReopenTask', $actions);
        $this->assertStringContainsString("store('confirm').ask", $actions);

        foreach (['records/health-overview.js', 'animals/tabs/health.js'] as $list) {
            $source = $this->normalize($this->js($list));
            $this->assertStringContainsString('confirmReopenTask', $source, $list);
            $this->assertDoesNotMatchRegularExpression('/reopen\(task\)\s*\{\s*return reopenTask\(task\);/', $source, $list);
        }
    }

    public function test_breed_delete_is_confirmed_before_the_request(): void
    {
        $source = $this->normalize($this->js('breeds/index.js'));
        $remove = $this->method($source, 'remove');

        $this->assertStringContainsString("store('confirm').ask", $remove);
        $this->assertStringContainsString("tone: 'danger'", $remove);
        $this->assertStringContainsString('action:', $remove);
    }
}
