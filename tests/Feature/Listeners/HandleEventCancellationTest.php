<?php

use App\Events\EventCanceled;
use App\Listeners\HandleEventCancellation;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Member;
use App\Models\Payment;
use App\Notifications\EventCanceledNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('updates participants to canceled and sends notifications', function () {
    Notification::fake();

    $event = Event::factory()->create();

    $member = Member::factory()->create();
    $participant = EventParticipant::factory()->create([
        'event_id' => $event->id,
        'user_id' => $member->id,
        'status' => 'registered',
    ]);

    $listener = new HandleEventCancellation;
    $listener->handle(new EventCanceled($event));

    $participant->refresh();

    expect($participant->status)->toBe('canceled');

    Notification::assertSentTo($member, EventCanceledNotification::class);
});

it('flags associated payments as pending_reconciliation', function () {
    $event = Event::factory()->create();

    $payment = Payment::factory()->create([
        'status' => 'paid',
        'metadata' => ['event_id' => $event->id],
    ]);

    $listener = new HandleEventCancellation;
    $listener->handle(new EventCanceled($event));

    $payment->refresh();

    // Verify payment was flagged for manual review
    expect($payment->status)->toBe('pending_reconciliation');
});
