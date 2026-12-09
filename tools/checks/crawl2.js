const {start,as,B}=require('./bladem');
const audit=()=>{const lum=c=>{const v=c.map(x=>{x/=255;return x<=.03928?x/12.92:((x+.055)/1.055)**2.4});return .2126*v[0]+.7152*v[1]+.0722*v[2]};
 const rgb=s=>{const m=s.match(/[\d.]+/g).map(Number);return m};const bg=e=>{while(e){const c=rgb(getComputedStyle(e).backgroundColor);if(c.length<4||c[3]>0)return c;e=e.parentElement}return[255,255,255]};
 const low=new Set();const w=document.createTreeWalker(document.body,4);while(w.nextNode()){const e=w.currentNode.parentElement;if(!w.currentNode.data.trim()||!e.offsetParent||e.closest('.visually-hidden,.visually-hidden-focusable,script,style'))continue;const a=lum(rgb(getComputedStyle(e).color).slice(0,3)),b=lum(bg(e).slice(0,3));const r=(Math.max(a,b)+.05)/(Math.min(a,b)+.05);if(r<4.5)low.add(r.toFixed(2)+' '+e.className+' '+w.currentNode.data.trim().slice(0,30))}
 const ids=[...document.querySelectorAll('[id]')].map(e=>e.id);
 return{sw:document.documentElement.scrollWidth,cw:document.documentElement.clientWidth,low:[...low],dup:ids.filter((x,i)=>ids.indexOf(x)!==i),h1:document.querySelectorAll('h1').length,
 nolabel:[...document.querySelectorAll('input:not([type=hidden]),select,textarea')].filter(e=>!e.labels.length&&!e.ariaLabel).map(e=>e.name),noname:[...document.querySelectorAll('a,button')].filter(e=>!e.textContent.trim()&&!e.ariaLabel&&e.id!=='x'&&!e.closest('dialog')).length,
 links:[...document.querySelectorAll('a[href]')].map(a=>a.href)}};
(async()=>{const b=await start();let n=0;const found=new Set();
for(const w of [1280,768,390])for(const who of ['admin','officer','management','f.ali','a.salem']){
 const g=await as(b,who,w,900);const todo=[g.url().replace(B,'')],seen=new Set();
 while(todo.length){const u=todo.shift();const key=u.replace(/\d+/g,'#').replace(/\?.*/,'');if(seen.has(key))continue;seen.add(key);
  const r=await g.open(u);n++;if(r.status()>=400)found.add(`STATUS ${r.status()} ${who} ${u}`);const i=await g.evaluate(audit);
  if(i.sw>i.cw)found.add(`WIDE ${who} ${w} ${key} ${i.sw}`);for(const k of ['low','dup','nolabel'])if(i[k].length)found.add(`${k} ${key} ${i[k]}`);if(i.noname)found.add(`noname ${key}`);if(i.h1!==1)found.add(`h1 ${key}`);
  if(w===1280)await g.shot(who+'-'+(key.replace(/[^a-zA-Z#]+/g,'_').replace(/#/g,'N')||'home'));
  for(const l of i.links)if(l.startsWith(B)&&!/csv|print|photo/.test(l))todo.push(l.replace(B,'').replace(/#.*/,''));}
 g.errs.forEach(e=>found.add(e));}
console.log([...found].join('\n')||'nothing found');console.log(n,'pages');await b.close()})()
