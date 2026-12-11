<?php

declare(strict_types=1);

namespace Tag1\Scolta\Tests;

use PHPUnit\Framework\TestCase;
use Tag1\Scolta\AiClient;
use Tag1\Scolta\Config\ScoltaConfig;

class ScoltaConfigTest extends TestCase
{
    // -------------------------------------------------------------------
    // Defaults
    // -------------------------------------------------------------------

    public function testDefaultValues(): void
    {
        $config = new ScoltaConfig();

        // No default provider. An untouched config has AI off, and in
        // particular is not Anthropic.
        $this->assertSame('', $config->aiProvider);
        $this->assertEquals('', $config->aiApiKey);
        $this->assertEquals('claude-sonnet-5-5', $config->aiModel);
        $this->assertEquals('', $config->aiBaseUrl);
        $this->assertEquals('', $config->siteName);
        $this->assertEquals('website', $config->siteDescription);
        $this->assertEquals('/search', $config->searchPagePath);
        $this->assertEquals('/pagefind', $config->pagefindIndexPath);
        $this->assertEquals(2592000, $config->cacheTtl);
        $this->assertEquals(3, $config->maxFollowUps);
        $this->assertEquals(0.25, $config->recencyBoostMax);
        $this->assertEquals(365, $config->recencyHalfLifeDays);
        $this->assertEquals(1825, $config->recencyPenaltyAfterDays);
        $this->assertEquals(0.3, $config->recencyMaxPenalty);
        $this->assertEquals(2.0, $config->titleMatchBoost);
        $this->assertEquals(1.5, $config->titleAllTermsMultiplier);
        $this->assertEquals(5.0, $config->exactTitleMatchBoost);
        $this->assertEquals(0.4, $config->contentMatchBoost);
        $this->assertEquals(0.5, $config->expandPrimaryWeight);
        $this->assertEquals(0.05, $config->crossListBonus);
        $this->assertEquals(0.05, $config->expandSubwordMaxFrequency);
        $this->assertEquals(300, $config->excerptLength);
        $this->assertEquals(10, $config->resultsPerPage);
        $this->assertEquals(50, $config->maxPagefindResults);
        $this->assertFalse($config->showAttribution);
        $this->assertTrue($config->aiExpandQuery);
        $this->assertTrue($config->aiSummarize);
        $this->assertEquals(10, $config->aiSummaryTopN);
        $this->assertEquals(4000, $config->aiSummaryMaxChars);
        $this->assertSame(1024, $config->aiSummaryMaxTokens);
        $this->assertFalse($config->autoLanguageFilter);
        $this->assertTrue($config->hideEmptyFacets);
        $this->assertEquals('', $config->promptExpandQuery);
        $this->assertEquals('', $config->promptSummarize);
        $this->assertEquals('', $config->promptFollowUp);
        $this->assertEquals(['en'], $config->aiLanguages);
    }

    // -------------------------------------------------------------------
    // fromArray — snake_case to camelCase mapping
    // -------------------------------------------------------------------

    public function testFromArrayMapsSnakeCaseToCamelCase(): void
    {
        $config = ScoltaConfig::fromArray([
            'ai_provider' => 'openai',
            'ai_api_key' => 'sk-test-key',
            'ai_model' => 'gpt-4',
            'site_name' => 'Test Site',
            'site_description' => 'test description',
            'cache_ttl' => 3600,
            'max_follow_ups' => 5,
        ]);

        $this->assertEquals('openai', $config->aiProvider);
        $this->assertEquals('sk-test-key', $config->aiApiKey);
        $this->assertEquals('gpt-4', $config->aiModel);
        $this->assertEquals('Test Site', $config->siteName);
        $this->assertEquals('test description', $config->siteDescription);
        $this->assertEquals(3600, $config->cacheTtl);
        $this->assertEquals(5, $config->maxFollowUps);
    }

    public function testFromArrayMapsScoringParams(): void
    {
        $config = ScoltaConfig::fromArray([
            'title_match_boost' => 2.5,
            'title_all_terms_multiplier' => 3.0,
            'exact_title_match_boost' => 8.0,
            'content_match_boost' => 0.8,
            'recency_boost_max' => 1.0,
            'recency_half_life_days' => 180,
            'recency_penalty_after_days' => 730,
            'recency_max_penalty' => 0.5,
            'expand_primary_weight' => 0.6,
        ]);

        $this->assertEquals(2.5, $config->titleMatchBoost);
        $this->assertEquals(3.0, $config->titleAllTermsMultiplier);
        $this->assertEquals(8.0, $config->exactTitleMatchBoost);
        $this->assertEquals(0.8, $config->contentMatchBoost);
        $this->assertEquals(1.0, $config->recencyBoostMax);
        $this->assertEquals(180, $config->recencyHalfLifeDays);
        $this->assertEquals(730, $config->recencyPenaltyAfterDays);
        $this->assertEquals(0.5, $config->recencyMaxPenalty);
        $this->assertEquals(0.6, $config->expandPrimaryWeight);
    }

    public function testFromArrayMapsDisplayParams(): void
    {
        $config = ScoltaConfig::fromArray([
            'excerpt_length' => 500,
            'results_per_page' => 20,
            'max_pagefind_results' => 100,
            'ai_summary_top_n' => 3,
            'ai_summary_max_chars' => 1000,
        ]);

        $this->assertEquals(500, $config->excerptLength);
        $this->assertEquals(20, $config->resultsPerPage);
        $this->assertEquals(100, $config->maxPagefindResults);
        $this->assertEquals(3, $config->aiSummaryTopN);
        $this->assertEquals(1000, $config->aiSummaryMaxChars);
    }

    public function testFromArrayMapsFeatureToggles(): void
    {
        $config = ScoltaConfig::fromArray([
            'ai_expand_query' => false,
            'ai_summarize' => false,
        ]);

        $this->assertFalse($config->aiExpandQuery);
        $this->assertFalse($config->aiSummarize);
    }

    public function testFromArrayMapsPromptOverrides(): void
    {
        $config = ScoltaConfig::fromArray([
            'prompt_expand_query' => 'Custom expand for {SITE_NAME}',
            'prompt_summarize' => 'Custom summarize',
            'prompt_follow_up' => 'Custom follow-up',
        ]);

        $this->assertEquals('Custom expand for {SITE_NAME}', $config->promptExpandQuery);
        $this->assertEquals('Custom summarize', $config->promptSummarize);
        $this->assertEquals('Custom follow-up', $config->promptFollowUp);
    }

    public function testFromArrayMapsAiLanguages(): void
    {
        $config = ScoltaConfig::fromArray([
            'ai_languages' => ['en', 'es', 'fr'],
        ]);

        $this->assertEquals(['en', 'es', 'fr'], $config->aiLanguages);
    }

    public function testFromArrayIgnoresUnknownKeys(): void
    {
        $config = ScoltaConfig::fromArray([
            'site_name' => 'Test',
            'unknown_key' => 'ignored',
            'another_unknown' => 42,
        ]);

        $this->assertEquals('Test', $config->siteName);
        // Should not throw, unknown keys are silently ignored.
    }

    public function testFromArrayCoercesStringsToDeclaredTypes(): void
    {
        // CMS config layers (e.g. Drupal drush config:set) store all values as
        // strings. fromArray() must cast them to the declared property type or
        // PHP 8 throws TypeError on assignment to a typed property.
        $config = ScoltaConfig::fromArray([
            'ai_expand_query'       => '1',    // bool — string "1" → true
            'auto_language_filter'  => '0',    // bool — string "0" → false
            'max_follow_ups'        => '5',    // int
            'ai_summary_max_tokens' => '256',  // int
            'title_match_boost'     => '2.5',  // float
            'expand_primary_weight' => '0.9',  // float
        ]);

        $this->assertIsBool($config->aiExpandQuery);
        $this->assertTrue($config->aiExpandQuery);

        $this->assertIsBool($config->autoLanguageFilter);
        $this->assertFalse($config->autoLanguageFilter);

        $this->assertIsInt($config->maxFollowUps);
        $this->assertSame(5, $config->maxFollowUps);

        $this->assertIsInt($config->aiSummaryMaxTokens);
        $this->assertSame(256, $config->aiSummaryMaxTokens);

        $this->assertIsFloat($config->titleMatchBoost);
        $this->assertSame(2.5, $config->titleMatchBoost);

        $this->assertIsFloat($config->expandPrimaryWeight);
        $this->assertSame(0.9, $config->expandPrimaryWeight);
    }

