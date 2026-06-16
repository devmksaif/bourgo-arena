<?php

/** @var TestCase $this */

use App\Models\Member;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    $this->member = Member::factory()->create([
        'status' => 'active',
        'state' => 'active',
        'email_verified_at' => now(),
        'phone_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    Sanctum::actingAs($this->member, ['*'], 'sanctum');
    Storage::fake(config('filesystems.default'));
});

test('add child creates member with correct parent_id and avatar', function () {
    /** @var TestCase $this */
    $response = $this->postJson(route('api.v1.family.children.store'), [
        'first_name' => 'Child',
        'last_name' => 'Name',
        'birth_date' => '2015-01-01',
        'gender' => 'male',
        'avatar' => UploadedFile::fake()->image('child_avatar.jpg', 400, 400),
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.name', 'Child Name');

    $childId = $response->json('data.id');
    $child = Member::find($childId);

    expect($child->avatar)->not->toBeNull();
    Storage::disk(config('filesystems.default'))->assertExists($child->avatar);

    $this->assertDatabaseHas('members', [
        'parent_id' => $this->member->id,
        'name' => 'Child Name',
    ]);
});

test('delete own child succeeds', function () {
    /** @var TestCase $this */
    $child = Member::factory()->create([
        'parent_id' => $this->member->id,
        'status' => 'active',
    ]);

    $response = $this->deleteJson(route('api.v1.family.children.destroy', $child));

    $response->assertSuccessful();

    $this->assertDatabaseMissing('members', ['id' => $child->id]);
});

test('update own child succeeds and uploads avatar', function () {
    /** @var TestCase $this */
    $child = Member::factory()->create([
        'parent_id' => $this->member->id,
        'name' => 'Old Name',
        'date_of_birth' => '2016-01-01',
        'gender' => 'male',
        'status' => 'active',
        'avatar' => null,
    ]);

    $response = $this->post(route('api.v1.family.children.update', $child), [
        'first_name' => 'New',
        'last_name' => 'Name',
        'birth_date' => '2017-02-02',
        'gender' => 'female',
        'avatar' => UploadedFile::fake()->image('update_child.jpg', 400, 400),
        '_method' => 'PUT',
    ], ['Accept' => 'application/json']);

    $response->assertSuccessful()
        ->assertJsonPath('data.name', 'New Name')
        ->assertJsonPath('data.gender', 'female')
        ->assertJsonPath('data.birth_date', '2017-02-02');

    $this->assertDatabaseHas('members', [
        'id' => $child->id,
        'parent_id' => $this->member->id,
        'name' => 'New Name',
        'gender' => 'female',
    ]);

    $child->refresh();
    expect($child->date_of_birth?->toDateString())->toBe('2017-02-02');
    expect($child->avatar)->not->toBeNull();
    Storage::disk(config('filesystems.default'))->assertExists($child->avatar);
});

test('delete another members child returns 403', function () {
    $otherParent = Member::factory()->create(['status' => 'active']);
    $otherChild = Member::factory()->create([
        'parent_id' => $otherParent->id,
        'status' => 'active',
    ]);

    $response = $this->deleteJson(route('api.v1.family.children.destroy', $otherChild));

    $response->assertForbidden();
});

test('update another members child returns 403', function () {
    $otherParent = Member::factory()->create(['status' => 'active']);
    $otherChild = Member::factory()->create([
        'parent_id' => $otherParent->id,
        'status' => 'active',
    ]);

    $response = $this->putJson(route('api.v1.family.children.update', $otherChild), [
        'first_name' => 'Hacker',
        'last_name' => 'Attempt',
        'birth_date' => '2016-02-02',
        'gender' => 'male',
    ]);

    $response->assertForbidden();
});
