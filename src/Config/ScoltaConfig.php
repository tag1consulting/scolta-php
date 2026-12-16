<?php

declare(strict_types=1);

namespace Tag1\Scolta\Config;

use Tag1\Scolta\AiClient;

/**
 * Platform-agnostic configuration for Scolta.
 *
 * Platform adapters (Drupal, WordPress, Laravel) map their native
 * config systems into this object. The JS frontend reads scoring
 * parameters from the same structure via window.scolta.scoring.
 *
 * Scoring defaults preserve the original algorithm exactly — recency
 * decay, title/content boosting, expanded-term weight decay, Jaccard
 * deduplication, and priority page boosting.
 */
class ScoltaConfig
{
    // -- AI provider --
    /**
     * The selected AI provider, or '' when none has been selected.
     *
     * There is no default. An install that nobody has configured has AI off:
     * search works, no provider is assumed, and in particular Anthropic is not
     * silently assumed. Selecting a provider is always a deliberate act — an
     * operator choosing one in an admin UI, or a developer setting the value in
     * code for the frameworks that have no admin UI.
     *
     * Existing installs are unaffected: a value already persisted in a site's
     * config is read as-is, and nothing rewrites it.
     */
    public string $aiProvider = '';
    public string $aiApiKey = '';
    public string $aiModel = AiClient::DEFAULT_MODEL;
    public string $aiExpansionModel = '';
    /**
     * Anthropic reasoning effort (`output_config.effort`): low, medium, high,
     * xhigh or max. Sent only to models that accept the field (Opus 4.5 and
     * the 4.6+ and 5.x generations); empty never sends it.
     */
    public string $aiEffort = AiClient::DEFAULT_EFFORT;
    public string $aiBaseUrl = '';

    // -- Site identity --
    public string $siteName = '';
    public string $siteDescription = 'website';
    public string $searchPagePath = '/search';
    public string $pagefindIndexPath = '/pagefind';

    // -- Caching --
    public int $cacheTtl = 2592000; // 30 days in seconds

    // -- Rate limiting --
    public int $maxFollowUps = 3;

    // -- Scoring: Recency --
    public float $recencyBoostMax = 0.25;
    public int $recencyHalfLifeDays = 365;
    public int $recencyPenaltyAfterDays = 1825;
    public float $recencyMaxPenalty = 0.3;

    // -- Scoring: Title/Content match --
    public float $titleMatchBoost = 2.0;
    public float $titleAllTermsMultiplier = 1.5;
    public float $exactTitleMatchBoost = 5.0;
    public float $contentMatchBoost = 0.4;

    /**
     * Collapse results whose titles nearly match, keeping the higher-scored one.
     *
     * Near match is Jaccard >= 0.6 on title words, or >= 3 shared words covering
     * 60% of the shorter title. Meant for corpora where one piece of content is
     * reachable at several URLs. Off by default: on most sites distinct pages
     * with similar titles (a webinar and its recap post, a lesson series on one
     * novel) are real results, and the collapse hid them.
     */
    public bool $titleDedup = false;

    // -- Scoring: Phrase proximity --
    public float $phraseAdjacentMultiplier = 2.5;
    public float $phraseNearMultiplier = 1.5;
    public int $phraseNearWindow = 5;
    public int $phraseWindow = 15;

    // -- Scoring: Expanded terms --
    public float $expandPrimaryWeight = 0.5;
    public float $crossListBonus = 0.05;

    /**
     * Maximum corpus frequency for a multi-word expansion term's constituent
     * words to be added as standalone search terms (issue #156). A sub-word is
     * added only when it appears in fewer than this fraction of indexed
     * documents, so low-frequency domain words broaden recall while
     * high-frequency noise words are blocked. 0 disables sub-word expansion
     * (v1.0.0 behavior); >= 1.0 admits every sub-word.
     */
    public float $expandSubwordMaxFrequency = 0.05;

    /**
     * Guard-only veto list for sub-word query-term exemption (issue #156 follow-up).
     * Words here are never auto-exempted from the sub-word frequency guard even when
     * the user types them — so a site can stop a typed generic word (e.g. "hot" on a
     * recipe corpus) from re-flooding results via the exemption. Unlike
     * customStopWords this does NOT affect relevance scoring or query tokenization.
     * Lowercase tokens. Default empty.
     *
     * @var string[]
     */
    public array $expandSubwordDenyList = [];

    /**
     * Specificity-weighted ranking. When true, each partial-match sub-query
     * (OR fallback, expansion terms, and expansion sub-words) is weighted by how
     * rare its term is in the corpus, so a match on a rare, intent-bearing term
     * ("papilledema", "vegetarian") outranks a match on a ubiquitous one
     * ("lunar", "apollo", "dinner") instead of counting the same. This is what
     * stops a common word — typed or leaked from an expansion phrase — from
     * flooding the head of the result list. Corpora whose query already matches
     * on rare terms are unaffected (a rare term's weight is ~unchanged). Set
     * false to restore the previous flat/positional sub-query weighting.
     */
    public bool $specificityWeighting = true;

    /**
     * Floor for the specificity weight of a ubiquitous term. A term appearing in
     * (nearly) every document is damped to this multiplier rather than to zero,
     * so it still contributes to recall and ranks far below rare terms without
     * being dropped entirely. Range 0.0–1.0; lower is more aggressive damping.
     */
    public float $specificityFloor = 0.15;

