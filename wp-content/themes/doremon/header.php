<!DOCTYPE html>
<html lang="vi" <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo( 'charset' ); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Thuê Cả Thế Giới — nền tảng cho thuê game, quần áo và nhiều hơn thế.">
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
  <div class="noise"></div>
  <div class="cursor-dot" id="cursorDot"></div>
  <div class="cursor-ring" id="cursorRing"></div>

  <?php if ( ! is_page_template( array( 'page-game.php', 'page-quan-ao.php' ) ) ) : ?>
  <header class="site-header" id="siteHeader">
    <nav class="nav container">
      <a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Thuê Cả Thế Giới">
        <span class="brand-mark">T</span>
        <span>THUÊ CẢ THẾ GIỚI</span>
      </a>

      <div class="nav-links" id="navLinks">
        <a class="active" href="#home"><span>Trang chủ</span></a>
        <a href="#categories"><span>Khám phá</span></a>
        <a href="#featured"><span>Sản phẩm</span></a>
        <a href="#how-it-works"><span>Cách thuê</span></a>
        <a href="<?php echo esc_url( doremon_rental_page_url( 'tai-khoan' ) ); ?>"><span>Tài khoản</span></a>
        <a href="#footer"><span>Liên hệ</span></a>
      </div>

      <div class="nav-actions">
        <button class="icon-btn search-toggle" id="searchToggle" aria-label="Tìm kiếm" title="Tìm kiếm">
          <span>⌕</span>
        </button>
        <button class="icon-btn wish-toggle" id="wishToggle" aria-label="Danh sách yêu thích" title="Yêu thích">
          <span>♡</span>
          <b id="wishCount" class="badge">0</b>
        </button>
        <button class="cart-btn" id="cartToggle" aria-label="Giỏ thuê" title="Giỏ thuê">
          <span>Giỏ thuê</span><b id="cartCount">0</b>
        </button>
        <?php if ( is_user_logged_in() ) : $header_user = wp_get_current_user(); ?>
          <button class="wallet-nav-chip" id="walletNavChip" type="button" title="Ví số dư — Nhấn để nạp tiền">
            <span class="wallet-nav-icon">⚡</span>
            <span class="wallet-nav-label">Ví:</span>
            <strong class="wallet-nav-balance" id="headerWalletBalance"><?php echo esc_html( function_exists( 'doremon_get_user_wallet_balance' ) ? number_format_i18n( doremon_get_user_wallet_balance( $header_user->ID ) ) : '0' ); ?>đ</strong>
            <span class="wallet-nav-plus">+</span>
          </button>
          <div class="account-menu" id="accountMenu">
            <button class="account-toggle" id="accountToggle" type="button" aria-expanded="false" aria-controls="accountDropdown">
              <span class="account-avatar"><?php echo esc_html( strtoupper( mb_substr( $header_user->display_name, 0, 1 ) ) ); ?></span>
              <span class="account-name"><?php echo esc_html( $header_user->display_name ); ?></span>
              <span class="account-chevron">⌄</span>
            </button>
            <div class="account-dropdown" id="accountDropdown" aria-hidden="true">
              <div class="account-dropdown-user">
                <strong><?php echo esc_html( $header_user->display_name ); ?></strong>
                <small><?php echo esc_html( $header_user->user_email ); ?></small>
              </div>
              <a href="#" id="dropdownTopupWallet" class="wallet-dropdown-item">⚡ Nạp ví số dư <span>+</span></a>
              <a href="<?php echo esc_url( doremon_rental_page_url( 'tai-khoan' ) ); ?>">Tài khoản của tôi <span>↗</span></a>
              <a href="<?php echo esc_url( doremon_rental_page_url( 'tai-khoan' ) . '#my-games' ); ?>">Game tôi đã thuê <span>↗</span></a>
              <a href="<?php echo esc_url( doremon_rental_page_url( 'tai-khoan' ) . '#my-clothes' ); ?>">Quần áo đã thuê <span>↗</span></a>
              <a class="account-logout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Đăng xuất <span>↗</span></a>
            </div>
          </div>
        <?php else : ?>
          <button class="login-btn" id="authToggle" type="button">Đăng nhập</button>
        <?php endif; ?>
        <button class="menu-toggle" id="menuToggle" aria-label="Mở menu">
          <span></span><span></span><span></span>
        </button>
      </div>
    </nav>

    <div class="search-panel" id="searchPanel">
      <div class="container search-inner">
        <label class="search-label" for="searchInput">Tìm sản phẩm</label>
        <input id="searchInput" type="search" placeholder="Bạn muốn thuê gì hôm nay?" autocomplete="off">
        <button id="searchClose" type="button" aria-label="Đóng tìm kiếm">Đóng</button>
      </div>
    </div>
  </header>
  <?php endif; ?>
