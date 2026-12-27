<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Recipients
{
    public function __construct(private Visibility $visibility) {}

    public const RULES = [
        'circles' => 'sometimes|array|list|max:30', 'circles.*' => 'integer|min:1|distinct',
        'friends' => 'sometimes|array|list|max:50', 'friends.*' => 'integer|min:1|distinct',
    ];

    public function resolve(int $user, array $targets, bool $strict = false): Collection
    {
        $circles = collect($targets['circles'] ?? [])->map(fn ($id) => (int) $id);
        $friends = collect($targets['friends'] ?? [])->map(fn ($id) => (int) $id);
        $allowed = DB::table('circle_members')->where(['user_id' => $user, 'state' => 'accepted'])->whereIn('circle_id', $circles)->pluck('circle_id');
        $ok = $this->visibility->activeFriendIds($user)->whereIn('id', $friends)->pluck('id');
        if ($strict && ($ok->count() !== $friends->count() || $allowed->count() !== $circles->count())) {
            throw ValidationException::withMessages(['targets' => 'Periksa kembali pertemanan dan keanggotaan Circle.']);
        }
        $ids = DB::table('circle_members')->whereIn('circle_id', $allowed)->where('state', 'accepted')->pluck('user_id')->merge($ok)->unique();

        return DB::table('users')->where('status', 'active')->where('id', '!=', $user)->whereIn('id', $ids)
            ->whereNotIn('id', DB::table('blocks')->where('user_id', $user)->select('blocked_id'))
            ->whereNotIn('id', DB::table('blocks')->where('blocked_id', $user)->select('user_id'))->pluck('id');
    }
}
