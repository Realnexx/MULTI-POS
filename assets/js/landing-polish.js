(() => {
 'use strict';
 const faqs=[...document.querySelectorAll('.lp-faq details')];
 faqs.forEach(item=>item.addEventListener('toggle',()=>{if(item.open)faqs.forEach(other=>{if(other!==item)other.open=false;});}));
 const reduced=matchMedia('(prefers-reduced-motion: reduce)');
 const revealTargets=[
  ['.lp-bento-section>h2','fade-up'],['.lp-bento article','fade-up'],
  ['.lp-branches .lp-section-copy','fade-up'],['.lp-network','fade-up'],
  ['.lp-faq>h2','fade-up'],['.lp-faq-panels','fade-up']
 ];
 if(window.AOS && !reduced.matches){
  revealTargets.forEach(([selector,effect])=>document.querySelectorAll(selector).forEach((node,i)=>{
   node.dataset.aos=effect;node.dataset.aosDuration='700';node.dataset.aosDelay=String(Math.min(i*90,180));
  }));
  document.body.classList.add('motion-ready');
  AOS.init({once:true,offset:55,duration:700,easing:'ease-out-cubic',disable:()=>reduced.matches});
  document.addEventListener('focusin',event=>event.target.closest('[data-aos]')?.classList.add('motion-focused'));
  reduced.addEventListener('change',()=>{if(reduced.matches)document.querySelectorAll('.lp [data-aos]').forEach(node=>{node.removeAttribute('data-aos');node.classList.add('aos-animate');});});
 }
 const stage=document.querySelector('.lp-stories-stage');
 const stories=[...document.querySelectorAll('.lp-story')];
 if(!stage||!window.gsap||!window.ScrollTrigger)return;
 gsap.registerPlugin(ScrollTrigger);
 const media=gsap.matchMedia();
 media.add('(prefers-reduced-motion: no-preference)',()=>{
  const hero=gsap.timeline({defaults:{ease:'power3.out',duration:.85}});
  hero.from('.lp-hero h1',{y:28,opacity:.45,clearProps:'all'})
   .from('.lp-hero-copy>p, .lp-actions, .lp-hero-facts',{y:16,opacity:.3,stagger:.1,clearProps:'all'},'-.55')
   .from('.lp-demo',{y:28,opacity:.5,clearProps:'all'},'-.7');
  gsap.from('.lp-stories-stage>div:first-child',{y:26,opacity:.35,duration:.9,ease:'power3.out',clearProps:'all',scrollTrigger:{trigger:'.lp-stories',start:'top 80%',once:true}});
  gsap.from('.lp-cta h2, .lp-cta .shell>div',{y:35,opacity:.25,stagger:.16,duration:1,ease:'power3.out',clearProps:'all',scrollTrigger:{trigger:'.lp-cta',start:'top 82%',once:true}});
 });
 media.add('(min-width: 1025px) and (prefers-reduced-motion: no-preference)',()=>{
  stage.classList.add('is-pinned');
  gsap.set(stories.slice(1),{autoAlpha:0});
  const timeline=gsap.timeline({scrollTrigger:{trigger:stage,start:'top top',end:()=>'+='+innerHeight*1.8,pin:true,scrub:.5,anticipatePin:1,invalidateOnRefresh:true}});
  stories.slice(1).forEach((story,index)=>timeline.to(stories[index],{autoAlpha:0,y:-16,duration:.3}).fromTo(story,{autoAlpha:0,y:20},{autoAlpha:1,y:0,duration:.45}).to('.lp-story-progress span',{width:((index+2)/stories.length*100)+'%',duration:.45},'<').to({},{duration:.35}));
  return ()=>{stage.classList.remove('is-pinned');gsap.set(stories,{clearProps:'all'});};
 });
 window.addEventListener('load',()=>{ScrollTrigger.refresh();window.AOS?.refresh();},{once:true});
 document.fonts?.ready.then(()=>ScrollTrigger.refresh());
})();
