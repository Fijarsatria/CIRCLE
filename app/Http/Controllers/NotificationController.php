<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['before' => 'sometimes|integer|min:1', 'summary' => 'sometimes|boolean']);
        $inbox = DB::table('user_notifications')->where('user_id', $request->user()->id);
        $result = [
            'unread' => (clone $inbox)->whereNull('read_at')->count(),
            'account_status' => $request->user()->status,
        ];

        if (! ($data['summary'] ?? false)) {
            $items = $inbox->when(isset($data['before']), fn ($query) => $query->where('id', '<', $data['before']))
                ->orderByDesc('id')->limit(21)->get(['id', 'type', 'title', 'message', 'reason', 'url', 'read_at', 'created_at']);
            $result['items'] = $items->take(20)->values();
            $result['next_before'] = $items->count() > 20 ? $result['items']->last()->id : null;
        }

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request)
    {
        $data = $request->validate(['id' => 'required_without:through|prohibits:through|integer|min:1', 'through' => 'required_without:id|prohibits:id|integer|min:1']);
        $inbox = DB::table('user_notifications')->where('user_id', $request->user()->id);

        (clone $inbox)->whereNull('read_at')
            ->when(isset($data['id']), fn ($query) => $query->where('id', $data['id']), fn ($query) => $query->where('id', '<=', $data['through']))
            ->update(['read_at' => now()]);

        return response()->json(['unread' => $inbox->whereNull('read_at')->count()]);
    }
}
