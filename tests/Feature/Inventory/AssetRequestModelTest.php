<?php

use App\Enums\RequestItemKind;
use App\Enums\RequestStatus;
use App\Models\AssetRequest;
use App\Models\AssetRequestItem;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('casts status and wires items and employee', function () {
    $employee = Employee::factory()->create();
    $request = AssetRequest::factory()->create(['employee_id' => $employee->id]);
    AssetRequestItem::factory()->create(['asset_request_id' => $request->id]);
    AssetRequestItem::factory()->account()->create(['asset_request_id' => $request->id]);

    expect($request->status)->toBe(RequestStatus::Pending)
        ->and($request->items)->toHaveCount(2)
        ->and($request->employee->is($employee))->toBeTrue()
        ->and($request->items->first()->kind)->toBe(RequestItemKind::Asset)
        ->and($request->items->last()->kind)->toBe(RequestItemKind::Account);
});

it('scopes to pending requests', function () {
    AssetRequest::factory()->count(2)->create();
    AssetRequest::factory()->approved()->create();
    AssetRequest::factory()->rejected()->create();

    expect(AssetRequest::pending()->count())->toBe(2);
});