    /**
     * Specificity threshold at or above which a matched term counts as a strong,
     * on-intent hit. Drives the retrieval-vs-content-gap distinction: when a
     * term this specific matched, the partial-match banner and the AI-summary
     * hedge stop framing the result set as a failure ("no exact matches") and
     * attribute any gap to the search rather than the collection. Range 0.0–1.0.
     */
    public float $specificityStrongMatch = 0.55;

    /**
     * Scales the bonus a document earns for agreeing with several query and
     * expansion terms at once, rather than matching a single term strongly. A
     * document that is on-topic across the whole query is usually a better
     * answer than one that spikes on one rare word, and this multiplier is how
     * much that breadth is worth. Set to 0 to reproduce the prior
     * maximum-only merge exactly (each document scored purely by its single
     * best-matching sub-query, with no co-occurrence credit). Browser-side only.
     *
     * @since 1.0.6
     * @stability experimental
     */
    public float $specificityCooccurrence = 0.9;

    /**
     * Specificity threshold a matched term must clear before it counts toward
     * the co-occurrence agreement bonus. Terms below the gate are too
     * ubiquitous for their presence to be evidence of topical agreement, so
     * they are excluded from the count rather than inflating it. Range 0.0–1.0.
     * Browser-side only.
     *
     * @since 1.0.6
     * @stability experimental
     */
    public float $specificityAgreementGate = 0.45;

    /**
     * Geometric factor applied to each successive agreeing axis, so the second
     * agreeing term is worth this fraction of the first, the third this
     * fraction of the second, and so on. Values below 1.0 make the bonus
     * saturate, which keeps a document matching many mid-specificity terms
     * from overtaking one matching a genuinely rare term. 1.0 weights every
     * agreeing axis equally. Browser-side only.
     *
     * @since 1.0.6
     * @stability experimental
     */
    public float $specificityAgreementDecay = 1.0;

    /**
     * Recall guard for LLM filter hints (2026-06-09 regression): an expand
     * response's filter_hint is auto-applied only when the filtered result
     * union keeps at least this many results (clamped to the unfiltered count
     * for tiny corpora). A hint that fails the guard but still matches
     * something becomes an offered (clickable, not applied) chip; a hint that
     * matches nothing is dropped. Set this and filterHintMinRatio to 0 to
     * restore the previous always-apply behavior.
     */
    public int $filterHintMinResults = 5;

    /**
     * Companion ratio for the filter-hint recall guard: the filtered union
     * must also keep at least this fraction of the unfiltered union. Catches
     * collapses on large corpora where an absolute floor alone would pass
     * (161 results narrowing to 5 is a collapse, not a refinement).
     */
    public float $filterHintMinRatio = 0.1;

    /**
     * How the per-sub-query result sets from a multi-term expansion are combined
     * into the candidate set shown to the AI summarizer (issue #170).
     *
     * - `relevance_union` (default): merge every sub-query's results into one
     *   relevance-sorted, URL-deduplicated pool and take the top-N off it. This
     *   reproduces the historical behavior exactly.
     * - `round_robin`: group results by the expansion sub-query that produced
     *   them and deal the top-K from each sub-query in turn until the summary
     *   budget is filled, so the summarizer sees breadth across distinct
     *   sub-topics instead of only the single largest sub-query.
     *
     * Only affects the summary candidate set — the visible ranked result list is
     * always relevance-sorted regardless of this setting.
     *
     * Per-Site-Type preset default (resolved like the other preset-overridable
     * scoring fields — explicit site value > preset default > base default):
     * `content_catalog`, `blog`, and `ecommerce` default to `round_robin`
     * (faceted corpora benefit from breadth across sub-topics); `reference`,
     * `none`, and the base default stay `relevance_union`. A site may still
     * override the mode explicitly.
     */
    public string $expansionCombineMode = 'relevance_union';

    /**
     * Number of results taken from each expansion sub-query per round when
     * `expansionCombineMode` is `round_robin` (issue #170). Ignored under
     * `relevance_union`. Reallocates within `aiSummaryTopN` / `aiSummaryMaxChars`;
     * it never raises those budgets.
     *
     * Locked at 3 — evaluation found no benefit above this value and over-reach
     * below it. This is an internal constant, not a user-tunable setting:
     * `fromArray()` ignores any `expansion_per_term_top_k` input and it is always
     * emitted to the JS config as 3.
     */
    public int $expansionPerTermTopK = 3;

    // -- Scoring: Language and stop words --
    public string $language = 'en';
    /** @var string[] */
    public array $customStopWords = [];

    // -- Scoring: Recency strategy --
    /** @var string 'exponential' | 'linear' | 'step' | 'none' | 'custom' */
    public string $recencyStrategy = 'exponential';
    /**
     * Control points for 'custom' recency strategy: [[days, boost], ...].
     * @var array<array{0: float, 1: float}>
     */
    public array $recencyCurve = [];

    // -- Scoring: Metadata boosts --
    /**
     * Score multipliers keyed by fragment meta key, then by exact meta value:
     * ['type' => ['node:tntl' => 1.4], 'rating' => ['5' => 1.3]].
     *
     * Applied to every result whose meta carries a listed value, independent
     * of any facet selection. Values from different keys multiply; exact
     * match only — a host that wants ranges buckets the value at index time.
     *
     * @var array<string, array<string, float>>
     * @since 2.0.0
     * @stability experimental
     */
    public array $metadataBoosts = [];

