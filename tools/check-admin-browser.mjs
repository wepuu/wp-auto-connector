import { createRequire } from 'node:module';
import fs from 'node:fs';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
const root=fileURLToPath(new URL('../',import.meta.url));
const out=process.env.WP_AUTO_UI_SCREENSHOTS;
const {chromium}=createRequire(import.meta.url)(process.env.WP_AUTO_PLAYWRIGHT || 'playwright');
const php=s=>execFileSync('php',['-r',"define('WP_AUTO_UI_PREVIEW',true);require 'tools/check-admin-ui.php';"+s],{cwd:root,encoding:'utf8'});
const pages=JSON.parse(php("echo json_encode($pages);"));
pages.review=php("$_GET=['ref'=>'11111111-1111-4111-8111-111111111111','embedded'=>'1'];$_SERVER['REQUEST_METHOD']='GET';(new WPAuto\\Connector\\Publishing(new WPAuto\\Connector\\OAuth\\BearerRequestContext()))->login();");
const browser=await chromium.launch({chromiumSandbox:true});
try{
const p=await browser.newPage({viewport:{width:1200,height:900},serviceWorkers:'block'});
const errors=[];
p.on('pageerror',e=>errors.push(e.name));
await p.addInitScript(()=>{
  Object.defineProperty(navigator,'clipboard',{value:{writeText:async t=>{if(window.failCopy) throw new Error();window.copied=t}}});
});
await p.route('**/*',route=>{
 const u=new URL(route.request().url()),f=u.pathname.slice(1);
 if(u.origin!=='https://ui.example.test'||route.request().method()!=='GET'){errors.push('network');return route.abort()}
 if(pages[f]){
 const html=f==='review'?pages[f]:'<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{margin:0;padding-left:20px;background:#f0f0f1;font:13px/1.4 sans-serif}@media(max-width:782px){body{padding-left:10px}}</style><link rel="stylesheet" href="/connector.css"><body>'+pages[f]+'<script src="/connector.js"></script>';
 return route.fulfill({contentType:'text/html; charset=utf-8',body:html});
 }
 if(/^[A-Za-z.0-9-]+$/.test(f)&&fs.existsSync(root+'/src/Admin/assets/'+f))return route.fulfill({path:root+'/src/Admin/assets/'+f});
 return route.fulfill({status:404,body:''})
});
const go=async name=>{await p.goto('https://ui.example.test/'+name);await p.evaluate(()=>document.fonts.ready)};
const snap=async name=>out && p.screenshot({path:out+'/'+'plugin-'+name+'.png',fullPage:true});
const toggle=lang=>p.locator('.wpa-language label[lang="'+lang+'"]').click();
await go('settings');
await snap('en');
const tenant=p.locator('#wp-auto-tenant-id');
await tenant.fill('preserved');
await toggle('zh-CN');
assert.equal(await tenant.inputValue(),'preserved');
await tenant.fill('');
await tenant.blur();await snap('zh');
await p.locator('.wpa-copy').click();
assert.equal(await p.evaluate(()=>window.copied),'https://example.test/wp-json/wp-auto/mcp');
await p.evaluate(()=>window.failCopy=true);
await p.locator('.wpa-copy').click();
assert(await p.locator('[data-copy=fail]').isVisible());
await go('consent');await snap('consent');assert(await p.getByText('创建和编辑文章及页面草稿',{exact:true}).isVisible());
await go('settings');assert(await p.getByText('WordPress 连接器',{exact:true}).isVisible());
await p.locator('.wpa-language input:checked').press('ArrowLeft');
assert(await p.getByText('WordPress connector',{exact:true}).isVisible());
let count=0;
for(const width of [1200,820,390,320]){
 await p.setViewportSize({width,height:850});
 for(const name of Object.keys(pages)){
 await go(name);
 for(const lang of ['en','zh-CN']){
 await toggle(lang);
 assert(await p.locator('.wpa-'+(lang==='en'?'en':'zh')).first().isVisible(),name+' '+lang);
 assert(!await p.locator('.wpa-'+(lang==='en'?'zh':'en')).first().isVisible());
 if(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1))errors.push([name,width,lang,'overflow']);
 if(width===390&&lang==='zh-CN'&&['settings','unpaired','review','consent'].includes(name))await snap(name+'-mobile');
 if(width===1200&&lang==='zh-CN'&&['pending','suspended','error'].includes(name))await snap(name);
 count++;
 }
 }
}
await go('review');
await p.evaluate(()=>Object.defineProperty(document,'requestStorageAccess',{value:async()=>{throw new Error()}}));
await p.locator('#session').click();
assert(await p.locator('#session-error').isVisible());
await toggle('en');
assert(await p.locator('#session-error .wpa-en').isVisible());
await p.addInitScript(()=>Object.defineProperty(window,'localStorage',{get(){throw new Error()}}));
await go('unpaired');assert(await p.getByText('待连接',{exact:true}).isVisible());
await toggle('en');assert(await p.getByText('Ready to connect',{exact:true}).isVisible());
console.log(JSON.stringify({count,errors}));
if(errors.length)process.exitCode=1;
} finally {await browser.close()}
