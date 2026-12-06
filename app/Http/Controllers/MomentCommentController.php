<?php

namespace App\Http\Controllers;

use App\Services\Inbox;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MomentCommentController extends Controller
{
    public function __construct(private Visibility $visibility) {}

    public function index(Request $request, int $moment)
    {
        $viewer = $request->user()?->id;
        $this->visibleMoment($request, $moment);
        $data = $request->validate(['before' => 'sometimes|integer|min:1']);
        $comments = DB::table('moment_comments as comment')
            ->join('users as u', 'u.id', '=', 'comment.user_id')
            ->where(['comment.moment_id' => $moment, 'u.status' => 'active'])
            ->when($viewer, fn ($query) => $query->whereNotExists(fn ($blocks) => $blocks->selectRaw('1')->from('blocks')
                ->where(fn ($pair) => $pair->where('user_id', $viewer)->whereColumn('blocked_id', 'comment.user_id'))
                ->orWhere(fn ($pair) => $pair->where('blocked_id', $viewer)->whereColumn('user_id', 'comment.user_id'))))
            ->when(isset($data['before']), fn ($query) => $query->where('comment.id', '<', $data['before']))
            ->latest('comment.id')->limit(16)
            ->get(['comment.id', 'comment.user_id', 'comment.body', 'comment.created_at', 'u.name', 'u.avatar_path', 'u.visibility']);

        $items = $comments->take(15)->map(fn ($comment) => [
            'id' => $comment->id,
            'body' => $comment->body,
            'name' => $comment->name,
            'created_at' => $comment->created_at,
            'avatar_url' => $comment->avatar_path && ($comment->visibility === 'public' || $comment->user_id === $viewer)
                ? '/avatar/'.$comment->user_id : null,
            'can_delete' => $comment->user_id === $viewer,
        ])->values();

        return response()->json([
            'items' => $items,
            'next_before' => $comments->count() > 15 ? $items->last()['id'] : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, int $moment, Inbox $inbox)
    {
        $data = $request->validate(['body' => 'required|string|max:500']);
        $user = $request->user();
        DB::transaction(function () use ($request, $user, $moment, $data, $inbox) {
            $post = $this->visibleMoment($request, $moment);
            DB::table('moment_comments')->insert([
                'moment_id' => $moment,
                'user_id' => $user->id,
                'body' => $data['body'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            if ($post->user_id !== $user->id) {
                $inbox->send($post->user_id, 'comment', 'Komentar baru', $user->name.' mengomentari momenmu.', url: '/moments?moment='.$moment.'#comments');
            }
        }, 3);

        return response()->json(['message' => 'Komentar dikirim.'], 201);
    }

    public function destroy(Request $request, int $moment, int $comment)
    {
        $this->visibleMoment($request, $moment);
        $deleted = DB::table('moment_comments')->where([
            'id' => $comment, 'moment_id' => $moment, 'user_id' => $request->user()->id,
        ])->delete();
        abort_unless($deleted, 404);

        return response()->json(['message' => 'Komentar dihapus.']);
    }

    private function visibleMoment(Request $request, int $id): object
    {
        $post = $this->visibility->moments($request->user())->where('m.id', $id)->first(['m.user_id']);
        abort_unless($post, 404, 'Momen ini sudah tidak tersedia.');

        return $post;
    }
}
