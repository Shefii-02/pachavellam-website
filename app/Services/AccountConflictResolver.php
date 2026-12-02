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
            $this->mergeUserData($temporary->getKey(), $existing->getKey());
            $this->mergeMorphAssignments($temporary->getKey(), $existing->getKey());
            $this->deleteMorphAssignments($temporary->getKey());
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

        $this->deleteMorphAssignments($userId);
        if (Schema::hasTable('personal_access_tokens')) {
            DB::table('personal_access_tokens')->where('tokenable_type', User::class)->where('tokenable_id', $userId)->delete();
        }

        // Other rows with foreign keys are cascaded or detached by the database.
    }

    /** Reassign per-user rows and user references to the surviving account. */
    private function mergeUserData(int $fromId, int $toId): void
    {
        $userReferenceColumns = [
            'user_id', 'sender_id', 'created_by', 'invited_by', 'mentioned_user_id',
            'referrer_id', 'referred_id', 'last_message_sender_id', 'deleted_by',
            'added_by', 'cancelled_by', 'updated_by', 'owner_id', 'student_id',
            'teacher_id', 'recipient_id',
        ];

        foreach (Schema::getTables() as $tableInfo) {
            $table = $tableInfo['name'] ?? null;
            $tableType = strtolower((string) ($tableInfo['type'] ?? ''));
            if (!is_string($table) || $table === 'users' || in_array($tableType, ['view', 'system view', 'materialized view'], true)) {
                continue;
            }

            $columns = Schema::getColumnListing($table);
            foreach ($userReferenceColumns as $column) {
                if (!in_array($column, $columns, true)) {
                    continue;
                }

                // Revoke the temporary account's sessions and API credentials; the merged user signs in afresh.
                if ($column === 'user_id' && in_array($table, ['sessions', 'device_sessions', 'user_sessions'], true)) {
                    DB::table($table)->where($column, $fromId)->delete();
                    continue;
                }

                // Discussion sender ids are legacy strings; other user references are numeric.
                $from = $table === 'daily_exam_discussion' && $column === 'sender_id' ? (string) $fromId : $fromId;
                $to = $table === 'daily_exam_discussion' && $column === 'sender_id' ? (string) $toId : $toId;
                $this->moveReferenceColumn($table, $column, $from, $to);
            }
        }
    }

    /** Move one user reference, dropping only rows that collide with the same unique relationship. */
    private function moveReferenceColumn(string $table, string $column, int|string $from, int|string $to): void
    {
        $indexes = Schema::getIndexes($table);
        $uniqueIndexes = array_values(array_filter($indexes, fn ($index) =>
            (($index['unique'] ?? false) || ($index['primary'] ?? false))
            && in_array($column, $index['columns'] ?? [], true)
        ));

        $rows = DB::table($table)->where($column, $from)->get();
        foreach ($rows as $row) {
            $conflict = null;
            foreach ($uniqueIndexes as $index) {
                $query = DB::table($table)->where($column, $to);
                foreach (array_diff($index['columns'], [$column]) as $otherColumn) {
                    $value = $row->{$otherColumn};
                    $value === null ? $query->whereNull($otherColumn) : $query->where($otherColumn, $value);
                }
                $conflict = $query->first();
                if ($conflict) {
                    break;
                }
            }

            if ($conflict) {
                if ($table === 'class_watch_logs' && $column === 'user_id') {
                    $this->mergeClassWatchLog($conflict, $row);
                } elseif ($table === 'omr_exam_times' && $column === 'user_id') {
                    $this->mergeOmrExamTime($conflict, $row);
                }
                $this->deleteRow($table, $row, $index['columns'] ?? [$column]);
                continue;
            }

            $this->rowQuery($table, $row, $column, $from)->update([$column => $to]);
        }
    }

    private function mergeClassWatchLog(object $existing, object $incoming): void
    {
        $latestIncoming = ($incoming->last_watched_at ?? '') > ($existing->last_watched_at ?? '');
        DB::table('class_watch_logs')->where('id', $existing->id)->update([
            'watched_seconds' => (int) $existing->watched_seconds + (int) $incoming->watched_seconds,
            'views' => (int) $existing->views + (int) $incoming->views,
            'completed' => (bool) $existing->completed || (bool) $incoming->completed,
            'first_watched_at' => min(array_filter([$existing->first_watched_at, $incoming->first_watched_at]) ?: [null]),
            'last_watched_at' => max(array_filter([$existing->last_watched_at, $incoming->last_watched_at]) ?: [null]),
            'last_position_seconds' => $latestIncoming ? $incoming->last_position_seconds : $existing->last_position_seconds,
            'updated_at' => max((string) $existing->updated_at, (string) $incoming->updated_at),
        ]);
    }

    private function mergeOmrExamTime(object $existing, object $incoming): void
    {
        if (($incoming->updated_at ?? '') > ($existing->updated_at ?? '')) {
            DB::table('omr_exam_times')->where('id', $existing->id)->update([
                'seconds' => $incoming->seconds,
                'updated_at' => $incoming->updated_at,
            ]);
        }
    }

    private function rowQuery(string $table, object $row, string $referenceColumn, int|string $referenceValue)
    {
        $query = DB::table($table)->where($referenceColumn, $referenceValue);
        if (Schema::hasColumn($table, 'id') && isset($row->id)) {
            return $query->where('id', $row->id);
        }

        foreach (Schema::getColumnListing($table) as $column) {
            if ($column === $referenceColumn) {
                continue;
            }
            $value = $row->{$column};
            $value === null ? $query->whereNull($column) : $query->where($column, $value);
        }

        return $query;
    }

    private function deleteRow(string $table, object $row, array $keyColumns): void
    {
        if (Schema::hasColumn($table, 'id') && isset($row->id)) {
            DB::table($table)->where('id', $row->id)->delete();
            return;
        }

        $query = DB::table($table);
        foreach (array_unique($keyColumns) as $column) {
            $value = $row->{$column};
            $value === null ? $query->whereNull($column) : $query->where($column, $value);
        }
        $query->delete();
    }

    private function mergeMorphAssignments(int $fromId, int $toId): void
    {
        if (Schema::hasTable('personal_access_tokens')) {
            DB::table('personal_access_tokens')->where('tokenable_type', User::class)->where('tokenable_id', $fromId)->delete();
        }

        foreach (['model_has_roles' => 'role_id', 'model_has_permissions' => 'permission_id'] as $table => $assignmentColumn) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $rows = DB::table($table)->where('model_type', User::class)->where('model_id', $fromId)->get();
            foreach ($rows as $row) {
                $exists = DB::table($table)->where('model_type', User::class)->where('model_id', $toId)
                    ->where($assignmentColumn, $row->{$assignmentColumn})->exists();
                if ($exists) {
                    DB::table($table)->where('model_type', User::class)->where('model_id', $fromId)
                        ->where($assignmentColumn, $row->{$assignmentColumn})->delete();
                } else {
                    DB::table($table)->where('model_type', User::class)->where('model_id', $fromId)
                        ->where($assignmentColumn, $row->{$assignmentColumn})->update(['model_id' => $toId]);
                }
            }
        }
    }

    private function deleteMorphAssignments(int $userId): void
    {
        foreach (['model_has_roles', 'model_has_permissions'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->where('model_type', User::class)->where('model_id', $userId)->delete();
            }
        }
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
