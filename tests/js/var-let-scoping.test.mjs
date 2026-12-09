import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const root = new URL('../../', import.meta.url).pathname;

test('plugins.js hoists interval to the Ext.onReady scope', () => {
    const src = readFileSync(root + 'assets/components/admintools/js/mgr/plugins.js', 'utf8');
    const onReadyIdx = src.indexOf('Ext.onReady(function () {');
    assert.ok(onReadyIdx >= 0, 'Ext.onReady block must exist');
    const block = src.slice(onReadyIdx);
    const funcIdx = block.indexOf('function showEventPluginButton()');
    const declIdx = block.indexOf('let interval;');
    assert.ok(declIdx >= 0, 'let interval; must be declared');
    assert.ok(declIdx < funcIdx, 'let interval; must be declared before showEventPluginButton');
    assert.match(block, /if \(interval\) clearInterval\(interval\);/, 'clearInterval must be guarded');
});

test('favorites.js hoists btn1 out of the category guard', () => {
    const src = readFileSync(root + 'assets/components/admintools/js/mgr/favorites.js', 'utf8');
    assert.match(src, /let type = node\.id\.substr\(2\)\.split\('_'\);\s*\n\s*let btn1;/,
        'btn1 must be declared in the enclosing scope');
    assert.match(src, /window\.BTNS\.push\(btn1\);/,
        'btn1 must be pushed inside the category guard');
    assert.match(src, /window\.BTNS\.push\(btn2, btn3\);/,
        'btn2/btn3 must still be pushed');
});

test('scoping pattern: block-scoped let is not visible to outer closures', () => {
    function broken() {
        function inner() { try { return clearIntervalValue(); } catch (e) { return e.message; } }
        function clearIntervalValue() { return interval; }
        let tree = { rendered: true };
        if (tree && tree.rendered) {
            let interval = 42;
        }
        return inner();
    }
    assert.match(broken(), /interval is not defined/);

    function fixed() {
        let interval;
        function inner() { return interval; }
        let tree = { rendered: true };
        if (tree && tree.rendered) {
            interval = 42;
        }
        return inner();
    }
    assert.equal(fixed(), 42);
});
