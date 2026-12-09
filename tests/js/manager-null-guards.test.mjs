import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const root = new URL('../../', import.meta.url).pathname;

test('elementlog.js guards tree and topToolbar', () => {
    const src = readFileSync(root + 'assets/components/admintools/js/mgr/elementlog.js', 'utf8');
    assert.match(src, /if \(!tree \|\| !tree\.topToolbar\) \{\s*\n\s*return;\s*\n\s*\}/);
});

test('favorites.js guards tree and its config', () => {
    const src = readFileSync(root + 'assets/components/admintools/js/mgr/favorites.js', 'utf8');
    assert.match(src, /if \(!tree \|\| !tree\.config \|\| !tree\.baseParams\) \{\s*\n\s*return;\s*\n\s*\}/);
});

test('templates.js guards template tabs and MODx.addTab', () => {
    const src = readFileSync(root + 'assets/components/admintools/js/mgr/templates.js', 'utf8');
    assert.match(src, /if \(!Ext\.getCmp\('modx-template-tabs'\) \|\| typeof MODx\.addTab !== 'function'\) \{\s*\n\s*return;\s*\n\s*\}/);
});

test('plugin.admintools.php guards tmpl before getValue', () => {
    const src = readFileSync(root + 'core/components/admintools/elements/plugins/plugin.admintools.php', 'utf8');
    assert.match(src, /if \(tmpl && typeof tmpl\.getValue === "function" && tmpl\.getValue\(\)/);
});
