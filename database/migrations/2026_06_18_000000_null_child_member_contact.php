<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Child members previously copied the parent's email/phone onto their own
     * row. That duplicated the parent's contact in `members`, which broke
     * complete-registration's unique email/phone check ("email already taken")
     * and made identifier-based member resolution ambiguous. Children inherit
     * the parent's contact via the fallback_email / fallback_phone accessors,
     * so their own email/phone should be null.
     */
    public function up(): void
    {
        DB::table('members')
            ->whereNotNull('parent_id')
            ->update([
                'email' => null,
                'phone' => null,
            ]);
    }

    /**
     * Irreversible data cleanup — children's original contact is not stored
     * separately and is recoverable from the parent via fallback accessors.
     */
    public function down(): void
    {
        // No-op.
    }
};
