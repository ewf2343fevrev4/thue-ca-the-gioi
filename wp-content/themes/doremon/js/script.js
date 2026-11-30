const header = document.getElementById("siteHeader");
const menuToggle = document.getElementById("menuToggle");
const navLinks = document.getElementById("navLinks");
const searchPanel = document.getElementById("searchPanel");
const searchToggle = document.getElementById("searchToggle");
const searchClose = document.getElementById("searchClose");
const searchInput = document.getElementById("searchInput");
const cartCount = document.getElementById("cartCount");
const toast = document.getElementById("toast");
const toastText = document.getElementById("toastText");

document.querySelectorAll(".has-game-clip").forEach(thumb => {
  const video = thumb.querySelector("video");
  const bubble = thumb.querySelector(".game-clip-bubble");
  if (video) {
    thumb.addEventListener("mouseenter", () => video.play().catch(() => {}));
    thumb.addEventListener("mouseleave", () => { video.pause(); video.currentTime = 0; });
  }
  bubble?.addEventListener("click", event => {
    event.preventDefault();
    event.stopPropagation();
    const modal = document.createElement("div");
    modal.className = "game-clip-modal";
    const close = document.createElement("button");
    close.className = "game-clip-modal-close";
    close.type = "button";
    close.setAttribute("aria-label", "Đóng video");
    close.textContent = "✕";
    const stage = document.createElement("div");
    stage.className = "game-clip-modal-stage";
    const source = bubble.querySelector("iframe, video");
    if (!source) return;
    const enlarged = source.cloneNode(true);
    enlarged.removeAttribute("loading");
    if (enlarged.tagName === "VIDEO") {
      enlarged.controls = true;
      enlarged.autoplay = true;
      enlarged.muted = false;
    }
    stage.appendChild(enlarged);
    modal.append(close, stage);
    document.body.appendChild(modal);
    requestAnimationFrame(() => modal.classList.add("is-open"));
    document.body.classList.add("no-scroll");
    const closeModal = () => {
      modal.classList.remove("is-open");
      document.body.classList.remove("no-scroll");
      window.setTimeout(() => modal.remove(), 220);
    };
    close.addEventListener("click", closeModal);
    modal.addEventListener("click", event => { if (event.target === modal) closeModal(); });
    document.addEventListener("keydown", function escapeClip(event) {
      if (event.key !== "Escape") return;
      closeModal();
      document.removeEventListener("keydown", escapeClip);
    });
  });
});


document.querySelectorAll(".single-rental-media").forEach(media => {
  const image = media.querySelector(".single-rental-main-image");
  const thumbnails = [...media.querySelectorAll(".single-rental-gallery-thumb")];
  if (!image || thumbnails.length < 2) return;
  let activeIndex = 0;

  const showImage = index => {
    activeIndex = (index + thumbnails.length) % thumbnails.length;
    const button = thumbnails[activeIndex];
    image.removeAttribute("srcset");
    image.removeAttribute("sizes");
    image.src = button.dataset.imageUrl;
    thumbnails.forEach(item => item.classList.remove("is-active"));
    button.classList.add("is-active");
  };

  const resetAutoPlay = () => {
    window.clearInterval(media.galleryTimer);
    media.galleryTimer = window.setInterval(() => showImage(activeIndex + 1), 5000);
  };

  thumbnails.forEach((button, index) => {
    button.addEventListener("click", () => {
      showImage(index);
      resetAutoPlay();
    });
  });

  media.querySelectorAll("[data-gallery-direction]").forEach(button => {
    button.addEventListener("click", () => {
      showImage(activeIndex + (button.dataset.galleryDirection === "prev" ? -1 : 1));
      resetAutoPlay();
    });
  });

  resetAutoPlay();
});

/* ---------- header scroll state ---------- */
window.addEventListener("scroll", () => {
  header?.classList.toggle("scrolled", window.scrollY > 20);
});

/* ---------- mobile menu ---------- */
menuToggle?.addEventListener("click", () => {
  navLinks.classList.toggle("open");
});

document.querySelectorAll(".nav-links a").forEach(link => {
  link.addEventListener("click", () => navLinks.classList.remove("open"));
});

document.querySelectorAll('.hero-ctas a[href^="#"]').forEach(link => {
  link.addEventListener("click", e => {
    const target = document.querySelector(link.getAttribute("href"));
    if (!target) return;
    e.preventDefault();
    history.pushState(null, "", link.getAttribute("href"));
    target.scrollIntoView({ behavior: "auto", block: "start" });
  });
});

/* ---------- search panel ---------- */
searchToggle?.addEventListener("click", () => {
  searchPanel?.classList.add("open");
  setTimeout(() => searchInput?.focus(), 250);
});

searchClose?.addEventListener("click", () => searchPanel?.classList.remove("open"));

/* ---------- toast ---------- */
function showToast(message, title) {
  toastText.textContent = message;
  if (title) toast.querySelector("strong").textContent = title;
  toast.classList.add("show");
  clearTimeout(window.toastTimer);
  window.toastTimer = setTimeout(() => toast.classList.remove("show"), 2600);
}

/* ---------- helpers ---------- */
function formatVND(amount) {
  return amount.toLocaleString("vi-VN") + "đ";
}

/* ---------- overlay + panel (drawer/modal) management ---------- */
const overlay = document.getElementById("overlay");
const cartDrawer = document.getElementById("cartDrawer");
const wishDrawer = document.getElementById("wishDrawer");
const authModal = document.getElementById("authModal");
const checkoutModal = document.getElementById("checkoutModal");
const sepayModal = document.getElementById("sepayModal");
const walletTopupModal = document.getElementById("walletTopupModal");
const gameDownloadModal = document.getElementById("gameDownloadModal");
const gameDownloadItems = document.getElementById("gameDownloadItems");
const gamePlanModal = document.getElementById("gamePlanModal");
let gamePlanOpener = null;
const accountToggle = document.getElementById("accountToggle");
const accountDropdown = document.getElementById("accountDropdown");
let sepayPollingInterval = null;
let sepayCountdownInterval = null;
let currentSepayOrderId = null;
let currentSepayNonce = null;
let walletTopupPolling = null;

function stopWalletTopupPolling() {
  if (walletTopupPolling) {
    clearInterval(walletTopupPolling);
    walletTopupPolling = null;
  }
}

accountToggle?.addEventListener("click", e => {
  e.stopPropagation();
  const isOpen = accountDropdown.classList.toggle("open");
  accountToggle.setAttribute("aria-expanded", String(isOpen));
  accountDropdown.setAttribute("aria-hidden", String(!isOpen));
});

document.addEventListener("click", e => {
  if (!e.target.closest("#accountMenu")) {
    accountDropdown?.classList.remove("open");
    accountToggle?.setAttribute("aria-expanded", "false");
    accountDropdown?.setAttribute("aria-hidden", "true");
  }
});