    public function testFromArrayEmptyArray(): void
    {
        $config = ScoltaConfig::fromArray([]);
        // All defaults should apply — and the AI provider's default is that
        // there isn't one.
        $this->assertSame('', $config->aiProvider);
        $this->assertEquals(365, $config->recencyHalfLifeDays);
    }

    /**
     * A provider already saved by a site survives untouched.
     *
     * Removing the shipped default is a going-forward change: an install that
     * chose a provider keeps it and keeps working. Nothing rewrites, clears or
     * re-defaults a value that is already there.
     */
    public function testAnAlreadyChosenProviderIsPreserved(): void
    {
        foreach (['anthropic', 'openai', 'amazee'] as $chosen) {
            $this->assertSame(
                $chosen,
                ScoltaConfig::fromArray(['ai_provider' => $chosen])->aiProvider,
            );
        }
    }

    public function testIndexerDefaultsToAuto(): void
    {
        $config = ScoltaConfig::fromArray([]);
        $this->assertSame('auto', $config->indexer);
    }

    public function testFromArrayMapsIndexer(): void
    {
        $config = ScoltaConfig::fromArray(['indexer' => 'binary']);
        $this->assertSame('binary', $config->indexer);
    }

    // -------------------------------------------------------------------
    // showAttribution
    // -------------------------------------------------------------------

    public function testShowAttributionDefaultsToFalse(): void
    {
        $config = new ScoltaConfig();
        $this->assertFalse($config->showAttribution);
    }

    public function testFromArrayMapsShowAttributionTrue(): void
    {
        $config = ScoltaConfig::fromArray(['show_attribution' => true]);
        $this->assertTrue($config->showAttribution);
    }

    public function testFromArrayMapsShowAttributionFalse(): void
    {
        $config = ScoltaConfig::fromArray(['show_attribution' => false]);
        $this->assertFalse($config->showAttribution);
    }

    public function testFromArrayCoercesShowAttributionStringOne(): void
    {
        $config = ScoltaConfig::fromArray(['show_attribution' => '1']);
        $this->assertIsBool($config->showAttribution);
        $this->assertTrue($config->showAttribution);
    }

    public function testFromArrayCoercesShowAttributionStringZero(): void
    {
        $config = ScoltaConfig::fromArray(['show_attribution' => '0']);
        $this->assertIsBool($config->showAttribution);
        $this->assertFalse($config->showAttribution);
    }

    public function testShowAttributionAbsentPreservesDefaultBehavior(): void
    {
        // Sites that don't set show_attribution see no change in behavior.
        $config = ScoltaConfig::fromArray([]);
        $this->assertFalse($config->showAttribution);
    }

    public function testSortableFieldsDefaultsToEmpty(): void
    {
        $config = new ScoltaConfig();
        $this->assertSame([], $config->sortableFields);
    }

    public function testFromArrayMapsSortableFields(): void
    {
        $config = ScoltaConfig::fromArray(['sortable_fields' => ['price', 'rating', 'published']]);
        $this->assertSame(['price', 'rating', 'published'], $config->sortableFields);
    }

    // -------------------------------------------------------------------
    // toAiClientConfig
    // -------------------------------------------------------------------

    public function testToAiClientConfigAnthropicMinimal(): void
    {
        $config = ScoltaConfig::fromArray([
            'ai_provider' => 'anthropic',
            'ai_api_key' => 'sk-ant-key',
            'ai_model' => 'claude-sonnet-5-5',
        ]);

        $clientConfig = $config->toAiClientConfig();

        $this->assertEquals('anthropic', $clientConfig['provider']);
        $this->assertEquals('sk-ant-key', $clientConfig['api_key']);
        $this->assertEquals('claude-sonnet-5-5', $clientConfig['model']);
        $this->assertArrayNotHasKey('base_url', $clientConfig);
    }

    public function testToAiClientConfigCarriesEffort(): void
    {
        $default = ScoltaConfig::fromArray(['ai_provider' => 'anthropic']);
        $this->assertSame(AiClient::DEFAULT_EFFORT, $default->toAiClientConfig()['effort']);
        $this->assertSame('low', AiClient::DEFAULT_EFFORT);

        $raised = ScoltaConfig::fromArray(['ai_provider' => 'anthropic', 'ai_effort' => 'medium']);
        $this->assertSame('medium', $raised->toAiClientConfig()['effort']);
    }

    public function testToAiClientConfigWithBaseUrl(): void
    {
        $config = ScoltaConfig::fromArray([
            'ai_provider' => 'openai',
            'ai_api_key' => 'sk-openai',
            'ai_model' => 'gpt-4',
            'ai_base_url' => 'https://proxy.example.com/v1',
        ]);

        $clientConfig = $config->toAiClientConfig();

        $this->assertEquals('openai', $clientConfig['provider']);
        $this->assertEquals('https://proxy.example.com/v1', $clientConfig['base_url']);
    }

    public function testToAiClientConfigEmptyBaseUrlOmitted(): void
    {
        $config = ScoltaConfig::fromArray([
            'ai_base_url' => '',
        ]);

        $this->assertArrayNotHasKey('base_url', $config->toAiClientConfig());
    }

    // -------------------------------------------------------------------
    // 0.2.2 new fields: language, customStopWords, recencyStrategy, recencyCurve
    // -------------------------------------------------------------------

    public function testNewFieldsHaveDefaults(): void
    {
        $config = new ScoltaConfig();

        $this->assertEquals('en', $config->language);
        $this->assertEquals([], $config->customStopWords);
        $this->assertEquals('exponential', $config->recencyStrategy);
        $this->assertEquals([], $config->recencyCurve);
    }

    public function testFromArrayConvertsNewFields(): void
    {
        $config = ScoltaConfig::fromArray([
            'language' => 'de',
            'custom_stop_words' => ['foo', 'bar'],
            'recency_strategy' => 'linear',
            'recency_curve' => [[0, 1.0], [365, 0.5]],
        ]);

        $this->assertEquals('de', $config->language);
        $this->assertEquals(['foo', 'bar'], $config->customStopWords);
        $this->assertEquals('linear', $config->recencyStrategy);
        $this->assertEquals([[0, 1.0], [365, 0.5]], $config->recencyCurve);
    }

    public function testToJsScoringConfigIncludesNewFields(): void
    {
        $config = ScoltaConfig::fromArray([
            'language' => 'fr',
            'custom_stop_words' => ['les'],
            'recency_strategy' => 'step',
            'recency_curve' => [[30, 1.0], [365, 0.0]],
        ]);

        $js = $config->toJsScoringConfig();

        $this->assertEquals('fr', $js['LANGUAGE']);
        $this->assertEquals(['les'], $js['CUSTOM_STOP_WORDS']);
        $this->assertEquals('step', $js['RECENCY_STRATEGY']);
        $this->assertEquals([[30, 1.0], [365, 0.0]], $js['RECENCY_CURVE']);
    }

    // -------------------------------------------------------------------
    // expandSubwordDenyList (issue #156 follow-up) — guard-only veto list
    // -------------------------------------------------------------------

    public function testExpandSubwordDenyListDefaultsEmpty(): void
    {
        $this->assertEquals([], (new ScoltaConfig())->expandSubwordDenyList);
    }

