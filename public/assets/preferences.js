'use strict';
window.VizoPreferences=(()=>{
 const key='vizo.preferences.v1';let p={theme:'light',large:false,reduced:false};
 try{const saved=JSON.parse(localStorage.getItem(key)||'null');if(saved)p={...p,...saved};}catch{}
 const media=matchMedia('(prefers-color-scheme: dark)');
 function apply(){document.documentElement.dataset.theme=p.theme==='system'?(media.matches?'dark':'light'):p.theme;document.documentElement.dataset.large=String(!!p.large);document.documentElement.dataset.reduced=String(!!p.reduced);document.documentElement.style.colorScheme=document.documentElement.dataset.theme;}
 function update(values){p={...p,...values};apply();try{localStorage.setItem(key,JSON.stringify(p));}catch{}window.dispatchEvent(new Event('vizo-theme'));}
 media.addEventListener('change',apply);apply();return {get:()=>({...p}),update};
})();
