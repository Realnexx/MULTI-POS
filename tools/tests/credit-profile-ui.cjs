const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const controls=new Map();
function control(name){if(!controls.has(name)){
    const attrs={},parent={error:null,querySelector(){return this.error;},append(box){this.error=box;}};
    controls.set(name,{id:name,value:'',dataset:{},parentElement:parent,classList:{toggle(){}},addEventListener(type,cb){this[type]=cb;},setCustomValidity(message){this.error=message;},setAttribute(k,v){attrs[k]=v;},getAttribute(k){return attrs[k]||null;},removeAttribute(k){delete attrs[k];},focus(){this.focused=true;}});
}return controls.get(name);}
const form={elements:{namedItem:control},addEventListener(type,cb){this[type]=cb;},querySelector(){return [...controls.values()].find(c=>c.error)||null;}};
vm.runInNewContext(fs.readFileSync('assets/js/credit-profile.js','utf8'),{document:{getElementById:()=>({querySelector:()=>form}),createElement:()=>({dataset:{}})}});
control('firstname').value='Joana';control('middlename').value='Dela';control('lastname').value='Golosino';control('suffix').value='Jr.';control('email').value=' joana@example.com ';control('firstname').input();
assert.equal(control('name').value,'Joana Dela Golosino Jr.');
control('phone').value='0916106+1525';control('phone').blur();assert.match(control('phone').error,/plus sign/);
let prevented=false;form.submit({preventDefault(){prevented=true;},stopImmediatePropagation(){}});assert.equal(prevented,true,'invalid phone must stop submission even when email is valid');
control('phone').value='+63 916 106 1525';control('phone').blur();assert.equal(control('phone').value,'09161061525');assert.equal(control('phone').error,'');
control('email').value='bad-address';control('email').blur();assert.match(control('email').error,/valid email/);
control('email').value='';control('phone').value='';control('email').input();assert.match(control('email').error,/Provide/);assert.match(control('phone').error,/Provide/);
control('phone').value='09161061525';control('phone').input();assert.equal(control('email').error,'');assert.equal(control('phone').error,'');
console.log('PASS: profile UI assembles the full name, rejects internal plus signs and invalid email, and requires at least one contact method.');
