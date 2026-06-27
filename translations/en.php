<?php

// English baseline (default fallback). Keys are prefixed `orimora.sync.` to avoid
// collisions with other plugins. Used in the Panel via $t() and in PHP via t().
return [
	// Header
	'orimora.sync.refresh' => 'Refresh imported',

	// Connection
	'orimora.sync.connection.title'        => 'Connection',
	'orimora.sync.connection.configNotice' => 'Some values come from config.php (orimora.sync.*) and take precedence over what you enter here.',
	'orimora.sync.connection.url'          => 'Orimora URL',
	'orimora.sync.connection.token'        => 'Folder-share token',
	'orimora.sync.connection.help'         => 'Stored on the server under site/orimora/. For a hardened setup, set orimora.sync.token in config.php (and gitignore site/orimora/).',
	'orimora.sync.connection.save'         => 'Save connection',
	'orimora.sync.connection.connected'    => 'Connected to',
	'orimora.sync.connection.notConnected' => 'Not connected yet — enter the URL + token above.',
	'orimora.sync.connection.insecure'     => 'The Orimora URL is not HTTPS — the folder-share token would travel in clear text. Use an https:// URL.',
	'orimora.sync.connection.tokenConfig'  => 'set in config.php',
	'orimora.sync.connection.tokenStored'  => '•••••• (stored — leave blank to keep)',
	'orimora.sync.connection.saved'        => 'Connection saved.',

	// Mapping
	'orimora.sync.mapping.title'      => 'Mapping',
	'orimora.sync.mapping.reload'     => 'Reload',
	'orimora.sync.mapping.help'       => 'For each shared collection, pick the Kirby parent page its documents import under, plus a template and status. Leave a collection on “— skip —” to not import it.',
	'orimora.sync.mapping.noPages'    => 'Your Kirby site has no pages to use as an import parent. Create at least one page first, then hit Reload.',
	'orimora.sync.mapping.colCollection' => 'Orimora collection',
	'orimora.sync.mapping.colParent'  => 'Kirby parent page',
	'orimora.sync.mapping.colTemplate' => 'Template',
	'orimora.sync.mapping.colStatus'  => 'Status',
	'orimora.sync.mapping.skip'       => '— skip —',
	'orimora.sync.mapping.missing'    => '(missing)',
	'orimora.sync.mapping.empty'      => 'No shared collections — check the connection, then Reload.',
	'orimora.sync.mapping.save'       => 'Save mapping',
	'orimora.sync.mapping.saved'      => 'Mapping saved.',

	// Status labels
	'orimora.sync.status.listed'   => 'Listed',
	'orimora.sync.status.unlisted' => 'Unlisted',
	'orimora.sync.status.draft'    => 'Draft',

	// Browse & import
	'orimora.sync.browse.title'    => 'Browse & import',
	'orimora.sync.browse.load'     => 'Load documents',
	'orimora.sync.browse.reload'   => 'Reload documents',
	'orimora.sync.browse.help'     => 'Pick the published documents to import as pages. Re-importing replaces a page’s title + body (Orimora owns them); status and other edits are kept. Nothing is ever auto-removed — curation, not a mirror.',
	'orimora.sync.browse.none'     => 'The token does not expose any shared documents.',
	'orimora.sync.browse.colNone'  => 'No published documents here.',
	'orimora.sync.browse.colTitle' => 'Title',
	'orimora.sync.browse.colState' => 'State',
	'orimora.sync.browse.import'   => 'Import selected',
	'orimora.sync.browse.importComplete' => 'Import complete.',
	'orimora.sync.browse.importErrors'   => 'Import finished with errors — see the report.',
	'orimora.sync.browse.loadError'      => 'Could not load documents.',

	// Document state badges
	'orimora.sync.state.new'      => 'new',
	'orimora.sync.state.newer'    => 'newer version',
	'orimora.sync.state.imported' => 'imported',

	// Refresh notifications
	'orimora.sync.refreshDone.complete' => 'Refresh complete.',
	'orimora.sync.refreshDone.errors'   => 'Refresh finished with errors — see the report.',

	// Mermaid help
	'orimora.sync.mermaid.title' => 'Mermaid diagrams (optional)',
	'orimora.sync.mermaid.intro' => 'Imported documents keep their mermaid code blocks, and the plugin already converts them to the markup mermaid renders. To draw the diagrams on your site, do two one-time steps:',
	'orimora.sync.mermaid.step1' => 'Self-host the library — drop mermaid.min.js into your site’s /assets/:',
	'orimora.sync.mermaid.step2' => 'Include the snippet once, before </body> in your template/layout:',
	'orimora.sync.mermaid.outro' => 'The library only loads on pages that contain a diagram. To load it from elsewhere, set the orimora.sync.mermaidUrl option in site/config/config.php.',

	// Report labels
	'orimora.sync.report.created'   => 'created',
	'orimora.sync.report.updated'   => 'updated',
	'orimora.sync.report.unchanged' => 'unchanged',
	'orimora.sync.report.failed'    => 'failed',

	// Backend messages (PHP)
	'orimora.sync.error.notConfigured'  => 'Orimora connection is not configured (set orimora.sync.url and orimora.sync.token).',
	'orimora.sync.error.adminRequired'  => 'Admin permission is required for this action.',
	'orimora.sync.error.nothingSelected' => 'Nothing selected to import.',
	'orimora.sync.error.notInFolder'    => 'Document “%s” is not in the shared folder.',
	'orimora.sync.error.noMapping'      => 'No mapping for “%s” — set a parent for its collection under Mapping.',
	'orimora.sync.error.missingFields'  => 'Skipped a document with missing id/title/slug (id “%s”).',
	'orimora.sync.error.parentNotFound' => 'Parent page “%s” not found for “%s”.',
	'orimora.sync.error.tokenRejected'  => 'Orimora rejected the token (check the folder-share token).',
	'orimora.sync.error.requestFailed'  => 'Orimora request failed (HTTP %s).',

	// CLI
	'orimora.sync.cli.result' => 'Orimora refresh: %d updated, %d unchanged, %d failed.',
];