function closeAllPanels() {
  window.DoremonClothing?.close();
  const wasChoosingGame = gamePlanModal?.classList.contains("open");
  gamePlanModal?.classList.remove("open");
  gamePlanModal?.setAttribute("aria-hidden", "true");
  if (gamePlanModal) gamePlanModal.inert = true;
  cartDrawer?.classList.remove("open");
  wishDrawer?.classList.remove("open");
  authModal?.classList.remove("open");
  checkoutModal?.classList.remove("open");
  gameDownloadModal?.classList.remove("open");
  sepayModal?.classList.remove("open");
  sepayModal?.setAttribute("aria-hidden", "true");
  walletTopupModal?.classList.remove("open");
  walletTopupModal?.setAttribute("aria-hidden", "true");
  stopSepayPolling();
  stopWalletTopupPolling();
  overlay?.classList.remove("show");
  document.body.classList.remove("no-scroll");
  cartDrawer?.setAttribute("aria-hidden", "true");
  wishDrawer?.setAttribute("aria-hidden", "true");
  authModal?.setAttribute("aria-hidden", "true");
  checkoutModal?.setAttribute("aria-hidden", "true");
  gameDownloadModal?.setAttribute("aria-hidden", "true");
  if (wasChoosingGame) gamePlanOpener?.focus({ preventScroll: true });
}

function openDrawer(drawer) {
  closeAllPanels();
  drawer.classList.add("open");
  drawer.setAttribute("aria-hidden", "false");
  overlay?.classList.add("show");
  document.body.classList.add("no-scroll");
}

function openModal(modal) {
  closeAllPanels();
  modal.classList.add("open");
  modal.setAttribute("aria-hidden", "false");
  overlay?.classList.add("show");
  document.body.classList.add("no-scroll");
}

function escapeHtml(value) {
  return String(value).replace(/[&<>'"]/g, character => ({
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    "'": "&#039;",
    '"': "&quot;",
  }[character]));
}

function showGameDownloads(downloads) {
  if (!gameDownloadModal || !gameDownloadItems || !downloads?.length) return;
  gameDownloadItems.innerHTML = downloads.map(item => `
    <a class="game-download-item" href="${escapeHtml(item.url)}" target="_blank" rel="noopener noreferrer">
      <span class="game-download-orbit">↘</span>
      <span><strong>${escapeHtml(item.name)}</strong><small>Sẵn sàng tải xuống</small></span>
      <b>TẢI GAME</b>
    </a>
  `).join("");
  openModal(gameDownloadModal);
}

document.getElementById("cartToggle")?.addEventListener("click", () => openDrawer(cartDrawer));
document.getElementById("wishToggle")?.addEventListener("click", () => openDrawer(wishDrawer));
document.getElementById("authToggle")?.addEventListener("click", () => openModal(authModal));
document.getElementById("accountAuthToggle")?.addEventListener("click", () => openModal(authModal));

document.querySelectorAll("[data-close-panel]").forEach(btn => {
  btn.addEventListener("click", closeAllPanels);
});
overlay?.addEventListener("click", closeAllPanels);

document.addEventListener("keydown", e => {
  if (e.key === "Escape") {
    searchPanel?.classList.remove("open");
    closeAllPanels();
  }
});

/* ---------- wishlist ---------- */
function readStoredList(key) {
  try {
    const value = JSON.parse(localStorage.getItem(`${key}_${doremonAuth.userId ? `user_${doremonAuth.userId}` : "guest"}`) || "[]");
    return Array.isArray(value) ? value : [];
  } catch {
    return [];
  }
}

function saveStoredList(key, value) {
  const ownerKey = doremonAuth.userId ? `user_${doremonAuth.userId}` : "guest";
  localStorage.setItem(`${key}_${ownerKey}`, JSON.stringify(value));
}

let wishlist = readStoredList("doremonWishlist").map(item => typeof item === "string" ? { name: item, postId: 0, type: "" } : item);
const wishCountEl = document.getElementById("wishCount");
const wishItemsEl = document.getElementById("wishItems");
const wishDrawerCountEl = document.getElementById("wishDrawerCount");

function renderWishlist() {
  if (wishCountEl) {
    wishCountEl.textContent = wishlist.length;
    wishCountEl.classList.toggle("show", wishlist.length > 0);
  }
  if (wishDrawerCountEl) wishDrawerCountEl.textContent = `(${wishlist.length})`;

  if (!wishItemsEl) return;
  if (!wishlist.length) {
    wishItemsEl.innerHTML = '<p class="drawer-empty">Bạn chưa thích sản phẩm nào.</p>';
    return;
  }

  wishItemsEl.innerHTML = wishlist.map(item => `
    <div class="drawer-item">
      <div class="drawer-item-info">
        <h4>${item.name}</h4>
        <span>Đã lưu vào danh sách yêu thích</span>
        <span class="drawer-item-remove" data-remove-wish="${item.postId || item.name}">Bỏ thích</span>
      </div>
    </div>
  `).join("");
}

function setHeart(button, liked) {
  button.classList.toggle("liked", liked);
  button.textContent = liked ? "♥" : "♡";
}

document.querySelectorAll(".heart").forEach(button => {
  button.addEventListener("click", e => {
    e.preventDefault();
    const card = button.closest(".product-card");
    const name = button.dataset.name || card?.dataset.name;
    const postId = Number(button.dataset.postId || card?.querySelector(".rent-btn")?.dataset.postId || 0);
    const type = button.dataset.type || card?.querySelector(".rent-btn")?.dataset.type || "";
    if (!name) return;
    const key = postId || name;
    const liked = !button.classList.contains("liked");
    setHeart(button, liked);

    if (liked && !wishlist.some(item => (item.postId || item.name) === key)) wishlist.push({ name, postId, type });
    if (!liked) wishlist = wishlist.filter(item => (item.postId || item.name) !== key);
    saveStoredList("doremonWishlist", wishlist);
    renderWishlist();
  });
});

document.querySelectorAll(".heart").forEach(button => {
  const postId = Number(button.dataset.postId || button.closest(".product-card")?.querySelector(".rent-btn")?.dataset.postId || 0);
  const name = button.dataset.name || button.closest(".product-card")?.dataset.name;
  if (wishlist.some(item => (postId && item.postId === postId) || (!postId && item.name === name))) setHeart(button, true);
});

wishItemsEl?.addEventListener("click", e => {
  const removeName = e.target.dataset.removeWish;
  if (!removeName) return;
  wishlist = wishlist.filter(item => String(item.postId || item.name) !== String(removeName));
  document.querySelectorAll(".heart").forEach(button => {
    const postId = Number(button.dataset.postId || button.closest(".product-card")?.querySelector(".rent-btn")?.dataset.postId || 0);
    const name = button.dataset.name || button.closest(".product-card")?.dataset.name;
    if (!wishlist.some(item => (postId && item.postId === postId) || (!postId && item.name === name))) setHeart(button, false);
  });
  saveStoredList("doremonWishlist", wishlist);
  renderWishlist();
});

/* ---------- cart ---------- */
function isClothingItem(item) { return item.type === "doremon_clothing"; }
function isGameItem(item) { return item.type === "doremon_game"; }

function gamePriceForDays(prices, days) {
  const anchors = Object.keys(prices).map(Number).sort((a, b) => a - b);
  for (let index = 0; index < anchors.length; index++) {
    const upper = anchors[index];
    if (days === upper) return Number(prices[upper]);
    if (days < upper && index > 0) {
      const lower = anchors[index - 1];
      return Math.round(Number(prices[lower]) + (prices[upper] - prices[lower]) * (days - lower) / (upper - lower));
    }
  }
  const last = anchors[anchors.length - 1];
  return Math.round(prices[last] * days / last);
}

function cartItemKey(item) {
  if (isClothingItem(item)) return item.renewOrder
    ? `clothing-renew:${item.renewOrder}:${item.renewIndex}`
    : JSON.stringify(["clothing", item.postId, item.size || "", item.pickupDate || ""]);
  return Number(item.postId) > 0 ? `post:${Number(item.postId)}` : JSON.stringify([item.type || "", item.name]);
}

