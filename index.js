(function () {
	'use strict';
	function c(a, e, t, o, s, r, i, l) {
		var n = typeof a == 'function' ? a.options : a;
		return (
			e && ((n.render = e), (n.staticRenderFns = t), (n._compiled = !0)),
			{ exports: a, options: n }
		);
	}
	const u = {
		props: {
			configured: Boolean,
			baseUrl: String,
			mapping: { type: Object, default: () => ({ rules: [], fallback: null }) },
		},
		data() {
			const a = this.mapping || {};
			return {
				busy: !1,
				collections: [],
				report: null,
				rules: Array.isArray(a.rules) ? JSON.parse(JSON.stringify(a.rules)) : [],
				fallback: a.fallback
					? JSON.parse(JSON.stringify(a.fallback))
					: { parent: '', template: 'default', status: 'unlisted' },
			};
		},
		methods: {
			addRule() {
				this.rules.push({
					collection: '',
					parent: '',
					template: 'default',
					status: 'unlisted',
				});
			},
			removeRule(a) {
				this.rules.splice(a, 1);
			},
			async loadCollections() {
				this.busy = !0;
				try {
					const a = await this.$api.get('orimora/collections');
					a.ok
						? (this.collections = a.collections)
						: this.$panel.notification.error(a.error || 'Could not load collections.');
				} catch (a) {
					this.$panel.notification.error(a.message);
				} finally {
					this.busy = !1;
				}
			},
			async saveMapping() {
				this.busy = !0;
				try {
					const a = this.fallback.parent ? this.fallback : null,
						e = await this.$api.post('orimora/mapping', {
							rules: this.rules,
							fallback: a,
						});
					((this.rules = e.mapping.rules),
						(this.fallback = e.mapping.fallback || {
							parent: '',
							template: 'default',
							status: 'unlisted',
						}),
						this.$panel.notification.success('Mapping saved.'));
				} catch (a) {
					this.$panel.notification.error(a.message);
				} finally {
					this.busy = !1;
				}
			},
			async runSync() {
				((this.busy = !0), (this.report = null));
				try {
					const a = await this.$api.post('orimora/sync');
					((this.report = a.report),
						a.ok
							? this.$panel.notification.success('Sync complete.')
							: this.$panel.notification.error(
									'Sync finished with errors — see the report.'
								));
				} catch (a) {
					this.$panel.notification.error(a.message);
				} finally {
					this.busy = !1;
				}
			},
		},
	};
	var p = function () {
			var e = this,
				t = e._self._c;
			return t(
				'k-panel-inside',
				{ staticClass: 'k-orimora-view' },
				[
					t(
						'k-header',
						{
							scopedSlots: e._u([
								{
									key: 'buttons',
									fn: function () {
										return [
											t(
												'k-button',
												{
													attrs: {
														icon: 'refresh',
														variant: 'filled',
														theme: 'positive',
														disabled: !e.configured || e.busy,
													},
													on: { click: e.runSync },
												},
												[e._v(' Sync now ')]
											),
										];
									},
									proxy: !0,
								},
							]),
						},
						[e._v(' Orimora Sync ')]
					),
					t(
						'k-box',
						{
							staticClass: 'k-orimora-status',
							attrs: { theme: e.configured ? 'positive' : 'negative' },
						},
						[
							e.configured
								? t('k-text', [
										e._v(' Connected to '),
										t('strong', [e._v(e._s(e.baseUrl))]),
										e._v(' via the folder-share token in '),
										t('code', [e._v('config.php')]),
										e._v('. '),
									])
								: t('k-text', [
										e._v(' Not configured. Set '),
										t('code', [e._v('orimora.sync.url')]),
										e._v(' and '),
										t('code', [e._v('orimora.sync.token')]),
										e._v(' in '),
										t('code', [e._v('site/config/config.php')]),
										e._v('. '),
									]),
						],
						1
					),
					t(
						'section',
						{ staticClass: 'k-orimora-section' },
						[
							t('k-headline', [e._v('Shared collections')]),
							t(
								'k-button',
								{
									attrs: {
										icon: 'search',
										size: 'sm',
										disabled: !e.configured || e.busy,
									},
									on: { click: e.loadCollections },
								},
								[e._v(' Load from Orimora ')]
							),
							e.collections.length
								? t('k-table', {
										attrs: {
											columns: {
												name: { label: 'Name' },
												slug: { label: 'Slug' },
												id: { label: 'ID' },
											},
											rows: e.collections,
										},
									})
								: e._e(),
						],
						1
					),
					t(
						'section',
						{ staticClass: 'k-orimora-section' },
						[
							t(
								'k-headline',
								{
									scopedSlots: e._u([
										{
											key: 'buttons',
											fn: function () {
												return [
													t(
														'k-button',
														{
															attrs: { icon: 'add', size: 'sm' },
															on: { click: e.addRule },
														},
														[e._v('Add rule')]
													),
												];
											},
											proxy: !0,
										},
									]),
								},
								[e._v(' Mapping ')]
							),
							t('table', { staticClass: 'k-orimora-table' }, [
								t('thead', [
									t('tr', [
										t('th', [e._v('Orimora collection (slug or id)')]),
										t('th', [e._v('Kirby parent page')]),
										t('th', [e._v('Template')]),
										t('th', [e._v('Status')]),
										t('th'),
									]),
								]),
								t(
									'tbody',
									[
										e._l(e.rules, function (o, s) {
											return t('tr', { key: s }, [
												t('td', [
													t('input', {
														directives: [
															{
																name: 'model',
																rawName: 'v-model',
																value: o.collection,
																expression: 'rule.collection',
															},
														],
														attrs: { placeholder: 'handbuch' },
														domProps: { value: o.collection },
														on: {
															input: function (r) {
																r.target.composing ||
																	e.$set(
																		o,
																		'collection',
																		r.target.value
																	);
															},
														},
													}),
												]),
												t('td', [
													t('input', {
														directives: [
															{
																name: 'model',
																rawName: 'v-model',
																value: o.parent,
																expression: 'rule.parent',
															},
														],
														attrs: { placeholder: 'docs' },
														domProps: { value: o.parent },
														on: {
															input: function (r) {
																r.target.composing ||
																	e.$set(
																		o,
																		'parent',
																		r.target.value
																	);
															},
														},
													}),
												]),
												t('td', [
													t('input', {
														directives: [
															{
																name: 'model',
																rawName: 'v-model',
																value: o.template,
																expression: 'rule.template',
															},
														],
														attrs: { placeholder: 'default' },
														domProps: { value: o.template },
														on: {
															input: function (r) {
																r.target.composing ||
																	e.$set(
																		o,
																		'template',
																		r.target.value
																	);
															},
														},
													}),
												]),
												t('td', [
													t(
														'select',
														{
															directives: [
																{
																	name: 'model',
																	rawName: 'v-model',
																	value: o.status,
																	expression: 'rule.status',
																},
															],
															on: {
																change: function (r) {
																	var i = Array.prototype.filter
																		.call(
																			r.target.options,
																			function (l) {
																				return l.selected;
																			}
																		)
																		.map(function (l) {
																			var n =
																				'_value' in l
																					? l._value
																					: l.value;
																			return n;
																		});
																	e.$set(
																		o,
																		'status',
																		r.target.multiple ? i : i[0]
																	);
																},
															},
														},
														[
															t(
																'option',
																{ attrs: { value: 'listed' } },
																[e._v('listed')]
															),
															t(
																'option',
																{ attrs: { value: 'unlisted' } },
																[e._v('unlisted')]
															),
															t(
																'option',
																{ attrs: { value: 'draft' } },
																[e._v('draft')]
															),
														]
													),
												]),
												t(
													'td',
													[
														t('k-button', {
															attrs: {
																icon: 'trash',
																theme: 'negative',
																size: 'xs',
															},
															on: {
																click: function (r) {
																	return e.removeRule(s);
																},
															},
														}),
													],
													1
												),
											]);
										}),
										e.rules.length
											? e._e()
											: t('tr', [
													t(
														'td',
														{ attrs: { colspan: '5' } },
														[
															t('k-text', [
																e._v(
																	'No rules yet — add one, or set a fallback below.'
																),
															]),
														],
														1
													),
												]),
									],
									2
								),
							]),
							t('k-headline', { staticClass: 'k-orimora-fallback-title' }, [
								e._v('Fallback (uncategorised)'),
							]),
							t('table', { staticClass: 'k-orimora-table' }, [
								t('tbody', [
									t('tr', [
										t('td', [
											t('input', {
												directives: [
													{
														name: 'model',
														rawName: 'v-model',
														value: e.fallback.parent,
														expression: 'fallback.parent',
													},
												],
												attrs: {
													placeholder: 'inbox (leave empty to skip)',
												},
												domProps: { value: e.fallback.parent },
												on: {
													input: function (o) {
														o.target.composing ||
															e.$set(
																e.fallback,
																'parent',
																o.target.value
															);
													},
												},
											}),
										]),
										t('td', [
											t('input', {
												directives: [
													{
														name: 'model',
														rawName: 'v-model',
														value: e.fallback.template,
														expression: 'fallback.template',
													},
												],
												attrs: { placeholder: 'default' },
												domProps: { value: e.fallback.template },
												on: {
													input: function (o) {
														o.target.composing ||
															e.$set(
																e.fallback,
																'template',
																o.target.value
															);
													},
												},
											}),
										]),
										t('td', [
											t(
												'select',
												{
													directives: [
														{
															name: 'model',
															rawName: 'v-model',
															value: e.fallback.status,
															expression: 'fallback.status',
														},
													],
													on: {
														change: function (o) {
															var s = Array.prototype.filter
																.call(
																	o.target.options,
																	function (r) {
																		return r.selected;
																	}
																)
																.map(function (r) {
																	var i =
																		'_value' in r
																			? r._value
																			: r.value;
																	return i;
																});
															e.$set(
																e.fallback,
																'status',
																o.target.multiple ? s : s[0]
															);
														},
													},
												},
												[
													t('option', { attrs: { value: 'listed' } }, [
														e._v('listed'),
													]),
													t('option', { attrs: { value: 'unlisted' } }, [
														e._v('unlisted'),
													]),
													t('option', { attrs: { value: 'draft' } }, [
														e._v('draft'),
													]),
												]
											),
										]),
									]),
								]),
							]),
							t(
								'k-button',
								{
									attrs: {
										icon: 'check',
										variant: 'filled',
										theme: 'positive',
										disabled: e.busy,
									},
									on: { click: e.saveMapping },
								},
								[e._v(' Save mapping ')]
							),
						],
						1
					),
					e.report
						? t(
								'k-box',
								{
									staticClass: 'k-orimora-report',
									attrs: { theme: e.report.failed ? 'negative' : 'positive' },
								},
								[
									t('k-text', [
										e._v(
											' Created ' +
												e._s(e.report.created) +
												' · updated ' +
												e._s(e.report.updated) +
												' · unchanged ' +
												e._s(e.report.unchanged) +
												' · orphaned ' +
												e._s(e.report.orphaned) +
												' · failed ' +
												e._s(e.report.failed) +
												'. '
										),
									]),
									e.report.errors && e.report.errors.length
										? t(
												'ul',
												e._l(e.report.errors, function (o, s) {
													return t('li', { key: s }, [e._v(e._s(o))]);
												}),
												0
											)
										: e._e(),
								],
								1
							)
						: e._e(),
				],
				1
			);
		},
		d = [],
		m = c(u, p, d);
	const f = m.exports;
	panel.plugin('orimora/sync', { components: { 'orimora-sync-view': f } });
})();
