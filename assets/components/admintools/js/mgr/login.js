(function () {
    const buildLoginUrl = (currentHref, userdata) => {
        const isAbsolute = /^[a-zA-Z][a-zA-Z\d+\-.]*:/.test(currentHref);
        const url = new URL(currentHref, isAbsolute ? undefined : 'http://localhost');
        url.searchParams.set('action', 'login');
        url.searchParams.set('userdata', userdata);
        return isAbsolute ? url.toString() : (url.pathname + url.search + url.hash);
    };

    const initLoginForm = ({
        windowObj = window,
        documentObj = document,
        XMLHttpRequestObj = XMLHttpRequest,
    } = {}) => {
        const btn = documentObj.getElementById('send-email-btn');
        const form = documentObj.getElementById('manager-login-form');
        const userdataInput = documentObj.getElementById('userdata');
        const errorMsg = documentObj.getElementById('errormsg');
        const panelBody = documentObj.getElementsByClassName('panel-body')[0];

        if (!btn || !form || !userdataInput || !errorMsg || !panelBody) {
            return { ok: false, reason: 'missing-elements' };
        }
        if (form.dataset && form.dataset.atLoginBound === '1') {
            return { ok: true, reason: 'already-bound' };
        }
        if (form.dataset) {
            form.dataset.atLoginBound = '1';
        }

        let sending = false;

        const setError = (message) => {
            errorMsg.innerText = message || '';
        };

        const sendAjaxRequest = () => {
            if (sending) {
                return false;
            }

            const userdata = (userdataInput.value || '').trim();
            if (!userdata) {
                setError(windowObj.MODx?.lang?.admintools_enter_username_or_email || 'Enter username or email');
                return false;
            }

            setError('');
            const oldText = btn.innerText;
            btn.disabled = true;
            btn.innerText = btn.dataset.sending || 'Sending...';
            sending = true;

            const finish = () => {
                btn.disabled = false;
                btn.innerText = oldText;
                sending = false;
            };

            const request = new XMLHttpRequestObj();
            request.open('GET', buildLoginUrl(windowObj.location.href, userdata));
            request.timeout = 30000;
            request.onload = function () {
                let response = {};
                if (request.status === 200) {
                    try {
                        response = request.responseText ? JSON.parse(request.responseText) : {};
                    } catch (e) {
                        response = { success: false, message: 'Invalid server response' };
                    }
                    if (response.success) {
                        panelBody.innerText = response.message || '';
                    } else {
                        setError(response.message || 'Error');
                    }
                } else {
                    setError('Error: ' + (request.status ? request.statusText : 'request failed'));
                }
                finish();
            };
            request.onerror = function () {
                setError('Error: request failed');
                finish();
            };
            request.ontimeout = function () {
                setError('Error: request timeout');
                finish();
            };
            request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            request.send();
            return true;
        };

        form.addEventListener('submit', (event) => {
            if (event && typeof event.preventDefault === 'function') {
                event.preventDefault();
            }
            sendAjaxRequest();
        });

        return { ok: true, sendAjaxRequest };
    };

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { buildLoginUrl, initLoginForm };
    }

    if (typeof window !== 'undefined' && typeof document !== 'undefined') {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => initLoginForm());
        } else {
            initLoginForm();
        }
    }
})();
