<?php

namespace App\Services\Members;

use App\DTOs\UpdateProfileDTO;
use App\Models\Member;
use App\Notifications\AccountDeletionScheduled;
use App\Repositories\Members\MemberRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MemberService
{
    public function __construct(
        protected MemberRepository $memberRepository
    ) {}

    /**
     * Update member profile with mapped data and return refreshed model.
     */
    public function updateProfile(Member $member, UpdateProfileDTO $dto): Member
    {
        return $this->memberRepository->updateProfile($member, $dto->toArray());
    }

    public function uploadAvatar(Member $member, UploadedFile $file): Member
    {
        $this->deleteStoredAvatarFile($member);

        // Uses the default filesystem disk (e.g. S3 on production)
        $disk = config('filesystems.default');
        $path = $file->store('members/avatars', $disk);

        return $this->memberRepository->updateProfile($member, ['avatar' => $path]);
    }

    public function deleteAvatar(Member $member): Member
    {
        $this->deleteStoredAvatarFile($member);

        return $this->memberRepository->updateProfile($member, ['avatar' => null]);
    }

    private function deleteStoredAvatarFile(Member $member): void
    {
        if (blank($member->avatar) || filter_var($member->avatar, FILTER_VALIDATE_URL)) {
            return;
        }

        $disk = config('filesystems.default');
        Storage::disk($disk)->delete($member->avatar);
    }

    /**
     * Schedule account deletion and notify the member.
     */
    public function scheduleAccountDeletion(Member $member, int $hours = 48): void
    {
        $this->memberRepository->scheduleDeletion($member, now()->addHours($hours));

        $member->children()->each(function (Member $child) use ($hours) {
            $this->memberRepository->scheduleDeletion($child, now()->addHours($hours));
        });

        $member->notify(new AccountDeletionScheduled);

        // Revoke all tokens
        $member->tokens()->delete();
    }
}
