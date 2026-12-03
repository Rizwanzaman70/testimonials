(() => {
    const script = document.currentScript;
    const id = script?.dataset.widgetId;
    if (!script || !id || !/^[0-9A-HJKMNP-TV-Z]{26}$/i.test(id)) return;
    const url = new URL('./widget/' + encodeURIComponent(id), script.src);
    const frame = document.createElement('iframe');
    frame.src = url.href;
    frame.title = 'Customer testimonials';
    frame.loading = 'lazy';
    frame.referrerPolicy = 'strict-origin-when-cross-origin';
    frame.setAttribute('sandbox', 'allow-scripts allow-same-origin');
    frame.style.cssText = 'display:block;width:100%;height:420px;border:0;';
    const resize = (event) => {
        if (!frame.isConnected) {
            window.removeEventListener('message', resize);
            return;
        }
        if (event.origin !== url.origin || event.source !== frame.contentWindow)
            return;
        if (event.data?.type !== 'testimonials:resize') return;
        const height = event.data.height;
        if (typeof height === 'number' && Number.isFinite(height)) {
            frame.style.height =
                Math.max(100, Math.min(12000, Math.ceil(height))) + 'px';
        }
    };
    window.addEventListener('message', resize);
    script.after(frame);
})();
