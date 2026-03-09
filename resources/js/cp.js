Statamic.booting(() => {
	Statamic.$inertia.register('translation-manager-utility', {
		props: {
			selectedSite: { type: String, required: true },
			activeLocale: { type: String, required: true },
			referenceLocale: { type: String, required: true },
			groups: { type: Array, required: true },
			activeGroup: { type: String, required: true },
			translations: { type: Object, required: true },
			referenceTranslations: { type: Object, required: true },
			saveUrl: { type: String, required: true },
			syncUrl: { type: String, required: true },
			indexUrl: { type: String, required: true },
		},

		data() {
			return {
				localTranslations: { ...this.translations },
				initialTranslations: { ...this.translations },
				syncing: false,
				saving: false,
				search: new URLSearchParams(window.location.search).get('q') || '',
				bypassUnsavedGuard: false,
			};
		},

		mounted() {
			this.updateDocumentTitle();
			window.addEventListener('beforeunload', this.handleBeforeUnload);
		},

		beforeUnmount() {
			window.removeEventListener('beforeunload', this.handleBeforeUnload);
		},

		watch: {
			search() {
				this.updateQueryString();
			},
		},

		computed: {
			rows() {
				const baseKeys = Object.keys(this.referenceTranslations);
				const targetKeys = Object.keys(this.localTranslations);
				const keys = [...new Set([...baseKeys, ...targetKeys])];

				return keys.map((key) => ({
					key,
					reference: this.referenceTranslations[key] ?? '-',
				}));
			},

			filteredRows() {
				const query = this.search.trim().toLowerCase();

				if (!query) {
					return this.rows;
				}

				return this.rows.filter((row) => {
					const key = row.key.toLowerCase();
					const reference = String(row.reference).toLowerCase();
					const translation = String(this.localTranslations[row.key] ?? '').toLowerCase();

					return key.includes(query) || reference.includes(query) || translation.includes(query);
				});
			},

			dirtyKeys() {
				return this.rows
					.filter((row) => this.normalizeValue(this.localTranslations[row.key]) !== this.normalizeValue(this.initialTranslations[row.key]))
					.map((row) => row.key);
			},

			hasUnsavedChanges() {
				return this.dirtyKeys.length > 0;
			},
		},

		methods: {
			updateDocumentTitle() {
				document.title = `${this.__('Translation Manager')} < ${this.__('Utilities')}`;
			},

			normalizeValue(value) {
				return String(value ?? '').trim();
			},

			confirmDiscardChanges() {
				if (!this.hasUnsavedChanges || this.bypassUnsavedGuard) {
					return true;
				}

				return window.confirm(this.__('Tienes cambios sin guardar. Deseas continuar y descartarlos?'));
			},

			handleBeforeUnload(event) {
				if (!this.hasUnsavedChanges || this.bypassUnsavedGuard) {
					return;
				}

				event.preventDefault();
				event.returnValue = '';
			},

			buildUtilityUrl(group = this.activeGroup) {
				const params = new URLSearchParams();

				if (group) {
					params.set('group', group);
				}

				const query = this.search.trim();
				if (query.length > 0) {
					params.set('q', query);
				}

				const queryString = params.toString();

				return queryString.length > 0
					? `${this.indexUrl}?${queryString}`
					: this.indexUrl;
			},

			updateQueryString() {
				window.history.replaceState({}, '', this.buildUtilityUrl());
			},

			openGroup(group) {
				if (group === this.activeGroup) {
					return;
				}

				if (!this.confirmDiscardChanges()) {
					return;
				}

				this.bypassUnsavedGuard = true;
				window.location = this.buildUtilityUrl(group);
			},

			syncMissing() {
				if (!this.confirmDiscardChanges()) {
					return;
				}

				this.bypassUnsavedGuard = true;
				this.syncing = true;

				this.$axios.post(this.syncUrl, {
					group: this.activeGroup,
				})
					.then(() => {
						window.location = this.buildUtilityUrl();
					})
					.finally(() => {
						this.syncing = false;
					});
			},

			saveTranslations() {
				if (!this.hasUnsavedChanges) {
					this.$toast.info(this.__('No hay cambios por guardar.'));
					return;
				}

				this.bypassUnsavedGuard = true;
				this.saving = true;

				this.$axios.post(this.saveUrl, {
					group: this.activeGroup,
					translations: this.localTranslations,
				})
					.then(() => {
						window.location = this.buildUtilityUrl();
					})
					.finally(() => {
						this.saving = false;
					});
			},
		},

		template: `
			<div>
				<Head :title="[__('Translation Manager'), __('Utilities')]" />

				<ui-header :title="__('Translation Manager')">
					<template v-if="hasUnsavedChanges">
						<ui-badge :text="__('Cambios sin guardar')" />
					</template>
					<ui-button
						variant="primary"
						:text="__('Guardar traducciones')"
						:loading="saving"
						@click="saveTranslations"
					/>
				</ui-header>

				<ui-card-panel
					:heading="__('Contexto')"
					:subheading="__('Sitio activo:') + ' ' + selectedSite + ' < ' + __('Locale objetivo:') + ' ' + activeLocale"
				>
					<ui-tabs :model-value="activeGroup" @update:model-value="openGroup">
						<ui-tab-list>
							<ui-tab-trigger
								v-for="group in groups"
								:key="group"
								:name="group"
								:text="group"
							/>
						</ui-tab-list>
					</ui-tabs>
				</ui-card-panel>

				<ui-card-panel
					:heading="__('Grupo:') + ' ' + activeGroup"
					:subheading="filteredRows.length + ' ' + __('of') + ' ' + rows.length + ' ' + __('llaves') + ' < ' + __('referencia') + ' ' + referenceLocale + ' -> ' + __('edicion') + ' ' + activeLocale"
				>
					<div class="mb-4 flex flex-col gap-2 md:flex-row md:items-center">
						<div class="md:flex-1">
							<ui-input
								v-model="search"
								size="sm"
								:placeholder="__('Buscar por key o texto...')"
							/>
						</div>

						<ui-button
							class="md:shrink-0"
							:text="__('Completar llaves faltantes')"
							size="sm"
							:loading="syncing"
							@click="syncMissing"
						/>
					</div>

					<ui-table>
						<ui-table-columns>
							<ui-table-column>{{ __('Key') }}</ui-table-column>
							<ui-table-column>{{ __('Referencia') }} ({{ referenceLocale }})</ui-table-column>
							<ui-table-column>{{ __('Traduccion') }} ({{ activeLocale }})</ui-table-column>
						</ui-table-columns>
						<ui-table-rows>
							<ui-table-row v-for="row in filteredRows" :key="row.key">
								<ui-table-cell>
									<div>
										<span>{{ row.key }}</span>
										<ui-badge
											v-if="dirtyKeys.includes(row.key)"
											:text="__('Modificado')"
											:title="__('Cambio sin guardar')"
										/>
									</div>
								</ui-table-cell>
								<ui-table-cell>
									{{ row.reference }}
								</ui-table-cell>
								<ui-table-cell>
									<ui-textarea
										v-model="localTranslations[row.key]"
										rows="1"
										elastic
										resize="vertical"
									/>
								</ui-table-cell>
							</ui-table-row>

							<ui-table-row v-if="filteredRows.length === 0">
								<ui-table-cell colspan="3">
									{{ __('No hay resultados para') }} "{{ search }}".
								</ui-table-cell>
							</ui-table-row>
						</ui-table-rows>
					</ui-table>
				</ui-card-panel>
			</div>
		`,
	});
});
