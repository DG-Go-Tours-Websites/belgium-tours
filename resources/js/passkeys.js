// Passkeys: the sign-in button on the login page and "Add a passkey" on My sign-in security.
// The server sends and receives binary values as base64url text.

const toBytes = (text) => Uint8Array.from(atob(text.replace(/-/g, '+').replace(/_/g, '/')), (c) => c.charCodeAt(0));
const toText = (buffer) => btoa(String.fromCharCode(...new Uint8Array(buffer))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');

async function post(url, body) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? document.querySelector('input[name="_token"]')?.value;
    const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify(body),
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const first = data.errors ? Object.values(data.errors)[0][0] : null;
        throw new Error(first || data.message || 'Something went wrong. Reload the page and try again.');
    }
    return data;
}

// Closing the browser's passkey window is not an error worth showing in technical words.
const message = (error) => (error.name === 'NotAllowedError' ? 'The passkey request was cancelled.' : error.message);

// The eye in the password box on the sign-in screen.
document.querySelectorAll('[data-show-password]').forEach((button) => {
    const input = document.getElementById(button.dataset.showPassword);
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
});

const login = document.querySelector('[data-passkey-login]');
if (login && window.PublicKeyCredential) {
    login.hidden = false;
    const output = login.querySelector('[data-passkey-error]');
    login.querySelector('[data-passkey-button]').addEventListener('click', async () => {
        output.textContent = '';
        try {
            const options = await post(login.dataset.options, {});
            options.publicKey.challenge = toBytes(options.publicKey.challenge);
            const credential = await navigator.credentials.get(options);
            const result = await post(login.dataset.verify, {
                id: toText(credential.rawId),
                clientDataJSON: toText(credential.response.clientDataJSON),
                authenticatorData: toText(credential.response.authenticatorData),
                signature: toText(credential.response.signature),
                remember: document.querySelector('input[name="remember"]')?.checked ?? false,
            });
            window.location.assign(result.redirect);
        } catch (error) {
            output.textContent = message(error);
        }
    });
}

// "Use passkey" on Trash, to confirm a permanent delete without typing the password.
document.querySelectorAll('[data-passkey-confirm]').forEach((form) => {
    const button = form.querySelector('[data-passkey-button]');
    const output = form.querySelector('[data-passkey-error]');
    if (!window.PublicKeyCredential || !button) return; // no button when this admin has no passkey
    button.hidden = false;
    button.addEventListener('click', async () => {
        output.textContent = '';
        try {
            const options = await post(form.dataset.options, {});
            options.publicKey.challenge = toBytes(options.publicKey.challenge);
            const credential = await navigator.credentials.get(options);
            const values = {
                id: toText(credential.rawId),
                clientDataJSON: toText(credential.response.clientDataJSON),
                authenticatorData: toText(credential.response.authenticatorData),
                signature: toText(credential.response.signature),
            };
            Object.entries(values).forEach(([name, value]) => (form.elements[name].value = value));
            form.submit();
        } catch (error) {
            output.textContent = message(error);
        }
    });
});

const register = document.querySelector('[data-passkey-register]');
if (register) {
    const output = register.querySelector('[data-passkey-error]');
    register.addEventListener('submit', async (event) => {
        event.preventDefault();
        output.textContent = '';
        try {
            if (!window.PublicKeyCredential) throw new Error('This browser does not support passkeys.');
            const options = await post(register.dataset.options, { current_password: register.elements.current_password.value });
            options.publicKey.challenge = toBytes(options.publicKey.challenge);
            options.publicKey.user.id = toBytes(options.publicKey.user.id);
            options.publicKey.excludeCredentials.forEach((c) => (c.id = toBytes(c.id)));
            const credential = await navigator.credentials.create(options);
            const result = await post(register.dataset.store, {
                name: register.elements.name.value,
                clientDataJSON: toText(credential.response.clientDataJSON),
                attestationObject: toText(credential.response.attestationObject),
            });
            window.location.assign(result.redirect);
        } catch (error) {
            output.textContent = message(error);
        }
    });
}