    public function testExpandSubwordDenyListThreadsThroughFromArray(): void
    {
        $config = ScoltaConfig::fromArray(['expand_subword_deny_list' => ['a', 'b']]);
        $this->assertEquals(['a', 'b'], $config->expandSubwordDenyList);
    }

    public function testExpandSubwordDenyListExportedToJsScoringConfig(): void
    {
        $config = ScoltaConfig::fromArray(['expand_subword_deny_list' => ['hot']]);
        $this->assertEquals(['hot'], $config->toJsScoringConfig()['EXPAND_SUBWORD_DENYLIST']);
    }

    // -------------------------------------------------------------------
    // expansionCombineMode / expansionPerTermTopK (issue #170) — AI summary
    // candidate selection (round-robin across expansion sub-queries)
    // -------------------------------------------------------------------

    public function testExpansionCombineModeDefaults(): void
    {
        $config = new ScoltaConfig();
        $this->assertEquals('relevance_union', $config->expansionCombineMode);
        $this->assertEquals(3, $config->expansionPerTermTopK);
    }

    public function testExpansionCombineModeThreadsThroughFromArray(): void
    {
        $config = ScoltaConfig::fromArray([
            'expansion_combine_mode' => 'round_robin',
        ]);
        $this->assertEquals('round_robin', $config->expansionCombineMode);
    }

    /**
     * expansionPerTermTopK is locked at 3 (internal constant): fromArray() must
     * ignore any expansion_per_term_top_k input rather than honoring it.
     */
    public function testExpansionPerTermTopKIsLockedAtThree(): void
    {
        $this->assertSame(3, (new ScoltaConfig())->expansionPerTermTopK);

        // Stale adapter input — int or string — is ignored, not applied.
        $this->assertSame(3, ScoltaConfig::fromArray(['expansion_per_term_top_k' => 5])->expansionPerTermTopK);
        $this->assertSame(3, ScoltaConfig::fromArray(['expansion_per_term_top_k' => '4'])->expansionPerTermTopK);
    }

    /**
     * expansionCombineMode resolves as a per-preset default: round_robin for the
     * faceted-corpus presets, relevance_union elsewhere (base default).
     */
    public function testExpansionCombineModePresetDefaults(): void
    {
        $expected = [
            'none'            => 'relevance_union',
            'reference'       => 'relevance_union',
            'content_catalog' => 'round_robin',
            'ecommerce'       => 'round_robin',
            'blog'            => 'round_robin',
        ];
        foreach ($expected as $preset => $mode) {
            $config = ScoltaConfig::fromArray(['preset' => $preset]);
            $this->assertSame(
                $mode,
                $config->expansionCombineMode,
                "preset `$preset` should default expansionCombineMode to `$mode`",
            );
        }

        // No preset → base default.
        $this->assertSame('relevance_union', ScoltaConfig::fromArray([])->expansionCombineMode);
    }

    /**
     * An explicit per-site expansion_combine_mode overrides the preset default
     * (explicit > preset > base), exactly like the other preset-overridable
     * scoring fields.
     */
    public function testExplicitCombineModeOverridesPreset(): void
    {
        // content_catalog defaults to round_robin; explicit value wins.
        $config = ScoltaConfig::fromArray([
            'preset' => 'content_catalog',
            'expansion_combine_mode' => 'relevance_union',
        ]);
        $this->assertSame('relevance_union', $config->expansionCombineMode);

        // reference defaults to relevance_union; explicit round_robin wins.
        $config = ScoltaConfig::fromArray([
            'preset' => 'reference',
            'expansion_combine_mode' => 'round_robin',
        ]);
        $this->assertSame('round_robin', $config->expansionCombineMode);
    }

    /**
     * null = "not set" → fall through to the preset/base default. This is the
     * explicit unset contract adapters (e.g. Laravel) rely on when their config
     * layer always emits a key for every preset-overridable field. An explicit
     * non-null value still overrides; null with no preset falls to the base
     * default. Not combine_mode-specific — proven on a numeric field too.
     */
    public function testNullValueFallsThroughToPreset(): void
    {
        // null does NOT override the preset's value.
        $config = ScoltaConfig::fromArray([
            'preset' => 'content_catalog',
            'expansion_combine_mode' => null,
        ]);
        $this->assertSame('round_robin', $config->expansionCombineMode);

        // A non-null explicit value still overrides the preset.
        $config = ScoltaConfig::fromArray([
            'preset' => 'content_catalog',
            'expansion_combine_mode' => 'relevance_union',
        ]);
        $this->assertSame('relevance_union', $config->expansionCombineMode);

        // null with no preset falls through to the base default.
        $config = ScoltaConfig::fromArray([
            'expansion_combine_mode' => null,
        ]);
        $this->assertSame('relevance_union', $config->expansionCombineMode);

        // General across types, not just combine_mode: a numeric preset field.
        // reference sets recency_boost_max to 0.0; null must not override it.
        $config = ScoltaConfig::fromArray([
            'preset' => 'reference',
            'recency_boost_max' => null,
        ]);
        $this->assertSame(0.0, $config->recencyBoostMax);
    }

    public function testExpansionCombineModeExportedToJsScoringConfig(): void
    {
        $config = ScoltaConfig::fromArray([
            'expansion_combine_mode' => 'round_robin',
            'expansion_per_term_top_k' => 2,
        ]);
        $js = $config->toJsScoringConfig();
        $this->assertEquals('round_robin', $js['EXPANSION_COMBINE_MODE']);
        // K is locked at 3 regardless of input.
        $this->assertEquals(3, $js['EXPANSION_PER_TERM_TOP_K']);
    }

    public function testFilterHintGuardKnobsMapAndExport(): void
    {
        // Defaults.
        $js = (new ScoltaConfig())->toJsScoringConfig();
        $this->assertEquals(5, $js['FILTER_HINT_MIN_RESULTS']);
        $this->assertEquals(0.1, $js['FILTER_HINT_MIN_RATIO']);

        // snake_case input maps; 0/0 is the documented guard-off setting.
        $config = ScoltaConfig::fromArray([
            'filter_hint_min_results' => 0,
            'filter_hint_min_ratio' => 0.0,
        ]);
        $js = $config->toJsScoringConfig();
        $this->assertEquals(0, $js['FILTER_HINT_MIN_RESULTS']);
        $this->assertEquals(0.0, $js['FILTER_HINT_MIN_RATIO']);
    }

    public function testSpecificityWeightingDefaultsAndMapping(): void
    {
        // Defaults.
        $js = (new ScoltaConfig())->toJsScoringConfig();
        $this->assertTrue($js['SPECIFICITY_WEIGHTING']);
        $this->assertEquals(0.15, $js['SPECIFICITY_FLOOR']);
        $this->assertEquals(0.55, $js['SPECIFICITY_STRONG_MATCH']);

        // snake_case input maps; false/0 disables and retunes.
        $config = ScoltaConfig::fromArray([
            'specificity_weighting' => false,
            'specificity_floor' => 0.05,
            'specificity_strong_match' => 0.7,
        ]);
        $js = $config->toJsScoringConfig();
        $this->assertFalse($js['SPECIFICITY_WEIGHTING']);
        $this->assertEquals(0.05, $js['SPECIFICITY_FLOOR']);
        $this->assertEquals(0.7, $js['SPECIFICITY_STRONG_MATCH']);
    }

