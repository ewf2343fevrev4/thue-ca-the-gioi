<?php
if ( ! defined( 'ABSPATH' ) || ! is_user_logged_in() ) { return; }
$history = doremon_account_game_history( get_current_user_id() );
$active_games = array();
foreach ( $history as $rental ) {
	if ( 'active' === $rental['status'] ) { $active_games[ $rental['post_id'] ] = true; }
}
?>
<section class="account-games container" id="my-games" data-server-now="<?php echo esc_attr( time() ); ?>">
  <div class="rental-eyebrow account-library-eyebrow"><span aria-hidden="true"></span> THƯ VIỆN CỦA BẠN</div>
  <div class="account-games-heading"><div><h2>Game tôi đã thuê</h2><p><span class="account-active-summary"><span id="activeGameCount"><?php echo esc_html( count( $active_games ) ); ?></span> game đang thuê</span><span class="account-library-description">Trở lại cuộc chơi, tiếp tục hành trình của bạn.</span></p></div><a class="rental-btn rental-btn-ghost" href="<?php echo esc_url( doremon_rental_page_url( 'game' ) ); ?>">Khám phá Game <span aria-hidden="true">↗</span></a></div>
  <h3>Lịch sử thuê game</h3>
  <div class="game-history-filters" role="group" aria-label="Lọc lịch sử thuê">
    <button type="button" class="is-active" data-game-history-filter="all" aria-pressed="true">Tất cả</button>
    <button type="button" data-game-history-filter="active" aria-pressed="false">Đang thuê</button>
    <button type="button" data-game-history-filter="expired" aria-pressed="false">Đã hết hạn</button>
  </div>
  <div class="account-game-grid">
    <?php foreach ( $history as $rental ) :
      $game_id = absint( $rental['post_id'] );
      $status = $rental['status'];
      $game = get_post( $game_id );
      $available = $game && 'publish' === $game->post_status;
      $image = get_the_post_thumbnail_url( $game_id, 'medium_large' );
      $expires = (int) ( $rental['rental_expires'] ?? 0 );
    ?>
    <article class="account-game-card" data-game-status="<?php echo esc_attr( $status ); ?>" data-game-id="<?php echo esc_attr( $game_id ); ?>" data-expires="<?php echo esc_attr( $expires ); ?>">
      <div class="account-game-art"><?php if ( $image ) : ?><img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $rental['name'] ); ?>" loading="lazy"><?php else : ?><span>GAME</span><?php endif; ?></div>
      <div class="account-game-content">
        <span class="game-rental-status is-<?php echo esc_attr( $status ); ?>"><?php echo esc_html( doremon_game_status_label( $status ) ); ?></span>
        <h4><?php echo esc_html( $rental['name'] ); ?></h4>
        <small>Đơn #<?php echo esc_html( $rental['order_id'] ); ?><?php if ( count( $rental['rental_members'] ) > 1 ) : ?> · Đã cộng dồn <?php echo esc_html( count( $rental['rental_members'] ) ); ?> lần thuê<?php endif; ?></small>
        <dl>
          <div><dt>Bắt đầu</dt><dd><?php echo ! empty( $rental['rental_start'] ) ? esc_html( wp_date( 'd/m/Y H:i', $rental['rental_start'] ) ) : 'Chưa có dữ liệu'; ?></dd></div>
          <div><dt>Thời gian thuê</dt><dd><?php echo isset( $rental['rental_days'] ) ? esc_html( $rental['rental_days'] . ' ngày' ) : 'Chưa có dữ liệu'; ?></dd></div>
          <div><dt>Hết hạn</dt><dd><?php echo $expires ? esc_html( wp_date( 'd/m/Y H:i', $expires ) ) : 'Chưa có dữ liệu'; ?></dd></div>
          <div><dt>Giá thuê</dt><dd><?php echo esc_html( number_format_i18n( $rental['price'] ) . 'đ' ); ?></dd></div>
        </dl>
        <?php if ( count( $rental['rental_members'] ) > 1 ) : ?>
        <details class="game-rental-receipts"><summary>Lịch sử cộng thêm ngày</summary>
          <?php foreach ( $rental['rental_members'] as $receipt ) : ?><p>Đơn #<?php echo esc_html( $receipt['order_id'] ); ?> <span>+<?php echo esc_html( $receipt['days'] ); ?> ngày · <?php echo esc_html( number_format_i18n( $receipt['price'] ) ); ?>đ</span></p><?php endforeach; ?>
        </details>
        <?php endif; ?>
        <p class="game-time-remaining"><?php echo 'active' === $status ? esc_html( 'Còn lại: ' . ceil( ( $expires - time() ) / DAY_IN_SECONDS ) . ' ngày' ) : ( 'legacy' === $status ? 'Đơn cũ chưa ghi thời hạn. Liên hệ cửa hàng để được hỗ trợ.' : 'Gia hạn để tiếp tục tải game.' ); ?></p>
        <?php if ( $available ) : ?>
          <?php if ( 'active' === $status ) : ?><a class="rental-btn rental-btn-primary game-access-download" href="<?php echo esc_url( doremon_game_download_url( $rental['order_id'], $rental['item_index'] ) ); ?>" target="_blank" rel="noopener noreferrer">Tải Game ↘</a><?php endif; ?>
          <button class="rental-btn rental-btn-ghost game-renew-btn" type="button" data-post-id="<?php echo esc_attr( $game_id ); ?>" <?php echo 'active' === $status ? 'hidden' : ''; ?>>Gia hạn thuê ↗</button>
        <?php else : ?><p class="game-time-remaining">Game đang ngừng cung cấp. Vui lòng liên hệ cửa hàng.</p><?php endif; ?>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <p class="game-history-empty" id="gameHistoryEmpty" <?php echo $history ? 'hidden' : ''; ?>>Chưa có game trong mục này.</p>
</section>
