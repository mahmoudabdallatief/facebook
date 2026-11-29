<?php

namespace App\Services;

use App\Models\Group;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Str;

class SEOService
{
    public const ROBOTS_INDEX = 'index,follow';
    public const ROBOTS_NOINDEX = 'noindex,nofollow';

    public const TWITTER_CARD_SUMMARY_LARGE = 'summary_large_image';
    public const TWITTER_CARD_SUMMARY = 'summary';

    /**
     * Canonical URL without query string.
     */
    public static function canonical(?string $path = null): string
    {
        $url = $path ? rtrim(url($path), '/') : rtrim(request()->url(), '/');

        return $url;
    }

    /**
     * Build a JSON-LD WebSite schema for the homepage.
     */
    public static function websiteSchema(): string
    {
        $appName = config('app.name');
        $url = rtrim(config('app.url', request()->url()), '/');

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $appName,
            'url' => $url,
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $url.'/search?query={search_term}',
                'query-input' => 'required name=search_term',
            ],
        ];

        return json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * JSON-LD Person schema for a public profile.
     */
    public static function personSchema(User $user): string
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            'name' => $user->name,
            'url' => self::canonical('profile/'.$user->getKey()),
            'image' => $user->avatarUrl() ? self::absolute($user->avatarUrl()) : null,
            'description' => $user->bio ? Str::limit(strip_tags($user->bio), 160) : null,
            'sameAs' => [],
        ];

        return json_encode(array_filter($schema), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * JSON-LD Organization schema for a Page.
     */
    public static function organizationSchema(Page $page): string
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $page->name,
            'url' => self::canonical('pages/'.$page->slug),
            'logo' => $page->avatarUrl() ? self::absolute($page->avatarUrl()) : null,
            'image' => $page->coverUrl() ? self::absolute($page->coverUrl()) : null,
            'description' => $page->description ? Str::limit(strip_tags($page->description), 160) : null,
            'foundingDate' => $page->created_at?->toDateString(),
        ];

        return json_encode(array_filter($schema), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * JSON-LD Organization schema for a Group.
     */
    public static function groupSchema(Group $group): string
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $group->name,
            'url' => self::canonical('groups/'.$group->slug),
            'logo' => $group->avatarUrl() ? self::absolute($group->avatarUrl()) : null,
            'image' => $group->coverUrl() ? self::absolute($group->coverUrl()) : null,
            'description' => $group->description ? Str::limit(strip_tags($group->description), 160) : null,
        ];

        return json_encode(array_filter($schema), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * JSON-LD SocialMediaPosting schema for a public post.
     */
    public static function postSchema(Post $post): string
    {
        $author = $post->user;
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'SocialMediaPosting',
            'headline' => Str::limit(strip_tags($post->body), 100) ?: __('app.post'),
            'text' => strip_tags($post->body),
            'url' => self::canonical($post->getShareUrl()),
            'datePublished' => $post->created_at?->toISOString(),
            'dateModified' => $post->updated_at?->toISOString(),
            'author' => [
                '@type' => 'Person',
                'name' => $author?->name,
                'url' => $author ? self::canonical('profile/'.$author->getKey()) : null,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => config('app.name'),
                'url' => rtrim(config('app.url', request()->url()), '/'),
            ],
        ];

        if ($post->media->isNotEmpty()) {
            $schema['image'] = $post->media->first()->url;
        }

        return json_encode(array_filter($schema), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function absolute(string $url): string
    {
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return asset($url);
    }
}