    /**
     * The three co-occurrence/agreement tunables must default to exactly the
     * `??` fallbacks in scolta.js getInstanceConfig(), or the ranked order
     * pinned by tests/js/cooccurrence-ranking.test.js (which deliberately
     * leaves them unset) shifts and the defaults become a behavior change.
     */
    public function testSpecificityCooccurrenceDefaultsAndMapping(): void
    {
        // Defaults must match the scolta.js `??` fallbacks exactly.
        $js = (new ScoltaConfig())->toJsScoringConfig();
        $this->assertEquals(0.9, $js['SPECIFICITY_COOCCURRENCE']);
        $this->assertEquals(0.45, $js['SPECIFICITY_AGREEMENT_GATE']);
        $this->assertEquals(1.0, $js['SPECIFICITY_AGREEMENT_DECAY']);

        // snake_case input maps through to the JS keys.
        $config = ScoltaConfig::fromArray([
            'specificity_cooccurrence' => 1.4,
            'specificity_agreement_gate' => 0.3,
            'specificity_agreement_decay' => 0.65,
        ]);
        $js = $config->toJsScoringConfig();
        $this->assertEquals(1.4, $js['SPECIFICITY_COOCCURRENCE']);
        $this->assertEquals(0.3, $js['SPECIFICITY_AGREEMENT_GATE']);
        $this->assertEquals(0.65, $js['SPECIFICITY_AGREEMENT_DECAY']);

        // Zero disables the co-occurrence bonus (maximum-only merge).
        $this->assertEquals(
            0.0,
            ScoltaConfig::fromArray(['specificity_cooccurrence' => 0])->specificityCooccurrence,
        );

        // CMS config layers store everything as strings; they must coerce to float.
        $config = ScoltaConfig::fromArray([
            'specificity_cooccurrence' => '0.75',
            'specificity_agreement_gate' => '0.5',
            'specificity_agreement_decay' => '0.8',
        ]);
        $this->assertIsFloat($config->specificityCooccurrence);
        $this->assertEquals(0.75, $config->specificityCooccurrence);
        $this->assertIsFloat($config->specificityAgreementGate);
        $this->assertEquals(0.5, $config->specificityAgreementGate);
        $this->assertIsFloat($config->specificityAgreementDecay);
        $this->assertEquals(0.8, $config->specificityAgreementDecay);
    }

    // -------------------------------------------------------------------
    // toJsScoringConfig — completeness and correctness
    // -------------------------------------------------------------------

    public function testToJsScoringConfigContainsAllExpectedKeys(): void
    {
        $js = (new ScoltaConfig())->toJsScoringConfig();

        $expected = [
            'RECENCY_BOOST_MAX', 'RECENCY_HALF_LIFE_DAYS', 'RECENCY_PENALTY_AFTER_DAYS',
            'RECENCY_MAX_PENALTY', 'TITLE_MATCH_BOOST', 'TITLE_ALL_TERMS_MULTIPLIER',
            'EXACT_TITLE_MATCH_BOOST',
            'CONTENT_MATCH_BOOST', 'TITLE_DEDUP', 'PHRASE_ADJACENT_MULTIPLIER', 'PHRASE_NEAR_MULTIPLIER',
            'PHRASE_NEAR_WINDOW', 'PHRASE_WINDOW', 'EXCERPT_LENGTH', 'RESULTS_PER_PAGE',
            'MAX_PAGEFIND_RESULTS', 'AI_EXPAND_QUERY', 'EXPANSION_TOGGLE', 'AI_SUMMARIZE', 'AI_SUMMARY_TOP_N',
            'AI_SUMMARY_MAX_CHARS', 'EXPAND_PRIMARY_WEIGHT', 'CROSS_LIST_BONUS', 'EXPAND_SUBWORD_MAX_FREQ',
            'EXPAND_SUBWORD_DENYLIST',
            'SPECIFICITY_WEIGHTING', 'SPECIFICITY_FLOOR', 'SPECIFICITY_STRONG_MATCH',
            'SPECIFICITY_COOCCURRENCE', 'SPECIFICITY_AGREEMENT_GATE', 'SPECIFICITY_AGREEMENT_DECAY',
            'FILTER_HINT_MIN_RESULTS', 'FILTER_HINT_MIN_RATIO',
            'EXPANSION_COMBINE_MODE', 'EXPANSION_PER_TERM_TOP_K',
            'AI_MAX_FOLLOWUPS',
            'AI_LANGUAGES', 'AUTO_LANGUAGE_FILTER', 'LANGUAGE', 'CUSTOM_STOP_WORDS', 'RECENCY_STRATEGY', 'RECENCY_CURVE', 'METADATA_BOOSTS',
        ];

        foreach ($expected as $key) {
            $this->assertArrayHasKey($key, $js, "Missing key: {$key}");
        }

        $this->assertCount(43, $js, 'Expected exactly 43 keys in toJsScoringConfig()');
    }

    public function testToJsScoringConfigValuesMatchConfig(): void
    {
        $config = ScoltaConfig::fromArray([
            'title_match_boost' => 2.0,
            'content_match_boost' => 0.8,
            'excerpt_length' => 500,
            'results_per_page' => 20,
            'max_pagefind_results' => 100,
            'ai_expand_query' => false,
            'ai_summarize' => false,
            'ai_summary_top_n' => 3,
            'ai_summary_max_chars' => 1500,
            'max_follow_ups' => 5,
            'expand_primary_weight' => 0.6,
        ]);

        $js = $config->toJsScoringConfig();

        $this->assertEquals(2.0, $js['TITLE_MATCH_BOOST']);
        $this->assertEquals(0.8, $js['CONTENT_MATCH_BOOST']);
        $this->assertEquals(500, $js['EXCERPT_LENGTH']);
        $this->assertEquals(20, $js['RESULTS_PER_PAGE']);
        $this->assertEquals(100, $js['MAX_PAGEFIND_RESULTS']);
        $this->assertFalse($js['AI_EXPAND_QUERY']);
        $this->assertFalse($js['AI_SUMMARIZE']);
        $this->assertEquals(3, $js['AI_SUMMARY_TOP_N']);
        $this->assertEquals(1500, $js['AI_SUMMARY_MAX_CHARS']);
        $this->assertEquals(5, $js['AI_MAX_FOLLOWUPS']);
        $this->assertEquals(0.6, $js['EXPAND_PRIMARY_WEIGHT']);
    }

    public function testToJsScoringConfigPhraseProximityFields(): void
    {
        $config = ScoltaConfig::fromArray([
            'phrase_adjacent_multiplier' => 3.0,
            'phrase_near_multiplier' => 2.0,
            'phrase_near_window' => 8,
            'phrase_window' => 20,
        ]);

        $js = $config->toJsScoringConfig();

        $this->assertEquals(3.0, $js['PHRASE_ADJACENT_MULTIPLIER']);
        $this->assertEquals(2.0, $js['PHRASE_NEAR_MULTIPLIER']);
        $this->assertEquals(8, $js['PHRASE_NEAR_WINDOW']);
        $this->assertEquals(20, $js['PHRASE_WINDOW']);
    }

    // -------------------------------------------------------------------
    // Preset system
    // -------------------------------------------------------------------

    public function testDefaultPresetIsEmpty(): void
    {
        $config = new ScoltaConfig();
        $this->assertSame('', $config->preset);
    }

    public function testGetPresetsReturnsAllPresets(): void
    {
        $presets = ScoltaConfig::getPresets();
        $this->assertIsArray($presets);

        $expectedKeys = ['none', 'content_catalog', 'reference', 'ecommerce', 'blog'];
        foreach ($expectedKeys as $key) {
            $this->assertArrayHasKey($key, $presets, "Missing preset: {$key}");
            $this->assertArrayHasKey('label', $presets[$key], "Preset '{$key}' missing label");
            $this->assertArrayHasKey('description', $presets[$key], "Preset '{$key}' missing description");
            $this->assertArrayHasKey('values', $presets[$key], "Preset '{$key}' missing values");
            $this->assertNotEmpty($presets[$key]['label'], "Preset '{$key}' label is empty");
            $this->assertNotEmpty($presets[$key]['description'], "Preset '{$key}' description is empty");
            $this->assertStringContainsString(
                'starting point',
                $presets[$key]['description'],
                "Preset '{$key}' description must contain 'starting point'",
            );
        }
    }

