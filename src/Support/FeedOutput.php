<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Passcal\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Prepares the feed's events for printing in a template.
 *
 * Antlers prints a variable as it is, and the feed carries text that visitors of
 * PassCal supplied. Every string is therefore made safe here: HTML fields keep
 * an allowlist of markup, address fields keep only web addresses, and all other
 * text is encoded. Existing entities are left alone, because the feed holds
 * some already. The thumbnail markup is also given as `thumbnail_html`, because
 * a template cannot name the feed's `thumbnail:html`.
 */
final class FeedOutput
{
    /**
     * The fields whose markup PassCal builds itself, where a class carries styling.
     *
     * @var list<string>
     */
    private const array GENERATED_FIELDS = ['date', 'repeats_until', 'thumbnail:html'];

    /**
     * The fields an author writes as rich text, where a class could restyle the page.
     *
     * @var list<string>
     */
    private const array AUTHORED_FIELDS = ['description', 'contact_info', 'online_instructions'];

    /**
     * The most bytes of one field that are read; deeply nested markup costs far more above this.
     */
    private const int MAX_HTML_BYTES = 100_000;

    /**
     * The fields the feed fills with an address.
     *
     * @var list<string>
     */
    private const array URL_FIELDS = ['url', 'online_url', 'thumbnail'];

    private readonly HtmlSanitizer $generated;

    private readonly HtmlSanitizer $authored;

    /**
     * Build the allowlists the HTML fields pass through.
     */
    public function __construct()
    {
        // Keep the safe elements and the addresses the feed uses, with no ids
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->dropAttribute('id', '*')
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->withMaxInputLength(self::MAX_HTML_BYTES);

        // Classes stay only where PassCal writes the markup
        $this->generated = new HtmlSanitizer($config->allowAttribute('class', '*'));
        $this->authored = new HtmlSanitizer($config->dropAttribute('class', '*'));
    }

    /**
     * Make the decoded feed safe to print.
     *
     * @param  mixed  $events  The decoded response.
     * @return array<array-key, mixed> The events, or an empty list when the response is not a list.
     */
    public function events(mixed $events): array
    {
        if (! is_array($events) || ! array_is_list($events)) {
            return [];
        }

        return array_map($this->event(...), $events);
    }

    /**
     * Make one event safe, treating each field by what it holds.
     *
     * @param  mixed  $event  One entry of the feed.
     * @return mixed The same shape, with every string made safe.
     */
    private function event(mixed $event): mixed
    {
        if (! is_array($event)) {
            return $this->text($event);
        }

        $clean = [];
        foreach ($event as $field => $value) {
            $clean[$field] = match (true) {
                is_string($value) && in_array($field, self::GENERATED_FIELDS, true) => $this->generated->sanitize($value),
                is_string($value) && in_array($field, self::AUTHORED_FIELDS, true) => $this->authored->sanitize($value),
                is_string($value) && in_array($field, self::URL_FIELDS, true) => $this->address($value),
                default => $this->text($value),
            };
        }

        // Antlers reads a colon as a path, so give the markup a name it can print
        if (array_key_exists('thumbnail:html', $clean)) {
            $clean['thumbnail_html'] = $clean['thumbnail:html'];
        }

        return $clean;
    }

    /**
     * Encode every string in a value, however deeply it is nested.
     *
     * @param  mixed  $value  A field's value.
     * @return mixed The same shape, with every string encoded.
     */
    private function text(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map($this->text(...), $value);
        }

        return is_string($value) ? e($value, false) : $value;
    }

    /**
     * An address, only when it is a web address.
     *
     * @param  string  $value  The address as the feed gave it.
     * @return string The encoded address, or an empty string.
     */
    private function address(string $value): string
    {
        // PassCal leaves the spaces of a file name in an image address
        $value = str_replace(' ', '%20', $value);

        return preg_match('#\Ahttps?://[^\s\x00-\x20]+\z#i', $value) === 1 ? e($value, false) : '';
    }
}
