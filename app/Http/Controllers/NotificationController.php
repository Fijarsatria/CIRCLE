<?php

namespace App\Http\Controllers;

use App\Services\ChatReceipts;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index(Request $request, ChatReceipts $receipts)
    {
        $data = $request->validate([
            'category' => 'sometimes|in:social,journey,account,all',
            'before' => 'sometimes|integer|min:1',
            'summary' => 'sometimes|boolean',
            'after' => 'sometimes|integer|min:0',
        ]);
        $inbox = DB::table('user_notifications')->where('user_id', $request->user()->id);
        // Batasi satu respons pada ID yang sama agar pesan saat polling tidak terlewat.
        $latestId = (int) (clone $inbox)->max('id');
        $result = [
            ...$this->unreadCounts($inbox),
            'account_status' => $request->user()->status,
            'latest_id' => $latestId,
        ];

        if (($data['summary'] ?? false) && $request->user()->status === 'active') {
            $result['delivery_ids'] = $receipts->pendingDeliveryIds($request->user()->id);
        }

        if (isset($data['after'])) {
            $result['safety_alerts'] = (clone $inbox)->whereNull('read_at')->where('id', '<=', $latestId)->where(function ($q) use ($data) {
                $q->where(fn ($signal) => $signal->where('type', 'sos')->where('created_at', '>', now()->subMinutes(30)))
                    ->orWhere(fn ($event) => $event->where('type', 'journey')->where('id', '>', $data['after']));
            })->latest('id')->limit(5)->get(['id', 'type', 'title', 'message', 'url']);
            $result['chat_alerts'] = $request->user()->status === 'active'
                ? (clone $inbox)->where('type', 'chat')->whereNull('read_at')
                    ->where('id', '>', $data['after'])->where('id', '<=', $latestId)
                    ->orderByDesc('id')->limit(20)->get(['id', 'title', 'message', 'url'])->reverse()->values()
                : [];
        }

        if (! ($data['summary'] ?? false)) {
            // Filter hanya mengubah daftar. Badge, SOS, dan tanda terima chat tetap global.
            $types = match ($data['category'] ?? 'all') {
                'journey' => ['journey', 'sos'],
                'social' => ['chat', 'friend', 'circle', 'comment', 'follow', 'community'],
                'account' => ['account', 'report', 'moderation', 'block'],
                default => [],
            };
            $items = $inbox->when($types, fn ($query) => $query->whereIn('type', $types))
                ->when(isset($data['before']), fn ($query) => $query->where('id', '<', $data['before']))
                ->orderByDesc('id')->limit(21)->get(['id', 'type', 'title', 'message', 'reason', 'url', 'read_at', 'created_at']);
            $result['items'] = $items->take(20)->values();
            $result['next_before'] = $items->count() > 20 ? $result['items']->last()->id : null;
        }

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request)
    {
        $data = $request->validate([
            'id' => 'required_without_all:through,ids|prohibits:through,ids|integer|min:1',
            'through' => 'required_without_all:id,ids|prohibits:id,ids|integer|min:1',
            'ids' => 'required_without_all:id,through|prohibits:id,through|array|list|min:1|max:100',
            'ids.*' => 'required|integer|min:1',
        ]);
        $inbox = DB::table('user_notifications')->where('user_id', $request->user()->id);
        $unread = (clone $inbox)->whereNull('read_at');

        if (isset($data['through'])) {
            $unread->where('id', '<=', $data['through']);
        } else {
            $unread->whereIn('id', $data['ids'] ?? [$data['id']]);
        }

        $unread->update(['read_at' => now()]);

        return response()->json($this->unreadCounts($inbox))->header('Cache-Control', 'private, no-store');
    }

    private function unreadCounts(Builder $inbox): array
    {
        $counts = (clone $inbox)->whereNull('read_at')
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')->pluck('total', 'type');

        return [
            'unread' => $counts->sum(),
            'unread_by_type' => [
                'chat' => (int) $counts->get('chat', 0),
                'friend' => (int) $counts->get('friend', 0),
            ],
        ];
    }
}
