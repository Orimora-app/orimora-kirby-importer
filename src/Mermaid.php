<?php

declare(strict_types=1);

namespace Orimora\Kirby;

/**
 * Turns a Kirbytext-rendered ```mermaid code block into the markup the mermaid
 * library renders: `<pre><code class="language-mermaid">…</code></pre>` becomes
 * `<pre class="mermaid">…</pre>`.
 *
 * Note on escaping: the code block's inner text is already HTML-escaped by the
 * Markdown parser (e.g. `-->` → `--&gt;`). We deliberately KEEP it escaped — the
 * browser decodes entities when mermaid reads the element's `textContent`, so the
 * diagram source arrives intact and no raw `<` can break out of the element.
 *
 * Pure (no Kirby runtime) — wired up via the `kirbytext:after` hook in index.php.
 */
final class Mermaid
{
	public static function rewrite(string $html): string
	{
		$out = preg_replace_callback(
			'#<pre><code\b[^>]*\bclass="[^"]*\blanguage-mermaid\b[^"]*"[^>]*>(.*?)</code></pre>#is',
			static fn (array $m): string => '<pre class="mermaid">' . $m[1] . '</pre>',
			$html
		);

		return $out ?? $html;
	}
}
