/* Clothing-only UI. The existing cart, login and checkout remain the shared entry points. */
(() => {
  const modal = document.getElementById("clothingModal");
  if (!modal) return;
  const $ = id => document.getElementById(id);
  const esc = escapeCartText;
  const money = formatVND;
  let state = null, config = null, opener = null, editKey = null, version = 0, quote = null;

  function addDays(value, days) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return "";
    const date = new Date(`${value}T00:00:00Z`);
    if (!Number.isFinite(date.getTime()) || date.toISOString().slice(0,10) !== value) return "";
    date.setUTCDate(date.getUTCDate() + Number(days));
    return date.toISOString().slice(0,10);
  }
  function displayDate(value) { return /^\d{4}-\d{2}-\d{2}$/.test(value || "") ? value.split("-").reverse().join("/") : "Chưa chọn"; }
  function priceForDays(prices, days) {
    const anchors = Object.keys(prices).map(Number).sort((a,b) => a-b);
    for (let index = 0; index < anchors.length; index++) {
      const upper = anchors[index];
      if (days === upper) return Number(prices[upper]);
      if (days < upper && index) {
        const lower = anchors[index-1];
        return Math.round(Number(prices[lower]) + (prices[upper]-prices[lower]) * (days-lower)/(upper-lower));
      }
    }
    const last = anchors[anchors.length-1];
    return Math.round(prices[last]*days/last);
  }
  async function request(action, values) {
    const data = new FormData(); data.append("action", `doremon_${action}`); data.append("nonce", doremonAuth.nonce);
    Object.entries(values).forEach(([key,value]) => data.append(key, typeof value === "object" ? JSON.stringify(value) : value));
    const response = await fetch(doremonAuth.ajaxUrl, { method: "POST", body: data });
    let result;
    try { result = await response.json(); } catch { throw new Error("Không thể kiểm tra lịch. Vui lòng tải lại trang."); }
    if (!result.success) throw new Error(result.data?.message || "Không thể kiểm tra lịch thuê.");
    return result.data;
  }
  function close() {
    version++;
    if (!modal.classList.contains("open")) return;
    modal.classList.remove("open"); modal.inert = true; modal.setAttribute("aria-hidden", "true");
    opener?.focus({ preventScroll: true });
  }
  function applyQuote(item, result) {
    Object.assign(item, { type: "doremon_clothing", name: result.name, postId: Number(result.post_id), quantity: 1,
      size: result.size, rentalDays: result.rental_days, pickupDate: result.pickup_date, returnDate: result.return_date,
      price: result.price, deposit: result.deposit });
    delete item.clothingError;
    return item;
  }
  function showCosts() {
    if (!state || !config) return;
    const price = priceForDays(config.prices, state.rentalDays), deposit = state.renewOrder ? 0 : config.deposit;
    $("clothingReturn").value = addDays(state.pickupDate, state.rentalDays);
    $("clothingRent").textContent = money(price); $("clothingDeposit").textContent = money(deposit);
    $("clothingTotal").textContent = money(price+deposit);
  }
  function renderChoices(availability = null) {
    if (!state || !config) return;
    $("clothingSizes").innerHTML = Object.entries(config.stock).map(([size, stock]) => {
      const available = stock > 0 && (!availability || availability[size]);
      const disabled = !available || (state.renewOrder && size !== state.size);
      return `<button type="button" data-clothing-size="${esc(size)}" aria-pressed="${size === state.size}" ${disabled ? 'disabled' : ''}>${esc(size)}<small>${!stock ? 'Hết hàng' : availability && !availability[size] ? 'Kín lịch' : ''}</small></button>`;
    }).join("") || '<p class="clothing-hint">Sản phẩm chưa được cấu hình size và tồn kho.</p>';
    const daysList = Object.keys(config.prices).map(Number);
    const best = daysList.reduce((a,b) => config.prices[b]/b <= config.prices[a]/a ? b : a);
    $("clothingPlans").innerHTML = daysList.map(days => {
      const original = config.prices[1]*days, saving = original-config.prices[days];
      return `<button type="button" class="clothing-plan" data-clothing-days="${days}" aria-pressed="${days === state.rentalDays}"><small>${days === best ? 'Lợi nhất / ngày' : 'Gói thuê'}</small><span>${days} <em>ngày</em></span><strong>${money(config.prices[days])}</strong>${saving > 0 ? `<s>${money(original)}</s><b>Tiết kiệm ${Math.round(saving/original*100)}%</b>` : '<s class="clothing-no-discount">Giá gốc</s><b>Linh hoạt</b>'}</button>`;
    }).join("");
  }
  async function checkChoices() {
    if (!state || !config) return;
    const token = ++version;
    quote = null; $("clothingConfirm").disabled = true; showCosts();
    $("clothingFeedback").textContent = "Đang kiểm tra size và lịch trống…";
    try {
      const result = await request("clothing_availability", { item: state });
      if (token !== version) return;
      renderChoices(result.quotes);
      quote = result.quotes[state.size] || null;
      $("clothingConfirm").disabled = !quote;
      $("clothingFeedback").textContent = quote
        ? (state.renewOrder ? "Lịch gia hạn còn trống. Tiền cọc giữ nguyên ở lượt thuê gốc." : "Size và lịch đã chọn còn trống. Tiền cọc được ghi riêng và hoàn sau khi cửa hàng xác nhận.")
        : result.message || "Size đã chọn không còn trống. Vui lòng chọn size hoặc ngày nhận khác.";
    } catch (error) { if (token === version) $("clothingFeedback").textContent = error.message; }
  }
  async function open(input, button, editing = false) {
    opener = button; openModal(modal); modal.inert = false;
    state = { ...input, quantity: 1, type: "doremon_clothing", rentalDays: Number(input.rentalDays || 1) };
    editKey = editing ? cartItemKey(input) : null; config = null; quote = null;
    const token = ++version;
    $("clothingTitle").textContent = input.renewOrder ? "Gia hạn quần áo" : "Thuê quần áo";
    $("clothingSizes").innerHTML = ""; $("clothingPlans").innerHTML = "";
    $("clothingFeedback").textContent = "Đang tải thông tin…"; $("clothingConfirm").disabled = true;
    ["clothingRent","clothingDeposit","clothingTotal"].forEach(id => $(id).textContent = "—");
    modal.querySelector(".modal-close").focus();
    try {
      const result = await request("clothing_config", { postId: state.postId });
      if (token !== version) return;
      config = result;
      state.rentalDays = Math.max(1, Math.min(config.maxDays, state.rentalDays));
      state.pickupDate = state.renewOrder ? state.renewFrom : state.pickupDate || config.today;
      state.size = state.size || Object.keys(config.stock).find(size => config.stock[size] > 0) || "";
      $("clothingTitle").textContent = `${state.renewOrder ? 'Gia hạn · ' : ''}${config.name}`;
      $("clothingPickupLabel").textContent = state.renewOrder ? "Ngày trả hiện tại" : "Ngày nhận đồ";
      $("clothingPickup").min = state.renewOrder ? "" : config.today;
      $("clothingPickup").value = state.pickupDate; $("clothingPickup").disabled = !!state.renewOrder;
      $("clothingConfirm").innerHTML = `${editing ? 'Cập nhật lượt thuê' : 'Thêm lượt thuê vào giỏ'} <span>↗</span>`;
      renderChoices(); await checkChoices();
    } catch (error) { if (token === version) $("clothingFeedback").textContent = error.message; }
  }
  $("clothingSizes").addEventListener("click", event => {
    const button = event.target.closest("[data-clothing-size]");
    if (!button || button.disabled || !state || state.renewOrder) return;
    state.size = button.dataset.clothingSize; checkChoices();
  });
  $("clothingPlans").addEventListener("click", event => {
    const button = event.target.closest("[data-clothing-days]");
    if (!button || !state) return;
    state.rentalDays = Number(button.dataset.clothingDays); renderChoices(); checkChoices();
  });
  $("clothingPickup").addEventListener("change", () => {
    if (!state || state.renewOrder) return;
    state.pickupDate = $("clothingPickup").value; checkChoices();
  });
  $("clothingConfirm").addEventListener("click", () => {
    if (!quote || !state) return;
    const item = applyQuote({ ...state, maxDays: config.maxDays }, quote);
    cartItems = mergeCartItems([ ...cartItems.filter(old => !editKey || cartItemKey(old) !== editKey), item ]);
    saveStoredList("doremonCart", cartItems); renderCart(); openDrawer(cartDrawer);
    showToast(`${item.name} · Size ${item.size} · ${item.rentalDays} ngày`, "Đã chọn lượt thuê");
  });
  modal.addEventListener("keydown", event => {
    if (event.key !== "Tab") return;
    const focusable = [...modal.querySelectorAll("button:not(:disabled), input:not(:disabled):not([readonly])")];
    const first = focusable[0], last = focusable[focusable.length-1];
    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
  });
  function renderItem(item, index) {
    const valid = item.size && item.pickupDate && item.rentalDays;
    return `<div class="drawer-item clothing-cart-item"><div class="drawer-item-info"><h4>${esc(item.name)}</h4>
      ${valid ? `<span>${item.renewOrder ? `Gia hạn đơn #${Number(item.renewOrder)} · ` : ''}Size ${esc(item.size)} · ${item.rentalDays} ngày</span><span>${item.renewOrder ? 'Từ' : 'Nhận'} ${displayDate(item.pickupDate)} → Trả ${displayDate(item.returnDate)}</span><span>Tiền thuê: ${money(item.price)}</span><span>Tiền cọc: ${money(Number(item.deposit || 0))}</span>` : '<span>Vui lòng chọn size, ngày nhận và gói thuê.</span>'}
      ${item.clothingError ? `<p class="clothing-cart-error">${esc(item.clothingError)}</p>` : ''}
      <div class="clothing-cart-links"><button type="button" data-clothing-action="edit" data-clothing-index="${index}">${valid ? 'Sửa lịch / size' : 'Chọn thông tin thuê'}</button><button type="button" class="drawer-item-remove" data-remove-cart="${index}">Xoá</button></div>
      </div><div class="cart-item-actions">${valid ? `<div class="cart-quantity"><button type="button" data-clothing-action="-1" data-clothing-index="${index}" aria-label="Giảm 1 ngày thuê quần áo" ${item.rentalDays <= 1 || item.clothingBusy ? 'disabled' : ''}>−</button><span class="cart-quantity-value">${item.rentalDays}</span><button type="button" data-clothing-action="1" data-clothing-index="${index}" aria-label="Thêm 1 ngày thuê quần áo" ${item.clothingBusy || item.rentalDays >= (item.maxDays || 365) ? 'disabled' : ''}>+</button></div><small class="cart-day-label">ngày thuê</small><strong class="cart-item-subtotal">${money(item.price+Number(item.deposit || 0))}</strong>` : ''}</div></div>`;
  }
  function renderBreakdown() {
    const hasClothing = cartItems.some(isClothingItem);
    const deposit = cartItems.filter(isClothingItem).reduce((sum,item) => sum+Number(item.deposit || 0), 0);
    const rent = cartItems.reduce((sum,item) => sum+item.price*item.quantity, 0);
    ["clothingCartBreakdown","clothingCheckoutBreakdown"].forEach(id => {
      const target = $(id); if (!target) return; target.hidden = !hasClothing;
      target.innerHTML = hasClothing ? `<div><span>Tiền thuê</span><strong>${money(rent)}</strong></div><div><span>Tiền cọc quần áo</span><strong>${money(deposit)}</strong></div>` : '';
    });
    if (hasClothing) { $("cartPricingNote").hidden = false; $("cartPricingNote").textContent = "Tiền cọc được ghi riêng và hoàn sau khi cửa hàng xác nhận trả đồ."; }
    else $("cartPricingNote").textContent = "Game tính trọn thời gian thuê; quần áo giữ giá theo ngày.";
  }
  async function refreshCart() {
    let error = "";
    for (const item of cartItems.filter(isClothingItem)) {
      try {
        if (!item.size || !item.pickupDate) throw new Error("Vui lòng chọn size và ngày nhận cho quần áo trong giỏ.");
        const result = await request("clothing_quote", { item });
        if (cartItems.includes(item)) applyQuote(item, result);
      } catch (failure) { item.clothingError = failure.message; error = failure.message; }
    }
    saveStoredList("doremonCart", cartItems); renderCart();
    if (error) showToast(error, "Kiểm tra lịch thuê");
    return !error;
  }
  async function beforeCheckout() {
    if (!doremonAuth.isLoggedIn) {
      sessionStorage.setItem("doremonGameCheckout", "1"); // Reuse the existing login-and-resume cart handoff.
      openModal(authModal); showToast("Đăng nhập để theo dõi lịch thuê và hoàn cọc.", "Cần đăng nhập"); return false;
    }
    if (cartItems.some(item => isClothingItem(item) && item.clothingBusy)) { showToast("Vui lòng chờ kiểm tra lịch thuê.", "Đang cập nhật"); return false; }
    return refreshCart();
  }
  $("cartItems")?.addEventListener("click", async event => {
    const button = event.target.closest("[data-clothing-action]");
    if (!button || button.disabled) return;
    const item = cartItems[Number(button.dataset.clothingIndex)];
    if (!item || !isClothingItem(item)) return;
    if (button.dataset.clothingAction === "edit") { open(item, button, true); return; }
    const days = Math.max(1, Math.min(item.maxDays || 365, item.rentalDays+Number(button.dataset.clothingAction)));
    const candidate = { ...item, rentalDays: days };
    item.clothingBusy = true; renderCart();
    try {
      const result = await request("clothing_quote", { item: candidate });
      if (cartItems.includes(item)) applyQuote(item, result);
    } catch (error) { showToast(error.message, "Không thể đổi ngày thuê"); }
    finally {
      delete item.clothingBusy; saveStoredList("doremonCart", cartItems); renderCart();
      const index = cartItems.indexOf(item);
      if (index >= 0) $("cartItems").querySelector(`[data-clothing-index="${index}"][data-clothing-action="${item.rentalDays <= 1 ? '1' : button.dataset.clothingAction}"]`)?.focus({ preventScroll: true });
    }
  });
  let historyFilter = "all";
  function filterHistory() {
    let visible = 0;
    document.querySelectorAll("[data-clothing-filter]").forEach(other => other.setAttribute("aria-pressed", String(other.dataset.clothingFilter === historyFilter)));
    document.querySelectorAll("[data-clothing-status]").forEach(card => {
      card.hidden = historyFilter !== "all" && card.dataset.clothingStatus !== historyFilter;
      if (!card.hidden) visible++;
    });
    if ($("clothingHistoryEmpty")) $("clothingHistoryEmpty").hidden = visible > 0;
  }
  document.addEventListener("click", event => {
    const renew = event.target.closest(".clothing-renew");
    if (renew) open({ postId: Number(renew.dataset.postId), renewOrder: Number(renew.dataset.renewOrder), renewIndex: Number(renew.dataset.renewIndex), renewFrom: renew.dataset.renewFrom, size: renew.dataset.size }, renew);
    const filter = event.target.closest("[data-clothing-filter]");
    if (filter) { historyFilter = filter.dataset.clothingFilter; filterHistory(); }
  });
  let refreshingHistory = false;
  async function refreshHistory() {
    const section = $("my-clothes");
    if (!section || document.hidden || refreshingHistory || document.querySelector(".modal.open, .drawer.open, #my-clothes details[open]") || section.contains(document.activeElement)) return;
    refreshingHistory = true;
    try {
      const result = await request("clothing_history", {});
      if (!document.querySelector(".modal.open, .drawer.open, #my-clothes details[open]") && !section.contains(document.activeElement)) { section.outerHTML = result.html; filterHistory(); }
    } catch {} finally { refreshingHistory = false; }
  }
  if ($("my-clothes")) {
    window.setInterval(refreshHistory, 60000);
    document.addEventListener("visibilitychange", () => { if (!document.hidden) refreshHistory(); });
  }
  document.addEventListener("click", event => {
    const target = event.target.closest(".clothing-modal button, .clothing-history-filters button, .clothing-renew");
    if (!target || target.disabled || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const wave = document.createElement("span"); wave.className = "clothing-wave"; wave.setAttribute("aria-hidden","true");
    target.querySelector(".clothing-wave")?.remove(); target.appendChild(wave); window.setTimeout(() => wave.remove(),800);
  }, true);
  window.DoremonClothing = { open, close, renderItem, renderBreakdown, refreshCart, beforeCheckout, addDays, priceForDays };
  renderCart();
  refreshCart();
})();
