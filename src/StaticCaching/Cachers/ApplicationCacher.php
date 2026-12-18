<?php

namespace Statamic\StaticCaching\Cachers;

use Illuminate\Http\Request;
use Illuminate\Routing\Events\ResponsePrepared;
use Statamic\Events\UrlInvalidated;
use Statamic\StaticCaching\Page;
use Statamic\Support\Str;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ApplicationCacher extends AbstractCacher
{
    /**
     * @var \Illuminate\Contracts\Cache\Repository
     */
    protected $cache;

    /**
     * @var string|null
     */
    private $cached;

    /**
     * Pages waiting for their response to be prepared before they're stored.
     *
     * @var array<int, \Closure>
     */
    private static $pending = [];

    /**
     * Cache a page.
     *
     * @param  \Illuminate\Http\Request  $request  Request associated with the page to be cached
     * @param  string  $content  The response content to be cached
     */
    public function cachePage(Request $request, $content)
    {
        $url = $this->getUrl($request);

        if ($this->isExcluded($url)) {
            return;
        }

        // Get a hashed version of the URL for the key since slashes
        // and other URL characters wouldn't work as a cache key.
        $hash = $this->makeHash($url);

        $generatedAtKey = $this->normalizeKey('generated-at:'.$hash);
        $key = $this->normalizeKey('responses:'.$hash);
        $value = $this->normalizeContent($content);

        // The response is stored once it has been prepared, so its final status and
        // headers are cached along with it. See storePendingResponses(), which is
        // called by a single listener registered when the application boots.
        // Registering a listener per page would keep every page's content in
        // memory for as long as the process lives (e.g. under Octane).
        self::$pending[] = function (SymfonyResponse $response) use ($url, $hash, $key, $generatedAtKey, $value) {
            $headers = collect($response->headers->all())
                ->reject(fn ($value, $key) => in_array($key, ['date', 'x-powered-by', 'cache-control', 'expires', 'set-cookie']))
                ->all();

            $cacheValue = [
                'content' => $value,
                'headers' => $headers,
                'status' => $response->getStatusCode(),
            ];

            $this->cache->putMany([
                $key => $cacheValue,
                $generatedAtKey => now()->getTimestamp(),
            ], $this->getDefaultExpiration() ? now()->addMinutes($this->getDefaultExpiration()) : null);

            // Track the URL only once its response is stored. Otherwise, an invalidation
            // in between would remove the URL but leave the response being served.
            $this->cacheUrl($hash, ...$this->getPathAndDomain($url));
        };
    }

    /**
     * Store the pages waiting for their response to be prepared.
     *
     * Each page is only stored using the first response prepared after it was cached.
     * Otherwise, in long-running processes (e.g. Octane, tests) it would be stored
     * again using later requests' statuses and headers.
     */
    public static function storePendingResponses(ResponsePrepared $event): void
    {
        $pending = self::$pending;

        self::$pending = [];

        foreach ($pending as $store) {
            $store($event->response);
        }
    }

    /**
     * Forget the pages waiting for their response to be prepared.
     */
    public static function forgetPendingResponses(): void
    {
        self::$pending = [];
    }

    /**
     * Check if a page has been cached.
     *
     * @return bool
     */
    public function hasCachedPage(Request $request)
    {
        return (bool) $this->cached = $this->getFromCache($request);
    }

    /**
     * Get a cached page.
     *
     * @return Page
     */
    public function getCachedPage(Request $request)
    {
        $cachedPage = $this->cached ?? $this->getFromCache($request);

        return new Page($cachedPage['content'], $cachedPage['headers'], $cachedPage['status'] ?? 200);
    }

    private function getFromCache(Request $request)
    {
        $url = $this->getUrl($request);

        $key = $this->makeHash($url);

        return $this->cache->get($this->normalizeKey('responses:'.$key));
    }

    public function getGeneratedAt(string $url): ?int
    {
        $key = $this->makeHash($this->getUrl(Request::create($url)));

        return $this->cache->get($this->normalizeKey('generated-at:'.$key));
    }

    /**
     * Check if the cached response for a URL key is an error response.
     *
     * @param  string  $key
     * @return bool
     */
    protected function hasCachedErrorResponse($key)
    {
        $cached = $this->cache->get($this->normalizeKey('responses:'.$key));

        if (! is_array($cached)) {
            return false;
        }

        return ($cached['status'] ?? 200) >= 400;
    }

    /**
     * Flush out the entire static cache.
     *
     * @return void
     */
    public function flush()
    {
        // Forget the URLs before their responses, so a page cached while the
        // responses are being forgotten is tracked on a fresh URL index.
        $keys = $this->withUrlsLock(function () {
            $keys = $this->getDomains()->flatMap(fn ($domain) => $this->getUrls($domain)->keys());

            $this->flushUrls();

            return $keys;
        });

        $keys->each(function ($key) {
            $this->cache->forget($this->normalizeKey('responses:'.$key));
            $this->cache->forget($this->normalizeKey('generated-at:'.$key));
        });

        $this->flushDedicatedStore();
    }

    /**
     * Invalidate a URL.
     *
     * @param  string  $url
     * @param  string|null  $domain
     * @return void
     */
    public function invalidateUrl($url, $domain = null)
    {
        // For CLI contexts where Site::current()->url() may return the wrong
        // domain causing getUrls() to look under the wrong cache key.
        if ($domain === null) {
            [$url, $domain] = $this->getPathAndDomain($url);
        }

        $keys = $this
            ->getUrls($domain)
            ->filter(fn ($value) => $value === $url || str_starts_with($value, $url.'?'))
            ->keys()
            ->all();

        $this->forgetUrls($keys, $domain);

        foreach ($keys as $key) {
            $this->cache->forget($this->normalizeKey('responses:'.$key));
            $this->cache->forget($this->normalizeKey('generated-at:'.$key));
        }

        UrlInvalidated::dispatch($url, $domain);
    }

    /**
     * Invalidate multiple URLs.
     *
     * Invalidating URLs one at a time reads and rewrites the domain's whole URL
     * index for every match, which gets slow when many URLs are invalidated at
     * once on a site with a large index. Instead, the URLs are walked in order
     * against an in-memory copy of each domain's index, exactly as invalidating
     * them one at a time would, and each domain's index is rewritten once.
     *
     * The same UrlInvalidated events are dispatched, in the same order, as
     * invalidating them one at a time. They are dispatched once everything has
     * been removed, so listeners never see a page that is about to be removed.
     *
     * @param  array  $urls
     * @return void
     */
    public function invalidateUrls($urls)
    {
        $indexes = [];
        $removed = [];
        $events = [];

        $invalidate = function ($path, $domain) use (&$indexes, &$removed, &$events) {
            foreach ($indexes[$domain]['paths'][$path] ?? [] as $key) {
                $removed[$domain][$key] = true;
            }

            $events[] = [$path, $domain];
        };

        foreach ($urls as $url) {
            $wildcard = Str::contains($url, '*');

            [$path, $domain] = $this->getPathAndDomain($wildcard ? substr($url, 0, -1) : $url);

            $indexes[$domain] ??= $this->getUrlIndex($domain);

            if (! $wildcard) {
                $invalidate($path, $domain);

                continue;
            }

            // Match against the index as it stands before this wildcard, like
            // invalidateWildcardUrl() does, then invalidate each match in turn.
            $matches = collect($indexes[$domain]['urls'])
                ->reject(fn ($value, $key) => isset($removed[$domain][$key]))
                ->filter(fn ($value) => Str::startsWith($value, $path));

            foreach ($matches as $match) {
                $invalidate($match, $domain);
            }
        }

        foreach ($removed as $domain => $keys) {
            $keys = array_keys($keys);

            $this->forgetUrls($keys, $domain);

            foreach ($keys as $key) {
                $this->cache->forget($this->normalizeKey('responses:'.$key));
                $this->cache->forget($this->normalizeKey('generated-at:'.$key));
            }
        }

        foreach ($events as [$path, $domain]) {
            UrlInvalidated::dispatch($path, $domain);
        }
    }

    /**
     * Get a domain's URLs, along with the keys that invalidateUrl() would remove
     * for each path: the path itself, or any query string version of it.
     */
    private function getUrlIndex($domain)
    {
        $urls = $this->getUrls($domain)->all();
        $paths = [];

        foreach ($urls as $key => $value) {
            $paths[$value][] = $key;

            $offset = 0;

            while (($position = strpos($value, '?', $offset)) !== false) {
                $paths[substr($value, 0, $position)][] = $key;
                $offset = $position + 1;
            }
        }

        return ['urls' => $urls, 'paths' => $paths];
    }
}
