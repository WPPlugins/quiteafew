<?php
/**
 * GENERATED FILE, DO NOT EDIT. Written by integrations/wordpress/gen-bots.ts from Quite a Few's crawler catalog
 * (packages/core/src/bots/catalog.ts); run integrations/wordpress/build.sh to regenerate it.
 *
 * Returns a case-insensitive PCRE pattern matching the user agents of known crawlers and AI agents.
 *
 * @package QuiteAFew
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return '~GPTBot|OAI-SearchBot|ChatGPT-User|OAI-AdsBot|Claude-SearchBot|Claude-User|Claude-Agent|Claude-Web|ClaudeBot|anthropic-ai|Perplexity-User|PerplexityBot|GoogleAgent-Mariner|Google-NotebookLM|Google-CloudVertexBot|GoogleOther|Googlebot|BingPreview|bingbot|Applebot|meta-externalagent|meta-externalfetcher|FacebookBot|facebookexternalhit|Amazonbot|Bytespider|CCBot|DuckAssistBot|DuckDuckBot|MistralAI-User|MistralAI-Index|cohere-training-data-crawler|cohere-ai|YouBot|Diffbot|AI2Bot|Timpibot|PanguBot|PetalBot|YandexBot|Baiduspider|QuiteAFew-Check~i';
