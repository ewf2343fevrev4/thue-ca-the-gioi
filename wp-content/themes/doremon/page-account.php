<?php
/**
 * Template Name: Trang Tài khoản
 * Template Post Type: page
 */
get_header();
?>
<main class="rental-page account-page">
  <section class="rental-hero"><div class="container">
    <div class="rental-eyebrow"><span></span> YOUR ACCOUNT</div>
    <?php if ( is_user_logged_in() ) : $user = wp_get_current_user(); ?>
      <h1>Xin chào,<br><em><?php echo esc_html( $user->display_name ); ?></em></h1>
      <p>Thông tin tài khoản của bạn được lưu an toàn trong WordPress. Bạn có thể dùng tài khoản này để theo dõi các yêu cầu thuê sau này.</p>
      <div class="rental-actions">
        <a class="rental-btn rental-btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">Khám phá sản phẩm <span>↗</span></a>
        <button class="rental-btn rental-btn-ghost wallet-open-topup-trigger" type="button" id="accountHeroTopupBtn">⚡ Nạp ví số dư</button>
        <a class="rental-btn rental-btn-ghost" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Đăng xuất</a>
      </div>
      <div class="account-summary account-summary-wallet">
        <div><span>HỌ TÊN</span><strong><?php echo esc_html( $user->display_name ); ?></strong></div>
        <div><span>EMAIL</span><strong><?php echo esc_html( $user->user_email ); ?></strong></div>
        <div><span>NGÀY THAM GIA</span><strong><?php echo esc_html( mysql2date( 'd/m/Y', $user->user_registered ) ); ?></strong></div>
        <div class="account-wallet-cell">
          <span>SỐ DƯ VÍ</span>
          <strong class="account-wallet-balance-num" id="accountSummaryWallet"><?php echo esc_html( function_exists( 'doremon_get_user_wallet_balance' ) ? number_format_i18n( doremon_get_user_wallet_balance( $user->ID ) ) : '0' ); ?>đ</strong>
          <button type="button" class="account-wallet-topup-btn" id="openTopupModalBtn">+ Nạp tiền</button>
        </div>
      </div>

      <?php
      $wallet_logs = function_exists( 'doremon_get_wallet_transactions' ) ? doremon_get_wallet_transactions( $user->ID, 6 ) : array();
      if ( ! empty( $wallet_logs ) ) : ?>
        <div class="account-wallet-history">
          <div class="account-wallet-history-head">
            <h3>⚡ Lịch sử giao dịch ví</h3>
            <button type="button" class="wallet-history-topup-link" id="historyTopupTrigger">+ Nạp thêm tiền</button>
          </div>
          <div class="account-wallet-history-list">
            <?php foreach ( $wallet_logs as $log ) : ?>
              <div class="wallet-log-item <?php echo esc_attr( $log['type'] ); ?>">
                <div class="wallet-log-icon"><?php echo 'in' === $log['type'] ? '↓' : '↑'; ?></div>
                <div class="wallet-log-info">
                  <strong><?php echo esc_html( $log['description'] ); ?></strong>
                  <small><?php echo esc_html( $log['time_formatted'] ?? '' ); ?></small>
                </div>
                <div class="wallet-log-amount <?php echo 'in' === $log['type'] ? 'plus' : 'minus'; ?>">
                  <?php echo 'in' === $log['type'] ? '+' : '-'; ?><?php echo esc_html( number_format_i18n( $log['amount'] ) ); ?>đ
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    <?php else : ?>
      <h1>Đăng nhập để<br><em>tiếp tục trải nghiệm.</em></h1>
      <p>Đăng ký hoặc đăng nhập để lưu thông tin tài khoản và sẵn sàng cho những lần thuê tiếp theo.</p>
      <div class="rental-actions"><button class="rental-btn rental-btn-primary" id="accountAuthToggle" type="button">Đăng nhập / Đăng ký <span>↗</span></button></div>
    <?php endif; ?>
  </div></section>
  <?php if ( is_user_logged_in() ) { get_template_part( 'template-parts/account-games' ); } ?>
  <?php if ( is_user_logged_in() ) { get_template_part( 'template-parts/account-clothing' ); } ?>
</main>
<?php get_footer(); ?>