    // -- Display --
    public int $excerptLength = 300;
    public int $resultsPerPage = 10;
    public int $maxPagefindResults = 50;
    public bool $showAttribution = false;

    // -- AI feature toggles --
    public bool $aiExpandQuery = true;

    /**
     * Offer visitors a switch that turns query expansion off for themselves.
     *
     * Distinct from $aiExpandQuery, which says whether expansion is on at all:
     * this says whether the results header carries a control over it. A site
     * can reasonably want expansion running with no visitor-facing switch, so
     * the two are separate rather than one tri-state.
     *
     * The switch narrows and never widens. A visitor's choice is held in
     * browser storage and combined with what the deployment offers by `&&` in
     * scolta.js, so it cannot turn expansion on where $aiExpandQuery is false
     * or where a platform's own access rule refused it — and where either
     * refuses, no switch is rendered, because there would be nothing behind it.
     * Nothing server-side reads the choice: the gate runs in the browser before
     * the expand request is made, which is what keeps it free of a session and
     * invisible to any HTTP cache.
     *
     * @var bool
     * @since 1.4.0
     * @stability experimental
     */
    public bool $expansionToggle = true;

    public bool $aiSummarize = true;
    public int $aiSummaryTopN = 10;
    public int $aiSummaryMaxChars = 4000;
    public int $aiSummaryMaxTokens = 1024;

    // -- Multilingual --
    public array $aiLanguages = ['en'];
    public bool $autoLanguageFilter = false;

    // -- Prompt overrides (empty = use DefaultPrompts) --
    public string $promptExpandQuery = '';
    public string $promptSummarize = '';
    public string $promptFollowUp = '';

    // -- Indexer --
    /** @var string Accepted for backward compatibility; the pure-PHP indexer is the only pipeline since 2.0.0 and every value selects it. */
    public string $indexer = 'auto';

    // -- Content --
    /** @var string[] Field names CMS adapters should extract as sortable attributes (data-pagefind-sort). */
    public array $sortableFields = [];

    /**
     * Human-readable descriptions keyed by field name, used in the LLM prompt.
     * e.g. ['price' => 'Product price in the store currency', 'word_count' => 'Article length in words'].
     * When populated, descriptions are appended to field names in the sort-intent prompt.
     * When empty, bare field names are used (backward compatible).
     *
     * @var array<string, string>
     */
    public array $sortableFieldDescriptions = [];

    /**
     * Filter dimension names available for filter-intent detection in LLM prompts.
     * Must match the filter names emitted as data-pagefind-filter attributes.
     * e.g. ['topic', 'era', 'region'].
     *
     * @var string[]
     */
    public array $filterFields = [];

    /**
     * Human-readable descriptions keyed by filter name, used in the LLM prompt.
     * e.g. ['topic' => 'Subject area or domain (Science, History, Biography, etc.)'].
     * When populated, descriptions are included in the filter-intent prompt.
     * When empty, bare field names are used.
     *
     * @var array<string, string>
     */
    public array $filterFieldDescriptions = [];

    /**
     * Per-site overrides for user-facing UI strings in the browser widget.
     *
     * One map rather than a flat property per string. Keys the browser reads
     * (see LABEL_DEFAULTS in assets/js/scolta.js): 'expandedTerms' (default
     * 'Also try:'), 'aiOverview' (default 'AI Overview'), 'sort' (default
     * 'Sort:'), 'sortRelevance' (default 'Relevance'), and the query
     * expansion wording in the results header: 'expansionOn', 'expansionOff',
     * 'expansionTurnOff', 'expansionTurnOffLong' and 'expansionTurnOn' (see
     * $expansionStatus and docs/CONFIG_REFERENCE.md). Values render as
     * text (HTML-escaped); a missing, empty, or non-string value falls back
     * to the browser's default, and unknown keys are ignored. Emitted
     * top-level into window.scolta via normalizedLabels().
     *
     * Typed loosely because fromArray() assigns adapter config verbatim;
     * normalizedLabels() is the guard.
     *
     * @var array<array-key, mixed>
     * @since 2.0.0
     * @stability experimental
     */
    public array $labels = [];

    /**
     * Indexed filter value => the text the browser widget shows for it.
     *
     * One flat map across dimensions, read wherever scolta.js prints a filter
     * value: the facet panel and the results header ("... in Blog / TNTL"
     * rather than "... in node-blog_post"). A value with no entry renders as
     * indexed; a non-string key, or a non-string or empty value, is dropped
     * by normalizedValueLabels() on the way out, as the browser would also
     * ignore it.
     *
     * @var array<array-key, mixed>
     * @since 2.0.0
     * @stability experimental
     */
    public array $valueLabels = [];

