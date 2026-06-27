<template>
	<k-panel-inside class="k-orimora-view">
		<k-header>
			Orimora Sync
			<template #buttons>
				<k-button
					icon="refresh"
					variant="filled"
					theme="positive"
					:disabled="!status.configured || busy"
					@click="runSync"
				>
					Refresh imported
				</k-button>
			</template>
		</k-header>

		<!-- Connection (editable here; config.php still wins, token write-only) -->
		<section class="k-orimora-section">
			<k-headline>Connection</k-headline>

			<k-box v-if="urlFromConfig || tokenFromConfig" theme="info" class="k-orimora-status">
				<k-text>
					Some values come from <code>config.php</code> (<code>orimora.sync.*</code>) and
					take precedence over what you enter here.
				</k-text>
			</k-box>

			<table class="k-orimora-table">
				<tbody>
					<tr>
						<th>Orimora URL</th>
						<td>
							<input v-model="url" type="url" placeholder="https://wiki.example.com" :disabled="urlFromConfig" />
						</td>
					</tr>
					<tr>
						<th>Folder-share token</th>
						<td>
							<input v-model="token" type="password" autocomplete="off" :disabled="tokenFromConfig" :placeholder="tokenPlaceholder" />
						</td>
					</tr>
				</tbody>
			</table>

			<k-text class="k-orimora-help">
				Stored on the server under <code>site/orimora/</code>. For a hardened setup, set
				<code>orimora.sync.token</code> in <code>config.php</code> (and gitignore
				<code>site/orimora/</code>).
			</k-text>

			<k-button
				icon="check"
				variant="filled"
				theme="positive"
				class="k-orimora-cta"
				:disabled="busy || (urlFromConfig && tokenFromConfig)"
				@click="saveConnection"
			>
				Save connection
			</k-button>

			<k-box :theme="status.configured ? 'positive' : 'negative'" class="k-orimora-status">
				<k-text v-if="status.configured">Connected to <strong>{{ status.baseUrl }}</strong>.</k-text>
				<k-text v-else>Not connected yet — enter the URL + token above.</k-text>
			</k-box>
		</section>

		<!-- Mapping: one row per shared collection → parent / template / status -->
		<section class="k-orimora-section">
			<div class="k-orimora-head">
				<k-headline>Mapping</k-headline>
				<k-button icon="refresh" size="sm" variant="filled" :disabled="!status.configured || busy" @click="loadBrowse">
					Reload
				</k-button>
			</div>

			<k-text class="k-orimora-help">
				For each shared collection, pick the Kirby parent page its documents import under,
				plus a template and status. Leave a collection's parent on <em>— skip —</em> to not
				import it.
			</k-text>

			<k-box v-if="!pages.length" theme="negative" class="k-orimora-status">
				<k-text>
					Your Kirby site has no pages to use as an import parent. Create at least one page
					first, then hit <strong>Reload</strong>.
				</k-text>
			</k-box>

			<table class="k-orimora-table">
				<thead>
					<tr>
						<th>Orimora collection</th>
						<th>Kirby parent page</th>
						<th>Template</th>
						<th>Status</th>
					</tr>
				</thead>
				<tbody>
					<tr v-for="rule in rules" :key="rule.collection">
						<td>{{ collectionName(rule.collection) }}</td>
						<td>
							<select v-model="rule.parent">
								<option value="">— skip —</option>
								<option v-for="p in pages" :key="p.id" :value="p.id">{{ p.label }}</option>
								<option v-if="rule.parent && !pageInList(rule.parent)" :value="rule.parent">
									{{ rule.parent }} (missing)
								</option>
							</select>
						</td>
						<td>
							<select v-model="rule.template">
								<option v-for="t in templates" :key="t" :value="t">{{ t }}</option>
								<option v-if="rule.template && !templates.includes(rule.template)" :value="rule.template">
									{{ rule.template }}
								</option>
							</select>
						</td>
						<td>
							<select v-model="rule.status">
								<option value="listed">listed</option>
								<option value="unlisted">unlisted</option>
								<option value="draft">draft</option>
							</select>
						</td>
					</tr>
					<tr v-if="!rules.length">
						<td colspan="4"><k-text>No shared collections — check the connection, then Reload.</k-text></td>
					</tr>
				</tbody>
			</table>

			<k-button icon="check" variant="filled" theme="positive" class="k-orimora-cta" :disabled="busy" @click="saveMapping">
				Save mapping
			</k-button>
		</section>

		<!-- Browse & import: curate which published documents become pages -->
		<section class="k-orimora-section">
			<div class="k-orimora-head">
				<k-headline>Browse &amp; import</k-headline>
				<k-button icon="search" size="sm" variant="filled" :disabled="!status.configured || busy" @click="loadBrowse">
					{{ browseLoaded ? "Reload documents" : "Load documents" }}
				</k-button>
			</div>

			<k-text class="k-orimora-help">
				Pick the published documents to import as pages. Re-importing replaces a page's
				title + body (Orimora owns them); status and other edits are kept. Nothing is
				ever auto-removed — unselect-and-it-stays is curation, not a mirror.
			</k-text>

			<k-box v-if="browseLoaded && !browse.length" theme="empty" class="k-orimora-status">
				<k-text>The token does not expose any shared documents.</k-text>
			</k-box>

			<div v-for="col in browse" :key="col.id" class="k-orimora-browse-collection">
				<k-headline size="small">{{ col.name || col.id }}</k-headline>

				<k-box v-if="col.error" theme="negative" class="k-orimora-status">
					<k-text>{{ col.error }}</k-text>
				</k-box>
				<k-text v-else-if="!col.documents.length">No published documents here.</k-text>

				<template v-else>
					<table class="k-orimora-table">
						<thead>
							<tr>
								<th class="k-orimora-check">
									<input type="checkbox" :checked="allChecked(col)" @change="toggleAll(col, $event.target.checked)" />
								</th>
								<th>Title</th>
								<th>State</th>
							</tr>
						</thead>
						<tbody>
							<tr v-for="doc in col.documents" :key="doc.id">
								<td class="k-orimora-check"><input type="checkbox" v-model="doc.checked" /></td>
								<td>{{ doc.title }}</td>
								<td>
									<span :class="'k-orimora-badge k-orimora-badge--' + doc.state">{{ badgeLabel(doc.state) }}</span>
								</td>
							</tr>
						</tbody>
					</table>
					<k-button
						icon="download"
						variant="filled"
						theme="positive"
						size="sm"
						:disabled="busy || !selectedIds(col).length"
						@click="importCollection(col)"
					>
						Import selected ({{ selectedIds(col).length }})
					</k-button>
				</template>
			</div>
		</section>

		<!-- Mermaid help (optional frontend rendering) -->
		<section class="k-orimora-section">
			<k-headline>Mermaid diagrams (optional)</k-headline>
			<k-text class="k-orimora-help">
				Imported documents keep their <code>```mermaid</code> code blocks, and the plugin
				already converts them to the markup mermaid renders. To actually draw the diagrams
				on your site, do two one-time steps:
			</k-text>
			<ol class="k-orimora-steps">
				<li>
					Self-host the library — drop <code>mermaid.min.js</code> into your site's
					<code>/assets/</code>:
					<pre class="k-orimora-pre">curl -L https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.min.js -o assets/mermaid.min.js</pre>
				</li>
				<li>
					Include the snippet once, before <code>&lt;/body&gt;</code> in your template/layout:
					<pre class="k-orimora-pre">&lt;?php snippet('orimora-mermaid') ?&gt;</pre>
				</li>
			</ol>
			<k-text class="k-orimora-help">
				The library only loads on pages that contain a diagram. To load it from somewhere
				else, set the <code>orimora.sync.mermaidUrl</code> option in
				<code>site/config/config.php</code>.
			</k-text>
		</section>

		<!-- Last import / refresh report -->
		<k-box v-if="report" :theme="report.failed ? 'negative' : 'positive'" class="k-orimora-report">
			<k-text>
				Created {{ report.created }} · updated {{ report.updated }} · unchanged
				{{ report.unchanged }} · failed {{ report.failed }}.
			</k-text>
			<ul v-if="report.errors && report.errors.length">
				<li v-for="(err, i) in report.errors" :key="i">{{ err }}</li>
			</ul>
		</k-box>
	</k-panel-inside>
</template>

<script>
export default {
	props: {
		configured: Boolean,
		baseUrl: String,
		hasToken: Boolean,
		urlFromConfig: Boolean,
		tokenFromConfig: Boolean,
		mapping: { type: Object, default: () => ({ rules: [] }) },
		pages: { type: Array, default: () => [] },
		templates: { type: Array, default: () => ["default"] },
	},
	data() {
		const m = this.mapping || {};
		return {
			busy: false,
			browse: [],
			browseLoaded: false,
			report: null,
			// Connection (token is write-only — never prefilled).
			url: this.baseUrl || "",
			token: "",
			status: {
				configured: this.configured,
				baseUrl: this.baseUrl || "",
				hasToken: this.hasToken,
			},
			// One row per shared collection (reconciled once browse loads); seeded
			// from any stored rules so existing targets survive a reload.
			rules: Array.isArray(m.rules) ? JSON.parse(JSON.stringify(m.rules)) : [],
		};
	},
	computed: {
		tokenPlaceholder() {
			if (this.tokenFromConfig) return "set in config.php";
			return this.status.hasToken ? "•••••• (stored — leave blank to keep)" : "kb_…";
		},
		// One source of truth: the mapping collection dropdown uses exactly the
		// collections the browse list shows, so the two can never disagree.
		collections() {
			return this.browse.map((c) => ({ id: c.id, name: c.name || c.id }));
		},
	},
	watch: {
		// Whenever the shared collections change (browse loaded/reloaded), rebuild
		// the mapping rows: one per collection, preserving any target the user has
		// already set or that was stored.
		collections() {
			this.reconcileRules();
		},
	},
	mounted() {
		// Populate the browse list (which also feeds the mapping rows) on open,
		// quietly — don't block the UI or nag on a transient error.
		if (this.status.configured) {
			this.loadBrowse(true);
		}
	},
	methods: {
		async saveConnection() {
			this.busy = true;
			try {
				const res = await this.$api.post("orimora/connection", {
					url: this.url,
					token: this.token,
				});
				this.status.configured = res.configured;
				this.status.baseUrl = res.baseUrl;
				this.status.hasToken = res.hasToken;
				this.url = res.baseUrl;
				this.token = "";
				this.$panel.notification.success("Connection saved.");
				// Reflect the (possibly new) connection in the browse + mapping lists.
				if (this.status.configured) {
					this.loadBrowse(true);
				}
			} catch (e) {
				this.$panel.notification.error(e.message);
			} finally {
				this.busy = false;
			}
		},
		reconcileRules() {
			const byId = {};
			this.rules.forEach((r) => {
				byId[r.collection] = r;
			});
			this.rules = this.collections.map(
				(c) => byId[c.id] || { collection: c.id, parent: "", template: "default", status: "unlisted" }
			);
		},
		collectionName(id) {
			const c = this.collections.find((c) => c.id === id);
			return c ? c.name : id;
		},
		pageInList(id) {
			return this.pages.some((p) => p.id === id);
		},
		badgeLabel(state) {
			if (state === "new") return "new";
			if (state === "newer") return "newer version";
			return "imported";
		},
		selectedIds(col) {
			return col.documents.filter((d) => d.checked).map((d) => d.id);
		},
		allChecked(col) {
			return col.documents.length > 0 && col.documents.every((d) => d.checked);
		},
		toggleAll(col, checked) {
			col.documents.forEach((d) => {
				d.checked = checked;
			});
		},
		async loadBrowse(silent = false) {
			if (!silent) {
				this.busy = true;
			}
			try {
				const res = await this.$api.get("orimora/browse");
				if (res.ok) {
					this.browse = (res.collections || []).map((c) => ({
						...c,
						documents: (c.documents || []).map((d) => ({ ...d, checked: false })),
					}));
					this.browseLoaded = true;
				} else if (!silent) {
					this.$panel.notification.error(res.error || "Could not load documents.");
				}
			} catch (e) {
				if (!silent) {
					this.$panel.notification.error(e.message);
				}
			} finally {
				if (!silent) {
					this.busy = false;
				}
			}
		},
		async importCollection(col) {
			const ids = this.selectedIds(col);
			if (!ids.length) return;
			this.busy = true;
			this.report = null;
			try {
				const res = await this.$api.post("orimora/import", { collectionId: col.id, ids });
				this.report = res.report;
				if (res.ok) {
					this.$panel.notification.success("Import complete.");
				} else {
					this.$panel.notification.error("Import finished with errors — see the report.");
				}
				// Refresh the badges (new → imported) without losing the other selections.
				await this.loadBrowse();
			} catch (e) {
				this.$panel.notification.error(e.message);
			} finally {
				this.busy = false;
			}
		},
		async saveMapping() {
			this.busy = true;
			try {
				// Only collections with a chosen parent are mapped; the rest are skipped.
				const rules = this.rules.filter((r) => r.parent);
				await this.$api.post("orimora/mapping", { rules });
				this.$panel.notification.success("Mapping saved.");
			} catch (e) {
				this.$panel.notification.error(e.message);
			} finally {
				this.busy = false;
			}
		},
		async runSync() {
			this.busy = true;
			this.report = null;
			try {
				const res = await this.$api.post("orimora/sync");
				this.report = res.report;
				if (res.ok) {
					this.$panel.notification.success("Refresh complete.");
				} else {
					this.$panel.notification.error("Refresh finished with errors — see the report.");
				}
			} catch (e) {
				this.$panel.notification.error(e.message);
			} finally {
				this.busy = false;
			}
		},
	},
};
</script>

<style>
.k-orimora-status,
.k-orimora-report {
	margin-bottom: var(--spacing-6);
}
.k-orimora-section {
	margin-bottom: var(--spacing-8);
}
.k-orimora-table {
	width: 100%;
	border-collapse: collapse;
	margin: var(--spacing-3) 0;
}
.k-orimora-table th,
.k-orimora-table td {
	text-align: start;
	padding: var(--spacing-1) var(--spacing-2);
	border-bottom: 1px solid var(--color-border);
}
.k-orimora-table input,
.k-orimora-table select {
	width: 100%;
	padding: var(--spacing-1) var(--spacing-2);
	border: 1px solid var(--color-border);
	border-radius: var(--rounded);
	background: var(--color-white);
	color: var(--color-black);
	font: inherit;
}
.k-orimora-help {
	display: block;
	margin: var(--spacing-3) 0;
	color: var(--color-text-dimmed);
}
.k-orimora-cta {
	margin-bottom: var(--spacing-6);
}
.k-orimora-steps {
	margin: var(--spacing-2) 0 var(--spacing-3);
	padding-left: var(--spacing-6);
	line-height: 1.6;
}
.k-orimora-steps li {
	list-style: decimal;
	margin-bottom: var(--spacing-2);
}
.k-orimora-pre {
	margin-top: var(--spacing-1);
	padding: var(--spacing-2);
	background: var(--color-light);
	border-radius: var(--rounded);
	font-family: var(--font-mono);
	font-size: var(--text-xs);
	white-space: pre-wrap;
	word-break: break-all;
}
.k-orimora-head {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: var(--spacing-3);
	margin-bottom: var(--spacing-2);
}
.k-orimora-browse-collection {
	margin-top: var(--spacing-6);
}
.k-orimora-check {
	width: 2rem;
	text-align: center;
}
.k-orimora-badge {
	display: inline-block;
	padding: 0 var(--spacing-2);
	border-radius: var(--rounded);
	font-size: var(--text-xs);
	background: var(--color-light);
	color: var(--color-text-dimmed);
}
.k-orimora-badge--new {
	background: var(--color-green-200);
	color: var(--color-green-900);
}
.k-orimora-badge--newer {
	background: var(--color-orange-200);
	color: var(--color-orange-900);
}
</style>