    public function testGetPresetValuesReturnsOnlyValues(): void
    {
        $values = ScoltaConfig::getPresetValues('content_catalog');
        $this->assertIsArray($values);
        $this->assertArrayHasKey('recency_strategy', $values);
        $this->assertArrayNotHasKey('label', $values);
        $this->assertArrayNotHasKey('description', $values);
        $this->assertArrayNotHasKey('values', $values);
    }

    public function testGetPresetValuesForNoneSetsSubwordFrequencyAndCombineMode(): void
    {
        // 'none' is "start from scratch" but deliberately ships a broadened
        // sub-word frequency (10%) since an uncategorized corpus benefits from
        // wider recall — it must not fall through to the 0.05 global default.
        // It also pins the combine mode to the base default explicitly so each
        // preset documents its own expansion_combine_mode.
        $this->assertSame(
            [
                'expand_subword_max_frequency' => 0.10,
                'expansion_combine_mode' => 'relevance_union',
            ],
            ScoltaConfig::getPresetValues('none'),
        );
    }

    public function testGetPresetValuesForUnknownReturnsEmpty(): void
    {
        $this->assertSame([], ScoltaConfig::getPresetValues('nonexistent'));
    }

    public function testNoPresetLowersAiSummaryMaxTokensBelowDefault(): void
    {
        // max_tokens is a hard ceiling — a low value truncates the summary
        // mid-sentence (issue #168). No preset may resolve ai_summary_max_tokens
        // below the global default.
        $default = (new ScoltaConfig())->aiSummaryMaxTokens;
        $this->assertSame(1024, $default);

        foreach (array_keys(ScoltaConfig::getPresets()) as $name) {
            $config = ScoltaConfig::fromArray(['preset' => $name]);
            $this->assertGreaterThanOrEqual(
                $default,
                $config->aiSummaryMaxTokens,
                "Preset '{$name}' must not set ai_summary_max_tokens below the default",
            );
        }
    }

    public function testContentCatalogPresetSetsExpectedDefaults(): void
    {
        $config = ScoltaConfig::fromArray(['preset' => 'content_catalog']);

        $this->assertSame('content_catalog', $config->preset);
        $this->assertSame('none', $config->recencyStrategy);
        $this->assertEquals(2.0, $config->titleMatchBoost);
        $this->assertEquals(2.5, $config->titleAllTermsMultiplier);
        $this->assertEquals(5.0, $config->exactTitleMatchBoost);
        $this->assertEquals(0.5, $config->contentMatchBoost);
        $this->assertEquals(0.9, $config->expandPrimaryWeight);
        $this->assertEquals(15, $config->aiSummaryTopN);
        $this->assertEquals(75, $config->maxPagefindResults);
        $this->assertEquals(12, $config->resultsPerPage);
    }

    // -------------------------------------------------------------------
    // Issue #156 bundle: sub-word frequency guard + ranking knob threading
    // -------------------------------------------------------------------

    public function testSubwordFrequencyThreadsFromArrayToJs(): void
    {
        $config = ScoltaConfig::fromArray(['expand_subword_max_frequency' => 0.07]);
        $this->assertSame(0.07, $config->expandSubwordMaxFrequency);
        $this->assertIsFloat($config->expandSubwordMaxFrequency);
        $this->assertEquals(0.07, $config->toJsScoringConfig()['EXPAND_SUBWORD_MAX_FREQ']);
    }

    public function testSubwordFrequencyPresetResolution(): void
    {
        // content_catalog and none broaden to 0.10; every other preset (and the
        // global default) stays at the conservative 0.05.
        $expected = [
            'none' => 0.10,
            'content_catalog' => 0.10,
            'reference' => 0.05,
            'ecommerce' => 0.05,
            'blog' => 0.05,
        ];
        foreach ($expected as $preset => $freq) {
            $config = ScoltaConfig::fromArray(['preset' => $preset]);
            $this->assertEquals(
                $freq,
                $config->expandSubwordMaxFrequency,
                "Preset '{$preset}' should resolve sub-word frequency to {$freq}",
            );
            $this->assertEquals(
                $freq,
                $config->toJsScoringConfig()['EXPAND_SUBWORD_MAX_FREQ'],
                "Preset '{$preset}' sub-word frequency must reach the JS config",
            );
        }
    }

    public function testRankingKnobDefaultsThreadToJs(): void
    {
        // The three ranking-tuning knobs from the full-matrix sweep.
        $js = (new ScoltaConfig())->toJsScoringConfig();
        $this->assertEquals(0.05, $js['CROSS_LIST_BONUS']);
        $this->assertEquals(2.0, $js['TITLE_MATCH_BOOST']);
        $this->assertEquals(0.25, $js['RECENCY_BOOST_MAX']);
    }

    public function testRecencyBoostMaxPresetOverrides(): void
    {
        // reference/content_catalog disable recency entirely; blog gets 0.25.
        $this->assertEquals(0.0, ScoltaConfig::fromArray(['preset' => 'reference'])->recencyBoostMax);
        $this->assertEquals(0.0, ScoltaConfig::fromArray(['preset' => 'content_catalog'])->recencyBoostMax);
        $this->assertEquals(0.25, ScoltaConfig::fromArray(['preset' => 'blog'])->recencyBoostMax);
    }

    public function testSubwordFrequencyExplicitValueOverridesPreset(): void
    {
        $config = ScoltaConfig::fromArray([
            'preset' => 'content_catalog',
            'expand_subword_max_frequency' => 0.02,
        ]);
        $this->assertSame(0.02, $config->expandSubwordMaxFrequency);
    }

    public function testExplicitValuesOverridePreset(): void
    {
        $config = ScoltaConfig::fromArray([
            'preset' => 'content_catalog',
            'title_match_boost' => 3.0,
            'results_per_page' => 20,
        ]);

        // Explicit values win over preset.
        $this->assertEquals(3.0, $config->titleMatchBoost);
        $this->assertEquals(20, $config->resultsPerPage);
        // Preset values not explicitly overridden remain.
        $this->assertSame('none', $config->recencyStrategy);
        $this->assertEquals(2.5, $config->titleAllTermsMultiplier);
    }

    public function testUnknownPresetIsIgnoredGracefully(): void
    {
        $config = ScoltaConfig::fromArray(['preset' => 'nonexistent_preset']);
        // Unknown preset — property stays empty, defaults apply.
        $this->assertSame('', $config->preset);
        $this->assertEquals(2.0, $config->titleMatchBoost);
    }

    public function testReferencePresetSetsExpectedDefaults(): void
    {
        $config = ScoltaConfig::fromArray(['preset' => 'reference']);

        $this->assertSame('reference', $config->preset);
        $this->assertSame('none', $config->recencyStrategy);
        $this->assertEquals(2.0, $config->titleMatchBoost);
        $this->assertEquals(2.5, $config->titleAllTermsMultiplier);
        $this->assertEquals(5.0, $config->exactTitleMatchBoost);
        $this->assertEquals(0.5, $config->contentMatchBoost);
        $this->assertEquals(0.6, $config->expandPrimaryWeight);
        $this->assertEquals(15, $config->aiSummaryTopN);
        $this->assertEquals(75, $config->maxPagefindResults);
        $this->assertEquals(12, $config->resultsPerPage);
        $this->assertEquals(350, $config->excerptLength);
    }

    public function testEcommercePresetSetsExpectedDefaults(): void
    {
        $config = ScoltaConfig::fromArray(['preset' => 'ecommerce']);

        $this->assertSame('ecommerce', $config->preset);
        $this->assertSame('none', $config->recencyStrategy);
        $this->assertEquals(1.5, $config->titleMatchBoost);
        $this->assertEquals(2.0, $config->titleAllTermsMultiplier);
        $this->assertEquals(0.6, $config->contentMatchBoost);
        $this->assertEquals(0.8, $config->expandPrimaryWeight);
        $this->assertEquals(12, $config->aiSummaryTopN);
        $this->assertEquals(75, $config->maxPagefindResults);
        $this->assertEquals(12, $config->resultsPerPage);
        $this->assertEquals(300, $config->excerptLength);
    }

