const one = selector => document.querySelector(selector);
const all = selector => document.querySelectorAll(selector);
const toggle = one('.burger');
function menu(open) {
    one('nav')?.classList.toggle('open', open);
    toggle?.setAttribute('aria-expanded', String(open));
}
document.addEventListener('click', event => {
    menu(toggle?.contains(event.target) && !one('nav').classList.contains('open'));
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') menu(false);
});
for (const link of all('[data-search]')) link.onclick = event => {
    event.preventDefault();
    one('#search').showModal();
};
for (const button of all('[data-dialog]')) button.onclick = () => document.getElementById(button.dataset.dialog).showModal();
function showShelfItem() {
    if (document.body.dataset.page !== 'now' || !/^#shelf[0-3]$/.test(location.hash)) return;
    const item = document.getElementById(location.hash.slice(1));
    if (item && !item.open) {
        one('#shelf').scrollIntoView({block:'center',behavior:'instant'});
        item.showModal();
        item.addEventListener('close', () => history.replaceState(null, '', location.pathname + location.search), {once:true});
    }
}
window.addEventListener('hashchange',showShelfItem);
showShelfItem();
for (const button of all('[data-hot]')) button.onclick = () => {
    all('[data-hot]').forEach(b => b.setAttribute('aria-pressed', String(b === button)));
    all('[data-story]').forEach(story => story.hidden = story.dataset.story !== button.dataset.hot);
};
const notes = all('[data-note]');
let index = 0;
for (const button of all('[data-step]')) button.onclick = () => {
    index = (index + Number(button.dataset.step) + notes.length) % notes.length;
    notes.forEach((note, i) => note.hidden = index !== i);
    one('#count').textContent = [index + 1, notes.length].map(n => String(n).padStart(2, '0')).join(' / ');
};
one('#night')?.addEventListener('click', function () {
    this.textContent = one('footer').classList.toggle('night') ? this.dataset.day : this.dataset.night;
});
one('.secret')?.addEventListener('click', () => one('#ticket').showModal());
function initSectionTransitions() {
    if (document.body.dataset.page !== 'home') return;
    const body = document.body;
    const style = body.dataset.transition;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const button = one('.pause');
    const parts = [...all('main > section, body > footer')];
    const shown = new Set();
    const running = new Map();
    let frame = 0;
    let paused = body.classList.contains('still') || reduced.matches;

    // Each section owns its animations, including temporary pixel particles.
    function cancel(part) {
        const group = running.get(part);
        if (!group) return;
        group.forEach(motion => motion.cancel());
        running.delete(part);
    }

    function play(part, node, frames, duration, delay = 0, easing = 'cubic-bezier(.2,.76,.22,1)') {
        if (!node) return;
        const motion = node.animate(frames, {duration, delay, easing, fill:'backwards'});
        if (!running.has(part)) running.set(part, new Set());
        const group = running.get(part);
        group.add(motion);
        motion.onfinish = motion.oncancel = () => {
            group.delete(motion);
            if (!group.size && running.get(part) === group) running.delete(part);
            if (node.classList.contains('rush-pixel')) node.remove();
        };
    }

    function burst(part, anchor, delay) {
        if (!anchor) return;
        const box = anchor.getBoundingClientRect();
        const colors = ['#ff602a','#ffce00','#1745ff','#03bf8b','#fc62a9'];
        const radius = Math.min(128, innerWidth * .19);
        for (let i=0; i<12; i++) {
            const pixel = document.createElement('i');
            pixel.className = 'rush-pixel';
            pixel.setAttribute('aria-hidden','true');
            pixel.style.left = (box.left + scrollX + box.width / 2) + 'px';
            pixel.style.top = (box.top + scrollY + box.height / 2) + 'px';
            pixel.style.backgroundColor = colors[i % colors.length];
            document.body.append(pixel);
            const angle = i * Math.PI / 6;
            const distance = radius * (i % 2 ? .7 : 1);
            const origin = box.left + box.width / 2;
            const x = Math.max(12-origin, Math.min(innerWidth-origin-18, Math.round(Math.cos(angle) * distance)));
            const y = Math.round(Math.sin(angle) * distance);
            play(part, pixel, [
                {transform:'scale(0)',opacity:0},
                {transform:'translate('+x*.6+'px,'+y*.6+'px) rotate(90deg)',opacity:1,offset:.32},
                {transform:'translate('+x+'px,'+(y+18)+'px) rotate(190deg) scale(.25)',opacity:0}
            ], 670, delay, 'ease-out');
        }
    }

    function rush(part, direction) {
        const find = selector => part.querySelector(selector);
        const compact = innerWidth < 761;
        const travel = compact ? 55 : 110;
        const stagger = (selector, transform, gap = 75, delay = 0) => {
            part.querySelectorAll(selector).forEach((node, i) => {
                const side = i % 2 ? 1 : -1;
                play(part,node,[
                    {opacity:0, transform:transform(i,side)},
                    {opacity:1, transform:'translateY('+(-7*direction)+'px) scale(1.025) rotate('+(-side*1.5)+'deg)',offset:.68},
                    {opacity:1, transform:'none'}
                ], 850, delay + Math.min(i,5) * gap, 'cubic-bezier(.28,.62,.25,1)');
            });
        };
        const lift = () => 'translateY('+direction*travel+'px) scale(.8)';
        const fly = (_,side) => 'translate('+side*travel+'px,'+direction*travel+'px) rotate('+side*24+'deg) scale(.48)';
        const unfold = () => 'perspective(800px) rotateX('+direction*75+'deg) translateY('+direction*travel+'px)';
        switch (part.id) {
            case 'hero':
                stagger('h1, p, .actions',unfold,100);
                stagger('.objects a:not(.still)',(_,side) => 'translateY('+travel+'px) rotate('+side*145+'deg) scale(.1)',65,120);
                burst(part, find('h1 b'), 290);
                break;
            case 'feature':
                play(part,part,[
                    {clipPath:'inset(35% 46% round 60px)'},
                    {clipPath:'inset(0% 0% round 0px)'}
                ], 840);
                play(part,find('.scene'),[{transform:'scale(1.48) rotate(-7deg)'},{transform:'none'}],1100);
                stagger('.copy > *',lift,75,170);
                break;
            case 'latest':
                stagger('.row',unfold);
                stagger('.card',(i,side) => 'perspective(950px) translateY('+direction*travel+'px) rotateY('+side*58+'deg) rotateZ('+side*12+'deg) scale(.7)',110,80);
                burst(part,find('.spark'),200);
                break;
            case 'interests':
                stagger('h3',lift);
                stagger('.tags a',fly,54,65);
                break;
            case 'shelf':
                stagger(':scope > div:first-child',unfold);
                stagger('.trio > div',(i,side) => 'translate('+((1.5-i)*travel)+'px,'+direction*travel+'px) rotate('+side*35+'deg) scale(.42)',85);
                break;
            case 'notes':
                play(part,part,[{clipPath:'polygon(0 0,0 0,0 100%,0 100%)'},{clipPath:'polygon(0 0,120% 0,100% 100%,0 100%)'}],810);
                stagger('.eyebrow, [aria-live], .row',unfold,90,135);
                break;
            case 'academic':
                stagger('.byline',lift);
                stagger('.network',fly,80);
                break;
            case 'research':
                stagger(':scope > div:first-child',lift);
                stagger('.topic',(_,side)=>'translateX('+side*travel+'px) rotate('+side*4+'deg)',90);
                break;
            case 'desk':
                stagger('.room',()=> 'perspective(1000px) rotateY(-50deg) rotateX(20deg) scale(.44)');
                stagger('.hot',fly,65,330);
                stagger(':scope > div:last-child > *',lift,65,100);
                burst(part,find('.hot'),430);
                break;
            default:
                stagger('.sky h2, .filters',unfold,85);
                play(part,find('.sky'),[{backgroundPositionY:'calc(100% + 130px)'},{backgroundPositionY:'100%'}],1150);
        }
    }

    function reveal(part, direction) {
        if (!part.animate) return;
        if (style === 'rush') {
            rush(part, direction);
            return;
        }
        const offset = style === 'rise' ? direction * 38 : 0;
        play(part,part,[
            {opacity:0.08, transform:'translateY('+offset+'px)'},
            {opacity:1, transform:'translateY(0)'}
        ],820,0,'cubic-bezier(.22,.55,.25,1)');
    }

    function update() {
        frame = 0;
        if (paused || style === 'off') return;
        const height = window.innerHeight;
        for (const part of parts) {
            // Measure the untransformed position even during a slide.
            const rect = part.getBoundingClientRect();
            const css = getComputedStyle(part);
            const shift = style === 'rise' && running.has(part) && css.transform !== 'none'
                ? new DOMMatrixReadOnly(css.transform).m42 : 0;
            const top = rect.top - shift + parseFloat(css.paddingTop);
            const bottom = rect.bottom - shift - parseFloat(css.paddingBottom);
            if (bottom <= 0 || top >= height) {
                shown.delete(part);
                cancel(part);
                continue;
            }
            if (shown.has(part)) continue;
            const visible = Math.min(height, bottom) - Math.max(0, top);
            const threshold = style === 'rush'
                ? Math.min(105, height * .16, (bottom - top) * .24)
                : Math.min(145, height * .22, (bottom - top) * .32);
            if (visible < threshold) continue;
            shown.add(part);
            reveal(part, top < 0 ? -1 : 1);
        }
    }
    function schedule() {
        if (!paused && style !== 'off' && !frame) frame = requestAnimationFrame(update);
    }
    function sync() {
        body.classList.toggle('still', paused);
        body.classList.toggle('motion-opt-in', !paused && reduced.matches);
        if (button) button.textContent = paused ? button.dataset.start : button.dataset.stop;
        for (const part of running.keys()) cancel(part);
        running.clear();
        shown.clear();
        schedule();
    }
    button?.addEventListener('click', () => { paused = !paused; sync(); });
    reduced.addEventListener('change', () => {
        paused = reduced.matches || (!button && body.classList.contains('still'));
        sync();
    });
    window.addEventListener('scroll', schedule, {passive:true});
    window.addEventListener('resize', schedule);
    window.addEventListener('pageshow', schedule);
    window.addEventListener('load', schedule);
    sync();
}
initSectionTransitions();
