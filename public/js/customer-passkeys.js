document.querySelectorAll('[data-passkey]').forEach((button) => {
    const kind = button.dataset.passkey;
    const status = document.querySelector('[data-passkey-status]');
    const parser = kind === 'create' ? 'parseCreationOptionsFromJSON' : 'parseRequestOptionsFromJSON';

    const message = (text) => {
        status.textContent = text;
        status.hidden = !text;
    };

    if (!window.isSecureContext || !window.PublicKeyCredential || !navigator.credentials?.[kind]) {
        button.hidden = false;
        button.disabled = true;
        message('Passkeys require a supported browser and a secure connection (HTTPS).');
        return;
    }

    const decode = (value) => {
        const padded = String(value || '').replace(/-/g, '+').replace(/_/g, '/').padEnd(Math.ceil(String(value || '').length / 4) * 4, '=');
        const binary = atob(padded);
        return Uint8Array.from(binary, (character) => character.charCodeAt(0));
    };
    const encode = (value) => {
        const bytes = new Uint8Array(value);
        let binary = '';
        for (let offset = 0; offset < bytes.length; offset += 0x8000) {
            binary += String.fromCharCode(...bytes.subarray(offset, offset + 0x8000));
        }
        return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
    };
    const prepareOptions = (options) => {
        if (typeof PublicKeyCredential[parser] === 'function') return PublicKeyCredential[parser](options);
        const prepared = { ...options, challenge: decode(options.challenge) };
        if (options.user?.id) prepared.user = { ...options.user, id: decode(options.user.id) };
        if (options.allowCredentials) prepared.allowCredentials = options.allowCredentials.map((item) => ({ ...item, id: decode(item.id) }));
        if (options.excludeCredentials) prepared.excludeCredentials = options.excludeCredentials.map((item) => ({ ...item, id: decode(item.id) }));
        return prepared;
    };
    const serializeCredential = (credential) => {
        if (typeof credential.toJSON === 'function') return credential.toJSON();
        const response = credential.response;
        const result = {
            id: credential.id,
            rawId: encode(credential.rawId),
            type: credential.type,
            response: { clientDataJSON: encode(response.clientDataJSON) },
            authenticatorAttachment: credential.authenticatorAttachment || null,
            clientExtensionResults: credential.getClientExtensionResults?.() || {},
        };
        if (kind === 'create') {
            result.response.attestationObject = encode(response.attestationObject);
            result.response.transports = response.getTransports?.() || [];
        } else {
            result.response.authenticatorData = encode(response.authenticatorData);
            result.response.signature = encode(response.signature);
            result.response.userHandle = response.userHandle ? encode(response.userHandle) : null;
        }
        return result;
    };

    const post = async (url, data) => {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': button.dataset.csrf },
            body: JSON.stringify(data),
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'The passkey request failed. Try again.');
        return result;
    };

    button.hidden = false;
    button.addEventListener('click', async () => {
        const name = document.getElementById('customer-passkey-name')?.value.trim();
        if (kind === 'create' && !name) {
            message('Enter a name for this passkey.');
            return;
        }
        button.disabled = true;
        message('');
        try {
            const options = await post(button.dataset.options, {});
            const credential = await navigator.credentials[kind]({ publicKey: prepareOptions(options) });
            if (!credential) throw new Error('No passkey was selected.');
            const result = await post(button.dataset.submit, { credential: JSON.stringify(serializeCredential(credential)), name });
            window.location.assign(result.redirect);
        } catch (error) {
            message(error.name === 'NotAllowedError' ? 'Passkey request canceled or timed out.' : error.message);
        } finally {
            button.disabled = false;
        }
    });
});
