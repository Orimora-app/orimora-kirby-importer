<?php

declare(strict_types=1);

namespace Orimora\Kirby\Tests;

use Orimora\Kirby\Mermaid;
use PHPUnit\Framework\TestCase;

/**
 * Pure markup-rewrite tests — no Kirby runtime, no DOM.
 */
final class MermaidTest extends TestCase
{
	public function testRewritesMermaidCodeBlock(): void
	{
		$in  = '<pre><code class="language-mermaid">graph TD; A--&gt;B</code></pre>';
		$out = Mermaid::rewrite($in);
		$this->assertSame('<pre class="mermaid">graph TD; A--&gt;B</pre>', $out);
	}

	public function testKeepsEntitiesEscaped(): void
	{
		// `--&gt;` must stay escaped — the browser decodes it via textContent.
		$out = Mermaid::rewrite('<pre><code class="language-mermaid">a--&gt;b</code></pre>');
		$this->assertStringContainsString('a--&gt;b', $out);
		$this->assertStringNotContainsString('a-->b', $out);
	}

	public function testLeavesOtherCodeBlocksUntouched(): void
	{
		$in = '<pre><code class="language-php">echo 1;</code></pre>';
		$this->assertSame($in, Mermaid::rewrite($in));
	}

	public function testToleratesExtraClasses(): void
	{
		$out = Mermaid::rewrite('<pre><code class="language-mermaid hljs">x</code></pre>');
		$this->assertSame('<pre class="mermaid">x</pre>', $out);
	}

	public function testDoesNotMatchSimilarLanguage(): void
	{
		$in = '<pre><code class="language-mermaidish">x</code></pre>';
		$this->assertSame($in, Mermaid::rewrite($in));
	}

	public function testRewritesMultipleBlocks(): void
	{
		$in  = '<pre><code class="language-mermaid">a</code></pre>X<pre><code class="language-mermaid">b</code></pre>';
		$out = Mermaid::rewrite($in);
		$this->assertSame('<pre class="mermaid">a</pre>X<pre class="mermaid">b</pre>', $out);
	}
}
