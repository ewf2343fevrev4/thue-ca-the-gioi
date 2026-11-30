const fs = require('node:fs'), path = require('node:path'), vm = require('node:vm'), assert = require('node:assert/strict');
const theme = path.join(__dirname, '..');
const source = fs.readFileSync(path.join(theme,'js/script.js'),'utf8');
const clothingSource = fs.readFileSync(path.join(theme,'js/clothing-rentals.js'),'utf8');
const elements = new Map();
function el(id) {
  if (!elements.has(id)) {
    const classes = new Set();
    elements.set(id,{innerHTML:'',textContent:'',dataset:{},handlers:{},disabled:false,hidden:false,value:'',
      classList:{add:c=>classes.add(c),remove:c=>classes.delete(c),contains:c=>classes.has(c),toggle(){}},
      addEventListener(type, fn){(this.handlers[type] ||= []).push(fn)},setAttribute(){},focus(){},
      querySelector(){return el('focus')},querySelectorAll(){return []},contains(){return true}});
  }
  return elements.get(id);
}
const game = {name:'Game A',type:'doremon_game',postId:7,quantity:1,rentalDays:10,price:80000,prices:{1:10000,10:80000,20:140000,30:180000},maxDays:3650};
let saved = [game], rejectExtended = false;
const clothes = {postId:8,name:'Shirt',stock:{S:0,M:1,L:0},prices:{1:50000,3:90000,7:150000,14:250000},deposit:200000,maxDays:365,today:'2026-09-20'};
function quote(item) {
  const days=Number(item.rentalDays), price=days===1?50000:days===3?90000:days===4?105000:days===7?150000:50000+(days-1)*20000;
  const d=new Date(item.pickupDate+'T00:00:00Z');d.setUTCDate(d.getUTCDate()+days);
  return {name:'Shirt',post_id:8,quantity:1,size:item.size,rental_days:days,pickup_date:item.pickupDate,return_date:d.toISOString().slice(0,10),price,deposit:item.renewOrder?0:200000};
}
const rentButton=el('rent');rentButton.dataset={type:'doremon_clothing',postId:'8'};
const storage=new Map();
const doc={getElementById:id=>['my-games','my-clothes'].includes(id)?null:el(id),querySelectorAll:s=>s==='.rent-btn'?[rentButton]:[],querySelector:()=>null,addEventListener(){},hidden:false};
const ctx=vm.createContext({document:doc,window:{matchMedia:()=>({matches:true}),setTimeout(){},setInterval(){}},
  cartCount:el('cartCount'),gamePlanModal:el('gamePlanModal'),gamePlanOpener:null,
  readStoredList:()=>saved,saveStoredList:(_,items)=>{saved=JSON.parse(JSON.stringify(items))},
  formatVND:String,showToast(){},openDrawer(){},openModal(){},renderWishlist(){},
  doremonAuth:{nonce:'test',isLoggedIn:true},checkoutModal:{},authModal:{},cartDrawer:{},
  sessionStorage:{getItem:k=>storage.get(k),setItem:(k,v)=>storage.set(k,v),removeItem:k=>storage.delete(k)},FormData,
  fetch:async (_,options)=>{
    const action=options.body.get('action');let data;
    if(action==='doremon_game_quotes')data={7:{...game,available:true}};
    else if(action==='doremon_clothing_config')data=clothes;
    else {
      const item=JSON.parse(options.body.get('item'));
      if(rejectExtended && item.rentalDays>3)return {json:async()=>({success:false,data:{message:'Booked'}})};
      if(action==='doremon_clothing_availability')data={quotes:{S:null,M:quote(item),L:null},message:''};
      else data=quote(item);
    }
    return {json:async()=>({success:true,data})};
  }
});
vm.runInContext(source.slice(source.indexOf('function isClothingItem'),source.indexOf('const checkoutForm =')),ctx);
vm.runInContext(clothingSource,ctx);
async function emit(id,type,event={}){for(const fn of el(id).handlers[type] || [])await fn(event)}
const settle=()=>new Promise(resolve=>setImmediate(resolve));
async function cartClick(action){const button={disabled:false,dataset:{clothingAction:action,clothingIndex:'1'}};await emit('cartItems','click',{target:{closest:selector=>selector==='[data-clothing-action]'?button:null}})}
async function run(){
  await settle();
  const api=ctx.window.DoremonClothing;
  assert.equal(api.addDays('2026-09-20',3),'2026-09-23');
  assert.equal(api.addDays('2026-02-30',3),'');
  assert.equal(api.addDays('2028-02-28',1),'2028-02-29');
  assert.equal(api.priceForDays(clothes.prices,4),105000);
  await api.open({postId:8},rentButton);
  assert.equal(saved.length,1,'Open selector does not add to cart');
  assert.equal((el('clothingPlans').innerHTML.match(/data-clothing-days=/g)||[]).length,4);
  assert.match(el('clothingSizes').innerHTML,/data-clothing-size="S"[^>]+disabled/);
  const option={dataset:{clothingDays:'3'}};
  await emit('clothingPlans','click',{target:{closest:()=>option}});await settle();
  assert.equal(el('clothingReturn').value,'2026-09-23');assert.equal(el('clothingTotal').textContent,'290000');
  await emit('clothingConfirm','click');
  assert.equal(saved.length,2);assert.equal(saved[1].quantity,1);assert.equal(saved[1].rentalDays,3);assert.equal(saved[1].deposit,200000);
  assert.equal(el('cartTotal').textContent,'370000');assert.match(el('clothingCartBreakdown').innerHTML,/200000/);
  assert.equal(JSON.stringify(saved[0]),JSON.stringify(game),'Game item unchanged');
  await cartClick('1');assert.equal(saved[1].rentalDays,4);assert.equal(saved[1].returnDate,'2026-09-24');assert.equal(saved[1].price,105000);assert.equal(saved[1].quantity,1);
  await cartClick('-1');assert.equal(saved[1].rentalDays,3);
  rejectExtended=true;await cartClick('1');assert.equal(saved[1].rentalDays,3,'Unavailable extra day cannot mutate reservation');rejectExtended=false;
  await api.open({...saved[1],rentalDays:3},rentButton,true);await emit('clothingConfirm','click');assert.equal(saved.length,2,'Edit replaces the same rental');
  await cartClick('-1');await cartClick('-1');await cartClick('-1');assert.equal(saved[1].rentalDays,1,'Minimum one day');
  ctx.doremonAuth.isLoggedIn=false;assert.equal(await api.beforeCheckout(),false);assert.equal(storage.get('doremonGameCheckout'),'1');
  assert.equal(JSON.stringify(saved[0]),JSON.stringify(game),'Clothing updates never mutate Game');
  console.log('PASS: clothing selector, sizes, packages, calendar dates, deposit breakdown, day controls, unavailable-day rollback, edit, login and Game isolation.');
}
run().catch(error=>{console.error(error);process.exitCode=1});