    /**
     * The orders the browser widget offers besides relevance.
     *
     * A list of `['field' => ..., 'direction' => 'asc'|'desc', 'label' => ...]`
     * entries. Non-empty renders a "Sort: Relevance | <label> ..." control
     * above the results in scolta.js; each option links to the same search
     * with `?sort=<field>:<direction>`. `field` has to be a sortable field the
     * index carries (ContentItem::$sortable, or the built-in `date`), or the
     * option falls back to relevance when chosen. Independent of
     * $sortableFields, which is what the LLM may infer a sort on.
     *
     * Typed loosely because fromArray() assigns adapter config verbatim;
     * normalizedSortOptions() is the guard.
     *
     * @var array<array-key, mixed>
     * @since 2.0.0
     * @stability experimental
     */
    public array $sortOptions = [];

    /**
     * How the browser widget renders $sortOptions.
     *
     * - 'links' (default): the "Sort: Relevance | <label> ..." link list.
     * - 'select': a labelled <select> holding the same choices.
     *
     * Both write the same `?sort=` parameter and go through Scolta.setSort().
     * Has no effect while $sortOptions is empty. An unrecognized value clamps
     * to 'links'. Emitted top-level into window.scolta.
     *
     * @var string
     * @since 2.0.0
     * @stability experimental
     */
    public string $sortControl = 'links';

    /**
     * Accepted values for $sortControl.
     *
     * @var string[]
     */
    public const SORT_CONTROLS = ['links', 'select'];

    /**
     * Where the results header says whether query expansion is on.
     *
     * - 'inline' (default): inside the count sentence, as it has always been:
     *   `Showing 12 of 74 results for "food" (with expanded terms - disable)`.
     * - 'separate': the count sentence ends at the query and filters, and the
     *   status with its switch follows as its own `.scolta-expansion-status`
     *   element ("Includes expanded terms. Turn off").
     *
     * The wording in both is the `expansion*` keys of $labels. An unrecognized
     * value clamps to 'inline'. Emitted top-level into window.scolta.
     *
     * @var string
     * @since 2.0.0
     * @stability experimental
     */
    public string $expansionStatus = 'inline';

    /**
     * Accepted values for $expansionStatus.
     *
     * @var string[]
     */
    public const EXPANSION_STATUSES = ['inline', 'separate'];

    /**
     * Hide facet values whose result count is zero for the current query.
     *
     * When true (default), the browser widget omits a zero-count value from the
     * filter sidebar, and drops a dimension's whole group when all its values
     * are zero — mainstream faceted-search behavior. An active (checked) value
     * stays visible even at zero so it can be unchecked. When false, every value
     * is rendered and a zero-count one shown as a disabled `(0)` row, keeping the
     * value list positionally fixed. Emitted top-level into window.scolta and
     * read by scolta.js renderFilters().
     *
     * @var bool
     * @since 1.0.6
     * @stability experimental
     */
    public bool $hideEmptyFacets = true;

    /**
     * When the browser loads the facet index, or whether it loads it at all.
     *
     * - 'eager' (default) — load it during init, which is what Scolta has always
     *   done: the filter panel is populated before the first search paints and
     *   every facet click is answerable immediately.
     * - 'deferred' — skip the init load and take it on the first search that
     *   carries a facet selection. For a site that renders its own facets and
     *   does not want the artifact (which can reach a megabyte or more on a large
     *   corpus) on the initial page load. Scolta's own filter panel stays empty
     *   until that first selection, since it is built from the artifact.
     * - 'disabled' — never load it. No filter panel is rendered, no facet
     *   filtering runs, and the per-query facet count pass is skipped.
     *
     * Deferring is NOT "filter without the index": the browser completes the load
     * before applying a selection, so a deferred first click still takes the
     * artifact path rather than falling back to Pagefind's own filter chunks,
     * which would cost every subsequent search on the page. An unrecognized value
     * clamps to 'eager'. Emitted top-level into window.scolta and read by
     * scolta.js facetMode().
     *
     * @var string
     * @since 1.3.0
     * @stability experimental
     */
    public string $facetMode = 'eager';

    /**
     * Accepted values for $facetMode.
     *
     * @var string[]
     */
    public const FACET_MODES = ['eager', 'deferred', 'disabled'];

    // -- Search as you type (SAYT) --
    //
    // Ten top-level browser settings, NOT scoring keys: they govern the
    // suggestions dropdown's behaviour, not ranking, so toJsScoringConfig()
    // stays at exactly 42 keys and these are emitted top-level by
    // toBrowserConfig() (the hideEmptyFacets pattern). Every default below is
    // byte-equal to the fallback assets/js/scolta.js uses when the key is
    // absent; BrowserConfigParityTest pins the key sets together in both
    // directions. Full behaviour: docs/SAYT.md.

    /**
     * Master switch for search as you type.
     *
     * When true (default), typing populates a suggestions dropdown under the
     * search box. The full pipeline (AI expansion, merge, summarize, follow-up)
     * still runs only on Enter, on the search button, or on selecting a
     * suggestion. When false, the browser widget is byte-identical to the
     * pre-1.1.0 one: no dropdown node in the scaffold, no combobox ARIA roles on
     * the input, no storage access and no suggest searches.
     *
     * @var bool
     * @since 1.1.0
     * @stability experimental
     */
    public bool $saytEnabled = true;

    /**
     * Minimum characters typed before suggestions are requested.
     *
     * Counted in GRAPHEMES, not UTF-16 code units, so an emoji or a Devanagari
     * cluster counts as the one character the person typing it sees. CJK sites
     * commonly want 1: a single han character is already a meaningful query.
     *
     * @var int
     * @since 1.1.0
     * @stability experimental
     */
    public int $saytMinChars = 2;

