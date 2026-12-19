<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\MessageMedia;
use App\Models\PostMedia;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $query = trim((string) request('blocked_search', ''));

        $blockedUsersQuery = $user->blockedUsers()->latest();
        if ($query !== '') {
            $blockedUsersQuery->where('name', 'like', '%' . addcslashes($query, '%_\\') . '%');
        }
        $blockedUsers = $blockedUsersQuery->paginate(10)->withQueryString();

        return view('settings.index', [
            'user' => $user,
            'blockedUsers' => $blockedUsers,
            'hasBlockedUsers' => $user->blockedUsers()->exists(),
            'blockedSearch' => $query,
        ]);
    }

    public function blockedInfinite(Request $request): JsonResponse
    {
        $user = auth()->user();

        $query = trim((string) $request->get('blocked_search', ''));
        $blockedUsersQuery = $user->blockedUsers()->latest();
        if ($query !== '') {
            $blockedUsersQuery->where('name', 'like', '%' . addcslashes($query, '%_\\') . '%');
        }
        $blockedUsers = $blockedUsersQuery->paginate(10, ['*'], 'page', (int) $request->get('page', 1));

        $html = view('settings._blocked_items', ['blockedUsers' => $blockedUsers])->render();

        return response()->json([
            'html' => $html,
            'next_page' => $blockedUsers->hasMorePages() ? $blockedUsers->currentPage() + 1 : null,
            'has_more' => $blockedUsers->hasMorePages(),
        ]);
    }

    public function updatePrivacy(Request $request): JsonResponse|RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'profile_locked' => ['required', 'boolean'],
        ]);

        $user->update(['profile_locked' => filter_var($validated['profile_locked'], FILTER_VALIDATE_BOOLEAN)]);

        $message = $user->isProfileLocked()
            ? __('app.profile_locked')
            : __('app.profile_unlocked');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'profile_locked' => $user->isProfileLocked(),
            ]);
        }

        return redirect()->route('settings.index')->with('status', $message);
    }

    public function blockUser(Request $request): JsonResponse|RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
        ]);

        $target = User::query()
            ->where(function ($q) use ($validated): void {
                $q->where('email', $validated['identifier'])
                    ->orWhere('name', 'like', '%'.$validated['identifier'].'%');
            })
            ->where('id', '!=', $user->id)
            ->first();

        $this->authorize('create', UserBlock::class);

        $alreadyBlocked = $target !== null && $user->hasBlocked($target);

        if (! $target) {
            $message = __('app.user_not_found');
        } elseif ($alreadyBlocked) {
            $message = __('app.user_already_blocked');
        } else {
            $existingFriendship = $user->friendshipWith($target);

            $user->blocks()->create([
                'blocked_user_id' => $target->id,
                'were_friends' => $user->isFriendWith($target),
                'friendship_status' => $existingFriendship?->status,
                'friendship_initiator_id' => $existingFriendship?->user_id,
            ]);

            // Remove existing friendship so the blocked user disappears from friends list
            Friendship::query()
                ->where(function ($q) use ($user, $target): void {
                    $q->where('user_id', $user->id)->where('friend_id', $target->id)
                        ->orWhere('user_id', $target->id)->where('friend_id', $user->id);
                })
                ->delete();

            $message = __('app.user_blocked', ['name' => $target->name]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => $target !== null && ! $alreadyBlocked,
                'message' => $message,
            ]);
        }

        return redirect()->route('posts.index')
            ->with('status', $message);
    }

    public function blockProfileUser(Request $request, User $user): RedirectResponse
    {
        $authUser = auth()->user();

        if ($authUser->is($user)) {
            return back()->with('status', __('app.cannot_block_self'));
        }

        $this->authorize('create', UserBlock::class);

        if ($authUser->hasBlocked($user)) {
            return back()->with('status', __('app.user_already_blocked'));
        }

        $existingFriendship = $authUser->friendshipWith($user);

        $authUser->blocks()->create([
            'blocked_user_id' => $user->id,
            'were_friends' => $authUser->isFriendWith($user),
            'friendship_status' => $existingFriendship?->status,
            'friendship_initiator_id' => $existingFriendship?->user_id,
        ]);

        // Remove existing friendship so the blocked user disappears from friends list
        Friendship::query()
            ->where(function ($q) use ($authUser, $user): void {
                $q->where('user_id', $authUser->id)->where('friend_id', $user->id)
                    ->orWhere('user_id', $user->id)->where('friend_id', $authUser->id);
            })
            ->delete();

        return redirect()->route('posts.index')
            ->with('status', __('app.user_blocked', ['name' => $user->name]));
    }

    public function unblockUser(Request $request, User $user): RedirectResponse
    {
        $authUser = auth()->user();

        $block = $authUser->blocks()->where('blocked_user_id', $user->id)->first();

        $this->authorize('delete', $block);

        $friendshipStatus = $block?->friendship_status;
        $friendshipInitiatorId = $block?->friendship_initiator_id;

        $authUser->blocks()->where('blocked_user_id', $user->id)->delete();

        if ($friendshipStatus === 'accepted') {
            $this->restoreFriendship($authUser, $user);
        } elseif ($friendshipStatus === 'pending') {
            $this->restorePendingFriendship($authUser, $user, $friendshipInitiatorId);
        }

        return redirect()->route('settings.index')
            ->with('status', __('app.user_unblocked', ['name' => $user->name]));
    }

    public function unblockSelected(Request $request): RedirectResponse
    {
        $authUser = auth()->user();

        $validated = $request->validate([
            'blocked_user_id' => ['required', 'exists:user_blocks,blocked_user_id'],
        ]);

        $block = $authUser->blocks()->where('blocked_user_id', $validated['blocked_user_id'])->first();

        $this->authorize('delete', $block);

        $friendshipStatus = $block?->friendship_status;
        $friendshipInitiatorId = $block?->friendship_initiator_id;

        $authUser->blocks()->where('blocked_user_id', $validated['blocked_user_id'])->delete();

        $blocked = User::find($validated['blocked_user_id']);

        if ($friendshipStatus === 'accepted' && $blocked) {
            $this->restoreFriendship($authUser, $blocked);
        } elseif ($friendshipStatus === 'pending' && $blocked) {
            $this->restorePendingFriendship($authUser, $blocked, $friendshipInitiatorId);
        }

        return redirect()->route('settings.index')
            ->with('status', $blocked
                ? __('app.user_unblocked', ['name' => $blocked->name])
                : __('app.user_unblocked'));
    }

    private function restoreFriendship(User $authUser, User $user): void
    {
        $friendship = $authUser->friendshipWith($user);
        if ($friendship) {
            $friendship->update(['status' => 'accepted', 'accepted_at' => now()]);

            return;
        }

        Friendship::create([
            'user_id' => $authUser->id,
            'friend_id' => $user->id,
            'status' => 'accepted',
            'accepted_at' => now(),
        ]);
    }

    private function restorePendingFriendship(User $authUser, User $user, ?int $initiatorId): void
    {
        $existing = $authUser->friendshipWith($user);
        if ($existing) {
            return;
        }

        if ($initiatorId === $authUser->id) {
            // المستخدم الحالي أرسل الطلب قبل الحظر -> يرجع للطلبات الصادرة
            Friendship::create([
                'user_id' => $authUser->id,
                'friend_id' => $user->id,
                'status' => 'pending',
            ]);
        } elseif ($initiatorId === $user->id) {
            // المستخدم المحظور أرسل الطلب قبل الحظر -> يرجع للطلبات الواردة للمستخدم الحالي
            Friendship::create([
                'user_id' => $user->id,
                'friend_id' => $authUser->id,
                'status' => 'pending',
            ]);
        }
    }

    public function deleteAccount(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'password' => ['required', 'string'],
            'confirm' => ['required', 'accepted'],
        ]);

        if (! Hash::check($validated['password'], $user->password)) {
            return back(fallback: route('settings.index'))
                ->withErrors(['password' => __('app.invalid_password')]);
        }

        // Collect owned entities and content before the database cascades remove their records.
        $pageIds = $user->pages()->pluck('id');
        $groupIds = $user->groups()->pluck('id');
        $postIds = DB::table('posts')
            ->where('user_id', $user->id)
            ->orWhereIn('page_id', $pageIds)
            ->orWhereIn('group_id', $groupIds)
            ->pluck('id');

        // Deleting a post also cascades to shares that point to it. Include those files too.
        do {
            $sharedPostIds = DB::table('posts')->whereIn('original_post_id', $postIds)->pluck('id');
            $newIds = $sharedPostIds->diff($postIds);
            $postIds = $postIds->merge($newIds)->unique()->values();
        } while ($newIds->isNotEmpty());

        $commentIds = DB::table('comments')
            ->where('user_id', $user->id)
            ->orWhereIn('post_id', $postIds)
            ->pluck('id');
        do {
            $childCommentIds = DB::table('comments')->whereIn('parent_id', $commentIds)->pluck('id');
            $newCommentIds = $childCommentIds->diff($commentIds);
            $commentIds = $commentIds->merge($newCommentIds)->unique()->values();
        } while ($newCommentIds->isNotEmpty());
        $ownedPageIds = $pageIds;
        $ownedGroupIds = $groupIds;

        // Collect uploaded files before cascading deletion removes their records.
        $files = collect();
        if ($user->avatar && ! str_starts_with($user->avatar, 'http')) {
            $avatarPath = str_replace('storage/', '', $user->avatar);
            $files->push([
                'disk' => str_starts_with($user->avatar, 'avatars/') && ! str_contains($avatarPath, '..')
                    ? 'public_root'
                    : 'public',
                'path' => $avatarPath,
            ]);
        }

        $files = $files->merge(PostMedia::query()
            ->whereIn('post_id', $postIds)->whereNotNull('path')->get(['disk', 'path']));
        $conversationIds = DB::table('conversations')
            ->where('user_one_id', $user->id)->orWhere('user_two_id', $user->id)->pluck('id');
        $messageIds = DB::table('messages')->whereIn('conversation_id', $conversationIds)->pluck('id');
        $messageMedia = MessageMedia::query()
            ->where(function ($query) use ($user, $messageIds): void {
                $query->where('user_id', $user->id)->orWhereIn('message_id', $messageIds);
            })
            ->get(['disk', 'path', 'upload_id']);
        $files = $files->merge($messageMedia->filter(fn ($media) => $media->path !== '')
            ->map(fn ($media) => ['disk' => $media->disk, 'path' => $media->path]));
        $uploadIds = $messageMedia->pluck('upload_id')->filter()->values();

        foreach ([$user->pages()->get(), $user->groups()->get()] as $ownedEntities) {
            foreach ($ownedEntities as $entity) {
                foreach ([$entity->avatar, $entity->cover_image] as $path) {
                    if ($path && ! str_starts_with($path, 'http')) {
                        $files->push(['disk' => 'public', 'path' => str_replace('storage/', '', $path)]);
                    }
                }
            }
        }

        $deleted = DB::transaction(function () use ($user, $postIds, $commentIds, $ownedPageIds, $ownedGroupIds): int {
            // Sessions and reset tokens are not constrained to users by foreign keys.
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            // Polymorphic relations do not have foreign keys, so remove them explicitly.
            DB::table('notifications')
                ->where('notifiable_type', $user->getMorphClass())
                ->where('notifiable_id', $user->id)
                ->delete();
            if ($postIds->isNotEmpty()) {
                DB::table('reactions')->where('reactionable_type', (new \App\Models\Post())->getMorphClass())
                    ->whereIn('reactionable_id', $postIds)->delete();
            }
            if ($commentIds->isNotEmpty()) {
                DB::table('reactions')->where('reactionable_type', (new \App\Models\Comment())->getMorphClass())
                    ->whereIn('reactionable_id', $commentIds)->delete();
            }
            if ($ownedPageIds->isNotEmpty()) {
                DB::table('reactions')->where('reactionable_type', (new \App\Models\Page())->getMorphClass())
                    ->whereIn('reactionable_id', $ownedPageIds)->delete();
            }
            if ($ownedGroupIds->isNotEmpty()) {
                DB::table('reactions')->where('reactionable_type', (new \App\Models\Group())->getMorphClass())
                    ->whereIn('reactionable_id', $ownedGroupIds)->delete();
            }

            // Page/group posts use nullOnDelete, so delete their content explicitly.
            DB::table('posts')->whereIn('id', $postIds)->delete();

            // Check the affected row count so we don't report success if no user row was deleted.
            return DB::table('users')->where('id', $user->id)->delete();
        });

        if ($deleted !== 1) {
            return back(fallback: route('settings.index'))
                ->withErrors(['account' => __('app.account_delete_failed')]);
        }

        foreach ($files->unique(fn ($file) => $file['disk'].':'.$file['path']) as $file) {
            // A path may have been reused; only delete it when no surviving media row references it.
            $stillReferenced = DB::table('post_media')->where('disk', $file['disk'])->where('path', $file['path'])->exists()
                || DB::table('message_media')->where('disk', $file['disk'])->where('path', $file['path'])->exists();
            if ($stillReferenced) {
                continue;
            }
            if ($file['disk'] === 'public_root') {
                File::delete(public_path($file['path']));
            } else {
                Storage::disk($file['disk'])->delete($file['path']);
            }
        }

        foreach ($uploadIds as $uploadId) {
            Storage::disk('public')->deleteDirectory('uploads/chunks/'.$uploadId);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('status', __('app.account_deleted'));
    }
}
