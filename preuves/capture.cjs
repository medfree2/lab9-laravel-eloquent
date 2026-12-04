// Navigateur de test : seules les réponses des API réellement lancées sont capturées.
const {chromium,request}=require('playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const lab=Number(process.env.LAB_NUMBER),base='http://127.0.0.1:8000';
const output='results/captures';fs.mkdirSync(output,{recursive:true});
const target='public/lab-captures';fs.mkdirSync(target,{recursive:true});
const dist=path.dirname(require.resolve('swagger-ui-dist/package.json'));
for(const name of ['swagger-ui.css','swagger-ui-bundle.js'])fs.copyFileSync(path.join(dist,name),path.join(target,name));
fs.writeFileSync(path.join(target,'index.html'),'<!doctype html><html lang="fr"><meta charset="UTF-8"><title>Essais HTTP du Lab '+lab+'</title><link rel="stylesheet" href="swagger-ui.css"><div id="swagger-ui"></div><script src="swagger-ui-bundle.js"></script><script>SwaggerUIBundle({url:"openapi.json?scenario="+Date.now(),dom_id:"#swagger-ui",docExpansion:"list",validatorUrl:null,defaultModelsExpandDepth:-1});</script></html>');
const records=[];let currentToken='',tokens=[],productId,orderId;
const product={name:'Casque de démonstration',price:129.99,description:'Produit créé pendant la vérification',category_id:1,[lab===8?'quantity':'stock']:25};
const cases=lab===8?[
 ['get','/api/products',200,'Liste paginée des produits'],
 ['post','/api/products',201,'Création du produit',product],
 ['patch',()=>'/api/products/'+productId,200,'Modification du prix',{price:149.99}],
 ['get','/api/categories/1',200,'Catégorie et produits associés'],
 ['post','/api/products',422,'Validation des données invalides',{name:'',price:-1,quantity:-2}],
 ['delete',()=>'/api/products/'+productId,204,'Suppression sans contenu']
]:lab===9?[
 ['get','/api/products/1',200,'Produit et catégorie Eloquent'],
 ['post','/api/orders',201,'Commande transactionnelle',{client_id:1,items:[{product_id:1,quantity:2}]}],
 ['get',()=>'/api/orders/'+orderId,200,'Commande, client et lignes chargées'],
 ['post','/api/orders',422,'Stock insuffisant : commande refusée',{client_id:1,items:[{product_id:1,quantity:9999}]}],
 ['get','/api/products',200,'Recherche et pagination',null,null,[{name:'q',value:'Casque'},{name:'per_page',value:'1'}]],
 ['get','/api/categories/1',200,'Relation catégorie vers produits']
]:[
 ['post','/api/products',401,'Accès anonyme refusé',product,'anonymous'],
 ['post','/api/products',403,'Écriture refusée au rôle USER',product,'user'],
 ['post','/api/products',201,'Création autorisée au rôle ADMIN',product,'admin'],
 ['get','/api/auth/me',200,'Profil ADMIN authentifié',null,'admin'],
 ['post','/api/auth/logout',200,'Déconnexion et révocation du token',null,'admin'],
 ['get','/api/auth/me',401,'Token révoqué refusé',null,'admin']
];
(async()=>{
 const api=await request.newContext({baseURL:base,extraHTTPHeaders:{Accept:'application/json'}});
 const auth={};
 if(lab===10){
  for(const role of ['user','admin']){
   const r=await api.post('/api/auth/login',{data:{email:role+'@example.test',password:process.env.CAPTURE_PASSWORD,device_name:'Captures de démonstration'}});assert.equal(r.status(),200);
   auth[role]=(await r.json()).access_token;assert.ok(auth[role]);tokens.push(auth[role]);
  }
 }
 const browser=await chromium.launch({headless:true});
 try{
 const context=await browser.newContext({viewport:{width:1440,height:1080}});
 // Les tokens restent dans le réseau local et ne sont pas ajoutés au cURL affiché.
 await context.route('**/*',route=>{const u=new URL(route.request().url());if(u.origin===base&&u.pathname.startsWith('/api/'))return route.continue({headers:{...route.request().headers(),Accept:'application/json',...(currentToken?{Authorization:'Bearer '+currentToken}:{})}});return route.continue();});
 for(const [i,c] of cases.entries()){
  const [method,p,expected,title,body,role,params]=c,endpoint=typeof p==='function'?p():p;currentToken=auth[role]||'';
  const operation={summary:title,operationId:'scenario'+i,responses:Object.fromEntries([200,201,204,401,403,422].map(code=>[code,{description:'Réponse HTTP '+code}]))};
  if(body)operation.requestBody={required:true,content:{'application/json':{schema:{type:'object',additionalProperties:true}}}};
  if(params)operation.parameters=params.map(p=>({name:p.name,in:'query',schema:{type:'string',default:p.value}}));
  const spec={openapi:'3.0.3',info:{title:'Lab '+lab+' — '+title,version:'1.0.0',description:'Interface Swagger UI de vérification ; réponse provenant de Laravel et MariaDB réellement démarrés.'},servers:[{url:base}],paths:{[endpoint]:{[method]:operation}}};
  fs.writeFileSync(path.join(target,'openapi.json'),JSON.stringify(spec));
  const page=await context.newPage();await page.goto(base+'/lab-captures/index.html?scenario='+i);
  const block=page.locator('.opblock-'+method).first();await block.waitFor({timeout:60000});await block.locator('.opblock-summary').click();await block.getByRole('button',{name:'Try it out',exact:true}).click();
  if(body)await block.locator('textarea').first().fill(JSON.stringify(body,null,2));
  const pending=page.waitForResponse(r=>new URL(r.url()).pathname===endpoint&&r.request().method()===method.toUpperCase(),{timeout:30000});
  await block.getByRole('button',{name:'Execute',exact:true}).click();const response=await pending;assert.equal(response.status(),expected,title);
  const raw=await response.text();let data;try{data=JSON.parse(raw);}catch{assert.equal(expected,204);assert.equal(raw,'');}
  if(expected===201&&endpoint==='/api/products'){productId=data.data.id;assert.ok(productId);}
  if(expected===201&&endpoint==='/api/orders'){orderId=data.data.id;assert.equal(data.data.items.length,1);assert.equal(data.data.items[0].quantity,2);}
  if(lab===9&&i===3){assert.ok(data.errors.items.some(message=>message.includes('Stock insuffisant')));const orders=await api.get('/api/orders');assert.equal((await orders.json()).meta.total,1,'La transaction refusée ne doit pas conserver de commande');}
  if(lab===10&&i===3)assert.ok(data.roles.some(r=>r.name==='ADMIN'));
  await block.locator('.live-responses-table').waitFor();const displayed=await block.innerText();for(const token of tokens)assert.ok(!displayed.includes(token));assert.ok(!displayed.includes(process.env.CAPTURE_PASSWORD||'SECRET_NON_RENSEIGNE'));
  const file='lab'+lab+'-'+String(i+1).padStart(2,'0')+'.jpg';await block.screenshot({path:path.join(output,file),type:'jpeg',quality:80});
  records.push({file,title,method:method.toUpperCase(),endpoint,status:response.status(),captured_at:new Date().toISOString(),commit:process.env.GITHUB_SHA,environment:'Laravel et MariaDB sur GitHub Actions, navigateur Chromium',response:data||null});
  fs.writeFileSync(path.join(output,'provenance.json'),JSON.stringify(records,null,2));console.log(file+' : '+method.toUpperCase()+' '+endpoint+' → '+expected);await page.close();
 }
 await context.close();
 }finally{await browser.close();await api.dispose();}
})().catch(e=>{console.error(e);process.exitCode=1;});
