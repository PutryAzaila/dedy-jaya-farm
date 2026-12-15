<?php

namespace App\Http\Controllers\Api\V1\Settings;

use App\Enums\PermissionKey;
use App\Enums\SettingsGroup;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Settings\UpdateSettingsRequest;
use App\Http\Resources\V1\Settings\SettingsGroupResource;
use App\Http\Resources\V1\Settings\SettingsResource;
use App\Services\Settings\SettingsGroupService;
use Illuminate\Support\Facades\Gate;

class SettingsController extends ApiController
{
    public function __construct(private readonly SettingsGroupService $settings) {}

    public function index(): SettingsResource
    {
        Gate::authorize(PermissionKey::SettingsView->value);

        return new SettingsResource($this->settings->all());
    }

    public function update(UpdateSettingsRequest $request, SettingsGroup $group): SettingsGroupResource
    {
        $values = $this->settings->update($group, $request->validated());

        return (new SettingsGroupResource($values))->additional([
            'message' => $group->savedMessage($values),
        ]);
    }
}
