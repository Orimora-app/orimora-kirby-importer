<?php

/**
 * Renders imported mermaid code blocks as diagrams. Include it once, before the
 * closing </body> tag of your layout/template:
 *
 *   <?php snippet('orimora-mermaid') ?>
 *
 * It loads the mermaid library SELF-HOSTED from your site's /assets/mermaid.min.js
 * by default — drop the file there once:
 *
 *   curl -L https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.min.js \
 *     -o assets/mermaid.min.js
 *
 * Point it elsewhere with the config option `orimora.sync.mermaidUrl` (e.g. a
 * shared bundle or, if you must, a CDN URL). The library is only fetched on pages
 * that actually contain a diagram.
 */

$loader = kirby()->plugin('orimora/sync')?->asset('orimora-mermaid.js')?->url();

$src = (string) kirby()->option('orimora.sync.mermaidUrl', '');
if ($src === '') {
	$src = url('assets/mermaid.min.js');
}

?>
<?php if ($loader) : ?>
<script id="orimora-mermaid" src="<?= esc($loader, 'attr') ?>" data-mermaid-src="<?= esc($src, 'attr') ?>" defer></script>
<?php endif ?>
