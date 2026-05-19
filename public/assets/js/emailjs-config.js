// ===== EmailJS configuration =====
// SOSTITUISCI questi placeholder con le tue chiavi reali dal dashboard EmailJS.
// https://dashboard.emailjs.com/admin/account
window.WET_EMAILJS = {
    PUBLIC_KEY:  'YOUR_PUBLIC_KEY',
    SERVICE_ID:  'YOUR_SERVICE_ID',
    TEMPLATE_ID: 'YOUR_TEMPLATE_ID'
};

// Init SDK quando disponibile
(function initEmailJS() {
    function tryInit() {
        if (typeof window.emailjs !== 'undefined' && window.WET_EMAILJS) {
            try {
                window.emailjs.init({ publicKey: window.WET_EMAILJS.PUBLIC_KEY });
                window.WET_EMAILJS_READY = true;
            } catch (e) {
                console.warn('[EmailJS] init fallita:', e);
            }
        } else {
            setTimeout(tryInit, 100);
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', tryInit);
    } else {
        tryInit();
    }
})();