    /**
     * Trailing debounce, in milliseconds, before a suggest cycle fires.
     *
     * @var int
     * @since 1.1.0
     * @stability experimental
     */
    public int $saytDebounceMs = 150;

    /**
     * Maximum suggestions shown, and the hard cap on fragment loads per pass.
     *
     * @var int
     * @since 1.1.0
     * @stability experimental
     */
    public int $saytMaxSuggestions = 6;

    /**
     * Offer the visitor's own recent searches in the dropdown.
     *
     * Stored in localStorage under a single `scolta`-prefixed key. When false,
     * nothing is read from or written to storage.
     *
     * @var bool
     * @since 1.1.0
     * @stability experimental
     */
    public bool $saytRecentSearches = true;

    /**
     * Maximum recent searches SHOWN in the dropdown.
     *
     * How many are stored is internal to the browser bundle and deliberately
     * larger, so the prefix filter still has something to match.
     *
     * @var int
     * @since 1.1.0
     * @stability experimental
     */
    public int $saytMaxRecent = 3;

    /**
     * Enrich the dropdown with AI query-expansion term matches.
     *
     * Inert when the platform configures no AI endpoints, or when
     * `ai_expand_query` is off.
     *
     * @var bool
     * @since 1.1.0
     * @stability experimental
     */
    public bool $saytExpand = true;

    /**
     * Client-side sliding-window cap on SAYT expansion calls per minute.
     *
     * SAYT expansions share the platform's AI flood budget with committed
     * searches (expansion, summarize and follow-up all count against the same
     * per-IP limit — 60/minute by default on Drupal), so an unbudgeted suggest
     * path would spend a visitor's whole allowance on prefixes and starve the
     * search they actually ran. Over the cap the dropdown silently degrades to
     * keyword-only suggestions until the window rolls.
     *
     * @var int
     * @since 1.1.0
     * @stability experimental
     */
    public int $saytExpandPerMinute = 6;

    /**
     * Idle delay, in milliseconds, before the AI enrichment call.
     *
     * Separate from and longer than the suggestion debounce: keyword
     * suggestions should appear while typing, an AI call should not.
     *
     * @var int
     * @since 1.1.0
     * @stability experimental
     */
    public int $saytExpansionDelayMs = 500;

    /**
     * What selecting a TITLE suggestion does: 'navigate' or 'search'.
     *
     * 'navigate' (default) goes straight to that result. 'search' puts the
     * suggestion's title in the box and runs the full search. A recent-search
     * suggestion always runs the search regardless — navigating to a stored
     * query string is meaningless. An unrecognized value clamps to 'navigate'.
     *
     * @var string
     * @since 1.1.0
     * @stability experimental
     */
    public string $saytSuggestionAction = 'navigate';

    /**
     * Accepted values for $saytSuggestionAction.
     *
     * @var string[]
     */
    public const SAYT_SUGGESTION_ACTIONS = ['navigate', 'search'];

    // -- Scoring preset --
    /** @var string Named preset to apply before explicit overrides (empty = no preset). */
    public string $preset = '';

