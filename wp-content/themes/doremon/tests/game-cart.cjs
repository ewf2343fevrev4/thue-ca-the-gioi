const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync(path.join(__dirname, '../js/script.js'), 'utf8');
const elements = new Map();
function element(id) {
  if (!elements.has(id)) elements.set(id, {
    textContent: '', innerHTML: '', dataset: {}, handlers: {}, hidden: false, disabled: false,
    classList: { add() {}, remove() {}, toggle() {}, contains() { return false; } },
    addEventListener(type, handler) { this.handlers[type] = handler; },
    contains() { return true; }, querySelector() { return element('focus'); },
    querySelectorAll() { return []; }, focus() {}, setAttribute() {},
  });
  return elements.get(id);
}
const prices = { 1: 10000, 10: 80000, 20: 140000, 30: 180000 };
const gameConfig = { postId: 7, name: 'Game A', prices, maxDays: 3650, available: true };
const gameButton = element('game');
gameButton.dataset = { product: 'Game A', price: '10000', postId: '7', type: 'doremon_game' };
const clothingButton = element('clothes');
clothingButton.dataset = { product: 'Shirt', price: '30000', postId: '8', type: 'doremon_clothing' };
let saved = [
  { name: 'Game A', price: 10000, postId: 7, type: 'doremon_game', quantity: 2 },
  { name: 'Game A', price: 10000, postId: 7, type: 'doremon_game' },
  { name: 'Shirt', price: 30000, postId: 8, type: 'doremon_clothing', quantity: 2 },
];
const storage = new Map();
const ctx = vm.createContext({
  window: {},
  document: { getElementById: id => id === 'my-games' ? null : element(id), querySelectorAll: selector => selector === '.rent-btn' ? [gameButton, clothingButton] : [] },
  cartCount: element('cartCount'), gamePlanModal: element('gamePlanModal'), gamePlanOpener: null,
  readStoredList: () => saved, saveStoredList: (_, items) => { saved = JSON.parse(JSON.stringify(items)); },
  formatVND: String, showToast() {}, openDrawer() {}, openModal() {}, renderWishlist() {},
  doremonAuth: { nonce: 'test', isLoggedIn: true },
  checkoutModal: {}, authModal: {}, cartDrawer: {},
  sessionStorage: { getItem: key => storage.get(key), setItem: (key, value) => storage.set(key, value), removeItem: key => storage.delete(key) },
  FormData, fetch: async () => ({ json: async () => ({ success: true, data: { 7: gameConfig } }) }),
});
vm.runInContext(source.slice(source.indexOf('function isClothingItem'), source.indexOf('const checkoutForm =')), ctx);
function clickCart(dataset) {
  const button = { dataset, disabled: false };
  element('cartItems').handlers.click({ target: { closest: () => button } });
}
async function run() {
  await vm.runInContext('refreshGameCart()', ctx);
  assert.equal(saved.length, 2);
  assert.equal(saved[0].quantity, 1);
  assert.equal(saved[0].rentalDays, 3);
  assert.equal(saved[1].quantity, 1);
  assert.equal(element('cartCount').textContent, 2);
  for (const [days, price] of [[1,10000], [10,80000], [11,86000], [20,140000], [30,180000], [31,186000]]) {
    assert.equal(vm.runInContext(`gamePriceForDays(${JSON.stringify(prices)}, ${days})`, ctx), price);
  }
  const before = JSON.stringify(saved);
  gameButton.handlers.click();
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(JSON.stringify(saved), before, 'Clicking Rent Game only opens selector');
  assert.equal((element('gamePlanOptions').innerHTML.match(/data-game-days=/g) || []).length, 4);
  const option = { dataset: { gameDays: '10' } };
  element('gamePlanOptions').handlers.click({ target: { closest: () => option } });
  assert.equal(element('gamePlanConfirm').disabled, false);
  element('gamePlanConfirm').handlers.click();
  assert.equal(saved.length, 2);
  assert.equal(saved[0].rentalDays, 10);
  assert.equal(saved[0].quantity, 1);
  assert.equal(saved[0].price, 80000);
  clickCart({ cartIndex: '0', cartChange: '1' });
  assert.equal(saved[0].rentalDays, 11);
  assert.equal(saved[0].price, 86000);
  assert.equal(saved[0].quantity, 1);
  assert.equal(element('cartTotal').textContent, '116000');
  assert.equal(element('checkoutTotal').textContent, '116000');
  clickCart({ cartIndex: '0', cartChange: '-1' });
  assert.equal(saved[0].rentalDays, 10);
  // Clothing controls are tested in clothing-cart.cjs; Game behavior remains unchanged.
  for (let count = 0; count < 20; count++) clickCart({ cartIndex: '0', cartChange: '-1' });
  assert.equal(saved[0].rentalDays, 1);
  assert.equal(saved[0].price, 10000);
  vm.runInContext('cartItems[0].rentalDays = 3650', ctx);
  clickCart({ cartIndex: '0', cartChange: '1' });
  assert.equal(saved[0].rentalDays, 3650);
  clickCart({ removeCart: '1' });
  ctx.doremonAuth.isLoggedIn = false;
  await element('checkoutBtn').handlers.click();
  assert.equal(storage.get('doremonGameCheckout'), '1', 'Guest game checkout requires login');
  clickCart({ removeCart: '0' });
  assert.equal(saved.length, 0);
  assert.equal(element('cartTotal').textContent, '0');
  assert.equal(element('cartPricingNote').hidden, true);
  assert.equal(element('cartTotal').textContent, '0');
  assert.match(element('cartItems').innerHTML, /drawer-empty/);
  console.log('PASS: Game four plans, selection before add, replacement, rental days, totals, migration, limits and guest login remain unchanged.');
}
run().catch(error => { console.error(error); process.exitCode = 1; });
