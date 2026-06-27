<?php

// Deutsche Übersetzung. Schlüssel siehe translations/en.php (englische Baseline).
return [
	// Kopf
	'orimora.sync.refresh' => 'Importierte aktualisieren',

	// Verbindung
	'orimora.sync.connection.title'        => 'Verbindung',
	'orimora.sync.connection.configNotice' => 'Einige Werte stammen aus config.php (orimora.sync.*) und haben Vorrang vor dem, was du hier einträgst.',
	'orimora.sync.connection.url'          => 'Orimora-URL',
	'orimora.sync.connection.token'        => 'Ordner-Freigabe-Token',
	'orimora.sync.connection.help'         => 'Wird serverseitig unter site/orimora/ gespeichert. Für ein gehärtetes Setup orimora.sync.token in config.php setzen (und site/orimora/ per gitignore ausschließen).',
	'orimora.sync.connection.save'         => 'Verbindung speichern',
	'orimora.sync.connection.connected'    => 'Verbunden mit',
	'orimora.sync.connection.notConnected' => 'Noch nicht verbunden — oben URL + Token eintragen.',
	'orimora.sync.connection.insecure'     => 'Die Orimora-URL ist nicht HTTPS — das Ordner-Freigabe-Token würde im Klartext übertragen. Bitte eine https://-URL verwenden.',
	'orimora.sync.connection.tokenConfig'  => 'in config.php gesetzt',
	'orimora.sync.connection.tokenStored'  => '•••••• (gespeichert — leer lassen zum Behalten)',
	'orimora.sync.connection.saved'        => 'Verbindung gespeichert.',

	// Mapping
	'orimora.sync.mapping.title'      => 'Mapping',
	'orimora.sync.mapping.reload'     => 'Neu laden',
	'orimora.sync.mapping.help'       => 'Wähle für jede geteilte Collection die Kirby-Elternseite, unter die ihre Dokumente importiert werden, plus Template und Status. Lass eine Collection auf „— überspringen —“, um sie nicht zu importieren.',
	'orimora.sync.mapping.noPages'    => 'Deine Kirby-Site hat keine Seite als Import-Elternseite. Lege zuerst mindestens eine Seite an und klicke dann „Neu laden“.',
	'orimora.sync.mapping.colCollection' => 'Orimora-Collection',
	'orimora.sync.mapping.colParent'  => 'Kirby-Elternseite',
	'orimora.sync.mapping.colTemplate' => 'Template',
	'orimora.sync.mapping.colStatus'  => 'Status',
	'orimora.sync.mapping.skip'       => '— überspringen —',
	'orimora.sync.mapping.missing'    => '(fehlt)',
	'orimora.sync.mapping.empty'      => 'Keine geteilten Collections — Verbindung prüfen, dann „Neu laden“.',
	'orimora.sync.mapping.save'       => 'Mapping speichern',
	'orimora.sync.mapping.saved'      => 'Mapping gespeichert.',

	// Status-Labels
	'orimora.sync.status.listed'   => 'Gelistet',
	'orimora.sync.status.unlisted' => 'Unsichtbar',
	'orimora.sync.status.draft'    => 'Entwurf',

	// Durchsuchen & importieren
	'orimora.sync.browse.title'    => 'Durchsuchen & importieren',
	'orimora.sync.browse.load'     => 'Dokumente laden',
	'orimora.sync.browse.reload'   => 'Dokumente neu laden',
	'orimora.sync.browse.help'     => 'Wähle die veröffentlichten Dokumente, die als Seiten importiert werden sollen. Ein erneuter Import ersetzt Titel + Inhalt einer Seite (gehören Orimora); Status und andere Änderungen bleiben erhalten. Nichts wird automatisch entfernt — Kuration, kein Spiegel.',
	'orimora.sync.browse.none'     => 'Das Token gibt keine geteilten Dokumente frei.',
	'orimora.sync.browse.colNone'  => 'Hier sind keine veröffentlichten Dokumente.',
	'orimora.sync.browse.colTitle' => 'Titel',
	'orimora.sync.browse.colState' => 'Zustand',
	'orimora.sync.browse.import'   => 'Auswahl importieren',
	'orimora.sync.browse.importComplete' => 'Import abgeschlossen.',
	'orimora.sync.browse.importErrors'   => 'Import mit Fehlern beendet — siehe Bericht.',
	'orimora.sync.browse.loadError'      => 'Dokumente konnten nicht geladen werden.',

	// Dokument-Zustand
	'orimora.sync.state.new'      => 'neu',
	'orimora.sync.state.newer'    => 'neuere Version',
	'orimora.sync.state.imported' => 'importiert',

	// Aktualisierungs-Meldungen
	'orimora.sync.refreshDone.complete' => 'Aktualisierung abgeschlossen.',
	'orimora.sync.refreshDone.errors'   => 'Aktualisierung mit Fehlern beendet — siehe Bericht.',

	// Mermaid-Hilfe
	'orimora.sync.mermaid.title' => 'Mermaid-Diagramme (optional)',
	'orimora.sync.mermaid.intro' => 'Importierte Dokumente behalten ihre Mermaid-Codeblöcke, und das Plugin wandelt sie bereits in das Markup um, das Mermaid rendert. Damit die Diagramme auf deiner Site gezeichnet werden, zwei einmalige Schritte:',
	'orimora.sync.mermaid.step1' => 'Library selbst hosten — mermaid.min.js in das /assets/ deiner Site legen:',
	'orimora.sync.mermaid.step2' => 'Das Snippet einmal einbinden, vor </body> in deinem Template/Layout:',
	'orimora.sync.mermaid.outro' => 'Die Library lädt nur auf Seiten mit einem Diagramm. Um sie woanders zu laden, die Option orimora.sync.mermaidUrl in site/config/config.php setzen.',

	// Bericht-Labels
	'orimora.sync.report.created'   => 'erstellt',
	'orimora.sync.report.updated'   => 'aktualisiert',
	'orimora.sync.report.unchanged' => 'unverändert',
	'orimora.sync.report.failed'    => 'fehlgeschlagen',

	// Backend-Meldungen (PHP)
	'orimora.sync.error.notConfigured'  => 'Orimora-Verbindung ist nicht konfiguriert (orimora.sync.url und orimora.sync.token setzen).',
	'orimora.sync.error.adminRequired'  => 'Für diese Aktion sind Admin-Rechte erforderlich.',
	'orimora.sync.error.nothingSelected' => 'Nichts zum Importieren ausgewählt.',
	'orimora.sync.error.notInFolder'    => 'Dokument „%s“ ist nicht im geteilten Ordner.',
	'orimora.sync.error.noMapping'      => 'Kein Mapping für „%s“ — unter Mapping eine Elternseite für die Collection setzen.',
	'orimora.sync.error.missingFields'  => 'Dokument mit fehlender id/title/slug übersprungen (id „%s“).',
	'orimora.sync.error.parentNotFound' => 'Elternseite „%s“ für „%s“ nicht gefunden.',
	'orimora.sync.error.tokenRejected'  => 'Orimora hat das Token abgelehnt (Ordner-Freigabe-Token prüfen).',
	'orimora.sync.error.requestFailed'  => 'Orimora-Anfrage fehlgeschlagen (HTTP %s).',

	// CLI
	'orimora.sync.cli.result' => 'Orimora-Aktualisierung: %d aktualisiert, %d unverändert, %d fehlgeschlagen.',
];
