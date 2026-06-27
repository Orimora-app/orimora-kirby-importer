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

		<!-- Mapping editor: collection → parent / template / status -->
		<section class="k-orimora-section">
			<k-headline>
				Mapping
				<template #buttons>
					<k-button icon="refresh" size="sm" :disabled="!status.configured || busy" @click="loadBrowse">
						Reload
					</k-button>
					<k-button icon="add" size="sm" :disabled="!collections.length" @click="addRule">Add rule</k-button>
				</template>
			</k-headline>

			<k-text class="k-orimora-help">
				A rule routes a collection's documents to a Kirby parent page. Each rule needs a
				collection <em>and</em> a parent — incomplete rules are not saved.
			</k-text>

			<k-box v-if="status.configured && !collections.length" theme="info" class="k-orimora-status">
				<k-text>No collections loaded yet — hit <strong>Reload</strong>, or check the connection.</k-text>
			</k-box>
			<k-box v-if="!pages.length" theme="negative" class="k-orimora-status">
				<k-text>
					Your Kirby site has no pages to use as an import parent. Create at least one page
					first, then reopen this view.
				</k-text>
			</k-box>

			<table class="k-orimora-table">
				<thead>
					<tr>
						<th>Orimora collection</th>
						<th>Kirby parent page</th>
						<th>Template</th>
						<th>Status</th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<tr v-for="(rule, i) in rules" :key="i">
						<td>
							<select v-model="rule.collection">
								<option value="">— collection —</option>
								<option v-for="c in collections" :key="c.id" :value="c.id">{{ c.name }}</option>
								<option v-if="rule.collection && !collectionInList(rule.collection)" :value="rule.collection">
									{{ rule.collection }} (stored)
								</option>
							</select>
						</td>
						<td>
							<select v-model="rule.parent">
								<option value="">— parent —</option>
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
						<td>
							<k-button icon="trash" theme="negative" size="xs" @click="removeRule(i)" />
						</td>
					</tr>
					<tr v-if="!rules.length">
						<td colspan="5"><k-text>No rules yet — add one, or set a fallback below.</k-text></td>
					</tr>
				</tbody>
			</table>

			<k-headline class="k-orimora-fallback-title">Fallback (uncategorised)</k-headline>
			<table class="k-orimora-table">
				<tbody>
					<tr>
						<td>
							<select v-model="fallback.parent">
								<option value="">— none (skip unmapped) —</option>
								<option v-for="p in pages" :key="p.id" :value="p.id">{{ p.label }}</option>
								<option v-if="fallback.parent && !pageInList(fallback.parent)" :value="fallback.parent">
									{{ fallback.parent }} (missing)
								</option>
							</select>
						</td>
						<td>
							<select v-model="fallback.template">
								<option v-for="t in templates" :key="t" :value="t">{{ t }}</option>
								<option v-if="fallback.template && !templates.includes(fallback.template)" :value="fallback.template">
									{{ fallback.template }}
								</option>
							</select>
						</td>
						<td>
							<select v-model="fallback.status">
								<option value="listed">listed</option>
								<option value="unlisted">unlisted</option>
								<option value="draft">draft</option>
							</select>
						</td>
					</tr>
				</tbody>
			</table>

			<k-button icon="check" variant="filled" theme="positive" :disabled="busy" @click="saveMapping">
				Save mapping
			</k-button>
		</section>

		<!-- Browse & import: curate which published documents become pages -->
		<section class="k-orimora-section">
			<k-headline>
				Browse &amp; import
				<template #buttons>
					<k-button icon="search" size="sm" :disabled="!status.configured || busy" @click="loadBrowse">
						{{ browseLoaded ? "Reload documents" : "Load documents" }}
					</k-button>
				</template>
			</k-headline>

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
		mapping: { type: Object, default: () => ({ rules: [], fallback: null }) },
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
			rules: Array.isArray(m.rules) ? JSON.parse(JSON.stringify(m.rules)) : [],
			fallback: m.fallback
				? JSON.parse(JSON.stringify(m.fallback))
				: { parent: "", template: "default", status: "unlisted" },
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
	mounted() {
		// Populate the browse list (which also feeds the mapping dropdown) on open,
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
		addRule() {
			this.rules.push({ collection: "", parent: "", template: "default", status: "unlisted" });
		},
		removeRule(i) {
			this.rules.splice(i, 1);
		},
		collectionInList(id) {
			return this.collections.some((c) => c.id === id);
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
			// Validate locally so the user gets a precise reason — the server would
			// otherwise just drop incomplete rules silently.
			if (this.rules.some((r) => !r.collection || !r.parent)) {
				this.$panel.notification.error(
					"Each rule needs both a collection and a parent page. Complete the row, or remove it."
				);
				return;
			}
			this.busy = true;
			try {
				const fallback = this.fallback.parent ? this.fallback : null;
				const res = await this.$api.post("orimora/mapping", { rules: this.rules, fallback });
				this.rules = res.mapping.rules;
				this.fallback = res.mapping.fallback || { parent: "", template: "default", status: "unlisted" };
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
.k-orimora-fallback-title {
	margin-top: var(--spacing-6);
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