// Gộp cả giỏ cũ (mỗi lần thêm là một dòng, chưa có quantity).
function mergeCartItems(items) {
  const merged = new Map();
  items.forEach(item => {
    if (!item || typeof item.name !== "string") return;
    const quantity = Number(item.quantity ?? 1);
    const price = Number(item.price);
    if (!Number.isSafeInteger(quantity) || quantity < 1 || !Number.isFinite(price) || price < 0) return;
    const key = cartItemKey(item);
    const existing = merged.get(key);
    if (isGameItem(item)) {
      // Legacy quantities become rental days; new package selections replace the duration.
      const days = Number(item.rentalDays ?? quantity);
      if (!Number.isSafeInteger(days) || days < 1) return;
      const rentalDays = existing && !item.rentalDays ? (existing.rentalDays + days) : days;
      merged.set(key, { ...item, price, quantity: 1, rentalDays });
    }
    else if (isClothingItem(item)) merged.set(key, { ...item, price, quantity: 1 });
    else if (existing) existing.quantity += quantity;
    else merged.set(key, { ...item, price, quantity });
  });
  return [...merged.values()];
}

function escapeCartText(value) {
  return String(value).replace(/[&<>"']/g, char => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[char]);
}

let cartItems = mergeCartItems(readStoredList("doremonCart"));
saveStoredList("doremonCart", cartItems);
const cartItemsEl = document.getElementById("cartItems");
const cartTotalEl = document.getElementById("cartTotal");
const cartDrawerCountEl = document.getElementById("cartDrawerCount");

async function getGameConfigs(ids) {
  const data = new FormData();
  data.append("action", "doremon_game_quotes");
  data.append("nonce", doremonAuth.nonce);
  data.append("ids", [...new Set(ids)].join(","));
  const response = await fetch(doremonAuth.ajaxUrl, { method: "POST", body: data });
  const result = await response.json();
  if (!result.success) throw new Error(result.data?.message || "Không thể lấy giá Game. Vui lòng tải lại trang.");
  return result.data;
}

async function refreshGameCart() {
  const ids = cartItems.filter(isGameItem).map(item => Number(item.postId));
  if (!ids.length) return;
  const configs = await getGameConfigs(ids);
  let error = "";
  cartItems.forEach(item => {
    if (!isGameItem(item) || !ids.includes(Number(item.postId))) return;
    const config = configs[item.postId];
    if (!config || !config.available || !config.prices[1]) {
      item.quoteError = "Game chưa sẵn sàng. Vui lòng xoá khỏi giỏ hoặc liên hệ cửa hàng.";
      delete item.prices;
    } else if (item.rentalDays > config.maxDays) {
      item.quoteError = `Thời gian thuê tối đa ${config.maxDays} ngày. Vui lòng chọn lại gói.`;
      delete item.prices;
    } else {
      item.prices = config.prices;
      item.maxDays = config.maxDays;
      item.price = gamePriceForDays(config.prices, item.rentalDays);
      item.quantity = 1;
      delete item.quoteError;
    }
    error = item.quoteError || error;
  });
  saveStoredList("doremonCart", cartItems);
  renderCart();
  if (error) throw new Error(error);
}

let selectedGameConfig = null;
let selectedGameDays = null;
let gamePlanRequest = 0;
const gamePlanOptions = document.getElementById("gamePlanOptions");
const gamePlanSummary = document.getElementById("gamePlanSummary");
const gamePlanConfirm = document.getElementById("gamePlanConfirm");

async function openGamePlans(postId, opener) {
  if (!gamePlanModal) return;
  const request = ++gamePlanRequest;
  gamePlanOpener = opener;
  selectedGameConfig = null;
  selectedGameDays = null;
  gamePlanConfirm.disabled = true;
  gamePlanOptions.innerHTML = "";
  gamePlanSummary.textContent = "Đang tải các gói thuê…";
  document.getElementById("gamePlanTitle").textContent = "Thuê Game";
  openModal(gamePlanModal);
  gamePlanModal.inert = false;
  gamePlanModal.querySelector(".modal-close").focus();
  try {
    const configs = await getGameConfigs([postId]);
    if (request !== gamePlanRequest) return;
    const config = configs[postId];
    if (!config || !config.prices[1]) throw new Error("Game chưa có giá thuê. Vui lòng liên hệ cửa hàng.");
    selectedGameConfig = config;
    document.getElementById("gamePlanTitle").textContent = config.name;
    const daysList = Object.keys(config.prices).map(Number).sort((a, b) => a - b);
    const best = daysList.reduce((a, b) => config.prices[b] / b <= config.prices[a] / a ? b : a);
    gamePlanOptions.innerHTML = daysList.map(days => {
      const price = config.prices[days];
      const original = config.prices[1] * days;
      const saving = original - price;
      return `<button type="button" class="game-plan-card${days === best ? ' is-recommended' : ''}" data-game-days="${days}" aria-pressed="false">
        <span class="game-plan-badge">${days === best ? 'Lợi nhất / ngày' : days === 1 ? 'Trải nghiệm' : 'Chơi dài hơn'}</span>
        <span class="game-plan-days"><span>${days}</span><small>ngày</small></span>
        <strong class="game-plan-price">${formatVND(price)}</strong>
        <span class="game-plan-original">${saving > 0 ? `<s>${formatVND(original)}</s>` : 'Giá gốc'}</span>
        <span class="game-plan-saving">${saving > 0 ? `<span class="game-plan-discount">−${Math.round(saving / original * 100)}%</span><span>Tiết kiệm <span class="game-plan-saving-amount">${formatVND(saving)}</span></span>` : '<span class="game-plan-flexible">Linh hoạt mỗi ngày</span>'}</span>
        <span class="game-plan-check" aria-hidden="true">✓</span>
      </button>`;
    }).join("");
    gamePlanSummary.textContent = config.available ? "Chọn một gói để xem tổng tiền." : "Game đang cập nhật link tải. Vui lòng quay lại sau.";
  } catch (error) { if (request === gamePlanRequest) gamePlanSummary.textContent = error.message; }
}

gamePlanOptions?.addEventListener("click", event => {
  const button = event.target.closest("[data-game-days]");
  if (!button || !selectedGameConfig) return;
  selectedGameDays = Number(button.dataset.gameDays);
  gamePlanOptions.querySelectorAll("[data-game-days]").forEach(card => {
    const selected = card === button;
    card.classList.toggle("is-selected", selected);
    card.setAttribute("aria-pressed", String(selected));
  });
  gamePlanConfirm.disabled = !selectedGameConfig.available;
  gamePlanSummary.textContent = selectedGameConfig.available
    ? `${selectedGameDays} ngày · ${formatVND(selectedGameConfig.prices[selectedGameDays])} · Có thể thêm/bớt từng ngày trong giỏ.`
    : "Game đang cập nhật link tải. Vui lòng quay lại sau.";
});

gamePlanConfirm?.addEventListener("click", () => {
  if (!selectedGameConfig?.available || !selectedGameDays) return;
  const config = selectedGameConfig;
  cartItems = mergeCartItems([...cartItems, {
    name: config.name, postId: Number(config.postId), type: "doremon_game", quantity: 1,
    rentalDays: selectedGameDays, price: config.prices[selectedGameDays], prices: config.prices, maxDays: config.maxDays,
  }]);
  saveStoredList("doremonCart", cartItems);
  renderCart();
  openDrawer(cartDrawer);
  showToast(`${config.name} · ${selectedGameDays} ngày`, "Đã chọn gói thuê");
});

gamePlanModal?.addEventListener("keydown", event => {
  if (event.key !== "Tab") return;
  const focusable = [...gamePlanModal.querySelectorAll("button:not(:disabled)")];
  const first = focusable[0], last = focusable[focusable.length - 1];
  if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
  else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
});

document.querySelectorAll(".game-renew-btn").forEach(button => {
  button.addEventListener("click", () => openGamePlans(Number(button.dataset.postId), button));
});

const gameLibrary = document.getElementById("my-games");
if (gameLibrary) {
  let historyFilter = "all";
  const loadedAt = Date.now();
  const serverNow = Number(gameLibrary.dataset.serverNow) * 1000;
  const updateHistory = () => {
    let visible = 0;
    const activeIds = new Set();
    const now = (serverNow + Date.now() - loadedAt) / 1000;
    gameLibrary.querySelectorAll("[data-game-status]").forEach(card => {
      const expires = Number(card.dataset.expires);
      if (expires && now >= expires && card.dataset.gameStatus === "active") {
        card.dataset.gameStatus = "expired";
        const label = card.querySelector(".game-rental-status");
        label.textContent = "Đã hết hạn";
        label.className = "game-rental-status is-expired";
        card.querySelector(".game-access-download")?.remove();
        const renew = card.querySelector(".game-renew-btn");
        if (renew) renew.hidden = false;
      }
      if (card.dataset.gameStatus === "active") {
        activeIds.add(card.dataset.gameId);
        const seconds = Math.max(0, expires - now);
        card.querySelector(".game-time-remaining").textContent = seconds >= 86400
          ? `Còn lại: ${Math.ceil(seconds / 86400)} ngày` : `Còn lại: ${Math.max(1, Math.ceil(seconds / 3600))} giờ`;
      } else if (card.dataset.gameStatus === "expired") {
        card.querySelector(".game-time-remaining").textContent = "Gia hạn để tiếp tục tải game.";
      }
      card.hidden = historyFilter !== "all" && card.dataset.gameStatus !== historyFilter;
      if (!card.hidden) visible++;
    });
    document.getElementById("activeGameCount").textContent = activeIds.size;
    document.getElementById("gameHistoryEmpty").hidden = visible > 0;
  };
  gameLibrary.querySelectorAll("[data-game-history-filter]").forEach(button => {
    button.addEventListener("click", () => {
      historyFilter = button.dataset.gameHistoryFilter;
      gameLibrary.querySelectorAll("[data-game-history-filter]").forEach(other => {
        other.classList.toggle("is-active", other === button);
        other.setAttribute("aria-pressed", String(other === button));
      });
      updateHistory();
    });
  });
  updateHistory();
  setInterval(updateHistory, 30000);
  document.addEventListener("visibilitychange", () => { if (!document.hidden) updateHistory(); });
}

function cartTotal() {
  return cartItems.reduce((sum, item) => sum + item.price * item.quantity + (isClothingItem(item) ? Number(item.deposit || 0) : 0), 0);
}

function renderCart() {
  const count = cartItems.reduce((sum, item) => sum + item.quantity, 0);
  if (cartCount) cartCount.textContent = count;
  if (cartDrawerCountEl) cartDrawerCountEl.textContent = `(${count})`;
  const total = cartTotal();
  if (cartTotalEl) cartTotalEl.textContent = formatVND(total);
  const checkoutTotal = document.getElementById("checkoutTotal");
  if (checkoutTotal) checkoutTotal.textContent = formatVND(total);
  const hasGames = cartItems.some(isGameItem);
  const hasClothing = cartItems.some(isClothingItem);
  const cartLabel = document.getElementById("cartTotalLabel");
  const checkoutLabel = document.getElementById("checkoutTotalLabel");
  if (cartLabel) cartLabel.textContent = hasGames || hasClothing ? "Tạm tính" : "Tạm tính / ngày";
  if (checkoutLabel) checkoutLabel.textContent = hasGames || hasClothing ? "Tổng tiền" : "Tổng tiền / ngày";
  const pricingNote = document.getElementById("cartPricingNote");
  if (pricingNote) pricingNote.hidden = !hasGames;
  window.DoremonClothing?.renderBreakdown();

  if (!cartItemsEl) return;
  if (!cartItems.length) {
    cartItemsEl.innerHTML = '<p class="drawer-empty">Chưa có sản phẩm nào trong giỏ thuê.</p>';
    return;
  }

  cartItemsEl.innerHTML = cartItems.map((item, i) => isClothingItem(item)
    ? (window.DoremonClothing?.renderItem(item, i) || '<p class="drawer-empty">Đang tải thông tin quần áo…</p>')
    : `
    <div class="drawer-item cart-item">
      <div class="drawer-item-info">
        <h4 id="cart-item-name-${i}">${escapeCartText(item.name)}</h4>
        <span>${isGameItem(item) ? `Thời gian thuê: ${item.rentalDays} ngày` : `${formatVND(item.price)} / ngày`}</span>
        ${isGameItem(item) ? `<span>${item.quoteError ? escapeCartText(item.quoteError) : `${formatVND(item.price)} / kỳ thuê`}</span>` : ""}
        <button type="button" class="drawer-item-remove" data-remove-cart="${i}" aria-label="Xoá ${escapeCartText(item.name)} khỏi giỏ">Xoá</button>
      </div>
      <div class="cart-item-actions">
        <div class="cart-quantity" role="group" aria-labelledby="cart-item-name-${i}">
          <button type="button" data-cart-index="${i}" data-cart-change="-1" aria-label="${isGameItem(item) ? 'Giảm 1 ngày thuê' : 'Giảm số lượng'}" ${(isGameItem(item) ? item.rentalDays <= 1 || !item.prices : item.quantity === 1) ? "disabled" : ""}>−</button>
          <span class="cart-quantity-value" aria-live="polite" aria-label="${isGameItem(item) ? 'Số ngày thuê' : 'Số lượng'}">${isGameItem(item) ? item.rentalDays : item.quantity}</span>
          <button type="button" data-cart-index="${i}" data-cart-change="1" aria-label="${isGameItem(item) ? 'Thêm 1 ngày thuê' : 'Tăng số lượng'}" ${isGameItem(item) && (!item.prices || item.rentalDays >= item.maxDays) ? 'disabled' : ''}>+</button>
        </div>
        ${isGameItem(item) ? '<small class="cart-day-label">ngày thuê</small>' : ''}
        <strong class="cart-item-subtotal">${formatVND(item.price * item.quantity)}</strong>
      </div>
    </div>
  `).join("");
}

document.querySelectorAll(".rent-btn").forEach(button => {
  button.addEventListener("click", () => {
    if (button.dataset.type === "doremon_game") {
      openGamePlans(Number(button.dataset.postId), button);
      return;
    }
    if (button.dataset.type === "doremon_clothing") {
      window.DoremonClothing?.open({ postId: Number(button.dataset.postId) }, button);
      return;
    }
    const name = button.dataset.product;
    const price = Number(button.dataset.price || 0);
    cartItems = mergeCartItems([...cartItems, {
      name,
      price,
      postId: Number(button.dataset.postId || 0),
      type: button.dataset.type || "",
      quantity: 1,
    }]);
    saveStoredList("doremonCart", cartItems);
    renderCart();
    showToast(name);
  });
});

cartItemsEl?.addEventListener("click", e => {
  const button = e.target.closest("button[data-remove-cart], button[data-cart-change]");
  if (!button || !cartItemsEl.contains(button) || button.disabled) return;
  const removing = button.dataset.removeCart !== undefined;
  const idx = Number(removing ? button.dataset.removeCart : button.dataset.cartIndex);
  if (!Number.isInteger(idx) || !cartItems[idx]) return;
  if (removing) cartItems.splice(idx, 1);
  else if (isGameItem(cartItems[idx])) {
    const item = cartItems[idx];
    if (!item.prices) return;
    item.quantity = 1;
    item.rentalDays = Math.max(1, Math.min(item.maxDays, item.rentalDays + Number(button.dataset.cartChange)));
    item.price = gamePriceForDays(item.prices, item.rentalDays);
  }
  else cartItems[idx].quantity = Math.max(1, cartItems[idx].quantity + Number(button.dataset.cartChange));
  saveStoredList("doremonCart", cartItems);
  renderCart();
  if (!removing) {
    const value = isGameItem(cartItems[idx]) ? cartItems[idx].rentalDays : cartItems[idx].quantity;
    const change = value === 1 ? "1" : button.dataset.cartChange;
    cartItemsEl.querySelector(`[data-cart-index="${idx}"][data-cart-change="${change}"]`)?.focus({ preventScroll: true });
  }
});

document.getElementById("checkoutBtn")?.addEventListener("click", async () => {
  if (!cartItems.length) {
    showToast("Hãy thêm sản phẩm trước khi thuê", "Giỏ thuê đang trống");
    return;
  }
  if (cartItems.some(isClothingItem)) {
    if (!window.DoremonClothing || !await window.DoremonClothing.beforeCheckout()) return;
  }
  if (cartItems.some(isGameItem) && !doremonAuth.isLoggedIn) {
    sessionStorage.setItem("doremonGameCheckout", "1");
    openModal(authModal);
    showToast("Đăng nhập để lưu thời hạn và quyền tải Game vào tài khoản.", "Cần đăng nhập");
    return;
  }
  try { await refreshGameCart(); }
  catch (error) { showToast(error.message, "Chưa thể thanh toán"); return; }
  if (!cartItems.length) return;
  openModal(checkoutModal);
  const checkoutTotal = document.getElementById("checkoutTotal");
  if (checkoutTotal) {
    checkoutTotal.textContent = formatVND(cartTotal());
  }

  // Cập nhật phương thức COD chỉ hiển thị khi trong giỏ có Quần áo
  const hasClothing = cartItems.some(i => i.type === "doremon_clothing");
  const codOption = document.getElementById("paymentOptionCod");
  if (codOption) {
    codOption.style.display = hasClothing ? "flex" : "none";
    if (!hasClothing && document.querySelector('input[name="payment_method"]:checked')?.value === "cod") {
      const sepayRadio = document.querySelector('input[name="payment_method"][value="sepay"]');
      if (sepayRadio) sepayRadio.checked = true;
      document.querySelectorAll(".payment-option-card").forEach(c => c.classList.remove("active"));
      document.querySelector('.payment-option-card[data-method="sepay"]')?.classList.add("active");
    }
  }

  // Cập nhật số dư ví trong checkout
  const checkoutWalletBadge = document.getElementById("checkoutWalletBadge");
  if (checkoutWalletBadge && doremonAuth.walletBalanceFormatted) {
    checkoutWalletBadge.textContent = "Số dư: " + doremonAuth.walletBalanceFormatted;
  }
});

// Chuyển đổi phương thức thanh toán trong Checkout Modal
document.querySelectorAll(".payment-option-card").forEach(card => {
  card.addEventListener("click", () => {
    document.querySelectorAll(".payment-option-card").forEach(c => c.classList.remove("active"));
    card.classList.add("active");
    const radio = card.querySelector('input[type="radio"]');
    if (radio) radio.checked = true;

    const method = card.dataset.method;
    const submitBtn = document.getElementById("checkoutSubmitBtn");
    if (submitBtn) {
      if (method === "wallet") {
        submitBtn.innerHTML = 'Thanh toán bằng Ví <span>💳</span>';
      } else if (method === "cod") {
        submitBtn.innerHTML = 'Xác nhận đặt thuê COD <span>📦</span>';
      } else {
        submitBtn.innerHTML = 'Xác nhận & Lấy mã QR SePay <span>⚡</span>';
      }
    }
  });
});

renderWishlist();
renderCart();
refreshGameCart().catch(error => showToast(error.message, "Chưa cập nhật được giá Game"));
if (doremonAuth.isLoggedIn && sessionStorage.getItem("doremonResumeCheckout") === "1") {
  sessionStorage.removeItem("doremonResumeCheckout");
  openDrawer(cartDrawer);
}

const checkoutForm = document.getElementById("checkoutForm");
checkoutForm?.addEventListener("submit", async event => {
  event.preventDefault();
  const submitButton = checkoutForm.querySelector("button[type='submit']");
  submitButton.disabled = true;
  const data = new FormData(checkoutForm);
  data.append("action", "doremon_create_rental_order");
  data.append("nonce", doremonAuth.nonce);
  data.append("items", JSON.stringify(cartItems));
  try {
    const response = await fetch(doremonAuth.ajaxUrl, { method: "POST", body: data });
    const result = await response.json();
    if (!result.success) {
      if (result.data?.refresh_clothing) { await window.DoremonClothing?.refreshCart(); openDrawer(cartDrawer); }
      if (result.data?.refresh_prices) { await refreshGameCart(); closeAllPanels(); openDrawer(cartDrawer); }
      if (result.data?.need_topup) {
        showToast(result.data.message, "Ví không đủ số dư");
        setTimeout(() => {
          closeAllPanels();
          openModal(walletTopupModal);
        }, 800);
        return;
      }
      throw new Error(result.data?.message || "Không thể lưu đơn thuê.");
    }

    // Nếu đơn hàng yêu cầu quét mã QR thanh toán SePay (hoặc cọc COD)
    if (result.data?.requires_payment) {
      closeAllPanels();
      startSepayPayment(result.data);
      return;
    }

    // Đơn miễn phí, thanh toán qua Ví, hoặc đơn COD hoàn tất
    cartItems = [];
    saveStoredList("doremonCart", cartItems);
    renderCart();
    checkoutForm.reset();
    closeAllPanels();

    if (result.data?.new_wallet_balance_format) {
      updateGlobalWalletBalance(result.data.new_wallet_balance_format, result.data.new_wallet_balance);
    }

    showToast(result.data.message || "Đặt đơn thành công!", "Hoàn tất");
    if (result.data.game_downloads?.length) {
      showGameDownloads(result.data.game_downloads);
    }
    if (result.data.has_clothing && document.getElementById("my-clothes")) {
      window.location.href = result.data.account_url + "?rental_updated=" + Date.now() + "#my-clothes";
      return;
    }
    if (document.getElementById("my-games") && result.data.game_downloads?.length) {
      window.location.href = result.data.account_url + "?rental_updated=" + Date.now() + "#my-games";
    }
  } catch (error) {
    showToast(error.message, "Thanh toán chưa thành công");
  } finally {
    submitButton.disabled = false;
  }
});

/* ---------- SePay VietQR Payment Logic ---------- */
function stopSepayPolling() {
  if (sepayPollingInterval) {
    clearInterval(sepayPollingInterval);
    sepayPollingInterval = null;
  }
  if (sepayCountdownInterval) {
    clearInterval(sepayCountdownInterval);
    sepayCountdownInterval = null;
  }
}

function startSepayPayment(data) {
  currentSepayOrderId = data.order_id;
  currentSepayNonce = data.check_nonce;

  const qrImg = document.getElementById("sepayQrImage");
  const amountEl = document.getElementById("sepayAmount");
  const bankNameEl = document.getElementById("sepayBankName");
  const accHolderEl = document.getElementById("sepayAccountHolder");
  const accNumEl = document.getElementById("sepayAccountNumber");
  const remarkEl = document.getElementById("sepayRemark");
  const statusPill = document.getElementById("sepayStatusPill");
  const statusText = document.getElementById("sepayStatusText");
  const timerEl = document.getElementById("sepayTimer");

  if (qrImg) qrImg.src = data.qr_url;
  if (amountEl) amountEl.textContent = data.total_formatted || formatVND(data.total);
  if (bankNameEl) bankNameEl.textContent = data.bank_name ? `${data.bank_name} (${data.bank_code || ''})` : (data.bank_code || '—');
  if (accHolderEl) accHolderEl.textContent = data.account_holder || '—';
  if (accNumEl) accNumEl.textContent = data.account_number || '—';
  if (remarkEl) remarkEl.textContent = data.remark || '—';

  if (statusPill) statusPill.classList.remove("success");
  if (statusText) statusText.textContent = "Đang chờ bạn quét mã...";

  let timeLeft = 15 * 60;
  if (timerEl) timerEl.textContent = "15:00";
  stopSepayPolling();

  sepayCountdownInterval = setInterval(() => {
    timeLeft--;
    if (timeLeft <= 0) {
      stopSepayPolling();
      if (timerEl) timerEl.textContent = "Hết hạn";
      if (statusText) statusText.textContent = "Mã QR đã hết hạn, vui lòng đặt lại đơn.";
      return;
    }
    const mins = Math.floor(timeLeft / 60);
    const secs = timeLeft % 60;
    if (timerEl) timerEl.textContent = `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
  }, 1000);

  if (sepayModal) openModal(sepayModal);

  // Polling trạng thái thanh toán mỗi 3 giây
  sepayPollingInterval = setInterval(() => {
    checkSepayPaymentStatus(false);
  }, 3000);
}

async function checkSepayPaymentStatus(isManual = false) {
  if (!currentSepayOrderId || !currentSepayNonce) return;

  const checkBtn = document.getElementById("sepayCheckBtn");
  if (isManual && checkBtn) {
    checkBtn.classList.add("checking");
    checkBtn.disabled = true;
  }

  try {
    const body = new FormData();
    body.append("action", "doremon_check_order_payment");
    body.append("order_id", currentSepayOrderId);
    body.append("check_nonce", currentSepayNonce);

    const res = await fetch(doremonAuth.ajaxUrl, {
      method: "POST",
      body: body
    });
    const result = await res.json();

    if (result.success && result.data?.paid) {
      stopSepayPolling();

      const statusPill = document.getElementById("sepayStatusPill");
      const statusText = document.getElementById("sepayStatusText");
      if (statusPill) statusPill.classList.add("success");
      if (statusText) statusText.textContent = "✓ Thanh toán thành công!";

      // Xoá giỏ hàng sau khi đơn hàng đã thanh toán thành công
      cartItems = [];
      saveStoredList("doremonCart", cartItems);
      renderCart();
      checkoutForm?.reset();

      showToast(result.data.message || "Thanh toán thành công!", "Hoàn tất đơn hàng");

      setTimeout(() => {
        closeAllPanels();
        if (result.data.game_downloads?.length) {
          showGameDownloads(result.data.game_downloads);
        }
        if (result.data.has_clothing && document.getElementById("my-clothes")) {
          window.location.href = (result.data.account_url || "") + "?rental_updated=" + Date.now() + "#my-clothes";
          return;
        }
        if (document.getElementById("my-games") && result.data.game_downloads?.length) {
          window.location.href = (result.data.account_url || "") + "?rental_updated=" + Date.now() + "#my-games";
        }
      }, 1500);
    } else if (isManual) {
      showToast("Hệ thống chưa nhận được thanh toán. Nếu bạn vừa chuyển, vui lòng đợi 5-10 giây để SePay đồng bộ.", "Đang kiểm tra");
    }
  } catch (err) {
    if (isManual) {
      showToast("Lỗi khi kiểm tra thanh toán. Vui lòng thử lại.", "Lỗi kết nối");
    }
  } finally {
    if (isManual && checkBtn) {
      checkBtn.classList.remove("checking");
      checkBtn.disabled = false;
    }
  }
}

document.getElementById("sepayCheckBtn")?.addEventListener("click", () => {
  checkSepayPaymentStatus(true);
});

// Nút sao chép 1 chạm thông tin chuyển khoản SePay
document.addEventListener("click", e => {
  const copyBtn = e.target.closest(".sepay-copy-btn");
  if (!copyBtn) return;
  const targetId = copyBtn.dataset.copyTarget;
  const targetEl = document.getElementById(targetId);
  if (!targetEl) return;

  let text = targetEl.textContent.trim();
  if (targetId === "sepayAmount") {
    text = text.replace(/[^0-9]/g, "");
  }

  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(text).then(() => {
      const orig = copyBtn.textContent;
      copyBtn.textContent = "✓ Đã chép";
      copyBtn.classList.add("copied");
      setTimeout(() => {
        copyBtn.textContent = orig;
        copyBtn.classList.remove("copied");
      }, 1800);
    }).catch(() => fallbackCopy(text, copyBtn));
  } else {
    fallbackCopy(text, copyBtn);
  }
});

function fallbackCopy(text, btn) {
  const textarea = document.createElement("textarea");
  textarea.value = text;
  textarea.style.position = "fixed";
  textarea.style.opacity = "0";
  document.body.appendChild(textarea);
  textarea.select();
  try {
    document.execCommand("copy");
    const orig = btn.textContent;
    btn.textContent = "✓ Đã chép";
    btn.classList.add("copied");
    setTimeout(() => {
      btn.textContent = orig;
      btn.classList.remove("copied");
    }, 1800);
  } catch (err) {
    showToast("Không thể sao chép tự động, vui lòng bôi đen để chép.", "Lỗi");
  }
  document.body.removeChild(textarea);
}

/* ---------- auth modal ---------- */
const loginForm = document.getElementById("loginForm");
const registerForm = document.getElementById("registerForm");

document.querySelectorAll(".modal-tab").forEach(tab => {
  tab.addEventListener("click", () => {
    document.querySelectorAll(".modal-tab").forEach(t => t.classList.remove("active"));
    tab.classList.add("active");
    const target = tab.dataset.tab;
    loginForm.classList.toggle("hidden", target !== "login");
    registerForm.classList.toggle("hidden", target !== "register");
  });
});

async function submitAuthForm(form, action) {
  const submitButton = form.querySelector("button[type='submit']");
  submitButton.disabled = true;
  const data = new FormData(form);
  data.append("action", action);
  data.append("nonce", doremonAuth.nonce);
  try {
    const response = await fetch(doremonAuth.ajaxUrl, { method: "POST", body: data });
    const result = await response.json();
    if (!result.success) throw new Error(result.data?.message || "Không thể xử lý yêu cầu.");
    if (sessionStorage.getItem("doremonGameCheckout") === "1" && !doremonAuth.isLoggedIn && result.data.userId) {
      const targetKey = `doremonCart_user_${result.data.userId}`;
      let existing = [];
      try { existing = JSON.parse(localStorage.getItem(targetKey) || "[]"); } catch {}
      localStorage.setItem(targetKey, JSON.stringify(mergeCartItems([...(Array.isArray(existing) ? existing : []), ...cartItems])));
      localStorage.removeItem("doremonCart_guest");
      sessionStorage.setItem("doremonResumeCheckout", "1");
      sessionStorage.removeItem("doremonGameCheckout");
    }
    window.location.href = result.data.redirect;
  } catch (error) {
    const errorTitle = action === "doremon_register" ? "Đăng ký chưa thành công" : "Đăng nhập chưa thành công";
    showToast(error.message, errorTitle);
    submitButton.disabled = false;
  }
}

loginForm?.addEventListener("submit", e => {
  e.preventDefault();
  submitAuthForm(loginForm, "doremon_login");
});

registerForm?.addEventListener("submit", e => {
  e.preventDefault();
  submitAuthForm(registerForm, "doremon_register");
});

/* ---------- lightweight water feedback for Game UI ---------- */
(() => {
  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
  const targets = ".game-plan-card, .game-plan-dialog > .btn, .game-hero-actions .rental-btn, .account-games .rental-btn, .game-history-filters button, .game-card-rent, .single-rental-actions .rent-btn[data-type='doremon_game']";
  document.addEventListener("click", event => {
    const button = event.target.closest(targets);
    if (!button || button.disabled || reducedMotion.matches) return;
    const bounds = button.getBoundingClientRect();
    if (!bounds.width || !bounds.height) return;
    // Keep at most two rings per control during repeated clicks.
    const existing = button.querySelectorAll(".water-ripple");
    if (existing.length >= 2) existing[0].remove();
    const ripple = document.createElement("span");
    ripple.className = "water-ripple";
    ripple.setAttribute("aria-hidden", "true");
    const x = event.detail ? event.clientX - bounds.left : bounds.width / 2;
    const y = event.detail ? event.clientY - bounds.top : bounds.height / 2;
    const diameter = Math.hypot(Math.max(x, bounds.width - x), Math.max(y, bounds.height - y)) * 2;
    ripple.style.setProperty("--ripple-x", `${x}px`);
    ripple.style.setProperty("--ripple-y", `${y}px`);
    ripple.style.setProperty("--ripple-size", `${diameter}px`);
    button.appendChild(ripple);
    ripple.addEventListener("animationend", () => ripple.remove(), { once: true });
    window.setTimeout(() => ripple.remove(), 1100);
  }, true);
})();

/* ---------- filters ---------- */
const filters = document.querySelectorAll(".filter");
const products = document.querySelectorAll(".product-card");

filters.forEach(filter => {
  filter.addEventListener("click", () => {
    filters.forEach(f => f.classList.remove("active"));
    filter.classList.add("active");
    const value = filter.dataset.filter;

    products.forEach(product => {
      const match = value === "all" || product.dataset.category === value;
      product.style.display = match ? "" : "none";
    });
  });
});

/* ---------- scroll reveal ---------- */
const observer = new IntersectionObserver(entries => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add("visible");
      observer.unobserve(entry.target);
    }
  });
}, { threshold: 0.08 });

document.querySelectorAll(".reveal").forEach(el => observer.observe(el));

/* ---------- active section nav highlight ---------- */
const sections = document.querySelectorAll("main section[id]");
const links = document.querySelectorAll(".nav-links a");

const sectionObserver = new IntersectionObserver(entries => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      links.forEach(link => link.classList.remove("active"));
      const active = document.querySelector(`.nav-links a[href="#${entry.target.id}"]`);
      active?.classList.add("active");
    }
  });
}, { rootMargin: "-35% 0px -55% 0px" });

sections.forEach(section => sectionObserver.observe(section));

/* ---------- live search ---------- */
searchInput?.addEventListener("input", () => {
  const query = searchInput.value.trim().toLowerCase();
  if (!query) {
    products.forEach(p => p.style.display = "");
    return;
  }

  products.forEach(product => {
    const name = product.dataset.name.toLowerCase();
    product.style.display = name.includes(query) ? "" : "none";
  });
});

/* ---------- custom cursor ---------- */
(function initCustomCursor() {
  const cursorDot = document.getElementById("cursorDot");
  const cursorRing = document.getElementById("cursorRing");
  if (!cursorDot || !cursorRing) return;

  const supportsFinePointer = window.matchMedia("(pointer: fine)").matches;
  const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  if (!supportsFinePointer || prefersReducedMotion) {
    cursorDot.remove();
    cursorRing.remove();
    return;
  }

  document.body.classList.add("has-custom-cursor");

  let mouseX = window.innerWidth / 2;
  let mouseY = window.innerHeight / 2;
  let ringX = mouseX;
  let ringY = mouseY;
  let lastRippleX = mouseX;
  let lastRippleY = mouseY;
  let lastRippleTime = 0;

  window.addEventListener("mousemove", e => {
    mouseX = e.clientX;
    mouseY = e.clientY;
    cursorDot.style.transform = `translate(${mouseX}px, ${mouseY}px) translate(-50%, -50%)`;

    const now = performance.now();
    const distance = Math.hypot(mouseX - lastRippleX, mouseY - lastRippleY);
    if (distance < 18 || now - lastRippleTime < 55) return;

    const ripple = document.createElement("span");
    ripple.className = "cursor-ripple";
    ripple.style.left = `${mouseX}px`;
    ripple.style.top = `${mouseY}px`;
    document.body.appendChild(ripple);
    ripple.addEventListener("animationend", () => ripple.remove(), { once: true });
    lastRippleX = mouseX;
    lastRippleY = mouseY;
    lastRippleTime = now;
  });

  function loop() {
    ringX += (mouseX - ringX) * 0.16;
    ringY += (mouseY - ringY) * 0.16;
    cursorRing.style.transform = `translate(${ringX}px, ${ringY}px) translate(-50%, -50%)`;
    requestAnimationFrame(loop);
  }
  loop();

  const hoverSelector = "a, button, input, .product-card, .category-card";

  document.addEventListener("mouseover", e => {
    if (e.target.closest(hoverSelector)) cursorRing.classList.add("hover");
  });
  document.addEventListener("mouseout", e => {
    if (e.target.closest(hoverSelector)) cursorRing.classList.remove("hover");
  });
  document.addEventListener("mousedown", () => cursorDot.classList.add("press"));
  document.addEventListener("mouseup", () => cursorDot.classList.remove("press"));

  document.addEventListener("mouseleave", () => {
    cursorDot.classList.add("hidden-cursor");
    cursorRing.classList.add("hidden-cursor");
    document.querySelectorAll(".cursor-ripple").forEach(ripple => ripple.remove());
  });
  document.addEventListener("mouseenter", () => {
    cursorDot.classList.remove("hidden-cursor");
    cursorRing.classList.remove("hidden-cursor");
  });
})();

document.addEventListener('DOMContentLoaded',function(){function setup(gridId,filtersId,searchId,emptyId){const grid=document.getElementById(gridId),filters=document.getElementById(filtersId),search=document.getElementById(searchId),empty=document.getElementById(emptyId);if(!grid||!filters)return;const cards=[...grid.querySelectorAll('.rental-card')];let active='all';function update(){const q=search?search.value.trim().toLowerCase():'';let n=0;cards.forEach(c=>{const ok=(active==='all'||(c.dataset.category||'').split(' ').includes(active))&&(!q||(c.dataset.name||'').toLowerCase().includes(q));c.style.display=ok?'':'none';if(ok)n++});if(empty)empty.style.display=n?'none':'block'}filters.addEventListener('click',e=>{const b=e.target.closest('button[data-filter]');if(!b)return;active=b.dataset.filter;filters.querySelectorAll('button').forEach(x=>x.classList.remove('is-active'));b.classList.add('is-active');update()});if(search)search.addEventListener('input',update);update()}setup('gameGrid','gameFilters','gameSearch','gameEmpty');setup('clothesGrid','clothesFilters','clothesSearch','clothesEmpty')});


/* ==========================================================================
   WALLET TOPUP & SCRATCH CARD LOGIC
   ========================================================================== */

/* Đồng bộ số dư ví trên toàn trang */
function updateGlobalWalletBalance(formatted, raw) {
  if (raw !== undefined) doremonAuth.walletBalance = raw;
  if (formatted) doremonAuth.walletBalanceFormatted = formatted;
  document.querySelectorAll("#headerWalletBalance, #topupCurrentBalance, #accountSummaryWallet").forEach(el => {
    el.textContent = formatted;
  });
  const checkoutBadge = document.getElementById("checkoutWalletBadge");
  if (checkoutBadge) checkoutBadge.textContent = "Số dư: " + formatted;
}

/* Các nút kích hoạt mở Modal Nạp Ví */
document.querySelectorAll("#walletNavChip, #dropdownTopupWallet, #accountHeroTopupBtn, #openTopupModalBtn, #historyTopupTrigger").forEach(btn => {
  btn.addEventListener("click", e => {
    e.preventDefault();
    if (!doremonAuth.isLoggedIn) {
      showToast("Vui lòng đăng nhập để sử dụng và nạp tiền vào ví.", "Yêu cầu đăng nhập");
      openModal(authModal);
      return;
    }
    const currentBalEl = document.getElementById("topupCurrentBalance");
    if (currentBalEl && doremonAuth.walletBalanceFormatted) {
      currentBalEl.textContent = doremonAuth.walletBalanceFormatted;
    }
    openModal(walletTopupModal);
  });
});

/* Chuyển tab trong Modal Nạp Ví (SePay / Thẻ Cào) */
document.querySelectorAll(".topup-tab-btn").forEach(tab => {
  tab.addEventListener("click", () => {
    document.querySelectorAll(".topup-tab-btn").forEach(t => t.classList.remove("active"));
    document.querySelectorAll(".topup-tab-content").forEach(c => c.classList.remove("active"));
    tab.classList.add("active");
    const targetId = tab.dataset.topupTab === "sepay" ? "topupTabSepay" : "topupTabCard";
    document.getElementById(targetId)?.classList.add("active");
  });
});

/* Chọn nhanh các mức nạp */
document.querySelectorAll(".topup-preset-btn").forEach(btn => {
  btn.addEventListener("click", () => {
    document.querySelectorAll(".topup-preset-btn").forEach(b => b.classList.remove("active"));
    btn.classList.add("active");
    const customInput = document.getElementById("topupCustomAmount");
    if (customInput) customInput.value = btn.dataset.amount;
  });
});

document.getElementById("topupCustomAmount")?.addEventListener("input", e => {
  document.querySelectorAll(".topup-preset-btn").forEach(b => {
    b.classList.toggle("active", b.dataset.amount === e.target.value);
  });
});

/* Gửi yêu cầu nạp ví qua VietQR SePay */
document.getElementById("topupSepayForm")?.addEventListener("submit", async e => {
  e.preventDefault();
  const btn = document.getElementById("topupSepaySubmitBtn");
  btn.disabled = true;
  const amount = document.getElementById("topupCustomAmount")?.value || 50000;
  const body = new FormData();
  body.append("action", "doremon_create_wallet_topup");
  body.append("nonce", doremonAuth.nonce);
  body.append("amount", amount);

  try {
    const res = await fetch(doremonAuth.ajaxUrl, { method: "POST", body });
    const result = await res.json();
    if (!result.success) throw new Error(result.data?.message || "Lỗi tạo mã nạp ví");

    const qrBox = document.getElementById("topupQrResult");
    if (qrBox) {
      qrBox.style.display = "flex";
      document.getElementById("topupQrImage").src = result.data.qr_url;
      document.getElementById("topupMetaAmount").textContent = result.data.amount_formatted;
      document.getElementById("topupMetaRemark").textContent = result.data.remark;
      const statusPill = document.getElementById("topupStatusPill");
      if (statusPill) statusPill.classList.remove("success");
      document.getElementById("topupStatusText").textContent = "Đang chờ bạn quét mã...";
    }

    stopWalletTopupPolling();
    const checkToken = result.data.check_token;
    walletTopupPolling = setInterval(async () => {
      const pollBody = new FormData();
      pollBody.append("action", "doremon_check_wallet_topup");
      pollBody.append("check_token", checkToken);
      try {
        const pollRes = await fetch(doremonAuth.ajaxUrl, { method: "POST", body: pollBody });
        const pollData = await pollRes.json();
        if (pollData.success && pollData.data?.topped_up) {
          stopWalletTopupPolling();
          updateGlobalWalletBalance(pollData.data.new_balance_format, pollData.data.new_balance);
          const statusPill = document.getElementById("topupStatusPill");
          if (statusPill) statusPill.classList.add("success");
          document.getElementById("topupStatusText").textContent = "✓ Nạp ví thành công!";
          showToast(pollData.data.message, "Đã cộng tiền vào ví");
          setTimeout(() => {
            closeAllPanels();
            if (qrBox) qrBox.style.display = "none";
          }, 1800);
        }
      } catch (_) {}
    }, 2500);
  } catch (err) {
    showToast(err.message, "Lỗi nạp tiền");
  } finally {
    btn.disabled = false;
  }
});

/* Tính chiết khấu thẻ cào */
const cardDiscounts = {
  VIETTEL: 18,
  VINAPHONE: 18,
  MOBIFONE: 19,
  VNMOBI: 20,
  ZING: 16,
  GARENA: 15,
  GATE: 16
};

function updateCardPreview() {
  const type = document.getElementById("cardTypeSelect")?.value || "VIETTEL";
  const val = parseInt(document.getElementById("cardValueSelect")?.value || "50000", 10);
  const discount = cardDiscounts[type] || 18;
  const received = Math.round(val * (100 - discount) / 100);
  const preview = document.getElementById("cardReceivedPreview");
  if (preview) preview.textContent = formatVND(received) + ` (Chiết khấu ${discount}%)`;
}
document.getElementById("cardTypeSelect")?.addEventListener("change", updateCardPreview);
document.getElementById("cardValueSelect")?.addEventListener("change", updateCardPreview);
updateCardPreview();

/* Gửi nạp thẻ cào */
document.getElementById("topupCardForm")?.addEventListener("submit", async e => {
  e.preventDefault();
  const form = e.target;
  const btn = document.getElementById("topupCardSubmitBtn");
  btn.disabled = true;
  const body = new FormData(form);
  body.append("action", "doremon_submit_scratch_card");
  body.append("nonce", doremonAuth.nonce);

  try {
    const res = await fetch(doremonAuth.ajaxUrl, { method: "POST", body });
    const result = await res.json();
    if (!result.success) throw new Error(result.data?.message || "Lỗi gửi thẻ cào");
    form.reset();
    updateCardPreview();
    showToast(result.data.message, "Đã gửi thẻ cào thành công");
    setTimeout(() => closeAllPanels(), 3000);
  } catch (err) {
    showToast(err.message, "Lỗi nạp thẻ");
  } finally {
    btn.disabled = false;
  }
});