    /**
     * Named scoring presets with labels and descriptions for adapter UIs.
     *
     * Each entry has:
     *   'label'       — human-readable name for dropdowns
     *   'description' — one-paragraph explanation shown to site admins
     *   'values'      — snake_case scoring parameters passed to fromArray()
     *
     * Applied by fromArray() before explicit values so site-level overrides
     * always win.
     *
     * @var array<string, array{label: string, description: string, values: array<string, mixed>}>
     */
    public const PRESETS = [
        'none' => [
            'label' => 'Start from Scratch',
            'description' => 'No preset applied. All scoring parameters use Scolta defaults, except sub-word expansion is slightly broadened (10%) since an uncategorized corpus benefits from wider recall. This is your starting point for fully custom configuration — select this as your starting point — or leave it as-is. You can optionally adjust any individual setting below.',
            'values' => [
                'expand_subword_max_frequency' => 0.10,
                'expansion_combine_mode' => 'relevance_union',
            ],
        ],
        'content_catalog' => [
            'label' => 'Recipe & Content Catalog',
            'description' => 'Best for recipe sites, wikis, and content collections with structured titles. Strongly prioritizes title matches — a recipe called "Chocolate Brownies" ranks high for that search — and shows more results per page for browsing. Newer and older content rank equally since catalog items stay relevant over time. Select this as your starting point — or leave it as-is. You can optionally adjust any individual setting below.',
            'values' => [
                'recency_strategy' => 'none',
                'recency_boost_max' => 0.0,
                'title_match_boost' => 2.0,
                'title_all_terms_multiplier' => 2.5,
                'exact_title_match_boost' => 5.0,
                'content_match_boost' => 0.5,
                'expand_primary_weight' => 0.9,
                'expand_subword_max_frequency' => 0.10,
                'expansion_combine_mode' => 'round_robin',
                'ai_summary_top_n' => 15,
                'max_pagefind_results' => 75,
                'results_per_page' => 12,
            ],
        ],
        'reference' => [
            'label' => 'Documentation & Reference',
            'description' => 'Best for knowledge bases, documentation, encyclopedias, and compliance references. Strongly favors exact title matches and understands domain synonyms (e.g., searching "GDPR" also finds "data protection regulation"). Newer and older content rank equally since reference material stays relevant over time. Select this as your starting point — or leave it as-is. You can optionally adjust any individual setting below.',
            'values' => [
                'recency_strategy' => 'none',
                'recency_boost_max' => 0.0,
                'title_match_boost' => 2.0,
                'title_all_terms_multiplier' => 2.5,
                'exact_title_match_boost' => 5.0,
                'content_match_boost' => 0.5,
                'expand_primary_weight' => 0.6,
                'expansion_combine_mode' => 'relevance_union',
                'ai_summary_top_n' => 15,
                'max_pagefind_results' => 75,
                'results_per_page' => 12,
                'excerpt_length' => 350,
            ],
        ],
        'ecommerce' => [
            'label' => 'E-commerce & Product Store',
            'description' => 'Best for online stores and product catalogs. People shop in their own words, not yours — so this preset reads product descriptions closely and interprets searches broadly. A search for "sparkly blue gift" finds lapis lazuli, not just items with those exact words. Newer and older products rank equally. Select this as your starting point — or leave it as-is. You can optionally adjust any individual setting below.',
            'values' => [
                'recency_strategy' => 'none',
                'title_match_boost' => 1.5,
                'title_all_terms_multiplier' => 2.0,
                'content_match_boost' => 0.6,
                'expand_primary_weight' => 0.8,
                'expansion_combine_mode' => 'round_robin',
                'ai_summary_top_n' => 12,
                'max_pagefind_results' => 75,
                'results_per_page' => 12,
                'excerpt_length' => 300,
            ],
        ],
        'blog' => [
            'label' => 'Blog & Editorial',
            'description' => 'Best for blogs, news sites, and editorial content. Gives a gentle boost to newer posts while keeping older content findable, and interprets searches broadly so readers searching by topic or feeling ("scary moment", "funny story") get good results. Select this as your starting point — or leave it as-is. You can optionally adjust any individual setting below.',
            'values' => [
                'recency_strategy' => 'exponential',
                'recency_boost_max' => 0.25,
                'recency_half_life_days' => 365,
                'title_match_boost' => 1.5,
                'title_all_terms_multiplier' => 2.0,
                'content_match_boost' => 0.5,
                'expand_primary_weight' => 0.7,
                'expansion_combine_mode' => 'round_robin',
                'ai_summary_top_n' => 12,
                'max_pagefind_results' => 60,
                'results_per_page' => 10,
                'excerpt_length' => 350,
            ],
        ],
    ];

    /**
     * Create from an associative array (e.g., from Drupal config, wp_options, or Laravel config).
     *
     * If a `preset` key is present, the named preset's values are applied first.
     * Any other keys in `$values` override the preset.
     *
     * @since 1.0.0
     * @stability stable
     */
    public static function fromArray(array $values): self
    {
        $config = new self();

        // Apply preset defaults before explicit values so overrides always win.
        if (!empty($values['preset']) && isset(self::PRESETS[$values['preset']])) {
            $config->preset = $values['preset'];
            // Support both new nested structure (values key) and legacy flat array.
            $presetData = self::PRESETS[$values['preset']];
            $presetValues = $presetData['values'] ?? $presetData;
            foreach ($presetValues as $key => $value) {
                $property = lcfirst(str_replace('_', '', ucwords($key, '_')));
                if (property_exists($config, $property)) {
                    $config->$property = $value;
                }
            }
        }

        foreach ($values as $key => $value) {
            if ($key === 'preset') {
                continue;
            }
            // expansionPerTermTopK is locked at 3 (internal constant); never
            // settable from config even if a stale adapter still passes it.
            if ($key === 'expansion_per_term_top_k') {
                continue;
            }
            // null = "not set" → fall through to the preset/base default. This
            // is the explicit unset contract every adapter relies on: a CMS
            // layer (e.g. Laravel's config/scolta.php) that always emits a key
            // for every field passes null to mean "use the Site Type preset's
            // value." A non-null value still overrides. Skipping also avoids a
            // TypeError from assigning null to a typed property below.
            if ($value === null) {
                continue;
            }
            // Convert snake_case keys to camelCase property names.
            $property = lcfirst(str_replace('_', '', ucwords($key, '_')));
            if (property_exists($config, $property)) {
                // Cast to the declared property type before assignment.
                // CMS config layers (e.g. Drupal drush config:set) store all
                // values as strings; PHP 8 typed properties throw TypeError
                // on direct assignment of "1" to a bool-typed property.
                $type = (new \ReflectionProperty($config, $property))->getType()?->getName();
                $value = match ($type) {
                    'bool'  => (bool) $value,
                    'int'   => (int) $value,
                    'float' => (float) $value,
                    default => $value,
                };
                $config->$property = $value;
            }
        }

        return $config;
    }

    /**
     * Return all available presets with their labels, descriptions, and values.
     *
     * Adapter UIs read from this to build dropdowns and help text.
     * The 'none' entry represents "no preset — use defaults."
     *
     * @return array<string, array{label: string, description: string, values: array<string, mixed>}>
     * @since 1.0.0
     * @stability stable
     */
    public static function getPresets(): array
    {
        return self::PRESETS;
    }

