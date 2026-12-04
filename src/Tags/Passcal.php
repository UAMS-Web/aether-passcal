<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Passcal\Tags;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Statamic\Tags\Tags;
use UAMSWeb\Aether\Passcal\Support\FeedOutput;

/**
 * `{{ passcal:events }}`: server-rendered PassCal events.
 *
 * The events are fetched and cached on the server, so a page does not depend on
 * client JavaScript for its core content, unlike the script-embed widget.
 *
 * Usage:
 *
 *     {{ passcal:events group="Get Healthy UAMS" max="5" }}
 *         {{ events }}{{ title }}: {{ date }} {{ date_time }}{{ /events }}
 *     {{ /passcal:events }}
 *
 * The fields arrive ready to print (see FeedOutput).
 *
 * The parameters map to PassCal's feed filters: group, tag, tag_mode, category,
 * audience, start_date, end_date, only_starred, search and max.
 */
class Passcal extends Tags
{
    /**
     * The tag parameters passed on to the feed, in the order they join the URL.
     *
     * @var list<string>
     */
    private const array FILTER_PARAMS = [
        'group', 'tag', 'tag_mode', 'category', 'audience',
        'start_date', 'end_date', 'only_starred', 'search', 'max',
    ];

    /**
     * The events the PassCal feed returns for the tag's parameters.
     *
     * A failed request yields an empty list, as the JavaScript widget does.
     *
     * @return array{events: array<array-key, mixed>, no_results: bool} The events, safe to print, and whether there are none.
     */
    public function events(): array
    {
        // Turn each filled parameter into a `name/value` pair of URL segments. A
        // false one is left out: as a string it is empty, and PassCal drops empty
        // segments, which would pair the names and values after it wrongly.
        $segments = [];
        foreach (self::FILTER_PARAMS as $param) {
            if (($value = $this->params->get($param)) !== false && filled($value)) {
                /** @var scalar|\Stringable $value */
                $segments[] = rawurlencode($param).'/'.rawurlencode((string) $value);
            }
        }

        // Build the feed URL on the configured instance
        /** @var string $baseUrl */
        $baseUrl = config('aether-passcal.base_url');
        $url = rtrim($baseUrl, '/')
            .'/live/json/events'.($segments !== [] ? '/'.implode('/', $segments) : '');

        // Serve the feed from the cache, fetching it when it has expired
        /** @var int|string|null $ttl */
        $ttl = config('aether-passcal.cache_ttl', 300);
        $events = Cache::remember(
            'aether-passcal:safe:'.md5($url),
            (int) $ttl,
            function () use ($url): array {
                try {
                    return (new FeedOutput)->events(Http::timeout(10)->get($url)->throw()->json());
                } catch (\Throwable) {
                    return [];
                }
            },
        );

        return ['events' => $events, 'no_results' => $events === []];
    }
}
