import OrimoraView from './components/OrimoraView.vue';

// Registers the Panel view component referenced by the `orimora` area
// (see index.php → 'component' => 'orimora-sync-view').
panel.plugin('orimora/sync', {
	components: {
		'orimora-sync-view': OrimoraView,
	},
});
