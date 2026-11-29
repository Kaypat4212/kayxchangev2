<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserStory;
use App\Services\UserStoryNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminUserStoryController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(\Illuminate\Support\Facades\Schema::hasTable('user_stories')
            && \Illuminate\Support\Facades\Schema::hasColumn('user_stories', 'status'), 503, 'Apply the user story review migration to enable moderation.');

        $status = $request->query('status', 'pending');
        $statuses = ['pending', 'approved', 'rejected'];
        if (!in_array($status, $statuses, true)) $status = 'pending';

        $stories = UserStory::with(['user:id,name,email,profile_picture', 'reviewer:id,name'])
            ->where('status', $status)->latest()->paginate(20)->withQueryString();
        $counts = [
            'pending' => UserStory::where('status', 'pending')->count(),
            'approved' => UserStory::where('status', 'approved')->count(),
            'rejected' => UserStory::where('status', 'rejected')->count(),
        ];

        return view('admin.user-stories.index', compact('stories', 'status', 'counts'));
    }

    public function approve(Request $request, UserStory $story, UserStoryNotificationService $notifications)
    {
        $approved = DB::transaction(function () use ($story): ?UserStory {
            $locked = UserStory::query()->lockForUpdate()->findOrFail($story->id);
            if ($locked->status !== 'pending') return null;
            $locked->update([
                'status' => 'approved',
                'review_note' => null,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'expires_at' => now()->addHours(24),
            ]);
            return $locked->fresh('user');
        });

        if (!$approved) return back()->with('error', 'This story has already been reviewed. Refresh the queue.');
        $notifications->reviewed($approved);

        return back()->with('success', 'Story approved and published for 24 hours. The user has been notified.');
    }

    public function reject(Request $request, UserStory $story, UserStoryNotificationService $notifications)
    {
        $data = $request->validate(['review_note' => 'nullable|string|max:500']);
        $rejected = DB::transaction(function () use ($story, $data): ?UserStory {
            $locked = UserStory::query()->lockForUpdate()->findOrFail($story->id);
            if ($locked->status !== 'pending') return null;
            $locked->update([
                'status' => 'rejected',
                'review_note' => trim((string) ($data['review_note'] ?? '')) ?: null,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
            return $locked->fresh('user');
        });

        if (!$rejected) return back()->with('error', 'This story has already been reviewed. Refresh the queue.');
        $notifications->reviewed($rejected);

        return back()->with('success', 'Story declined. The user has been notified.');
    }
}
