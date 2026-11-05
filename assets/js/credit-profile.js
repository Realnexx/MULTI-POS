(() => {
    'use strict';
    const modal=document.getElementById('creditProfileModal');if(!modal)return;
    const form=modal.querySelector('form'),field=name=>form.elements.namedItem(name);
    const normalize=value=>value.trim().replace(/\s+/gu,' ');
    const names=['firstname','middlename','lastname','suffix'];
    function fullName(){field('name').value=names.map(name=>normalize(field(name).value)).filter(Boolean).join(' ');}
    function feedback(control,message,show){
        control.setCustomValidity(message);
        let box=control.parentElement.querySelector('[data-credit-error]');
        if(!box && show && message){box=document.createElement('span');box.dataset.creditError='';box.className='invalid-feedback d-block';box.id=control.id+'-validation';control.parentElement.append(box);}
        if(box){box.textContent=show?message:'';box.hidden=!show||!message;}
        control.classList.toggle('is-invalid',!!message&&show);
        if(message&&show){control.setAttribute('aria-invalid','true');const ids=new Set((control.getAttribute('aria-describedby')||'').split(/\s+/).filter(Boolean));ids.add(box.id);control.setAttribute('aria-describedby',[...ids].join(' '));}
        else {control.removeAttribute('aria-invalid');if(box){const ids=(control.getAttribute('aria-describedby')||'').split(/\s+/).filter(id=>id&&id!==box.id);if(ids.length)control.setAttribute('aria-describedby',ids.join(' '));else control.removeAttribute('aria-describedby');}}
    }
    function validate(show=false){
        fullName();let valid=true;
        for(const name of ['firstname','middlename','lastname']){
            const c=field(name),value=normalize(c.value),label=name==='firstname'?'first name':name==='lastname'?'last name':'middle name';
            const error=(!value&&name!=='middlename')||(value&&(!/^[\p{L}\p{M}][\p{L}\p{M} .’'\-]*$/u.test(value)||value.length>70))?`Enter a valid ${label}.`:'';
            feedback(c,error,show||c.dataset.touched==='1');if(error)valid=false;
        }
        const fullError=field('name').value.length>150?'The combined full name must be 150 characters or fewer.':'';feedback(field('name'),fullError,show);if(fullError)valid=false;
        const email=field('email'),phone=field('phone');const address=email.value.trim();const digits=phone.value.trim().replace(/[\s()\-]/g,'');
        const missing=!address&&!digits;
        const emailError=missing?'Provide an email address or phone number.':address&&(!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(address)||address.length>254)?'Enter a valid email address, such as name@example.com.':'';
        const phoneError=missing?'Provide a phone number or email address.':digits&&!/^\+?[0-9]{7,15}$/.test(digits)?'Use 7–15 digits. A plus sign is allowed only at the start.':'';
        feedback(email,emailError,show||email.dataset.touched==='1');feedback(phone,phoneError,show||phone.dataset.touched==='1');
        return valid&&!emailError&&!phoneError;
    }
    for(const name of [...names,'email','phone']){
        const control=field(name);
        control.addEventListener('input',()=>validate(false));
        control.addEventListener('change',()=>validate(false));
        control.addEventListener('blur',()=>{
            control.dataset.touched='1';
            if(name==='phone'){
                let phone=control.value.trim().replace(/[\s()\-]/g,'');
                if(/^\+?639[0-9]{9}$/.test(phone))phone='0'+phone.replace(/^\+/,'').slice(2);
                if(/^\+?[0-9]{7,15}$/.test(phone))control.value=phone;
            }else if(name==='email')control.value=control.value.trim().toLowerCase();else control.value=normalize(control.value);
            validate(false);
        });
    }
    form.addEventListener('submit',event=>{
        if(!validate(true)){event.preventDefault();event.stopImmediatePropagation();form.querySelector('.is-invalid')?.focus();}
    },true);
    fullName();
})();
