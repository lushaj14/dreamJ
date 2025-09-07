<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Community\Models\CommunityPost;
use App\Domain\Auth\Models\User;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommunityModerationController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin');
    }

    /**
     * Get moderation queue - posts that need review
     */
    public function queue(Request $request): JsonResponse
    {
        $this->authorize('moderateCommunity', AdminController::class);

        $query = CommunityPost::with(['user', 'reactions'])
                    ->withCount(['reactions', 'reports'])
                    ->when($request->status, function ($q, $status) {
                        $q->where('moderation_status', $status);
                    })
                    ->when($request->flagged, function ($q) {
                        $q->where('is_flagged', true);
                    })
                    ->when($request->search, function ($q, $search) {
                        $q->where('content', 'like', "%{$search}%");
                    });

        // Default to pending and flagged posts
        if (!$request->has('status')) {
            $query->where(function ($q) {
                $q->where('moderation_status', 'pending')
                  ->orWhere('is_flagged', true);
            });
        }

        $posts = $query->orderBy('created_at', 'desc')
                      ->paginate($request->per_page ?? 25);

        return response()->json($posts);
    }

    /**
     * Get all community posts with moderation info
     */
    public function posts(Request $request): JsonResponse
    {
        $this->authorize('moderateCommunity', AdminController::class);

        $query = CommunityPost::with(['user', 'reactions'])
                    ->withCount(['reactions', 'reports'])
                    ->when($request->user_id, function ($q, $userId) {
                        $q->where('user_id', $userId);
                    })
                    ->when($request->moderation_status, function ($q, $status) {
                        $q->where('moderation_status', $status);
                    })
                    ->when($request->search, function ($q, $search) {
                        $q->where('content', 'like', "%{$search}%")
                          ->orWhereHas('user', function ($userQ) use ($search) {
                              $userQ->where('name', 'like', "%{$search}%");
                          });
                    });

        $posts = $query->orderBy($request->sort ?? 'created_at', $request->direction ?? 'desc')
                      ->paginate($request->per_page ?? 25);

        return response()->json($posts);
    }

    /**
     * Get specific post for moderation
     */
    public function show(CommunityPost $post): JsonResponse
    {
        $this->authorize('moderateCommunity', AdminController::class);

        $post->load([
            'user',
            'reactions.user',
            'reports.reporter',
            'dream',
        ]);

        // Get moderation history
        $moderationHistory = AuditLog::where('resource_type', CommunityPost::class)
                                   ->where('resource_id', $post->id)
                                   ->with('user')
                                   ->orderBy('created_at', 'desc')
                                   ->get();

        return response()->json([
            'post' => $post,
            'moderation_history' => $moderationHistory,
        ]);
    }

    /**
     * Approve a community post
     */
    public function approve(Request $request, CommunityPost $post): JsonResponse
    {
        $this->authorize('moderateCommunity', AdminController::class);

        $request->validate([
            'note' => 'nullable|string|max:500',
        ]);

        $post->update([
            'moderation_status' => 'approved',
            'is_flagged' => false,
            'moderated_at' => now(),
            'moderated_by' => auth()->id(),
            'moderation_note' => $request->note,
        ]);

        AuditLog::logModerationAction('post_approved', $post, [
            'note' => $request->note,
            'previous_status' => $post->getOriginal('moderation_status'),
        ]);

        return response()->json([
            'post' => $post->fresh(),
            'message' => 'Post approved successfully',
        ]);
    }

    /**
     * Reject/remove a community post
     */
    public function reject(Request $request, CommunityPost $post): JsonResponse
    {
        $this->authorize('moderateCommunity', AdminController::class);

        $request->validate([
            'reason' => 'required|string|max:500',
            'notify_user' => 'boolean',
            'permanent_delete' => 'boolean',
        ]);

        $post->update([
            'moderation_status' => 'rejected',
            'is_flagged' => false,
            'moderated_at' => now(),
            'moderated_by' => auth()->id(),
            'moderation_note' => $request->reason,
        ]);

        if ($request->permanent_delete) {
            $post->delete();
        }

        AuditLog::logModerationAction('post_rejected', $post, [
            'reason' => $request->reason,
            'notify_user' => $request->notify_user,
            'permanent_delete' => $request->permanent_delete,
        ]);

        // TODO: Send notification to user if requested

        return response()->json([
            'message' => 'Post rejected successfully',
        ]);
    }

    /**
     * Flag a post for review
     */
    public function flag(Request $request, CommunityPost $post): JsonResponse
    {
        $this->authorize('moderateCommunity', AdminController::class);

        $request->validate([
            'reason' => 'required|string|max:500',
            'severity' => 'in:low,medium,high',
        ]);

        $post->update([
            'is_flagged' => true,
            'flag_reason' => $request->reason,
            'flag_severity' => $request->severity ?? 'medium',
            'flagged_at' => now(),
            'flagged_by' => auth()->id(),
        ]);

        AuditLog::logModerationAction('post_flagged', $post, [
            'reason' => $request->reason,
            'severity' => $request->severity,
        ]);

        return response()->json([
            'post' => $post->fresh(),
            'message' => 'Post flagged for review',
        ]);
    }

    /**
     * Unflag a post
     */
    public function unflag(CommunityPost $post): JsonResponse
    {
        $this->authorize('moderateCommunity', AdminController::class);

        $post->update([
            'is_flagged' => false,
            'flag_reason' => null,
            'flag_severity' => null,
            'flagged_at' => null,
            'flagged_by' => null,
        ]);

        AuditLog::logModerationAction('post_unflagged', $post);

        return response()->json([
            'post' => $post->fresh(),
            'message' => 'Post unflagged successfully',
        ]);
    }

    /**
     * Bulk moderate posts
     */
    public function bulkModerate(Request $request): JsonResponse
    {
        $this->authorize('moderateCommunity', AdminController::class);

        $request->validate([
            'post_ids' => 'required|array|min:1',
            'post_ids.*' => 'exists:community_posts,id',
            'action' => 'required|in:approve,reject,flag,unflag,delete',
            'reason' => 'required_if:action,reject,flag|string|max:500',
            'notify_users' => 'boolean',
        ]);

        $posts = CommunityPost::whereIn('id', $request->post_ids)->get();
        $processed = [];

        DB::beginTransaction();
        try {
            foreach ($posts as $post) {
                $processed[] = $this->processBulkAction($post, $request->action, $request->all());
            }

            AuditLog::logModerationAction('bulk_moderation', null, [
                'action' => $request->action,
                'post_count' => count($posts),
                'post_ids' => $request->post_ids,
                'reason' => $request->reason,
            ]);

            DB::commit();

            return response()->json([
                'processed' => $processed,
                'message' => "Bulk {$request->action} completed successfully",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Bulk operation failed'], 500);
        }
    }

    /**
     * Get moderation statistics
     */
    public function statistics(): JsonResponse
    {
        $this->authorize('viewReports', AdminController::class);

        $stats = [
            'total_posts' => CommunityPost::count(),
            'pending_moderation' => CommunityPost::where('moderation_status', 'pending')->count(),
            'flagged_posts' => CommunityPost::where('is_flagged', true)->count(),
            'approved_posts' => CommunityPost::where('moderation_status', 'approved')->count(),
            'rejected_posts' => CommunityPost::where('moderation_status', 'rejected')->count(),
            'posts_today' => CommunityPost::whereDate('created_at', today())->count(),
            'reports_today' => DB::table('community_reports')->whereDate('created_at', today())->count(),
        ];

        // Activity by moderator
        $moderatorActivity = AuditLog::where('action', 'like', 'post_%')
                                   ->whereDate('created_at', '>=', now()->subDays(7))
                                   ->with('user:id,name')
                                   ->get()
                                   ->groupBy('user.name')
                                   ->map(function ($logs) {
                                       return $logs->count();
                                   });

        return response()->json([
            'statistics' => $stats,
            'moderator_activity' => $moderatorActivity,
        ]);
    }

    /**
     * Get user's community activity and moderation history
     */
    public function userActivity(User $user): JsonResponse
    {
        $this->authorize('viewReports', AdminController::class);

        $user->load([
            'communityPosts' => fn($q) => $q->orderBy('created_at', 'desc')->limit(10),
        ]);

        $stats = [
            'total_posts' => $user->communityPosts()->count(),
            'approved_posts' => $user->communityPosts()->where('moderation_status', 'approved')->count(),
            'rejected_posts' => $user->communityPosts()->where('moderation_status', 'rejected')->count(),
            'flagged_posts' => $user->communityPosts()->where('is_flagged', true)->count(),
            'reports_received' => DB::table('community_reports')
                                    ->whereIn('post_id', $user->communityPosts()->pluck('id'))
                                    ->count(),
        ];

        $moderationHistory = AuditLog::where('resource_type', CommunityPost::class)
                                   ->whereIn('resource_id', $user->communityPosts()->pluck('id'))
                                   ->with('user')
                                   ->orderBy('created_at', 'desc')
                                   ->limit(20)
                                   ->get();

        return response()->json([
            'user' => $user,
            'stats' => $stats,
            'moderation_history' => $moderationHistory,
        ]);
    }

    /**
     * Export moderation report
     */
    public function exportReport(Request $request): JsonResponse
    {
        $this->authorize('exportAnalytics', AdminController::class);

        $request->validate([
            'format' => 'in:csv,pdf',
            'date_from' => 'date',
            'date_to' => 'date|after_or_equal:date_from',
        ]);

        // Implementation would generate CSV/PDF report
        // For now, return data structure

        $data = [
            'posts' => CommunityPost::when($request->date_from, function ($q, $from) {
                            $q->where('created_at', '>=', $from);
                        })
                        ->when($request->date_to, function ($q, $to) {
                            $q->where('created_at', '<=', $to);
                        })
                        ->with(['user', 'reactions'])
                        ->get(),
            'statistics' => $this->statistics()->getData(),
            'generated_at' => now(),
        ];

        AuditLog::logAction('moderation_report_exported', null, [
            'format' => $request->format,
            'date_range' => [$request->date_from, $request->date_to],
        ]);

        return response()->json($data);
    }

    /**
     * Process individual bulk action
     */
    private function processBulkAction(CommunityPost $post, string $action, array $data): array
    {
        try {
            switch ($action) {
                case 'approve':
                    $post->update([
                        'moderation_status' => 'approved',
                        'is_flagged' => false,
                        'moderated_at' => now(),
                        'moderated_by' => auth()->id(),
                    ]);
                    break;

                case 'reject':
                    $post->update([
                        'moderation_status' => 'rejected',
                        'is_flagged' => false,
                        'moderated_at' => now(),
                        'moderated_by' => auth()->id(),
                        'moderation_note' => $data['reason'] ?? null,
                    ]);
                    break;

                case 'flag':
                    $post->update([
                        'is_flagged' => true,
                        'flag_reason' => $data['reason'] ?? null,
                        'flagged_at' => now(),
                        'flagged_by' => auth()->id(),
                    ]);
                    break;

                case 'unflag':
                    $post->update([
                        'is_flagged' => false,
                        'flag_reason' => null,
                        'flagged_at' => null,
                        'flagged_by' => null,
                    ]);
                    break;

                case 'delete':
                    $post->delete();
                    break;
            }

            return ['id' => $post->id, 'status' => 'success'];
        } catch (\Exception $e) {
            return ['id' => $post->id, 'status' => 'error', 'message' => $e->getMessage()];
        }
    }
}