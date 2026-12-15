<?php

namespace Tests\Feature\Views;

use Tests\TestCase;

/**
 * Revision 3 · G2 for users, roles and settings: crucial actions ask before they run.
 */
class AdminConfirmationsTest extends TestCase
{
    private function js(string $path): string
    {
        return (string) file_get_contents(resource_path("js/pages/dashboard/{$path}"));
    }

    /**
     * Source of one async method up to the next method of the same indentation.
     */
    private function method(string $source, string $name): string
    {
        $this->assertMatchesRegularExpression('/\n        (async )?'.$name.'\(/', $source, "{$name}() is missing.");
        preg_match('/\n        (?:async )?'.$name.'\(.*?(?=\n        (?:async |get )?[a-zA-Z]+\(|\n    \}\)\);)/s', $source, $match);

        return $match[0];
    }

    public function test_deactivating_and_reactivating_a_user_asks_first(): void
    {
        $users = $this->js('rbac/users.js');

        $this->assertStringContainsString("Alpine.store('confirm').ask", $this->method($users, 'deactivate'));
        $this->assertStringContainsString("Alpine.store('confirm').ask", $this->method($users, 'activate'));
    }

    public function test_resetting_a_user_password_asks_before_sending_it(): void
    {
        $method = $this->method($this->js('rbac/users.js'), 'savePassword');

        $this->assertStringContainsString("Alpine.store('confirm').ask", $method);
        $this->assertLessThan(strpos($method, "api.put('users") ?: strpos($method, 'api.put(`users'), strpos($method, "confirm').ask"));
    }

    public function test_deleting_a_role_asks_first(): void
    {
        $method = $this->method($this->js('rbac/roles.js'), 'remove');

        $this->assertStringContainsString("Alpine.store('confirm').ask", $method);
        $this->assertLessThan(strpos($method, 'api.delete'), strpos($method, "confirm').ask"));
    }

    public function test_changing_the_public_url_asks_first_and_removing_the_logo_asks_first(): void
    {
        $settings = $this->js('settings/index.js');

        $savePublicUrl = $this->method($settings, 'savePublicUrl');
        $this->assertStringContainsString('confirm.ask', $savePublicUrl);
        $this->assertStringContainsString('confirm_change: true', $savePublicUrl);

        $removeLogo = $this->method($settings, 'removeLogo');
        $this->assertStringContainsString('confirm.ask', $removeLogo);
        $this->assertLessThan(strpos($removeLogo, 'api.delete'), strpos($removeLogo, 'confirm.ask'));
    }
}
