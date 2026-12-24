<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use Illuminate\Http\Request;

class NoticeFeedController extends Controller
{
    public function index(Request $request)
    {
        $limit = min((int) $request->get('limit', 20), 50);

        $notices = Notice::with('author:id,name')
            ->visibleTo($request->user())   // নিরাপত্তার মূল জায়গা
            ->active()
            ->orderByDesc('is_pinned')
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn ($n) => [
                'id'         => $n->id,
                'title'      => $n->title,
                'body'       => $n->body,
                'is_pinned'  => $n->is_pinned,
                'author'     => $n->author?->name,
                'created_at' => $n->created_at->toDateString(),
                'expires_on' => $n->expires_on?->toDateString(),
            ]);

        return response()->json(['notices' => $notices]);
    }
}