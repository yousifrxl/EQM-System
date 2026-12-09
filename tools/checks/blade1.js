const p=require('puppeteer-core'),fs=require('fs');
const pw=fs.readFileSync('C:/xampp/htdocs/EQM-System/.env','utf8').match(/^DEMO_PASSWORD=(.*)$/m)[1].trim().replace(/^"|"$/g,'');
const B=exports.B='http://127.0.0.1:8011/';
exports.start=()=>p.launch({executablePath:'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true,args:['--edge-skip-compat-layer-relaunch']});
exports.as=async(br,who,w=1280,h=860)=>{const c=await br.createBrowserContext(),g=await c.newPage();await g.setViewport({width:w,height:h});g.errs=[];
 g.on('pageerror',e=>g.errs.push(g.url()+' JS '+e.message));g.on('console',m=>m.type()==='error'&&g.errs.push(g.url()+' '+m.text()));g.on('dialog',d=>d.accept());
 await g.goto(B+'login',{waitUntil:'networkidle0'});await g.type('#email',who+'@mems.test');await g.type('#password',pw);
 await Promise.all([g.waitForNavigation({waitUntil:'networkidle0'}),g.click('button.main')]);
 g.open=u=>g.goto(B+u,{waitUntil:'networkidle0'});g.shot=n=>g.screenshot({path:'new/'+n+'.png',fullPage:true});return g;};
