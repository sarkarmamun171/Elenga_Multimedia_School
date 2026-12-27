<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\NoticeRequest;
use App\Models\ActivityLog;
use App\Models\Notice;
use Illuminate\Http\Request;

class NoticeController extends Controller
{
    public function index(Request $request)
    {
        $notices = Notice::with(['schoolClass:id,name', 'author:id,name'])
            ->when($request->search, fn ($q, $s) => $q->where('title', 'like', "%{$s}%"))
            ->when($request->audience, fn ($q, $a) => $q->where('audience', $a))
            ->when($request->status === 'active', fn ($q) => $q->active())
            ->when($request->status === 'expired', fn ($q) => $q->whereNotNull('expires_on')->where('expires_on', '<', today()))
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(10);

        return response()->json([
            'notices' => $notices->getCollection()->map(fn ($n) => $this->format($n)),
            'meta'    => [
                'current_page' => $notices->currentPage(),
                'last_page'    => $notices->lastPage(),
                'total'        => $notices->total(),
            ],
        ]);
    }

    public function store(NoticeRequest $request)
    {
        $notice = Notice::create([
            ...$this->payload($request),
            'created_by' => $request->user()->id,
        ]);

        ActivityLog::record('notice.create', "নোটিশ দেওয়া হয়েছে: {$notice->title}", '📢');

        return response()->json([
            'message' => 'নোটিশ প্রকাশ হয়েছে।',
            'notice'  => $this->format($notice->load(['schoolClass:id,name', 'author:id,name'])),
        ], 201);
    }

    public function update(NoticeRequest $request, Notice $notice)
    {
        $notice->update($this->payload($request));

        ActivityLog::record('notice.update', "নোটিশ বদলানো হয়েছে: {$notice->title}", '✏️');

        return response()->json([
            'message' => 'নোটিশ হালনাগাদ হয়েছে।',
            'notice'  => $this->format($notice->load(['schoolClass:id,name', 'author:id,name'])),
        ]);
    }

    public function togglePin(Notice $notice)
    {
        $notice->update(['is_pinned' => ! $notice->is_pinned]);

        return response()->json([
            'message'   => $notice->is_pinned ? 'নোটিশ পিন করা হয়েছে।' : 'পিন সরানো হয়েছে।',
            'is_pinned' => $notice->is_pinned,
        ]);
    }

    public function destroy(Notice $notice)
    {
        $title = $notice->title;
        $notice->delete();

        ActivityLog::record('notice.delete', "নোটিশ মোছা হয়েছে: {$title}", '🗑️');

        return response()->json(['message' => 'নোটিশ মোছা হয়েছে।']);
    }

    // সংরক্ষণের আগে ডেটা গুছিয়ে নেওয়ার একমাত্র জায়গা
    private function payload(NoticeRequest $request): array
    {
        $data = $request->validated();

        // Class না হলে Class-এর সাথে যুক্ত থাকবে না
        if ($data['audience'] !== 'class') {
            $data['school_class_id'] = null;
        }

        $data['is_pinned'] = $request->boolean('is_pinned');

        // নিরাপত্তা: শুধু "সবার জন্য" নোটিশই ওয়েবসাইটে যেতে পারবে
        $data['show_on_website'] = $data['audience'] === 'all' && $request->boolean('show_on_website');

        return $data;
    }

    private function format(Notice $n): array
    {
        return [
            'id'              => $n->id,
            'title'           => $n->title,
            'body'            => $n->body,
            'audience'        => $n->audience,
            'school_class_id' => $n->school_class_id,
            'class'           => $n->schoolClass?->name,
            'is_pinned'       => $n->is_pinned,
            'show_on_website' => $n->show_on_website,
            'expires_on'      => $n->expires_on?->toDateString(),
            'expired'         => $n->expires_on?->isPast() && ! $n->expires_on->isToday(),
            'author'          => $n->author?->name,
            'created_at'      => $n->created_at->toDateString(),
        ];
    }
}