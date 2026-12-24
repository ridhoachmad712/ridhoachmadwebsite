(() => {
    const audio = document.querySelector('#site-track');
    const play = document.querySelector('#play-track');
    const status = play.querySelector('span');
    const menu = document.querySelector('#volume-toggle');
    const volume = document.querySelector('#music-volume');
    const panel = document.querySelector('#audio-panel');
    const key = 'ridho:audio:' + audio.getAttribute('src');
    let previous = {};
    try {
        previous = JSON.parse(sessionStorage.getItem(key)) || {};
    } catch {}
    let intent = previous.intent ?? (audio.dataset.auto === '1');
    function save() {
        try {
            sessionStorage.setItem(key, JSON.stringify({
                time: audio.ended ? 0 : audio.currentTime, intent, volume: volume.value
            }));
        } catch {}
    }
    function update() {
        const playing = !audio.paused && !audio.ended;
        play.setAttribute('aria-pressed', String(playing));
        status.textContent = audio.error ? play.dataset.error : playing ? play.dataset.pause : play.dataset.play;
    }
    async function start() {
        try {
            await audio.play();
        } catch {
            update();
        }
    }
    play.onclick = () => {
        intent = audio.paused;
        if (intent) start();
        else audio.pause();
        save();
    };
    function expand(open) {
        menu.setAttribute('aria-expanded', String(open));
        panel.hidden = !open;
    }
    menu.onclick = () => expand(panel.hidden);
    document.addEventListener('click', event => {
        if (!event.target.closest('.music-dock')) expand(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !panel.hidden) {
            expand(false);
            menu.focus();
        }
    });
    volume.value = previous.volume ?? volume.value;
    audio.volume = volume.valueAsNumber / 100;
    volume.oninput = () => {
        audio.volume = volume.valueAsNumber / 100;
        save();
    };
    for (const name of ['playing','pause','ended','error']) audio.addEventListener(name, update);
    audio.addEventListener('ended', () => { intent = false; save(); });
    if (Number.isFinite(previous.time) && previous.time > 0) audio.currentTime = previous.time;
    window.addEventListener('pagehide', () => { save(); audio.pause(); });
    window.addEventListener('pageshow', event => {
        if (event.persisted) {
            try {
                const value = JSON.parse(sessionStorage.getItem(key));
                if (value) {
                    intent = value.intent;
                    audio.currentTime = value.time;
                    volume.value = value.volume;
                    audio.volume = volume.valueAsNumber / 100;
                }
            } catch {}
            if (intent) start();
        }
    });
    update();
    if (intent) start();
})();