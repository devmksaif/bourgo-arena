<?php

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires authentication to complete registration', function () {
    $this->postJson('/api/v1/auth/complete-registration', [])->assertStatus(401);
});

it('validates required onboarding fields', function () {
    $member = Member::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => null,
    ]);

    $token = $member->createToken('auth_token', ['onboarding'])->plainTextToken;

    $this->withHeaders(['Authorization' => "Bearer $token"])
        ->postJson('/api/v1/auth/complete-registration', [])
        ->assertStatus(422)
        ->assertJsonStructure(['message', 'errors']);
});

it('completes onboarding and returns a full-access token', function () {
    $member = Member::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => null,
    ]);

    $token = $member->createToken('auth_token', ['onboarding'])->plainTextToken;

    $payload = [
        'name' => 'Jane Doe',
        'email' => $member->email,
        'phone' => $member->phone ?? '225555000',
        'date_of_birth' => '1990-01-01',
        'gender' => 'female',
        'is_parent_account' => false,
    ];

    $response = $this->withHeaders(['Authorization' => "Bearer $token"])
        ->postJson('/api/v1/auth/complete-registration', $payload)
        ->assertStatus(201)
        ->assertJsonStructure(['data' => ['token', 'state', 'user', 'verification_status']]);

    expect($member->fresh()->onboarding_completed_at)->not->toBeNull();
    $responseData = $response->json('data');
    expect($responseData['state'])->toBe('active');
});

it('persists children added during onboarding', function () {
    $member = Member::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => null,
    ]);

    $token = $member->createToken('auth_token', ['onboarding'])->plainTextToken;

    $payload = [
        'name' => 'Jane Doe',
        'email' => $member->email,
        'phone' => $member->phone ?? '225555000',
        'date_of_birth' => '1990-01-01',
        'gender' => 'female',
        'is_parent_account' => true,
        'children' => [
            ['first_name' => 'Kid', 'last_name' => 'Doe', 'birth_date' => '2014-05-01', 'gender' => 'male'],
            ['first_name' => 'Lia', 'last_name' => 'Doe', 'birth_date' => '2012-03-02', 'gender' => 'female'],
        ],
    ];

    $this->withHeaders(['Authorization' => "Bearer $token"])
        ->postJson('/api/v1/auth/complete-registration', $payload)
        ->assertStatus(201);

    $children = $member->fresh()->children()->get();
    expect($children)->toHaveCount(2);
    expect($children->pluck('name')->all())->toContain('Kid Doe');
    // Children inherit the parent's contact via fallback accessors; their own
    // members row keeps email/phone null.
    expect($children->first()->email)->toBeNull();
    expect($children->first()->phone)->toBeNull();
});

it('persists children even when the is_parent_account flag is missing', function () {
    // Reproduces the reported bug: the multi-step onboarding flow can submit
    // children while is_parent_account is false; children must still persist.
    $member = Member::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => null,
    ]);

    $token = $member->createToken('auth_token', ['onboarding'])->plainTextToken;

    $payload = [
        'name' => 'Jane Doe',
        'email' => $member->email,
        'phone' => $member->phone ?? '225555000',
        'date_of_birth' => '1990-01-01',
        'gender' => 'female',
        'is_parent_account' => false,
        'children' => [
            ['first_name' => 'Kid', 'last_name' => 'Doe', 'birth_date' => '2014-05-01', 'gender' => 'male'],
        ],
    ];

    $this->withHeaders(['Authorization' => "Bearer $token"])
        ->postJson('/api/v1/auth/complete-registration', $payload)
        ->assertStatus(201);

    expect($member->fresh()->children()->count())->toBe(1);
    expect($member->fresh()->is_family_account)->toBeTrue();
});
