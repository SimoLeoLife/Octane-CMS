(function(){
    const navbar=document.querySelector('[data-hp-navbar]');
    const toggle=document.querySelector('[data-hp-mobile-toggle]');
    const mobile=document.querySelector('[data-hp-mobile-menu]');
    const setScrolled=()=>{ if(navbar) navbar.classList.toggle('is-scrolled', window.scrollY>12); };
    setScrolled(); window.addEventListener('scroll', setScrolled, {passive:true});
    if(toggle&&mobile){ toggle.addEventListener('click',()=>mobile.classList.toggle('is-open')); }

    const bg=document.querySelector('.hp-home__background');
    window.addEventListener('mousemove',(e)=>{
        if(!bg || window.innerWidth < 980) return;
        const x=(e.clientX/window.innerWidth-.5)*10;
        const y=(e.clientY/window.innerHeight-.5)*8;
        bg.style.setProperty('transform',`scale(1.08) translate3d(${x}px,${y}px,0)`);
    },{passive:true});

    document.querySelectorAll('[data-count]').forEach((el)=>{
        const target=parseInt((el.getAttribute('data-count')||'0').replace(/\D/g,''),10)||0;
        if(target<=0) return;
        const duration=900;
        const start=performance.now();
        const format=(n)=> new Intl.NumberFormat('de-DE').format(Math.round(n));
        const tick=(now)=>{
            const progress=Math.min((now-start)/duration,1);
            const eased=1-Math.pow(1-progress,3);
            el.textContent=format(target*eased);
            if(progress<1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    });

    const avatar=document.getElementById('user-avatar');
    const usernameInput=document.getElementById('username-input');
    if(avatar&&usernameInput){
        let timeout;
        usernameInput.addEventListener('input',()=>{
            clearTimeout(timeout);
            timeout=setTimeout(async()=>{
                const username=usernameInput.value.trim();
                if(!username) return;
                try{
                    const response=await fetch(`/api/user/${encodeURIComponent(username)}`, { headers: { 'Accept': 'application/json' } });
                    if(!response.ok) return;
                    const data=await response.json();
                    if(!data?.data?.look) return;
                    const base=window.HUBBO_AVATAR_IMAGER || '';
                    avatar.src=base + '/' + data.data.look + '&direction=4&action=wav&head_direction=3';
                }catch(e){}
            },220);
        });
    }
})();

/* Habbo Prime v16 - UI Kit JS helpers */
(function(){
    function ready(fn){
        if(document.readyState !== 'loading') fn();
        else document.addEventListener('DOMContentLoaded', fn);
    }

    ready(function(){
        document.querySelectorAll('[data-hp-tabs]').forEach(function(root){
            var tabs = root.querySelectorAll('[data-hp-tab]');
            var panels = root.querySelectorAll('[data-hp-tab-panel]');
            tabs.forEach(function(tab){
                tab.addEventListener('click', function(){
                    var key = tab.getAttribute('data-hp-tab');
                    tabs.forEach(function(t){ t.classList.toggle('is-active', t === tab); });
                    panels.forEach(function(panel){
                        panel.classList.toggle('is-active', panel.getAttribute('data-hp-tab-panel') === key);
                    });
                });
            });
        });

        document.querySelectorAll('[data-hp-modal-open]').forEach(function(trigger){
            trigger.addEventListener('click', function(e){
                var target = trigger.getAttribute('data-hp-modal-open');
                var modal = document.querySelector('[data-hp-modal="' + target + '"]');
                if(modal){ e.preventDefault(); modal.classList.add('is-open'); document.body.style.overflow='hidden'; }
            });
        });

        document.querySelectorAll('[data-hp-modal-close]').forEach(function(trigger){
            trigger.addEventListener('click', function(){
                var modal = trigger.closest('.hp-ui-modal-backdrop');
                if(modal){ modal.classList.remove('is-open'); document.body.style.overflow=''; }
            });
        });

        document.querySelectorAll('.hp-ui-modal-backdrop').forEach(function(backdrop){
            backdrop.addEventListener('click', function(e){
                if(e.target === backdrop){ backdrop.classList.remove('is-open'); document.body.style.overflow=''; }
            });
        });
    });
})();
