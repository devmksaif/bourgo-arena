<?php

use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('allows an authenticated user to register for an event', function () {
    $member = Member::factory()->active()->create();
    $event = Event::factory()->open()->create([
        'max_participants' => 16,
    ]);

    Sanctum::actingAs($member);

    $response = $this->postJson("/api/v1/events/{$event->id}/register");

    $response->assertStatus(201)
        ->assertJsonPath('status', 'pending');

    $this->assertDatabaseHas('event_participants', [
        'event_id' => $event->id,
        'user_id' => $member->id,
        'status' => 'pending',
    ]);
});

it('waitlists user if event is full', function () {
    $member = Member::factory()->active()->create();
    $event = Event::factory()->open()->create([
        'max_participants' => 2,
    ]);

    EventParticipant::factory()->count(2)->create([
        'event_id' => $event->id,
        'status' => 'approved',
    ]);

    Sanctum::actingAs($member);

    $response = $this->postJson("/api/v1/events/{$event->id}/register");

    $response->assertStatus(201)
        ->assertJsonPath('status', 'waitlisted');
});

it('blocks duplicate registration within the same transaction', function () {
    $member = Member::factory()->active()->create();
    $event = Event::factory()->open()->create([
        'max_participants' => 16,
    ]);

    Sanctum::actingAs($member);

    $this->postJson("/api/v1/events/{$event->id}/register")->assertStatus(201);
    $this->postJson("/api/v1/events/{$event->id}/register")->assertStatus(422)
        ->assertJsonPath('message', 'Already registered');

    $this->assertDatabaseCount('event_participants', 1);
});

it('waitlists exactly at max_participants boundary', function () {
    $member = Member::factory()->active()->create();
    $event = Event::factory()->open()->create([
        'max_participants' => 2,
    ]);

    EventParticipant::factory()->count(2)->create([
        'event_id' => $event->id,
        'status' => 'approved',
    ]);

    Sanctum::actingAs($member);

    $response = $this->postJson("/api/v1/events/{$event->id}/register");

    $response->assertStatus(201)->assertJsonPath('status', 'waitlisted');

    $this->assertDatabaseHas('event_participants', [
        'event_id' => $event->id,
        'user_id' => $member->id,
        'status' => 'waitlisted',
    ]);
});

it('allows an authenticated user to withdraw and auto-promotes waitlist', function () {
    $member = Member::factory()->active()->create();
    $waitlistedMember = Member::factory()->active()->create();

    $event = Event::factory()->create();

    $participant = EventParticipant::factory()->create([
        'event_id' => $event->id,
        'user_id' => $member->id,
        'status' => 'approved',
    ]);

    $waitlistedParticipant = EventParticipant::factory()->create([
        'event_id' => $event->id,
        'user_id' => $waitlistedMember->id,
        'status' => 'waitlisted',
    ]);

    Sanctum::actingAs($member);

    $response = $this->postJson("/api/v1/events/{$event->id}/withdraw");

    $response->assertStatus(200);

    $this->assertDatabaseHas('event_participants', [
        'id' => $participant->id,
        'status' => 'withdrawn',
    ]);

    $this->assertDatabaseHas('event_participants', [
        'id' => $waitlistedParticipant->id,
        'status' => 'pending',
    ]);
});
