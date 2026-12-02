(() => {
    const body = document.body;
    const url = body?.dataset?.primeAutomationPulse;
    if (!url) return;
    const pulse = () => fetch(url, {headers:{'Accept':'application/json'}, credentials:'same-origin'}).catch(() => {});
    window.setTimeout(pulse, 5000);
    window.setInterval(pulse, 60000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) pulse(); });
})();
