(() => {
    'use strict';
    const tabs=document.getElementById('creditPageTabs');if(!tabs)return;
    tabs.addEventListener('shown.bs.tab',event=>{
        const key=event.target.dataset.creditTab;if(!key)return;
        const url=new URL(window.location.href);url.searchParams.set('tab',key);
        window.history.replaceState(null,'',url);
    });
    // Keyboard access is also available when a Bootstrap tab handler is unavailable.
    tabs.addEventListener('keydown',event=>{
        if(window.bootstrap?.Tab)return;
        if(!['ArrowLeft','ArrowRight','Home','End'].includes(event.key))return;
        const buttons=[...tabs.querySelectorAll('[role="tab"]')];const current=buttons.indexOf(document.activeElement);if(current<0)return;
        event.preventDefault();const index=event.key==='Home'?0:event.key==='End'?buttons.length-1:(current+(event.key==='ArrowRight'?1:-1)+buttons.length)%buttons.length;
        if(window.bootstrap?.Tab)bootstrap.Tab.getOrCreateInstance(buttons[index]).show();else buttons[index].click();buttons[index].focus();
    });
})();
