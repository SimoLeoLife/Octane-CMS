(function () {
    function debounce(fn, wait) {
        let t;
        return function () {
            clearTimeout(t);
            const args = arguments;
            t = setTimeout(function () { fn.apply(null, args); }, wait);
        };
    }

    const input = document.getElementById('username-input');
    const avatar = document.getElementById('user-avatar');
    if (input && avatar) {
        const fallback = avatar.getAttribute('src');
        const updateAvatar = debounce(async function () {
            const username = input.value.trim();
            if (!username) {
                avatar.src = fallback;
                return;
            }
            try {
                const response = await fetch('/api/user/' + encodeURIComponent(username));
                if (!response.ok) return;
                const data = await response.json();
                if (!data || !data.data || !data.data.look) {
                    avatar.src = fallback;
                    return;
                }
                avatar.src = (window.HUBBO_AVATAR_IMAGER || '') + '/' + data.data.look + '&direction=4&action=wav&head_direction=3';
            } catch (e) {}
        }, 220);
        input.addEventListener('keyup', updateAvatar);
        input.addEventListener('change', updateAvatar);
    }
})();
