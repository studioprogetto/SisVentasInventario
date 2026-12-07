// Run after EXPORT_RESPONSIVE_FIXTURES=1 php artisan test --filter=ResponsiveFixturesTest.
// Uses isolated rendered test fixtures; never sends writes to the business database.
const { chromium }=require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const fs=require('node:fs'),path=require('node:path'),http=require('node:http');
const root=path.resolve(__dirname,'..'), fixtures=path.join(root,'storage/app/qa/business');
const mime={'.css':'text/css','.js':'text/javascript','.png':'image/png','.svg':'image/svg+xml','.woff2':'font/woff2','.html':'text/html','.json':'application/json'};
let origin;
const server=http.createServer((req,res)=>{
  const name=decodeURIComponent(new URL(req.url,'http://localhost').pathname);
  if(req.method!=='GET'){res.writeHead(405);res.end('Read-only QA');return;}
  let file=name.startsWith('/qa/') ? path.join(fixtures,path.basename(name)) : path.join(root,'public',name);
  if(name==='/pos/items')file=path.join(fixtures,'pos-items.json');
  if(name==='/brand/logo'||/\/imagen|\/foto/.test(name))file=path.join(root,'public/img/logo.png');
  if(!file.startsWith(root+path.sep)){res.writeHead(403);res.end();return;}
  if(!fs.existsSync(file) || fs.statSync(file).isDirectory()){
    const candidate=path.join(fixtures,name.slice(1).replaceAll('/','_')+'.html');
    if(fs.existsSync(candidate))file=candidate;else {res.writeHead(404);res.end();return;}
  }
  const ext=path.extname(file);let data=fs.readFileSync(file);
  if(['.html','.json'].includes(ext))data=data.toString().replaceAll('http://localhost',origin);
  res.writeHead(200,{'Content-Type':mime[ext]||'application/octet-stream'});res.end(data);
});
(async()=>{
  await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));origin='http://127.0.0.1:'+server.address().port;
  const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
  const pages=JSON.parse(fs.readFileSync(path.join(fixtures,'pages.json'))).filter(file=>!process.env.QA_PAGES||process.env.QA_PAGES.split(',').includes(file));
  const results=[],errors=[],screens=[];
  try {
    for(const theme of ['light','dark']){
      const context=await browser.newContext();
      const page=await context.newPage();
      page.on('pageerror',e=>errors.push({url:page.url(),error:e.message}));
      await page.addInitScript(t=>{localStorage.setItem('theme',t);localStorage.setItem('studio-theme',t);},theme);
      for(const width of (process.env.QA_WIDTHS ? process.env.QA_WIDTHS.split(',').map(Number) : [320,360,390,480,768,1024,1366,1920])){
        await page.setViewportSize({width,height:900});
        for(const file of pages){
          await page.goto(origin+'/qa/'+file,{waitUntil:'load'});
          await page.evaluate(t=>document.documentElement.dataset.theme=t,theme);
          await page.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));
          const check=await page.evaluate(()=>{
            const visible=el=>!!el.getClientRects().length && getComputedStyle(el).visibility!=='hidden';
            const outside=[...document.querySelectorAll('#content *, .topbar *')].filter(el=>visible(el) && !el.closest('dialog:not([open])') && !el.closest('[hidden]')).filter(el=>{const r=el.getBoundingClientRect();return r.width>0&&(r.right>innerWidth+1||r.left< -1);}).map(el=>el.tagName+'.'+el.className).slice(0,8);
            const nav=document.querySelector('#nav-toggle');
            return {overflow:document.documentElement.scrollWidth>innerWidth+1,outside,menuVisible:!!nav&&visible(nav),accordions:document.querySelectorAll('.record-toggle').length};
          });
          const accordion=page.locator('.record-toggle').first();
          let accordionWorks=null;
          if(await accordion.count() && await accordion.isVisible()){await accordion.click();accordionWorks=await accordion.getAttribute('aria-expanded')==='true';await accordion.click();}
          const menu=page.locator('#nav-toggle');await menu.click();const menuWorks=await menu.getAttribute('aria-expanded')==='true';if(width<1024)await page.keyboard.press('Escape');else await menu.click();
          const triggers=page.locator('[data-open-create], [data-open-product-modal]'); const trigger=process.env.QA_EDIT ? page.locator('[data-open-product-modal^="product-modal-"]').first() : triggers.first();
          let modal=null;
          if(await trigger.count() && await trigger.isVisible()){
            await trigger.click();
            modal=await page.evaluate(()=>{const d=document.querySelector('dialog[open]');if(!d)return {opened:false};const r=d.getBoundingClientRect();return {opened:true,fits:r.left>=0&&r.right<=innerWidth+1&&r.height<=innerHeight*.91,overflow:d.scrollWidth>d.clientWidth+1};});
            await page.evaluate(()=>Promise.all(document.querySelector('dialog[open]').getAnimations({subtree:true}).filter(a=>a.effect?.getTiming().iterations!==Infinity).map(a=>a.finished.catch(()=>{}))));
            if (process.env.QA_CAPTURE_MODALS) {
              await page.screenshot({path:path.join(fixtures,`modal-${file}-${theme}-${width}.png`)});
              const narrow = await page.locator('dialog[open] input:not([type=hidden]):not([type=checkbox]):not([type=radio]), dialog[open] select, dialog[open] textarea').evaluateAll(nodes=>nodes.filter(n=>n.getClientRects().length && n.getBoundingClientRect().width<140).map(n=>n.name));
              if(narrow.length)errors.push({file,theme,width,error:'Narrow modal fields: '+narrow.join(', ')});
            }
            await page.keyboard.press('Escape');
          }
          if(process.env.QA_CAPTURE_MODALS && width===1366)await page.screenshot({path:path.join(fixtures,`table-${file}-${theme}.png`),fullPage:true});
          results.push({file,theme,width,...check,modal,accordionWorks,menuWorks});
          if([390,1366].includes(width)&&['home.html','compra_1.html','gastos.html','producto.html'].includes(file)){
            await page.evaluate(()=>{if(window.Chart)Object.values(Chart.instances).forEach(chart=>{chart.stop();chart.options.animation=false;chart.update('none');});});const output=path.join(fixtures,`${file}-${theme}-${width}.png`);await page.screenshot({path:output,fullPage:true});screens.push(output);
          }
        }
        console.log(`${theme} ${width}: ${pages.length} páginas revisadas`);
      }
      await context.close();
    }
  }finally{await browser.close();server.close();}
  const failed=results.filter(r=>r.overflow||r.outside.length||!r.menuVisible||!r.menuWorks||r.accordionWorks===false||r.modal&&(!r.modal.opened||!r.modal.fits||r.modal.overflow));
  fs.writeFileSync(path.join(fixtures,process.env.QA_PAGES ? 'responsive-results-focused.json' : 'responsive-results.json'),JSON.stringify({results,errors,screens,failed},null,2));
  console.log(JSON.stringify({checks:results.length,failed:failed.length,errors,examples:failed.slice(0,12)},null,2));
  process.exitCode=failed.length||errors.length?1:0;
})().catch(e=>{console.error(e);server.close();process.exitCode=1;});
