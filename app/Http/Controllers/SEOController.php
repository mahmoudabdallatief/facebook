<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

use App\Models\{Comment, Group, Page, Post, PostMedia, User};
use App\Models\User;
use App\Models\Page;
use App\Models\Group;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class SEOController extends Controller
{
    public function robots(): Response
    {
        $url = rtrim(config('app.url', request()->url()), '/');

        $content = <<<ROBOTS
User-agent: *
Disallow: /login
Disallow: /register
Disallow: /forgot-password
Disallow: /reset-password
Disallow: /verify-email
Disallow: /dashboard
Disallow: /settings
Disallow: /messenger
Disallow: /notifications
Disallow: /friends
Disallow: /search
Disallow: /posts/create
Disallow: /posts/*/edit
Disallow: /comments
Disallow: /uploads

Allow: /

Sitemap: {$url}/sitemap.xml
ROBOTS;

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    public function sitemap(): Response
    {
        $url = rtrim(config('app.url', request()->url()), '/');

        $lines = [];
        $lines[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $lines[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        $lines[] = $this->urlEntry($url.'/');

        foreach (User::where('profile_locked', false)->orderBy('updated_at', 'desc')->limit(5000)->get() as $user) {
            $lines[] = $this->urlEntry(
                $url.'/profile/'.$user->getKey(),
                $user->updated_at?->toISOString()
            );
        }

        foreach (Page::query()->where('type', 'page')->orderBy('updated_at', 'desc')->limit(5000)->get() as $page) {
            $lines[] = $this->urlEntry(
                $url.'/pages/'.$page->slug,
                $page->updated_at?->toISOString()
            );
        }

        foreach (Group::query()->where('privacy', 'public')->orderBy('updated_at', 'desc')->limit(5000)->get() as $group) {
            $lines[] = $this->urlEntry(
                $url.'/groups/'.$group->slug,
                $group->updated_at?->toISOString()
            );
        }

        $lines[] = '</urlset>';

        $content = implode("\n", $lines)."\n";

        return response($content, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
        ]);
    }

    private function urlEntry(string $loc, ?string $lastmod = null): string
    {
        $entry = '  <url><loc>'.e($loc).'</loc>';

        if ($lastmod) {
            $entry .= '<lastmod>'.e($lastmod).'</lastmod>';
        }

        $entry .= '<changefreq>weekly</changefreq><priority>0.7</priority></url>';

        return $entry;
    }
}
