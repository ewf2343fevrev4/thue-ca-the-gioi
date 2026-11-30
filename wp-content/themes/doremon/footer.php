  <footer id="footer">
    <div class="container footer-top">
      <div class="footer-brand">
        <a class="brand" href="#home"><span class="brand-mark">T</span><span>THUÊ CẢ THẾ GIỚI</span></a>
        <p>Nền tảng cho thuê mọi thứ bạn cần.<br>Thuê ít hơn. Trải nghiệm nhiều hơn.</p>
      </div>
      <div class="footer-column"><h4>Khám phá</h4><a href="#categories">Thuê Game</a><a href="#categories">Thuê Quần Áo</a><a href="#featured">Sản phẩm nổi bật</a></div>
      <div class="footer-column"><h4>Hỗ trợ</h4><a href="<?php echo esc_url( doremon_support_page_url() ); ?>">Liên hệ</a><a href="<?php echo esc_url( doremon_support_page_url() ); ?>#faq">FAQ</a><a href="<?php echo esc_url( doremon_support_page_url() ); ?>">Chính sách thuê</a></div>
      <div class="footer-column"><h4>Theo dõi</h4><a href="https://www.facebook.com/share/1BDvDEHN2C/?mibextid=wwXIfr">Facebook ↗</a><a href="https://www.instagram.com/zzkdzz_?stkn=MWxmanhramVvdDZzMw%3D%3D&utm_source=qr">Instagram ↗</a><a href="https://www.tiktok.com/@kdfrotf?_r=1&_t=ZS-99Y6KN6d433">TikTok ↗</a></div>
    </div>
    <div class="container footer-bottom"><span>© 2026 Thuê Cả Thế Giới.</span><span>Made for more experiences.</span></div>
  </footer>

  <div class="overlay" id="overlay"></div>

  <aside class="drawer" id="cartDrawer" aria-hidden="true">
    <div class="drawer-head">
      <h3>Giỏ thuê <span id="cartDrawerCount">(0)</span></h3>
      <button class="drawer-close" data-close-panel aria-label="Đóng">✕</button>
    </div>
    <div class="drawer-body" id="cartItems">
      <p class="drawer-empty">Chưa có sản phẩm nào trong giỏ thuê.</p>
    </div>
    <div class="drawer-foot">
      <div class="drawer-total"><span id="cartTotalLabel">Tạm tính / ngày</span><strong id="cartTotal">0đ</strong></div>
      <p class="cart-pricing-note" id="cartPricingNote" hidden>Game tính trọn thời gian thuê; quần áo giữ giá theo ngày.</p>
      <div class="clothing-cart-breakdown" id="clothingCartBreakdown" hidden></div>
      <button class="btn btn-primary drawer-checkout" id="checkoutBtn">Tiến hành thuê <span>↗</span></button>
    </div>
  </aside>

  <aside class="drawer" id="wishDrawer" aria-hidden="true">
    <div class="drawer-head">
      <h3>Yêu thích <span id="wishDrawerCount">(0)</span></h3>
      <button class="drawer-close" data-close-panel aria-label="Đóng">✕</button>
    </div>
    <div class="drawer-body" id="wishItems">
      <p class="drawer-empty">Bạn chưa thích sản phẩm nào.</p>
    </div>
  </aside>

  <div class="modal game-plan-modal" id="gamePlanModal" role="dialog" aria-modal="true" aria-labelledby="gamePlanTitle" aria-hidden="true" inert>
    <div class="modal-card game-plan-dialog">
      <button type="button" class="modal-close" data-close-panel aria-label="Đóng chọn gói">✕</button>
      <span class="section-kicker">CHỌN THỜI GIAN CỦA BẠN</span>
      <h3 id="gamePlanTitle">Thuê Game</h3>
      <p class="game-plan-intro">Một game, trọn trải nghiệm. Chọn thời gian phù hợp với bạn.</p>
      <div class="game-plan-grid" id="gamePlanOptions" role="group" aria-label="Các gói thuê game"></div>
      <p id="gamePlanSummary" class="game-plan-summary" aria-live="polite"></p>
      <button type="button" class="btn btn-primary" id="gamePlanConfirm" disabled>Thêm gói vào giỏ <span>↗</span></button>
    </div>
  </div>

  <div class="modal" id="authModal" aria-hidden="true">
    <div class="modal-card">
      <button class="modal-close" data-close-panel aria-label="Đóng">✕</button>
      <div class="modal-tabs">
        <button class="modal-tab active" data-tab="login" type="button">Đăng nhập</button>
        <button class="modal-tab" data-tab="register" type="button">Đăng ký</button>
      </div>
      <form class="modal-form" id="loginForm">
        <label>Email<input name="email" type="email" required placeholder="ban@email.com"></label>
        <label>Mật khẩu<input name="password" type="password" minlength="6" required placeholder="••••••••"></label>
        <button class="btn btn-primary" type="submit">Đăng nhập <span>↗</span></button>
      </form>
      <form class="modal-form hidden" id="registerForm">
        <label>Họ tên<input name="name" type="text" required placeholder="Nguyễn Văn A"></label>
        <label>Email<input name="email" type="email" required placeholder="ban@email.com"></label>
        <label>Mật khẩu<input name="password" type="password" minlength="6" required placeholder="••••••••"></label>
        <button class="btn btn-primary" type="submit">Tạo tài khoản <span>↗</span></button>
      </form>
    </div>
  </div>

  <div class="modal" id="checkoutModal" aria-hidden="true">
    <div class="modal-card checkout-card">
      <button class="modal-close" data-close-panel aria-label="Đóng">✕</button>
      <div class="modal-heading"><span class="section-kicker">THANH TOÁN THUÊ</span><h3>Thông tin người thuê</h3><p>Nhập thông tin để hoàn tất đơn thuê.</p></div>
      <form class="modal-form" id="checkoutForm">
        <label>Họ và tên<input name="customer_name" type="text" required placeholder="Nguyễn Văn A"></label>
        <label>Email<input name="customer_email" type="email" required placeholder="ban@email.com"></label>
        <label>Số điện thoại<input name="customer_phone" type="tel" required placeholder="09xxxxxxxx"></label>
        <label>Địa chỉ nhận hàng<textarea name="customer_address" required rows="3" placeholder="Số nhà, đường, quận/huyện, tỉnh/thành"></textarea></label>
        <div class="clothing-cart-breakdown" id="clothingCheckoutBreakdown" hidden></div>

        <!-- Khung chọn Phương thức thanh toán Cyberpunk -->
        <div class="payment-method-group">
          <span class="payment-group-label">PHƯƠNG THỨC THANH TOÁN</span>
          
          <label class="payment-option-card active" data-method="sepay">
            <input type="radio" name="payment_method" value="sepay" checked>
            <div class="payment-option-icon">⚡</div>
            <div class="payment-option-content">
              <strong>Mã VietQR SePay</strong>
              <small>Quét mã qua app ngân hàng hoặc MoMo, xác nhận sau 3 giây.</small>
            </div>
            <span class="payment-option-radio-mark"></span>
          </label>

          <label class="payment-option-card" data-method="wallet" id="paymentOptionWallet">
            <input type="radio" name="payment_method" value="wallet">
            <div class="payment-option-icon">💳</div>
            <div class="payment-option-content">
              <div class="payment-option-title-row">
                <strong>Ví số dư tài khoản</strong>
                <span class="payment-wallet-tag" id="checkoutWalletBadge">Số dư: <?php echo esc_html( is_user_logged_in() && function_exists( 'doremon_get_user_wallet_balance' ) ? number_format_i18n( doremon_get_user_wallet_balance( get_current_user_id() ) ) . 'đ' : '0đ' ); ?></span>
              </div>
              <small id="checkoutWalletDesc">Thanh toán 1-chạm trừ ví ngay tức thì.</small>
            </div>
            <span class="payment-option-radio-mark"></span>
          </label>

          <label class="payment-option-card" data-method="cod" id="paymentOptionCod" style="display:none;">
            <input type="radio" name="payment_method" value="cod">
            <div class="payment-option-icon">📦</div>
            <div class="payment-option-content">
              <strong>Thanh toán khi nhận hàng (COD)</strong>
              <small id="checkoutCodDesc">Dành cho Quần áo: Cọc giữ đồ qua QR, tiền thuê trả shipper khi nhận đồ.</small>
            </div>
            <span class="payment-option-radio-mark"></span>
          </label>
        </div>

        <div class="checkout-summary"><span id="checkoutTotalLabel">Tổng tiền / ngày</span><strong id="checkoutTotal">0đ</strong></div>
        <button class="btn btn-primary" type="submit" id="checkoutSubmitBtn">Xác nhận thanh toán <span>↗</span></button>
      </form>
    </div>
  </div>

  <div class="modal sepay-modal" id="sepayModal" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="modal-card sepay-card">
      <button class="modal-close" data-close-panel aria-label="Đóng">✕</button>
      <div class="sepay-header">
        <div class="sepay-badge-group">
          <span class="sepay-vietqr-pill">VietQR</span>
          <span class="sepay-gateway-pill">⚡ SePay Auto Pay</span>
        </div>
        <h3>Quét mã QR để thanh toán</h3>
        <p class="sepay-desc">Mở ứng dụng Ngân hàng bất kỳ trên điện thoại để quét mã và chuyển khoản tự động.</p>
      </div>

      <div class="sepay-layout">
        <!-- Cột trái: Khung mã QR SePay -->
        <div class="sepay-qr-column">
          <div class="sepay-qr-box">
            <img id="sepayQrImage" src="" alt="Mã VietQR thanh toán SePay" loading="eager">
            <div class="sepay-qr-scanline" aria-hidden="true"></div>
          </div>
          <div class="sepay-status-pill" id="sepayStatusPill">
            <span class="sepay-pulse-dot"></span>
            <span id="sepayStatusText">Đang chờ bạn quét mã...</span>
          </div>
          <div class="sepay-countdown" id="sepayCountdown">Thời gian thanh toán: <strong id="sepayTimer">15:00</strong></div>
        </div>

        <!-- Cột phải: Thông tin chuyển khoản chi tiết & Copy nhanh -->
        <div class="sepay-info-column">
          <div class="sepay-field sepay-field-amount">
            <span class="sepay-label">Số tiền cần thanh toán</span>
            <div class="sepay-val-row">
              <strong class="sepay-val sepay-highlight-amount" id="sepayAmount">0đ</strong>
              <button type="button" class="sepay-copy-btn" data-copy-target="sepayAmount" title="Sao chép số tiền">Copy</button>
            </div>
          </div>

          <div class="sepay-field">
            <span class="sepay-label">Ngân hàng thụ hưởng</span>
            <div class="sepay-val-row">
              <span class="sepay-val" id="sepayBankName">—</span>
            </div>
          </div>

          <div class="sepay-field">
            <span class="sepay-label">Chủ tài khoản</span>
            <div class="sepay-val-row">
              <span class="sepay-val" id="sepayAccountHolder">—</span>
            </div>
          </div>

          <div class="sepay-field">
            <span class="sepay-label">Số tài khoản</span>
            <div class="sepay-val-row">
              <span class="sepay-val sepay-code" id="sepayAccountNumber">—</span>
              <button type="button" class="sepay-copy-btn" data-copy-target="sepayAccountNumber" title="Sao chép số tài khoản">Copy</button>
            </div>
          </div>

          <div class="sepay-field sepay-field-remark">
            <span class="sepay-label">Nội dung chuyển khoản (Bắt buộc giữ nguyên)</span>
            <div class="sepay-val-row">
              <span class="sepay-val sepay-code sepay-remark-text" id="sepayRemark">—</span>
              <button type="button" class="sepay-copy-btn" data-copy-target="sepayRemark" title="Sao chép nội dung">Copy</button>
            </div>
            <p class="sepay-alert-note">⚠️ Giữ nguyên nội dung chuyển khoản để hệ thống tự động xác nhận đơn ngay lập tức.</p>
          </div>
        </div>
      </div>

      <div class="sepay-actions">
        <button type="button" class="btn btn-ghost" data-close-panel>Đóng / Để sau</button>
        <button type="button" class="btn btn-primary" id="sepayCheckBtn">Tôi đã chuyển tiền <span>↻</span></button>
      </div>
    </div>
  </div>

  <!-- Modal Nạp ví tài khoản (SePay VietQR & Thẻ Cào) -->
  <div class="modal topup-modal" id="walletTopupModal" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="modal-card topup-card">
      <button class="modal-close" data-close-panel aria-label="Đóng">✕</button>
      <div class="topup-header">
        <span class="section-kicker">NẠP VÍ TÀI KHOẢN</span>
        <h3>Nạp tiền vào Ví</h3>
        <div class="topup-current-balance-row">
          <span>Số dư hiện tại:</span>
          <strong id="topupCurrentBalance"><?php echo esc_html( is_user_logged_in() && function_exists( 'doremon_get_user_wallet_balance' ) ? number_format_i18n( doremon_get_user_wallet_balance( get_current_user_id() ) ) . 'đ' : '0đ' ); ?></strong>
        </div>
      </div>

      <div class="topup-tabs">
        <button type="button" class="topup-tab-btn active" data-topup-tab="sepay">⚡ Chuyển khoản VietQR</button>
        <button type="button" class="topup-tab-btn" data-topup-tab="card">💳 Nạp qua Thẻ cào</button>
      </div>

      <!-- Tab 1: Nạp qua VietQR SePay -->
      <div class="topup-tab-content active" id="topupTabSepay">
        <form id="topupSepayForm">
          <label class="topup-field-label">Chọn nhanh số tiền nạp:</label>
          <div class="topup-preset-grid">
            <button type="button" class="topup-preset-btn" data-amount="20000">20.000đ</button>
            <button type="button" class="topup-preset-btn active" data-amount="50000">50.000đ</button>
            <button type="button" class="topup-preset-btn" data-amount="100000">100.000đ</button>
            <button type="button" class="topup-preset-btn" data-amount="200000">200.000đ</button>
            <button type="button" class="topup-preset-btn" data-amount="500000">500.000đ</button>
          </div>
          <div class="topup-input-group">
            <label for="topupCustomAmount">Hoặc nhập số tiền tùy ý (tối thiểu 10.000đ):</label>
            <input type="number" id="topupCustomAmount" name="topup_amount" min="10000" step="10000" value="50000" required placeholder="50.000">
          </div>
          <button type="submit" class="btn btn-primary topup-submit-btn" id="topupSepaySubmitBtn">Tạo mã VietQR nạp tiền <span>⚡</span></button>
        </form>

        <!-- Khung hiển thị mã QR nạp ví (ẩn lúc đầu) -->
        <div class="topup-qr-result" id="topupQrResult" style="display:none;">
          <div class="topup-qr-box">
            <img id="topupQrImage" src="" alt="Mã VietQR nạp tiền">
            <div class="sepay-qr-scanline"></div>
          </div>
          <div class="topup-qr-meta">
            <div class="topup-meta-item">
              <span>Số tiền nạp:</span>
              <strong id="topupMetaAmount">0đ</strong>
            </div>
            <div class="topup-meta-item">
              <span>Nội dung chuyển khoản (bắt buộc):</span>
              <div class="topup-remark-row">
                <code id="topupMetaRemark">—</code>
                <button type="button" class="sepay-copy-btn" data-copy-target="topupMetaRemark">Copy</button>
              </div>
            </div>
            <div class="sepay-status-pill" id="topupStatusPill">
              <span class="sepay-pulse-dot"></span>
              <span id="topupStatusText">Đang chờ bạn quét mã...</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Tab 2: Nạp qua Thẻ cào điện thoại / Game -->
      <div class="topup-tab-content" id="topupTabCard">
        <form id="topupCardForm">
          <div class="topup-form-grid">
            <label>Loại thẻ
              <select name="card_type" id="cardTypeSelect" required>
                <option value="VIETTEL">Viettel (Chiết khấu 18%)</option>
                <option value="VINAPHONE">Vinaphone (Chiết khấu 18%)</option>
                <option value="MOBIFONE">Mobifone (Chiết khấu 19%)</option>
                <option value="VNMOBI">Vietnamobile (Chiết khấu 20%)</option>
                <option value="ZING">Thẻ Zing (Chiết khấu 16%)</option>
                <option value="GARENA">Thẻ Garena (Chiết khấu 15%)</option>
                <option value="GATE">Thẻ Gate (Chiết khấu 16%)</option>
              </select>
            </label>
            <label>Mệnh giá thẻ
              <select name="card_value" id="cardValueSelect" required>
                <option value="10000">10.000đ</option>
                <option value="20000">20.000đ</option>
                <option value="30000">30.000đ</option>
                <option value="50000" selected>50.000đ</option>
                <option value="100000">100.000đ</option>
                <option value="200000">200.000đ</option>
                <option value="300000">300.000đ</option>
                <option value="500000">500.000đ</option>
              </select>
            </label>
          </div>
          <div class="topup-card-rate-preview">
            <span>Ước tính thực nhận vào ví:</span>
            <strong id="cardReceivedPreview">41.000đ</strong>
          </div>
          <label>Số Seri thẻ
            <input type="text" name="card_serial" required placeholder="Nhập số seri in trên thẻ" autocomplete="off">
          </label>
          <label>Mã PIN (Mã cào)
            <input type="text" name="card_pin" required placeholder="Cào lớp bạc và nhập mã pin" autocomplete="off">
          </label>
          <p class="topup-card-notice">⚠️ Vui lòng chọn đúng mệnh giá thẻ. Khai sai mệnh giá có thể bị từ chối hoặc mất phí từ nhà mạng.</p>
          <button type="submit" class="btn btn-primary topup-submit-btn" id="topupCardSubmitBtn">Nạp thẻ cào ngay <span>💳</span></button>
        </form>
      </div>

    </div>
  </div>

  <div class="download-modal" id="gameDownloadModal" aria-hidden="true">
    <div class="download-vortex" aria-hidden="true"><span></span><span></span><span></span></div>
    <div class="download-card">
      <button class="modal-close" data-close-panel aria-label="Đóng">✕</button>
      <span class="section-kicker">TẢI GAME</span>
      <h3>Game đã sẵn sàng</h3>
      <p>Đơn thuê của bạn đã được xác nhận. Chọn game bên dưới để bắt đầu tải xuống.</p>
      <div id="gameDownloadItems"></div>
      <a class="game-library-link" href="<?php echo esc_url( doremon_rental_page_url( 'tai-khoan' ) . '#my-games' ); ?>">Xem Game tôi đã thuê ↗</a>
    </div>
  </div>

  <div class="toast" id="toast"><span>✓</span><div><strong>Đã thêm vào giỏ thuê</strong><small id="toastText"></small></div></div>

  <?php get_template_part( 'template-parts/clothing-picker' ); ?>
  <?php wp_footer(); ?>
</body>
</html>