    /**
     * Return only the scoring values for the named preset.
     *
     * Returns an empty array for 'none' or unknown preset names.
     *
     * @param string $name Preset key (e.g., 'content_catalog').
     * @return array<string, mixed> Snake_case scoring parameters.
     * @since 1.0.0
     * @stability stable
     */
    public static function getPresetValues(string $name): array
    {
        return self::PRESETS[$name]['values'] ?? [];
    }

    /**
     * Export scoring parameters as an array matching the JS CONFIG object.
     *
     * Used to populate window.scolta.scoring in the search page.
     * Pure PHP — no WASM dependency at runtime.
     *
     * @since 1.0.0
     * @stability stable
     */
    public function toJsScoringConfig(): array
    {
        return [
            'RECENCY_BOOST_MAX' => $this->recencyBoostMax,
            'RECENCY_HALF_LIFE_DAYS' => $this->recencyHalfLifeDays,
            'RECENCY_PENALTY_AFTER_DAYS' => $this->recencyPenaltyAfterDays,
            'RECENCY_MAX_PENALTY' => $this->recencyMaxPenalty,
            'TITLE_MATCH_BOOST' => $this->titleMatchBoost,
            'TITLE_ALL_TERMS_MULTIPLIER' => $this->titleAllTermsMultiplier,
            'EXACT_TITLE_MATCH_BOOST' => $this->exactTitleMatchBoost,
            'CONTENT_MATCH_BOOST' => $this->contentMatchBoost,
            'TITLE_DEDUP' => $this->titleDedup,
            'PHRASE_ADJACENT_MULTIPLIER' => $this->phraseAdjacentMultiplier,
            'PHRASE_NEAR_MULTIPLIER' => $this->phraseNearMultiplier,
            'PHRASE_NEAR_WINDOW' => $this->phraseNearWindow,
            'PHRASE_WINDOW' => $this->phraseWindow,
            'EXCERPT_LENGTH' => $this->excerptLength,
            'RESULTS_PER_PAGE' => $this->resultsPerPage,
            'MAX_PAGEFIND_RESULTS' => $this->maxPagefindResults,
            'AI_EXPAND_QUERY' => $this->aiExpandQuery,
            'EXPANSION_TOGGLE' => $this->expansionToggle,
            'AI_SUMMARIZE' => $this->aiSummarize,
            'AI_SUMMARY_TOP_N' => $this->aiSummaryTopN,
            'AI_SUMMARY_MAX_CHARS' => $this->aiSummaryMaxChars,
            'EXPAND_PRIMARY_WEIGHT' => $this->expandPrimaryWeight,
            'CROSS_LIST_BONUS' => $this->crossListBonus,
            'EXPAND_SUBWORD_MAX_FREQ' => $this->expandSubwordMaxFrequency,
            'EXPAND_SUBWORD_DENYLIST' => $this->expandSubwordDenyList,
            'SPECIFICITY_WEIGHTING' => $this->specificityWeighting,
            'SPECIFICITY_FLOOR' => $this->specificityFloor,
            'SPECIFICITY_STRONG_MATCH' => $this->specificityStrongMatch,
            'SPECIFICITY_COOCCURRENCE' => $this->specificityCooccurrence,
            'SPECIFICITY_AGREEMENT_GATE' => $this->specificityAgreementGate,
            'SPECIFICITY_AGREEMENT_DECAY' => $this->specificityAgreementDecay,
            'FILTER_HINT_MIN_RESULTS' => $this->filterHintMinResults,
            'FILTER_HINT_MIN_RATIO' => $this->filterHintMinRatio,
            'EXPANSION_COMBINE_MODE' => $this->expansionCombineMode,
            'EXPANSION_PER_TERM_TOP_K' => $this->expansionPerTermTopK,
            'AI_MAX_FOLLOWUPS' => $this->maxFollowUps,
            'AI_LANGUAGES' => $this->aiLanguages,
            'AUTO_LANGUAGE_FILTER' => $this->autoLanguageFilter,
            'LANGUAGE' => $this->language,
            'CUSTOM_STOP_WORDS' => $this->customStopWords,
            'RECENCY_STRATEGY' => $this->recencyStrategy,
            'RECENCY_CURVE' => $this->recencyCurve,
            'METADATA_BOOSTS' => $this->metadataBoosts,
        ];
    }

    /**
     * Export browser-side configuration for rendering window.scolta.
     *
     * Platform adapters use this to generate the client-side config.
     * They fill in the platform-specific paths (wasmPath, pagefindPath, endpoints).
     *
     * @since 1.0.0
     * @stability stable
     */
    public function toBrowserConfig(): array
    {
        return [
            'scoring' => $this->toJsScoringConfig(),
            'endpoints' => [
                'expand' => '/api/scolta/v1/expand-query',
                'summarize' => '/api/scolta/v1/summarize',
                'followup' => '/api/scolta/v1/followup',
            ],
            'wasmPath' => '',
            'siteName' => $this->siteName,
            'pagefindPath' => $this->pagefindIndexPath . '/pagefind.js',
            'filterFieldDescriptions' => $this->filterFieldDescriptions,
            'hideEmptyFacets' => $this->hideEmptyFacets,
            'facetMode' => $this->normalizedFacetMode(),
            'labels' => $this->normalizedLabels(),
            'valueLabels' => $this->normalizedValueLabels(),
            'sortOptions' => $this->normalizedSortOptions(),
            'sortControl' => $this->normalizedSortControl(),
            'expansionStatus' => $this->normalizedExpansionStatus(),
            // SAYT — top-level, not scoring keys. scolta.js reads each as
            // instanceConfig.<camelCase> with a fallback byte-equal to the
            // default here, and BrowserConfigParityTest diffs the two sets.
            'saytEnabled' => $this->saytEnabled,
            'saytMinChars' => $this->saytMinChars,
            'saytDebounceMs' => $this->saytDebounceMs,
            'saytMaxSuggestions' => $this->saytMaxSuggestions,
            'saytRecentSearches' => $this->saytRecentSearches,
            'saytMaxRecent' => $this->saytMaxRecent,
            'saytExpand' => $this->saytExpand,
            'saytExpandPerMinute' => $this->saytExpandPerMinute,
            'saytExpansionDelayMs' => $this->saytExpansionDelayMs,
            'saytSuggestionAction' => $this->normalizedSaytSuggestionAction(),
        ];
    }

