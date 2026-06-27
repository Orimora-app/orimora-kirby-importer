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
					{{ $t("orimora.sync.refresh") }}
				</k-button>
			</template>
		</k-header>

		<!-- Connection (editable here; config.php still wins, token write-only) -->
		<section class="k-orimora-section">
			<k-headline>{{ $t("orimora.sync.connection.title") }}</k-headline>

			<k-box v-if="urlFromConfig || tokenFromConfig" theme="info" class="k-orimora-status">
				<k-text>{{ $t("orimora.sync.connection.configNotice") }}</k-text>
			</k-box>

			<k-box v-if="status.urlInsecure" theme="negative" class="k-orimora-status">
				<k-text>{{ $t("orimora.sync.connection.insecure") }}</k-text>
			</k-box>

			<table class="k-orimora-table">
				<tbody>
					<tr>
						<th>{{ $t("orimora.sync.connection.url") }}</th>
						<td>
							<input v-model="url" type="url" placeholder="https://wiki.example.com" :disabled="urlFromConfig" />
						</td>
					</tr>
					<tr>
						<th>{{ $t("orimora.sync.connection.token") }}</th>
						<td>
							<input v-model="token" type="password" autocomplete="off" :disabled="tokenFromConfig" :placeholder="tokenPlaceholder" />
						</td>
					</tr>
				</tbody>
			</table>

			<k-text class="k-orimora-help">{{ $t("orimora.sync.connection.help") }}</k-text>

			<k-button
				icon="check"
				variant="filled"
				theme="positive"
				class="k-orimora-cta"
				:disabled="busy || (urlFromConfig && tokenFromConfig)"
				@click="saveConnection"
			>
				{{ $t("orimora.sync.connection.save") }}
			</k-button>

			<k-box :theme="status.configured ? 'positive' : 'negative'" class="k-orimora-status">
				<k-text v-if="status.configured">{{ $t("orimora.sync.connection.connected") }} <strong>{{ status.baseUrl }}</strong>.</k-text>
				<k-text v-else>{{ $t("orimora.sync.connection.notConnected") }}</k-text>
			</k-box>
		</section>

		<!-- Mapping: one row per shared collection → parent / template / status -->
		<section class="k-orimora-section">
			<div class="k-orimora-head">
				<k-headline>{{ $t("orimora.sync.mapping.title") }}</k-headline>
				<k-button icon="refresh" size="sm" variant="filled" :disabled="!status.configured || busy" @click="loadBrowse">
					{{ $t("orimora.sync.mapping.reload") }}
				</k-button>
			</div>

			<k-text class="k-orimora-help">{{ $t("orimora.sync.mapping.help") }}</k-text>

			<k-box v-if="!pages.length" theme="negative" class="k-orimora-status">
				<k-text>{{ $t("orimora.sync.mapping.noPages") }}</k-text>
			</k-box>

			<table class="k-orimora-table">
				<thead>
					<tr>
						<th>{{ $t("orimora.sync.mapping.colCollection") }}</th>
						<th>{{ $t("orimora.sync.mapping.colParent") }}</th>
						<th>{{ $t("orimora.sync.mapping.colTemplate") }}</th>
						<th>{{ $t("orimora.sync.mapping.colStatus") }}</th>
					</tr>
				</thead>
				<tbody>
					<tr v-for="rule in rules" :key="rule.collection">
						<td>{{ collectionName(rule.collection) }}</td>
						<td>
							<select v-model="rule.parent">
								<option value="">{{ $t("orimora.sync.mapping.skip") }}</option>
								<option v-for="p in pages" :key="p.id" :value="p.id">{{ p.label }}</option>
								<option v-if="rule.parent && !pageInList(rule.parent)" :value="rule.parent">
									{{ rule.parent }} {{ $t("orimora.sync.mapping.missing") }}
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
								<option value="listed">{{ $t("orimora.sync.status.listed") }}</option>
								<option value="unlisted">{{ $t("orimora.sync.status.unlisted") }}</option>
								<option value="draft">{{ $t("orimora.sync.status.draft") }}</option>
							</select>
						</td>
					</tr>
					<tr v-if="!rules.length">
						<td colspan="4"><k-text>{{ $t("orimora.sync.mapping.empty") }}</k-text></td>
					</tr>
				</tbody>
			</table>

			<k-button icon="check" variant="filled" theme="positive" class="k-orimora-cta" :disabled="busy" @click="saveMapping">
				{{ $t("orimora.sync.mapping.save") }}
			</k-button>
		</section>

		<!-- Browse & import: curate which published documents become pages -->
		<section class="k-orimora-section">
			<div class="k-orimora-head">
				<k-headline>{{ $t("orimora.sync.browse.title") }}</k-headline>
				<k-button icon="search" size="sm" variant="filled" :disabled="!status.configured || busy" @click="loadBrowse">
					{{ browseLoaded ? $t("orimora.sync.browse.reload") : $t("orimora.sync.browse.load") }}
				</k-button>
			</div>

			<k-text class="k-orimora-help">{{ $t("orimora.sync.browse.help") }}</k-text>

			<k-box v-if="browseLoaded && !browse.length" theme="empty" class="k-orimora-status">
				<k-text>{{ $t("orimora.sync.browse.none") }}</k-text>
			</k-box>

			<div v-for="col in browse" :key="col.id" class="k-orimora-browse-collection">
				<k-headline size="small">{{ col.name || col.id }}</k-headline>

				<k-box v-if="col.error" theme="negative" class="k-orimora-status">
					<k-text>{{ col.error }}</k-text>
				</k-box>
				<k-text v-else-if="!col.documents.length">{{ $t("orimora.sync.browse.colNone") }}</k-text>

				<template v-else>
					<table class="k-orimora-table">
						<thead>
							<tr>
								<th class="k-orimora-check">
									<input type="checkbox" :checked="allChecked(col)" @change="toggleAll(col, $event.target.checked)" />
								</th>
								<th>{{ $t("orimora.sync.browse.colTitle") }}</th>
								<th>{{ $t("orimora.sync.browse.colState") }}</th>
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
						{{ $t("orimora.sync.browse.import") }} ({{ selectedIds(col).length }})
					</k-button>
				</template>
			</div>
		</section>

		<!-- Mermaid help (optional frontend rendering) -->
		<section class="k-orimora-section">
			<k-headline>{{ $t("orimora.sync.mermaid.title") }}</k-headline>
			<k-text class="k-orimora-help">{{ $t("orimora.sync.mermaid.intro") }}</k-text>
			<ol class="k-orimora-steps">
				<li>
					{{ $t("orimora.sync.mermaid.step1") }}
					<pre class="k-orimora-pre">curl -L https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.min.js -o assets/mermaid.min.js</pre>
				</li>
				<li>
					{{ $t("orimora.sync.mermaid.step2") }}
					<pre class="k-orimora-pre">&lt;?php snippet('orimora-mermaid') ?&gt;</pre>
				</li>
			</ol>
			<k-text class="k-orimora-help">{{ $t("orimora.sync.mermaid.outro") }}</k-text>
		</section>

		<!-- Last import / refresh report -->
		<k-box v-if="report" :theme="report.failed ? 'negative' : 'positive'" class="k-orimora-report">
			<k-text>
				{{ $t("orimora.sync.report.created") }} {{ report.created }} ·
				{{ $t("orimora.sync.report.updated") }} {{ report.updated }} ·
				{{ $t("orimora.sync.report.unchanged") }} {{ report.unchanged }} ·
				{{ $t("orimora.sync.report.failed") }} {{ report.failed }}.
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
		urlInsecure: Boolean,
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
				urlInsecure: this.urlInsecure,
			},
			// One row per shared collection (reconciled once browse loads); seeded
			// from any stored rules so existing targets survive a reload.
			rules: Array.isArray(m.rules) ? JSON.parse(JSON.stringify(m.rules)) : [],
		};
	},
	computed: {
		tokenPlaceholder() {
			if (this.tokenFromConfig) return this.$t("orimora.sync.connection.tokenConfig");
			return this.status.hasToken ? this.$t("orimora.sync.connection.tokenStored") : "kb_…";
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
				this.status.urlInsecure = res.urlInsecure;
				this.url = res.baseUrl;
				this.token = "";
				this.$panel.notification.success(this.$t("orimora.sync.connection.saved"));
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
			if (state === "new") return this.$t("orimora.sync.state.new");
			if (state === "newer") return this.$t("orimora.sync.state.newer");
			return this.$t("orimora.sync.state.imported");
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
					this.$panel.notification.error(res.error || this.$t("orimora.sync.browse.loadError"));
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
					this.$panel.notification.success(this.$t("orimora.sync.browse.importComplete"));
				} else {
					this.$panel.notification.error(this.$t("orimora.sync.browse.importErrors"));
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
				this.$panel.notification.success(this.$t("orimora.sync.mapping.saved"));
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
					this.$panel.notification.success(this.$t("orimora.sync.refreshDone.complete"));
				} else {
					this.$panel.notification.error(this.$t("orimora.sync.refreshDone.errors"));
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