    public function testBlogPresetSetsExpectedDefaults(): void
    {
        $config = ScoltaConfig::fromArray(['preset' => 'blog']);

        $this->assertSame('blog', $config->preset);
        $this->assertSame('exponential', $config->recencyStrategy);
        $this->assertEquals(0.25, $config->recencyBoostMax);
        $this->assertEquals(365, $config->recencyHalfLifeDays);
        $this->assertEquals(1.5, $config->titleMatchBoost);
        $this->assertEquals(2.0, $config->titleAllTermsMultiplier);
        $this->assertEquals(0.5, $config->contentMatchBoost);
        $this->assertEquals(0.7, $config->expandPrimaryWeight);
        $this->assertEquals(12, $config->aiSummaryTopN);
        $this->assertEquals(60, $config->maxPagefindResults);
        $this->assertEquals(10, $config->resultsPerPage);
        $this->assertEquals(350, $config->excerptLength);
    }

    public function testFromArrayWithoutPresetPreservesOldBehavior(): void
    {
        $config = ScoltaConfig::fromArray(['title_match_boost' => 1.8]);
        $this->assertSame('', $config->preset);
        $this->assertEquals(1.8, $config->titleMatchBoost);
        // Other defaults unchanged.
        $this->assertSame('exponential', $config->recencyStrategy);
    }

    public function testToJsScoringConfigSensitiveKeysAbsent(): void
    {
        $js = (new ScoltaConfig())->toJsScoringConfig();

        $serverSideOnly = [
            'cacheTtl', 'cache_ttl',
            'aiApiKey', 'ai_api_key', 'API_KEY',
            'aiBaseUrl', 'ai_base_url', 'BASE_URL',
            'aiProvider', 'ai_provider',
            'aiModel', 'ai_model',
            'siteName', 'site_name',
            'siteDescription', 'site_description',
            'promptExpandQuery', 'prompt_expand_query',
            'promptSummarize', 'prompt_summarize',
            'promptFollowUp', 'prompt_follow_up',
        ];

        foreach ($serverSideOnly as $key) {
            $this->assertArrayNotHasKey($key, $js, "Server-side key should not be in JS output: {$key}");
        }
    }

    // -------------------------------------------------------------------
    // AI configuration — flags and languages in JS output
    // -------------------------------------------------------------------

    public function testAiLanguagesFlagsPropagateToJsOutput(): void
    {
        $config = ScoltaConfig::fromArray([
            'ai_languages' => ['en', 'fr', 'de'],
            'ai_expand_query' => false,
            'ai_summarize' => false,
            'max_follow_ups' => 0,
        ]);

        $js = $config->toJsScoringConfig();

        $this->assertEquals(['en', 'fr', 'de'], $js['AI_LANGUAGES']);
        $this->assertFalse($js['AI_EXPAND_QUERY']);
        $this->assertFalse($js['AI_SUMMARIZE']);
        $this->assertEquals(0, $js['AI_MAX_FOLLOWUPS']);
    }

    // ------------------------------------------------------------------
    // hideEmptyFacets — top-level facet visibility opt-out
    // ------------------------------------------------------------------

    public function testHideEmptyFacetsDefaultsToTrue(): void
    {
        $config = new ScoltaConfig();
        $this->assertTrue($config->hideEmptyFacets);
    }

    public function testFromArrayMapsHideEmptyFacetsFalse(): void
    {
        $config = ScoltaConfig::fromArray(['hide_empty_facets' => false]);
        $this->assertFalse($config->hideEmptyFacets);
    }

    public function testFromArrayCoercesHideEmptyFacetsStringZero(): void
    {
        // CMS config layers (e.g. Drupal drush config:set) store booleans as
        // strings; fromArray() must cast "0" to a real false.
        $config = ScoltaConfig::fromArray(['hide_empty_facets' => '0']);
        $this->assertIsBool($config->hideEmptyFacets);
        $this->assertFalse($config->hideEmptyFacets);
    }

    public function testHideEmptyFacetsAbsentPreservesDefault(): void
    {
        $config = ScoltaConfig::fromArray([]);
        $this->assertTrue($config->hideEmptyFacets);
    }

    public function testToBrowserConfigEmitsHideEmptyFacetsTopLevel(): void
    {
        // The key is top-level in window.scolta, NOT nested under scoring, so
        // scolta.js reads it via instanceConfig.hideEmptyFacets.
        $browser = (new ScoltaConfig())->toBrowserConfig();
        $this->assertArrayHasKey('hideEmptyFacets', $browser);
        $this->assertTrue($browser['hideEmptyFacets']);
        $this->assertArrayNotHasKey('hideEmptyFacets', $browser['scoring']);

        $off = ScoltaConfig::fromArray(['hide_empty_facets' => false])->toBrowserConfig();
        $this->assertFalse($off['hideEmptyFacets']);
    }

    // ------------------------------------------------------------------
    // sortOptions — the orders the widget offers besides relevance
    // ------------------------------------------------------------------

    public function testSortOptionsDefaultsToEmpty(): void
    {
        // Empty means no sort control: the widget keeps its badge-only UI.
        $config = new ScoltaConfig();
        $this->assertSame([], $config->sortOptions);
        $this->assertSame([], $config->toBrowserConfig()['sortOptions']);
    }

    public function testSortOptionsRoundTripToBrowserConfigTopLevel(): void
    {
        $config = ScoltaConfig::fromArray(['sort_options' => [
            ['field' => 'created', 'direction' => 'desc', 'label' => 'Newest'],
            ['field' => 'price', 'direction' => 'asc', 'label' => 'Cheapest'],
        ]]);
        $browser = $config->toBrowserConfig();
        $this->assertSame([
            ['field' => 'created', 'direction' => 'desc', 'label' => 'Newest'],
            ['field' => 'price', 'direction' => 'asc', 'label' => 'Cheapest'],
        ], $browser['sortOptions']);
        $this->assertArrayNotHasKey('sortOptions', $browser['scoring']);
    }

    public function testNormalizedSortOptionsDropsMalformedAndDuplicateEntries(): void
    {
        // A broken settings form must cost the site an option, not put a link
        // on the page that sorts by nothing.
        $config = new ScoltaConfig();
        $config->sortOptions = [
            ['field' => 'created', 'label' => 'Newest'],
            ['field' => 'created', 'direction' => 'desc', 'label' => 'Duplicate'],
            ['field' => 'created', 'direction' => 'asc'],
            ['field' => 'bad field', 'direction' => 'desc', 'label' => 'x'],
            ['field' => 'created', 'direction' => 'sideways', 'label' => 'x'],
            ['direction' => 'desc', 'label' => 'x'],
            'created',
            'keyed' => ['field' => 'rating', 'direction' => 'desc', 'label' => 3],
        ];
        $this->assertSame([
            ['field' => 'created', 'direction' => 'desc', 'label' => 'Newest'],
            ['field' => 'created', 'direction' => 'asc', 'label' => 'created'],
            ['field' => 'rating', 'direction' => 'desc', 'label' => 'rating'],
        ], $config->normalizedSortOptions());
    }

    // ------------------------------------------------------------------
    // sortControl / expansionStatus — which shape two header controls take
    // ------------------------------------------------------------------

    public function testSortControlAndExpansionStatusDefaultToTodaysUi(): void
    {
        $browser = (new ScoltaConfig())->toBrowserConfig();
        $this->assertSame('links', $browser['sortControl']);
        $this->assertSame('inline', $browser['expansionStatus']);
    }

