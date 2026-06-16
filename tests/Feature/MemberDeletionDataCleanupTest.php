<?php

use App\Console\Commands\ProcessAccountDeletions;
use App\Livewire\Admin\Members\MemberTable;
use App\Models\Booking;
use App\Models\CourtSlot;
use App\Models\DeviceAccessToken;
use App\Models\LoyaltyAuditLog;
use App\Models\LoyaltyPoint;
use App\Models\Member;
use App\Models\MemberDeviceToken;
use App\Models\MemberNotification;
use App\Models\MemberOnboardingToken;
use App\Models\NotificationLog;
use App\Models\NotificationType;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionAuditLog;
use App\Models\User;
use App\Services\ApiFamilyService;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

it('deletes all financial records when a member is deleted via the admin panel', function () {
    $member = Member::factory()->create();

    $payment = Payment::factory()->create(['member_id' => $member->id]);
    $subscription = Subscription::factory()->create(['member_id' => $member->id]);

    Livewire::actingAs($this->admin)
        ->test(MemberTable::class)
        ->call('confirmDelete', $member->id)
        ->assertSet('showDeleteModal', true)
        ->call('delete')
        ->assertSet('showDeleteModal', false);

    expect(Payment::find($payment->id))->toBeNull();
    expect(Subscription::find($subscription->id))->toBeNull();
});

it('deletes platform audit logs tied to the member', function () {
    $member = Member::factory()->create();
    $type = NotificationType::factory()->create();
    $otherMember = Member::factory()->create();

    $notificationLog = NotificationLog::factory()->create(['member_id' => $member->id, 'notification_type_id' => $type->id]);
    $otherNotificationLog = NotificationLog::factory()->create(['member_id' => $otherMember->id, 'notification_type_id' => $type->id]);

    $auditLog = SubscriptionAuditLog::create([
        'subscription_id' => Subscription::factory()->create(['member_id' => $member->id])->id,
        'action' => 'suspend',
        'from_member_id' => $member->id,
        'to_member_id' => $otherMember->id,
    ]);

    Livewire::actingAs($this->admin)
        ->test(MemberTable::class)
        ->call('confirmDelete', $member->id)
        ->call('delete');

    expect(NotificationLog::find($notificationLog->id))->toBeNull();
    expect(NotificationLog::find($otherNotificationLog->id))->not->toBeNull();
    expect(SubscriptionAuditLog::find($auditLog->id))->toBeNull();
});

it('deletes court bookings and slots when a member is deleted', function () {
    $member = Member::factory()->create();

    $courtSlot = CourtSlot::create([
        'court_type' => 'tennis',
        'date' => now()->addDay(),
        'starts_at' => '10:00',
        'ends_at' => '11:00',
        'member_id' => $member->id,
    ]);

    $booking = Booking::create([
        'member_id' => $member->id,
        'court_slot_id' => $courtSlot->id,
        'date' => now()->addDay(),
        'status' => 'confirmed',
    ]);

    Livewire::actingAs($this->admin)
        ->test(MemberTable::class)
        ->call('confirmDelete', $member->id)
        ->call('delete');

    expect(CourtSlot::find($courtSlot->id))->toBeNull();
    expect(Booking::find($booking->id))->toBeNull();
});

it('deletes loyalty records when a member is deleted', function () {
    $member = Member::factory()->create();

    $loyaltyPoint = LoyaltyPoint::factory()->create(['member_id' => $member->id]);
    $auditLog = LoyaltyAuditLog::create([
        'member_id' => $member->id,
        'action' => 'credit',
        'points_changed' => 100,
        'balance_before' => 0,
        'balance_after' => 100,
        'source_type' => 'subscription',
        'source_id' => 1,
        'created_at' => now(),
    ]);

    Livewire::actingAs($this->admin)
        ->test(MemberTable::class)
        ->call('confirmDelete', $member->id)
        ->call('delete');

    expect(LoyaltyPoint::find($loyaltyPoint->id))->toBeNull();
    expect(LoyaltyAuditLog::find($auditLog->id))->toBeNull();
});

it('deletes device tokens, notifications, onboarding tokens, and device access tokens when a member is deleted', function () {
    $member = Member::factory()->create();

    $deviceToken = MemberDeviceToken::factory()->create(['member_id' => $member->id]);
    $notification = MemberNotification::factory()->create(['member_id' => $member->id]);
    $onboardingToken = MemberOnboardingToken::create([
        'member_id' => $member->id,
        'email' => $member->email,
        'token_hash' => sha1('test-onboarding-token'),
        'expires_at' => now()->addDay(),
    ]);
    $deviceAccess = DeviceAccessToken::create([
        'device_id' => (string) str()->uuid(),
        'token' => 'test-token',
        'app_version' => '1.0.0',
        'member_id' => $member->id,
        'platform' => 'android',
    ]);

    Livewire::actingAs($this->admin)
        ->test(MemberTable::class)
        ->call('confirmDelete', $member->id)
        ->call('delete');

    expect(MemberDeviceToken::find($deviceToken->id))->toBeNull();
    expect(MemberNotification::find($notification->id))->toBeNull();
    expect(MemberOnboardingToken::find($onboardingToken->id))->toBeNull();
    expect(DeviceAccessToken::find($deviceAccess->id))->toBeNull();
});

it('recursively deletes child accounts when the parent member is deleted', function () {
    $parent = Member::factory()->create();
    $child = Member::factory()->create(['parent_id' => $parent->id]);

    Livewire::actingAs($this->admin)
        ->test(MemberTable::class)
        ->call('confirmDelete', $parent->id)
        ->call('delete');

    expect(Member::withTrashed()->find($parent->id))->toBeNull();
    expect(Member::withTrashed()->find($child->id))->toBeNull();
});

it('deletes all associated data through the scheduled account deletion command', function () {
    $member = Member::factory()->create(['scheduled_for_deletion_at' => now()->subHour()]);
    $payment = Payment::factory()->create(['member_id' => $member->id]);

    $this->artisan(ProcessAccountDeletions::class)->assertSuccessful();

    expect(Member::withTrashed()->find($member->id))->toBeNull();
    expect(Payment::find($payment->id))->toBeNull();
});

it('deletes child account data when a child is removed from the family', function () {
    $parent = Member::factory()->create();
    $child = Member::factory()->create(['parent_id' => $parent->id]);
    $payment = Payment::factory()->create(['member_id' => $child->id]);

    $familyService = app(ApiFamilyService::class);
    $familyService->deleteChild($parent, $child);

    expect(Member::withTrashed()->find($child->id))->toBeNull();
    expect(Payment::find($payment->id))->toBeNull();
});
