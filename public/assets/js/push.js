/* Notifications push (Firebase Cloud Messaging) : abonnement de cet appareil pour le compte connecté.
   Configuration PUBLIQUE fournie par la page (#taysir-push-config) ; le service worker est public/sw-push.js.
   Rien n'est demandé sans un geste de la personne : la permission ne s'ouvre qu'au clic sur « Activer ». */
const FIREBASE = 'https://www.gstatic.com/firebasejs/13.4.0';
const element = document.getElementById('taysir-push-config');
const config = element ? JSON.parse(element.textContent) : null;
const box = document.querySelector('[data-push-device]');
const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window && window.isSecureContext;
const status = box?.querySelector('[data-push-status]');
const enable = box?.querySelector('[data-push-enable]');
const disable = box?.querySelector('[data-push-disable]');
const STORE = 'taysir-push-token';

const say = (text) => { if (status) status.textContent = text; };
const show = (on) => {
    if (enable) enable.hidden = on;
    if (disable) disable.hidden = !on;
};
const post = async (url, fields) => {
    const body = new FormData();
    Object.entries({ ...fields, _csrf: config.csrf }).forEach(([key, value]) => body.append(key, value));
    const response = await fetch(url, { method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'application/json' } });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || data.ok === false) throw new Error(data.message || 'Enregistrement refusé.');
    return data;
};

let messagingPromise;
const messaging = () => {
    messagingPromise ??= (async () => {
        const [{ initializeApp }, fcm] = await Promise.all([import(`${FIREBASE}/firebase-app.js`), import(`${FIREBASE}/firebase-messaging.js`)]);
        const app = initializeApp(config.firebase);
        const registration = await navigator.serviceWorker.register(config.serviceWorker, { scope: '/' });
        await navigator.serviceWorker.ready;
        return { fcm, instance: fcm.getMessaging(app), registration };
    })();
    return messagingPromise;
};

const subscribe = async () => {
    const { fcm, instance, registration } = await messaging();
    const token = await fcm.getToken(instance, { vapidKey: config.vapidKey, serviceWorkerRegistration: registration });
    if (!token) throw new Error('Aucun jeton reçu.');
    await post(config.register, { token });
    try { localStorage.setItem(STORE, token); } catch { /* stockage indisponible : sans conséquence */ }
    return token;
};

if (config && box) {
    if (!supported) {
        say('Ce navigateur ne permet pas les notifications push. Vous les retrouvez ici et par e-mail. Sur iPhone, ajoutez d’abord le site à l’écran d’accueil.');
        if (enable) enable.hidden = true;
    } else if (Notification.permission === 'denied') {
        say('Les notifications sont bloquées pour ce site dans votre navigateur. Autorisez-les dans les réglages du navigateur, puis revenez ici.');
        if (enable) enable.hidden = true;
    } else if (Notification.permission === 'granted') {
        // Déjà autorisé : le jeton est rafraîchi silencieusement (il peut changer)
        subscribe().then(() => { show(true); say('Les notifications sont activées sur cet appareil.'); }).catch(() => show(false));
    }
    enable?.addEventListener('click', async () => {
        enable.disabled = true;
        say('Autorisez les notifications dans la fenêtre du navigateur…');
        try {
            if ((await Notification.requestPermission()) !== 'granted') {
                say('Notifications non autorisées. Vous pourrez les activer plus tard.');
                return;
            }
            await subscribe();
            show(true);
            say('Les notifications sont activées sur cet appareil.');
        } catch (error) {
            say('Activation impossible : ' + error.message);
        } finally {
            enable.disabled = false;
        }
    });
    disable?.addEventListener('click', async () => {
        disable.disabled = true;
        try {
            const { fcm, instance } = await messaging();
            let token = null;
            try { token = localStorage.getItem(STORE); } catch { /* ignoré */ }
            if (token) await post(config.unregister, { token });
            await fcm.deleteToken(instance).catch(() => {});
            try { localStorage.removeItem(STORE); } catch { /* ignoré */ }
            show(false);
            say('Notifications désactivées sur cet appareil.');
        } catch (error) {
            say('Désactivation impossible : ' + error.message);
        } finally {
            disable.disabled = false;
        }
    });
} else if (config && supported && Notification.permission === 'granted') {
    // Ailleurs dans l'espace : le jeton reste à jour sans rien afficher
    subscribe().catch(() => {});
}