    public function testSortControlAndExpansionStatusRoundTripTopLevel(): void
    {
        $browser = ScoltaConfig::fromArray([
            'sort_control' => 'select',
            'expansion_status' => 'separate',
        ])->toBrowserConfig();
        $this->assertSame('select', $browser['sortControl']);
        $this->assertSame('separate', $browser['expansionStatus']);
        $this->assertArrayNotHasKey('sortControl', $browser['scoring']);
        $this->assertArrayNotHasKey('expansionStatus', $browser['scoring']);
    }

    public function testUnrecognizedSortControlAndExpansionStatusClampToDefaults(): void
    {
        $browser = ScoltaConfig::fromArray([
            'sort_control' => 'radio',
            'expansion_status' => 'sideways',
        ])->toBrowserConfig();
        $this->assertSame('links', $browser['sortControl']);
        $this->assertSame('inline', $browser['expansionStatus']);
    }

    // ------------------------------------------------------------------
    // labels — per-site overrides for user-facing UI strings
    // ------------------------------------------------------------------

    public function testLabelsDefaultsToEmpty(): void
    {
        // Empty means "every string is the bundle's default": the browser owns
        // the default wording, so a site that has not heard of this setting
        // renders exactly what it always did.
        $config = new ScoltaConfig();
        $this->assertSame([], $config->labels);
        $this->assertSame([], $config->normalizedLabels());
    }

    public function testFromArrayMapsLabels(): void
    {
        $config = ScoltaConfig::fromArray(['labels' => ['expandedTerms' => 'Related searches:']]);
        $this->assertSame(['expandedTerms' => 'Related searches:'], $config->labels);
        $this->assertSame(['expandedTerms' => 'Related searches:'], $config->normalizedLabels());
    }

    public function testNormalizedLabelsDropsNonStringAndEmptyValues(): void
    {
        // A broken settings form must degrade to the stock label, not blank
        // it: the browser treats an absent key and a filtered key identically.
        $config = new ScoltaConfig();
        $config->labels = [
            'expandedTerms' => 'Related searches:',
            'blank' => '',
            'number' => 3,
            'null' => null,
            0 => 'integer-keyed',
        ];
        $this->assertSame(['expandedTerms' => 'Related searches:'], $config->normalizedLabels());
    }

    public function testNormalizedLabelsKeepsUnknownKeys(): void
    {
        // The browser ignores keys it does not read; filtering them here would
        // couple this class to the bundle's release cadence.
        $config = ScoltaConfig::fromArray(['labels' => ['futureString' => 'x']]);
        $this->assertSame(['futureString' => 'x'], $config->normalizedLabels());
    }

    public function testToBrowserConfigEmitsLabelsTopLevel(): void
    {
        // Top-level in window.scolta, NOT nested under scoring, so scolta.js
        // reads it via instanceConfig.labels (the hideEmptyFacets pattern).
        $browser = (new ScoltaConfig())->toBrowserConfig();
        $this->assertArrayHasKey('labels', $browser);
        $this->assertSame([], $browser['labels']);
        $this->assertArrayNotHasKey('labels', $browser['scoring']);

        $set = ScoltaConfig::fromArray(['labels' => ['expandedTerms' => 'Related searches:', 'blank' => '']])
            ->toBrowserConfig();
        $this->assertSame(['expandedTerms' => 'Related searches:'], $set['labels']);
    }

    // ------------------------------------------------------------------
    // facetMode — when the facet index loads, or whether it loads at all
    // ------------------------------------------------------------------

    public function testFacetModeDefaultsToEager(): void
    {
        // The default must be the fully-featured mode: every site that has not
        // heard of this setting keeps the behaviour it already had.
        $config = new ScoltaConfig();
        $this->assertSame('eager', $config->facetMode);
        $this->assertSame('eager', $config->normalizedFacetMode());
    }

    public function testFromArrayMapsEveryFacetMode(): void
    {
        foreach (ScoltaConfig::FACET_MODES as $mode) {
            $config = ScoltaConfig::fromArray(['facet_mode' => $mode]);
            $this->assertSame($mode, $config->facetMode);
            $this->assertSame($mode, $config->normalizedFacetMode());
        }
    }

    public function testFacetModeConstListsExactlyTheSupportedModes(): void
    {
        // scolta.js accepts these three and nothing else; the const is what the
        // adapters build their settings dropdowns from.
        $this->assertSame(['eager', 'deferred', 'disabled'], ScoltaConfig::FACET_MODES);
    }

    public function testUnrecognizedFacetModeClampsToEager(): void
    {
        // A typo must never silently cost a site its facets, so the clamp goes
        // toward the default rather than toward the cheapest mode. The raw
        // property keeps what was set; only the normalized read is clamped.
        foreach (['defered', 'off', 'DISABLED', '', 'true'] as $bogus) {
            $config = ScoltaConfig::fromArray(['facet_mode' => $bogus]);
            $this->assertSame(
                'eager',
                $config->normalizedFacetMode(),
                "facet_mode '{$bogus}' should clamp to eager",
            );
        }
    }

    public function testFacetModeAbsentPreservesDefault(): void
    {
        $config = ScoltaConfig::fromArray([]);
        $this->assertSame('eager', $config->facetMode);
    }

    public function testToBrowserConfigEmitsNormalizedFacetModeTopLevel(): void
    {
        // Top-level in window.scolta, NOT nested under scoring, so scolta.js
        // reads it via instanceConfig.facetMode.
        $browser = (new ScoltaConfig())->toBrowserConfig();
        $this->assertArrayHasKey('facetMode', $browser);
        $this->assertSame('eager', $browser['facetMode']);
        $this->assertArrayNotHasKey('facetMode', $browser['scoring']);

        $deferred = ScoltaConfig::fromArray(['facet_mode' => 'deferred'])->toBrowserConfig();
        $this->assertSame('deferred', $deferred['facetMode']);

        // The payload carries the clamped value, so a typo in a site's settings
        // never reaches the page at all.
        $bogus = ScoltaConfig::fromArray(['facet_mode' => 'defered'])->toBrowserConfig();
        $this->assertSame('eager', $bogus['facetMode']);
    }

    // ------------------------------------------------------------------
    // Search as you type (SAYT) — ten top-level browser settings
    // ------------------------------------------------------------------

    /**
     * Every SAYT default, pinned byte-equal to the fallback assets/js/scolta.js
     * uses when the key is absent (SAYT_DEFAULTS in the bundle).
     *
     * These two must never drift: the browser falls back to its own literal
     * whenever a platform omits the key, so a PHP default that disagreed would
     * make the widget behave differently depending on which adapter rendered
     * the page. testSaytDefaultsMatchTheBrowserBundleFallbacks() below asserts
     * the agreement against the bundle source itself.
     *
     * @return array<string, array{0: string, 1: mixed}>
     */
    public static function saytDefaultProvider(): array
    {
        return [
            'enabled'          => ['saytEnabled', true],
            'min chars'        => ['saytMinChars', 2],
            'debounce'         => ['saytDebounceMs', 150],
            'max suggestions'  => ['saytMaxSuggestions', 6],
            'recent searches'  => ['saytRecentSearches', true],
            'max recent'       => ['saytMaxRecent', 3],
            'expand'           => ['saytExpand', true],
            'expand per min'   => ['saytExpandPerMinute', 6],
            'expansion delay'  => ['saytExpansionDelayMs', 500],
            'suggestion action' => ['saytSuggestionAction', 'navigate'],
        ];
    }

    /**
     * @dataProvider saytDefaultProvider
     */
    public function testSaytPropertyDefault(string $property, mixed $expected): void
    {
        $config = new ScoltaConfig();
        $this->assertSame($expected, $config->$property);
    }

