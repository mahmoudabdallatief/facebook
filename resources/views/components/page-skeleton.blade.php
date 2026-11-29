<div id="page-skeleton" class="page-skeleton" aria-hidden="false" aria-label="Loading page">
    <div class="mx-auto max-w-5xl space-y-4" aria-hidden="true">
        <div class="skeleton-block h-12 w-2/3"></div>
        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
            <div class="skeleton-block hidden h-52 lg:block"></div>
            <div class="space-y-4">
                @foreach(range(1, 3) as $card)
                    <div class="rounded-xl border border-fb-border bg-fb-surface p-4 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex items-center gap-3">
                            <div class="skeleton-block h-10 w-10 shrink-0 rounded-full"></div>
                            <div class="flex-1 space-y-2"><div class="skeleton-block h-3 w-1/3"></div><div class="skeleton-block h-3 w-1/5"></div></div>
                        </div>
                        <div class="mt-5 space-y-2"><div class="skeleton-block h-3 w-full"></div><div class="skeleton-block h-3 w-4/5"></div></div>
                        <div class="skeleton-block mt-4 h-40 w-full"></div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
<script>
    (() => {
        const skeleton = document.getElementById('page-skeleton');
        if (!skeleton) return;
        const startedAt = performance.now();
        const hide = () => {
            const minimumVisibleMs = 1000;
            const remaining = Math.max(0, minimumVisibleMs - (performance.now() - startedAt));
            window.setTimeout(() => {
                skeleton.setAttribute('aria-hidden', 'true');
                window.setTimeout(() => skeleton.remove(), 220);
            }, remaining);
        };
        if (document.readyState === 'complete') hide();
        else window.addEventListener('load', hide, { once: true });
    })();
</script>
