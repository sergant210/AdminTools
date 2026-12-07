if (typeof MODx.grid.SystemSettings != 'undefined') {
	Ext.apply(MODx.grid.SystemSettings.prototype, {
		filterByNamespace: function (cb, rec, ri) {
			let init = typeof ri == 'undefined';
			let ns = init ? adminToolsSettings.systemSettings.namespace : rec.data.name;
			let area = init ? adminToolsSettings.systemSettings.area : '';
			Ext.getCmp('modx-filter-namespace').setValue(ns);
			this.getStore().baseParams['namespace'] = ns;
			this.getStore().baseParams['area'] = area;
			this.getBottomToolbar().changePage(1);
			//this.refresh();
			let acb = Ext.getCmp('modx-filter-area');
			if (acb) {
				let s = acb.store;
				s.baseParams['namespace'] = ns;
				s.removeAll();
				s.load();
				acb.setValue(area);
			}
			if (!init) {
				Ext.Ajax.request({
					url: adminToolsSettings.config.connector_url
					, params: {
						action: 'mgr/systemsettings/savestate',
						namespace: ns,
						area: ''
					}
					, success: function (r) {
						let res = Ext.decode(r.responseText);
						adminToolsSettings.systemSettings = res.object;
					}
					, scope: this
				});
			}
		},
		filterByArea: function (cb, rec, ri) {
			this.getStore().baseParams['area'] = rec.data['v'];
			this.getBottomToolbar().changePage(1);
			Ext.Ajax.request({
				url: adminToolsSettings.config.connector_url
				, params: {
					action: 'mgr/systemsettings/savestate',
					namespace: adminToolsSettings.systemSettings.namespace,
					area: rec.data['v']
				}
				, success: function (r) {
					let res = Ext.decode(r.responseText);
					adminToolsSettings.systemSettings = res.object;
				}
				, scope: this
			});
		}
	});
}