<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AccountConflictResolver
{
    /** Keep the verified mobile account's number and remove the temporary account. */
    public function continueWithExisting(User $existing, User $temporary, string $name, string $googleId): User
    {
        $image = (string) $temporary->image;
        $resolvedUser = DB::transaction(function () use ($existing, $temporary, $name, $googleId) {
            $existing = User::whereKey($existing->id)->lockForUpdate()->firstOrFail();
            $temporary = User::whereKey($temporary->id)->lockForUpdate()->firstOrFail();

            if (!$temporary->mobile || !$temporary->mobile_verified_at) {
                throw new RuntimeException('The new mobile number must be verified before accounts can be combined.');
            }

            $mobile = $temporary->mobile;
            $verifiedAt = $temporary->mobile_verified_at;
            $this->deleteUserData($temporary);
            $temporary->delete();

            $existing->mobile = $mobile;
            $existing->mobile_verified_at = $verifiedAt;
            $existing->google_id = $existing->google_id ?: $googleId;
            $existing->name = $existing->name ?: $name;
            $existing->filled_column = 2;
            $existing->save();

            return $existing;
        });

        $this->deleteLocalImage($image);
        return $resolvedUser;
    }

    /** Keep the mobile account, assign the verified Google email, and remove the old account. */
    public function startFresh(User $existing, User $temporary, string $email, string $name, string $googleId): User
    {
        $image = (string) $existing->image;
        $resolvedUser = DB::transaction(function () use ($existing, $temporary, $email, $name, $googleId) {
            $existing = User::whereKey($existing->id)->lockForUpdate()->firstOrFail();
            $temporary = User::whereKey($temporary->id)->lockForUpdate()->firstOrFail();

            if (!$temporary->mobile || !$temporary->mobile_verified_at) {
                throw new RuntimeException('The new mobile number must be verified before the account can be kept.');
            }

            $this->deleteUserData($existing);
            $existing->delete();

            $temporary->name = $name;
            $temporary->email = $email;
            $temporary->google_id = $googleId;
            $temporary->email_verified_at = now();
            $temporary->filled_column = 2;
            $temporary->save();

            return $temporary;
        });

        $this->deleteLocalImage($image);
        return $resolvedUser;
    }

    /** Remove rows owned by the account before deleting the user record. */
    private function deleteUserData(User $user): void
    {
        $userId = $user->getKey();
        // Clean every table whose user_id column represents user-owned rows.
        foreach (Schema::getTables() as $tableInfo) {
            $table = $tableInfo['name'] ?? null;
            $tableType = strtolower((string) ($tableInfo['type'] ?? ''));
            if (!is_string($table) || $table === 'users' || in_array($tableType, ['view', 'system view', 'materialized view'], true)) {
                continue;
            }

            if (in_array('user_id', Schema::getColumnListing($table), true)) {
                DB::table($table)->where('user_id', $userId)->delete();
            }
        }

        // Legacy ownership links that do not use user_id.
        if (Schema::hasTable('referrals')) {
            DB::table('referrals')->where('referrer_id', $userId)->orWhere('referred_id', $userId)->delete();
        }
        if (Schema::hasTable('daily_exam_discussion')) {
            DB::table('daily_exam_discussion')->where('sender_id', (string) $userId)->delete();
        }
        if (Schema::hasTable('messages') && in_array('sender_id', Schema::getColumnListing('messages'), true)) {
            DB::table('messages')->where('sender_id', $userId)->delete();
        }
        if (Schema::hasTable('staff_chat_messages') && in_array('sender_id', Schema::getColumnListing('staff_chat_messages'), true)) {
            DB::table('staff_chat_messages')->where('sender_id', $userId)->delete();
        }

        // Other rows with foreign keys are cascaded or detached by the database.
    }

    private function deleteLocalImage(string $image): void
    {
        if ($image === '' || preg_match('#^https?://#i', $image)) {
            return;
        }

        $path = str_starts_with($image, 'users/') ? $image : 'users/' . $image;
        if (!User::where('image', $image)->exists()) {
            Storage::disk('public')->delete($path);
        }
    }
}