    /**
     * The suggestion action, clamped to a value the browser understands.
     *
     * Validated here as well as in the browser so a typo in a site's settings
     * never reaches the page payload. The browser clamps too (and logs), because
     * a direct createInstance() caller bypasses this class entirely.
     *
     * @since 1.1.0
     * @stability experimental
     */
    public function normalizedSaytSuggestionAction(): string
    {
        return in_array($this->saytSuggestionAction, self::SAYT_SUGGESTION_ACTIONS, true)
            ? $this->saytSuggestionAction
            : 'navigate';
    }

    /**
     * The label overrides, filtered to entries the browser could accept.
     *
     * Drops non-string and empty values, so a broken settings form degrades
     * to the stock label instead of blanking it. Unknown keys pass through;
     * the browser ignores them.
     *
     * @return array<string, string>
     *
     * @since 2.0.0
     * @stability experimental
     */
    public function normalizedLabels(): array
    {
        $normalized = [];
        foreach ($this->labels as $key => $value) {
            if (is_string($key) && is_string($value) && $value !== '') {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    /**
     * $valueLabels with non-string keys and non-string or empty values dropped.
     *
     * @return array<string, string>
     *
     * @since 2.0.0
     * @stability experimental
     */
    public function normalizedValueLabels(): array
    {
        $normalized = [];
        foreach ($this->valueLabels as $key => $value) {
            if (is_string($key) && is_string($value) && $value !== '') {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    /**
     * $sortOptions with malformed and duplicate entries dropped.
     *
     * An entry needs an identifier-shaped field and a direction of asc or
     * desc (default desc); a missing or empty label falls back to the field.
     * The browser applies the same rules, since a direct createInstance()
     * caller bypasses this class.
     *
     * @return list<array{field: string, direction: string, label: string}>
     *
     * @since 2.0.0
     * @stability experimental
     */
    public function normalizedSortOptions(): array
    {
        $normalized = [];
        foreach ($this->sortOptions as $option) {
            if (!is_array($option)) {
                continue;
            }
            $field = $option['field'] ?? null;
            $direction = $option['direction'] ?? 'desc';
            if (!is_string($field) || preg_match('/^[A-Za-z0-9_-]+$/', $field) !== 1) {
                continue;
            }
            if ($direction !== 'asc' && $direction !== 'desc') {
                continue;
            }
            $label = $option['label'] ?? '';
            $normalized[$field . ':' . $direction] ??= [
                'field' => $field,
                'direction' => $direction,
                'label' => is_string($label) && $label !== '' ? $label : $field,
            ];
        }

        return array_values($normalized);
    }

    /**
     * $sortControl clamped to a value the browser understands.
     *
     * @since 2.0.0
     * @stability experimental
     */
    public function normalizedSortControl(): string
    {
        return in_array($this->sortControl, self::SORT_CONTROLS, true)
            ? $this->sortControl
            : 'links';
    }

    /**
     * $expansionStatus clamped to a value the browser understands.
     *
     * @since 2.0.0
     * @stability experimental
     */
    public function normalizedExpansionStatus(): string
    {
        return in_array($this->expansionStatus, self::EXPANSION_STATUSES, true)
            ? $this->expansionStatus
            : 'inline';
    }

    /**
     * The facet-loading mode, clamped to a value the browser understands.
     *
     * Validated here as well as in the browser so a typo in a site's settings
     * never reaches the page payload. The browser clamps too, because a direct
     * createInstance() caller bypasses this class entirely. Both clamp toward
     * 'eager': a misspelled mode must fall back to the fully-featured default,
     * never silently cost a site its facets.
     *
     * @since 1.3.0
     * @stability experimental
     */
    public function normalizedFacetMode(): string
    {
        return in_array($this->facetMode, self::FACET_MODES, true)
            ? $this->facetMode
            : 'eager';
    }

    /**
     * Get the AI client config array for constructing an AiClient.
     *
     * @since 1.0.0
     * @stability stable
     */
    public function toAiClientConfig(): array
    {
        $config = [
            'provider' => $this->aiProvider,
            'api_key' => $this->aiApiKey,
            'model' => $this->aiModel,
            'effort' => $this->aiEffort,
        ];

        if (!empty($this->aiBaseUrl)) {
            $config['base_url'] = $this->aiBaseUrl;
        }

        return $config;
    }
}
