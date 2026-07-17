(() => {
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrfToken"]')?.content || '';
    const decode = value => {
        const base64 = value.replace(/-/g, '+').replace(/_/g, '/').padEnd(Math.ceil(value.length / 4) * 4, '=');
        const binary = atob(base64);
        return Uint8Array.from(binary, character => character.charCodeAt(0));
    };
    const encode = value => {
        if (value === null || value === undefined) return null;
        const bytes = new Uint8Array(value);
        let binary = '';
        bytes.forEach(byte => { binary += String.fromCharCode(byte); });
        return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
    };
    const prepareOptions = options => {
        options.challenge = decode(options.challenge);
        if (options.user?.id) options.user.id = decode(options.user.id);
        ['allowCredentials', 'excludeCredentials'].forEach(name => {
            if (options[name]) options[name] = options[name].map(item => ({...item, id: decode(item.id)}));
        });
        return options;
    };
    const serializeCredential = credential => {
        const response = credential.response;
        const serialized = {
            id: credential.id,
            rawId: encode(credential.rawId),
            type: credential.type,
            response: {clientDataJSON: encode(response.clientDataJSON)},
        };
        if ('attestationObject' in response) {
            serialized.response.attestationObject = encode(response.attestationObject);
            serialized.response.transports = response.getTransports ? response.getTransports() : [];
        } else {
            serialized.response.authenticatorData = encode(response.authenticatorData);
            serialized.response.signature = encode(response.signature);
            serialized.response.userHandle = encode(response.userHandle);
        }
        return serialized;
    };
    const post = async (url, payload = {}) => {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken, 'Accept': 'application/json'},
            body: JSON.stringify(payload),
        });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'La demande a échoué.');
        return data;
    };
    const setMessage = (element, message, error = false) => {
        if (!element) return;
        element.textContent = message;
        element.classList.toggle('is-error', error);
        element.hidden = false;
    };

    document.querySelectorAll('[data-webauthn-register]').forEach(button => {
        button.addEventListener('click', async () => {
            const message = document.querySelector('[data-webauthn-message]');
            if (!window.PublicKeyCredential || !navigator.credentials) {
                return setMessage(message, 'Ce navigateur ne prend pas en charge les clés d’accès.', true);
            }
            button.disabled = true;
            try {
                const optionsResponse = await post(button.dataset.optionsUrl);
                const credential = await navigator.credentials.create({publicKey: prepareOptions(optionsResponse.publicKey)});
                if (!credential) throw new Error('La création de la clé a été annulée.');
                const label = document.querySelector('[data-webauthn-label]')?.value || '';
                await post(button.dataset.verifyUrl, {credential: serializeCredential(credential), label});
                window.location.reload();
            } catch (error) {
                setMessage(message, error.name === 'NotAllowedError' ? 'L’enregistrement de la clé a été annulé.' : error.message, true);
                button.disabled = false;
            }
        });
    });

    document.querySelectorAll('[data-webauthn-login]').forEach(button => {
        button.addEventListener('click', async () => {
            const message = document.querySelector('[data-webauthn-login-message]');
            if (!window.PublicKeyCredential || !navigator.credentials) {
                return setMessage(message, 'Ce navigateur ne prend pas en charge les clés d’accès.', true);
            }
            button.disabled = true;
            try {
                const optionsResponse = await post(button.dataset.optionsUrl);
                const credential = await navigator.credentials.get({publicKey: prepareOptions(optionsResponse.publicKey)});
                if (!credential) throw new Error('La connexion par clé a été annulée.');
                const result = await post(button.dataset.verifyUrl, {credential: serializeCredential(credential)});
                window.location.assign(result.redirect || '/');
            } catch (error) {
                setMessage(message, error.name === 'NotAllowedError' ? 'La connexion par clé a été annulée.' : error.message, true);
                button.disabled = false;
            }
        });
    });
})();
