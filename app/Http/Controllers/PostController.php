<?php

namespace App\Http\Controllers;

use Illuminate\Http\{JsonResponse, RedirectResponse, Request};
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

use App\Models\{Friendship, Post, PostMedia, User};
class PostController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $user?->loadMissing(['blocks', 'blockedBy']);

        $posts = Post::query()
            ->withFeedRelations($user)
            ->visibleTo($user)
            ->notBlockedBy($user)
            ->inFeedFor($user)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('posts.index', [
            'posts' => $posts,
        ]);
    }

    public function infinite(Request $request): JsonResponse
    {
        $user = $request->user();
        $user?->loadMissing(['blocks', 'blockedBy']);

        $posts = Post::query()
            ->withFeedRelations($user)
            ->visibleTo($user)
            ->notBlockedBy($user)
            ->inFeedFor($user)
            ->latest()
            ->paginate(10, ['*'], 'page', (int) $request->get('page', 1));

        $html = view('posts._items', ['posts' => $posts])->render();

        return response()->json([
            'html' => $html,
            'next_page' => $posts->hasMorePages() ? $posts->currentPage() + 1 : null,
            'has_more' => $posts->hasMorePages(),
        ]);
    }

    public function create(): View
    {
        return view('posts.create');
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'visibility' => ['sometimes', 'in:public,friends'],
            'media' => ['sometimes', 'array', 'max:10'],
            'media.*' => ['sometimes', 'file', 'mimes:jpg,jpeg,png,webp,gif,mp4,mov,webm,avi,mkv', 'max:2097152'],
            'media_ids' => ['sometimes', 'array', 'max:10'],
            'media_ids.*' => ['integer', 'exists:post_media,id'],
        ]);
        $this->validateMediaLimit($request, $validated);

        $post = $request->user()->posts()->create([
            'body' => $validated['body'],
            'visibility' => $validated['visibility'] ?? 'public',
        ]);

        $this->attachMedia($request, $post);

        if ($request->has('media_ids')) {
            $this->attachExistingMedia($request, $post);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('app.post_created'),
                'post' => $post->load(['user', 'media']),
            ]);
        }

        return redirect()->route('posts.index')
            ->with('status', __('app.post_created'));
    }

    public function edit(Post $post): View
    {
        $post->loadMissing(['media', 'page.members:id,page_id,user_id,role', 'group.members:id,group_id,user_id,role']);
        $this->authorize('update', $post);

        return view('posts.edit', [
            'post' => $post,
        ]);
    }

    public function update(Request $request, Post $post): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $post);

        if ($post->isShare()) {
            $validated = $request->validate([
                'body' => ['nullable', 'string', 'max:2000'],
                'visibility' => ['sometimes', 'in:public,friends'],
            ]);

            $post->update([
                'body' => $validated['body'] ?? null,
                'visibility' => $validated['visibility'] ?? $post->visibility,
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => __('app.post_updated'),
                    'post' => $post->load(['user', 'originalPost.user', 'originalPost.media']),
                ]);
            }

            return redirect()->route('posts.index')
                ->with('status', __('app.post_updated'));
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'visibility' => ['sometimes', 'in:public,friends'],
            'media' => ['sometimes', 'array', 'max:10'],
            'media.*' => ['sometimes', 'file', 'mimes:jpg,jpeg,png,webp,gif,mp4,mov,webm,avi,mkv', 'max:2097152'],
            'media_ids' => ['sometimes', 'array', 'max:10'],
            'media_ids.*' => ['integer', 'exists:post_media,id'],
            'keep_media' => ['sometimes', 'array', 'max:10'],
            'keep_media.*' => ['integer', 'min:1'],
        ]);
        $this->validateMediaLimit($request, $validated, $post);

        $post->update([
            'body' => $validated['body'],
            'visibility' => $validated['visibility'] ?? $post->visibility,
        ]);

        if ($request->has('keep_media')) {
            $keep = $request->input('keep_media', []);
            $post->media()->whereNotIn('id', $keep)->each(function (PostMedia $m): void {
                if (! str_starts_with($m->url, 'http://') && ! str_starts_with($m->url, 'https://')) {
                    Storage::disk('public')->delete(str_replace('storage/', '', $m->url));
                }
                $m->delete();
            });
        } else {
            $post->media()->each(function (PostMedia $m): void {
                if (! str_starts_with($m->url, 'http://') && ! str_starts_with($m->url, 'https://')) {
                    Storage::disk('public')->delete(str_replace('storage/', '', $m->url));
                }
                $m->delete();
            });
        }

        $this->attachMedia($request, $post);

        if ($request->has('media_ids')) {
            $this->attachExistingMedia($request, $post);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('app.post_updated'),
                'post' => $post->load(['user', 'media']),
            ]);
        }

        return redirect()->route('posts.index')
            ->with('status', __('app.post_updated'));
    }

    public function destroy(Request $request, Post $post): JsonResponse|RedirectResponse
    {
        $post->loadMissing(['media', 'page.members:id,page_id,user_id,role']);
        $this->authorize('delete', $post);

        foreach ($post->media as $m) {
            if ($m->disk === 'public') {
                Storage::disk('public')->delete($m->path);
            }
        }

        $post->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('app.post_deleted'),
            ]);
        }

        return redirect()->route('posts.index')
            ->with('status', __('app.post_deleted'));
    }

    public function show(Post $post): View
    {
        $viewer = auth()->user();
        $viewer?->loadMissing(['blocks', 'blockedBy']);
        $post->loadMissing(['user', 'page.members:id,page_id,user_id,role', 'group.members:id,group_id,user_id,role']);

        $this->authorize('view', $post);

        $post->loadFeedRelations($viewer);

        return view('posts.show', [
            'post' => $post,
        ]);
    }

    private function attachMedia(Request $request, Post $post): void
    {
        if (! $request->hasFile('media')) {
            return;
        }

        $existing = $post->media()->max('order') ?? 0;

        foreach ($request->file('media') as $index => $file) {
            $type = str_starts_with($file->getMimeType(), 'video') ? 'video' : 'image';
            $path = $file->store('posts', 'public');
            $post->media()->create([
                'type' => $type,
                'disk' => 'public',
                'path' => $path,
                'url' => 'storage/'.$path,
                'order' => $existing + $index + 1,
                'status' => 'completed',
            ]);
        }
    }

    private function attachExistingMedia(Request $request, Post $post): void
    {
        $mediaIds = $request->input('media_ids', []);

        PostMedia::whereIn('id', $mediaIds)
            ->whereNull('post_id')
            ->where('user_id', $request->user()->id)
            ->where('status', 'completed')
            ->get()
            ->each(function (PostMedia $media) use ($post) {
                if ($media->post_id === null) {
                    $maxOrder = $post->media()->max('order') ?? 0;
                    $media->update([
                        'post_id' => $post->id,
                        'order' => $maxOrder + 1,
                    ]);
                }
            });
    }

    private function validateMediaLimit(Request $request, array $validated, ?Post $post = null): void
    {
        $mediaIds = array_values(array_unique($validated['media_ids'] ?? []));
        if ($mediaIds && PostMedia::whereIn('id', $mediaIds)->where('user_id', $request->user()->id)->whereNull('post_id')->where('status', 'completed')->count() !== count($mediaIds)) {
            throw ValidationException::withMessages(['media' => __('app.upload_invalid_selection')]);
        }

        $newCount = count($request->file('media', [])) + count($mediaIds);
        $keptCount = $post
            ? $post->media()->whereIn('id', $validated['keep_media'] ?? [])->count()
            : 0;

        if ($newCount + $keptCount > 10) {
            throw ValidationException::withMessages(['media' => __('app.upload_max_files')]);
        }
    }
}