    /**
     * @dataProvider saytDefaultProvider
     */
    public function testSaytPropertyIsEmittedTopLevelNotAsScoring(string $property, mixed $expected): void
    {
        $browser = (new ScoltaConfig())->toBrowserConfig();

        $this->assertArrayHasKey($property, $browser);
        $this->assertSame($expected, $browser[$property]);
        // scolta.js reads these as instanceConfig.<camelCase>, so they must NOT
        // be nested under `scoring` — that is a different read path entirely.
        $this->assertArrayNotHasKey($property, $browser['scoring']);
    }

    /**
     * The snake_case names a CMS settings layer supplies, mapped generically by
     * fromArray()'s camelCase conversion.
     *
     * @return array<string, array{0: string, 1: string, 2: mixed, 3: mixed}>
     */
    public static function saytSnakeCaseProvider(): array
    {
        return [
            'enabled'           => ['sayt_enabled', 'saytEnabled', false, false],
            'min chars'         => ['sayt_min_chars', 'saytMinChars', 1, 1],
            'debounce'          => ['sayt_debounce_ms', 'saytDebounceMs', 300, 300],
            'max suggestions'   => ['sayt_max_suggestions', 'saytMaxSuggestions', 10, 10],
            'recent searches'   => ['sayt_recent_searches', 'saytRecentSearches', false, false],
            'max recent'        => ['sayt_max_recent', 'saytMaxRecent', 0, 0],
            'expand'            => ['sayt_expand', 'saytExpand', false, false],
            'expand per min'    => ['sayt_expand_per_minute', 'saytExpandPerMinute', 12, 12],
            'expansion delay'   => ['sayt_expansion_delay_ms', 'saytExpansionDelayMs', 900, 900],
            'suggestion action' => ['sayt_suggestion_action', 'saytSuggestionAction', 'search', 'search'],
        ];
    }

    /**
     * @dataProvider saytSnakeCaseProvider
     */
    public function testFromArrayMapsSaytSnakeCaseKey(
        string $snake,
        string $property,
        mixed $input,
        mixed $expected,
    ): void {
        $config = ScoltaConfig::fromArray([$snake => $input]);
        $this->assertSame($expected, $config->$property);
    }

    /**
     * @dataProvider saytDefaultProvider
     */
    public function testSaytAbsentKeyPreservesDefault(string $property, mixed $expected): void
    {
        $config = ScoltaConfig::fromArray([]);
        $this->assertSame($expected, $config->$property);
    }

    /**
     * CMS config layers (Drupal's config:set, WordPress options, environment
     * variables) hand scalars over as strings. fromArray() casts by the declared
     * property type, so every SAYT setting must survive its string form.
     */
    public function testFromArrayCoercesSaytStringValues(): void
    {
        $config = ScoltaConfig::fromArray([
            'sayt_enabled' => '0',
            'sayt_min_chars' => '1',
            'sayt_debounce_ms' => '250',
            'sayt_max_suggestions' => '8',
            'sayt_recent_searches' => '0',
            'sayt_max_recent' => '2',
            'sayt_expand' => '0',
            'sayt_expand_per_minute' => '3',
            'sayt_expansion_delay_ms' => '750',
        ]);

        $this->assertIsBool($config->saytEnabled);
        $this->assertFalse($config->saytEnabled);
        $this->assertSame(1, $config->saytMinChars);
        $this->assertSame(250, $config->saytDebounceMs);
        $this->assertSame(8, $config->saytMaxSuggestions);
        $this->assertIsBool($config->saytRecentSearches);
        $this->assertFalse($config->saytRecentSearches);
        $this->assertSame(2, $config->saytMaxRecent);
        $this->assertIsBool($config->saytExpand);
        $this->assertFalse($config->saytExpand);
        $this->assertSame(3, $config->saytExpandPerMinute);
        $this->assertSame(750, $config->saytExpansionDelayMs);
    }

    public function testSaytSuggestionActionAcceptsBothSupportedValues(): void
    {
        foreach (ScoltaConfig::SAYT_SUGGESTION_ACTIONS as $action) {
            $config = ScoltaConfig::fromArray(['sayt_suggestion_action' => $action]);
            $this->assertSame($action, $config->normalizedSaytSuggestionAction());
            $this->assertSame($action, $config->toBrowserConfig()['saytSuggestionAction']);
        }
    }

    public function testSaytSuggestionActionClampsUnknownValueToNavigate(): void
    {
        // A typo in a site's settings form must degrade to the safe default
        // rather than reach the page payload and confuse the browser clamp.
        $config = ScoltaConfig::fromArray(['sayt_suggestion_action' => 'teleport']);

        $this->assertSame('teleport', $config->saytSuggestionAction, 'the raw property is untouched');
        $this->assertSame('navigate', $config->normalizedSaytSuggestionAction());
        $this->assertSame('navigate', $config->toBrowserConfig()['saytSuggestionAction']);
    }

    /**
     * expansionToggle decides whether visitors are OFFERED a switch, which is
     * a different question from whether expansion runs. Keeping them separate
     * is the point: a site can want expansion on with no control over it, and
     * a site that turns expansion off must not have the control implied for it.
     */
    public function testExpansionToggleIsIndependentOfAiExpandQuery(): void
    {
        $default = (new ScoltaConfig())->toJsScoringConfig();
        $this->assertTrue($default['EXPANSION_TOGGLE'], 'the switch is offered by default');
        $this->assertTrue($default['AI_EXPAND_QUERY']);

        // Expansion on, no visitor-facing control.
        $noControl = ScoltaConfig::fromArray(['expansion_toggle' => false])->toJsScoringConfig();
        $this->assertFalse($noControl['EXPANSION_TOGGLE']);
        $this->assertTrue($noControl['AI_EXPAND_QUERY'], 'suppressing the control leaves expansion running');

        // Expansion off. The flag still travels as set; scolta.js renders no
        // control regardless, because there would be nothing behind it.
        $off = ScoltaConfig::fromArray(['ai_expand_query' => false])->toJsScoringConfig();
        $this->assertFalse($off['AI_EXPAND_QUERY']);
        $this->assertTrue($off['EXPANSION_TOGGLE']);
    }

    public function testSaytKeysDoNotChangeTheScoringKeyCount(): void
    {
        // SAYT settings are UI behaviour, not ranking. The scoring contract
        // with the WASM scorer must be untouched by all ten of them.
        $this->assertCount(43, (new ScoltaConfig())->toJsScoringConfig());
    }

    /**
     * The PHP default and the browser fallback are one contract, so read the
     * bundle and assert the literal it falls back to.
     */
    public function testSaytDefaultsMatchTheBrowserBundleFallbacks(): void
    {
        $bundle = file_get_contents(dirname(__DIR__) . '/assets/js/scolta.js');
        $this->assertNotFalse($bundle);

        $ok = preg_match('/const SAYT_DEFAULTS = Object\.freeze\(\{(.*?)\}\);/s', $bundle, $m);
        $this->assertSame(
            1,
            $ok,
            'Could not find the SAYT_DEFAULTS literal in assets/js/scolta.js. If it was '
            . 'renamed or reformatted, update this test so the guard keeps working.',
        );

        $expected = [
            'enabled' => 'true',
            'minChars' => '2',
            'debounceMs' => '150',
            'maxSuggestions' => '6',
            'recentSearches' => 'true',
            'maxRecent' => '3',
            'expand' => 'true',
            'expandPerMinute' => '6',
            'expansionDelayMs' => '500',
            'suggestionAction' => "'navigate'",
        ];

        foreach ($expected as $key => $literal) {
            $this->assertMatchesRegularExpression(
                '/\b' . preg_quote($key, '/') . ':\s*' . preg_quote($literal, '/') . '\s*,/',
                $m[1],
                sprintf(
                    'assets/js/scolta.js SAYT_DEFAULTS.%s must fall back to %s to match the '
                    . 'ScoltaConfig default. A page rendered by an adapter that omits the key '
                    . 'would otherwise behave differently from one that emits it.',
                    $key,
                    $literal,
                ),
            );
        }
    }
}
