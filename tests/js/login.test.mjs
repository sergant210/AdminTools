import test from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const { buildLoginUrl, initLoginForm } = require('../../assets/components/admintools/js/mgr/login.js');

function makeHarness(href = 'https://example.test/manager/?a=login&foo=1') {
    const listeners = {};
    const btn = {
        innerText: 'Send',
        disabled: false,
        dataset: { sending: 'Sending...' },
    };
    const errorMsg = { innerText: '' };
    const panelBody = { innerText: '' };
    const userdataInput = { value: 'admin@example.test' };
    const form = {
        dataset: {},
        addEventListener(type, cb) {
            listeners[type] = listeners[type] || [];
            listeners[type].push(cb);
        },
    };
    const documentObj = {
        getElementById(id) {
            return {
                'send-email-btn': btn,
                'manager-login-form': form,
                'userdata': userdataInput,
                'errormsg': errorMsg,
            }[id] || null;
        },
        getElementsByClassName() {
            return [panelBody];
        },
    };

    class FakeXHR {
        constructor() {
            this.headers = {};
            this.status = 200;
            this.responseText = '{"success":true,"message":"OK"}';
            this.timeout = 0;
            FakeXHR.requests.push(this);
        }
        open(method, url) {
            this.method = method;
            this.url = url;
        }
        setRequestHeader(name, value) {
            this.headers[name] = value;
        }
        send() {
            this.sent = true;
        }
        triggerLoad() {
            if (this.onload) this.onload();
        }
        triggerError() {
            if (this.onerror) this.onerror();
        }
        triggerTimeout() {
            if (this.ontimeout) this.ontimeout();
        }
    }
    FakeXHR.requests = [];

    const windowObj = {
        location: { href },
        MODx: { lang: { admintools_enter_username_or_email: 'Enter username or email' } },
    };

    return { listeners, btn, errorMsg, panelBody, userdataInput, form, documentObj, FakeXHR, windowObj };
}

test('buildLoginUrl preserves params and encodes userdata', () => {
    const url = buildLoginUrl('https://example.test/manager/?a=login&foo=1', 'admin+1@example.test');
    const parsed = new URL(url);
    assert.equal(parsed.origin, 'https://example.test');
    assert.equal(parsed.pathname, '/manager/');
    assert.equal(parsed.searchParams.get('a'), 'login');
    assert.equal(parsed.searchParams.get('foo'), '1');
    assert.equal(parsed.searchParams.get('action'), 'login');
    assert.equal(parsed.searchParams.get('userdata'), 'admin+1@example.test');
});

test('submit sends exactly one request and prevents default', () => {
    const h = makeHarness();
    const result = initLoginForm({ windowObj: h.windowObj, documentObj: h.documentObj, XMLHttpRequestObj: h.FakeXHR });
    assert.equal(result.ok, true);
    assert.equal(h.listeners.submit.length, 1);

    const event = { prevented: false, preventDefault() { this.prevented = true; } };
    h.listeners.submit[0](event);

    assert.equal(event.prevented, true);
    assert.equal(h.FakeXHR.requests.length, 1);
    assert.equal(h.FakeXHR.requests[0].method, 'GET');
    assert.match(h.FakeXHR.requests[0].url, /action=login/);
    assert.match(h.FakeXHR.requests[0].url, /userdata=admin%40example\.test/);
    assert.equal(h.FakeXHR.requests[0].headers['X-Requested-With'], 'XMLHttpRequest');
});

test('double submit while pending does not send second request', () => {
    const h = makeHarness();
    initLoginForm({ windowObj: h.windowObj, documentObj: h.documentObj, XMLHttpRequestObj: h.FakeXHR });
    const event = { preventDefault() {} };
    h.listeners.submit[0](event);
    h.listeners.submit[0](event);
    assert.equal(h.FakeXHR.requests.length, 1);
});

test('after successful response form can be submitted again', () => {
    const h = makeHarness();
    initLoginForm({ windowObj: h.windowObj, documentObj: h.documentObj, XMLHttpRequestObj: h.FakeXHR });
    const event = { preventDefault() {} };
    h.listeners.submit[0](event);
    h.FakeXHR.requests[0].triggerLoad();
    assert.equal(h.panelBody.innerText, 'OK');
    assert.equal(h.btn.disabled, false);
    assert.equal(h.btn.innerText, 'Send');
    h.listeners.submit[0](event);
    assert.equal(h.FakeXHR.requests.length, 2);
});

test('timeout resets state and shows error', () => {
    const h = makeHarness();
    initLoginForm({ windowObj: h.windowObj, documentObj: h.documentObj, XMLHttpRequestObj: h.FakeXHR });
    h.listeners.submit[0]({ preventDefault() {} });
    h.FakeXHR.requests[0].triggerTimeout();
    assert.equal(h.errorMsg.innerText, 'Error: request timeout');
    assert.equal(h.btn.disabled, false);
    h.listeners.submit[0]({ preventDefault() {} });
    assert.equal(h.FakeXHR.requests.length, 2);
});

test('empty userdata shows error and does not send request', () => {
    const h = makeHarness();
    h.userdataInput.value = '   ';
    initLoginForm({ windowObj: h.windowObj, documentObj: h.documentObj, XMLHttpRequestObj: h.FakeXHR });
    h.listeners.submit[0]({ preventDefault() {} });
    assert.equal(h.FakeXHR.requests.length, 0);
    assert.equal(h.errorMsg.innerText, 'Enter username or email');
});

test('double init does not bind second submit handler', () => {
    const h = makeHarness();
    initLoginForm({ windowObj: h.windowObj, documentObj: h.documentObj, XMLHttpRequestObj: h.FakeXHR });
    initLoginForm({ windowObj: h.windowObj, documentObj: h.documentObj, XMLHttpRequestObj: h.FakeXHR });
    assert.equal(h.listeners.submit.length, 1);
});
