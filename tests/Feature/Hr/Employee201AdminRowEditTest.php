<?php

use App\Models\Employee;
use App\Models\User;

/**
 * The 201 File repeating sections are reachable two ways: the staff member's
 * own "my/201-file/..." routes and HR's "staff/{employee}/..." routes. Only
 * the self shape was covered, so the admin routes handed their bound models
 * to the controller in the opposite order and every one of them 500'd.
 *
 * Deleting a row needs no payload, so it exercises the binding on every
 * section without duplicating each one's validation rules.
 */
$sections = [
    'educations' => 'educations',
    'work-experiences' => 'workExperiences',
    'trainings' => 'trainings',
    'eligibilities' => 'eligibilities',
    'voluntary-works' => 'voluntaryWorks',
    'children' => 'children',
    'references' => 'references',
    'skills' => 'skills',
];

foreach ($sections as $routeGroup => $relation) {
    it("lets an admin delete a {$routeGroup} row on someone else's 201 File", function () use ($routeGroup, $relation): void {
        $employee = Employee::factory()->newHire()->create();
        $admin = User::factory()->admin()->create();
        $row = $employee->{$relation}()->save($employee->{$relation}()->getRelated()::factory()->make());

        $this->actingAs($admin)
            ->delete(route("admin.staff.{$routeGroup}.destroy", [$employee, $row]))
            ->assertRedirect();

        expect($employee->{$relation}()->count())->toBe(0);
    });

    it("keeps a {$routeGroup} row out of reach of a stranger", function () use ($routeGroup, $relation): void {
        $employee = Employee::factory()->newHire()->create();
        $stranger = User::factory()->create();
        $row = $employee->{$relation}()->save($employee->{$relation}()->getRelated()::factory()->make());

        $this->actingAs($stranger)
            ->delete(route("admin.staff.{$routeGroup}.destroy", [$employee, $row]))
            ->assertForbidden();

        expect($employee->{$relation}()->count())->toBe(1);
    });
}
