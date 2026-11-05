(() => {
    'use strict';
    const show=modal=>window.bootstrap.Modal.getOrCreateInstance(modal).show();
    const initial=document.getElementById('onlineOrderModal');
    if(initial && window.bootstrap?.Modal)show(initial);
    document.addEventListener('click',async event=>{
        const link=event.target.closest('a.order-tile');
        if(!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || !window.bootstrap?.Modal)return;
        event.preventDefault();if(link.getAttribute('aria-busy')==='true')return;
        link.setAttribute('aria-busy','true');
        try{
            const response=await fetch(link.href,{credentials:'same-origin',cache:'no-store',headers:{Accept:'text/html'}});
            if(!response.ok)throw new Error('Order unavailable');
            const page=new DOMParser().parseFromString(await response.text(),'text/html');
            const modal=page.getElementById('onlineOrderModal');if(!modal)throw new Error('Order unavailable');
            const old=document.getElementById('onlineOrderModal');
            if(old){window.bootstrap.Modal.getInstance(old)?.dispose();old.remove();}
            const next=document.importNode(modal,true);document.body.append(next);
            next.addEventListener('hidden.bs.modal',()=>link.focus(),{once:true});show(next);
        }catch(error){window.location.assign(link.href);}
        finally{link.removeAttribute('aria-busy');}
    });
})();
