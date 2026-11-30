<?php
if ( ! defined( 'ABSPATH' ) || ! is_user_logged_in() ) { return; }
$clothing_history = doremon_clothing_history();
$clothing_counts = array_count_values( array_column( $clothing_history, 'status' ) );
$clothing_in_use = ( $clothing_counts['active'] ?? 0 ) + ( $clothing_counts['due'] ?? 0 ) + ( $clothing_counts['overdue'] ?? 0 );
?>
<section class="account-clothing container" id="my-clothes" data-today="<?php echo esc_attr( doremon_clothing_today() ); ?>">
  <span class="clothing-eyebrow">TỦ ĐỒ CỦA BẠN</span>
  <div class="clothing-library-heading"><div><h2>Quần áo đã thuê</h2><p><strong><?php echo esc_html( $clothing_in_use ); ?> bộ đang thuê</strong><span aria-hidden="true"> · </span>Theo dõi lịch trả, an tâm diện đẹp.</p></div><a class="rental-btn rental-btn-ghost" href="<?php echo esc_url( doremon_rental_page_url( 'quan-ao' ) ); ?>">Khám phá quần áo <span aria-hidden="true">↗</span></a></div>
  <div class="clothing-history-filters" role="group" aria-label="Lọc quần áo đã thuê">
    <?php foreach ( array( 'all' => 'Tất cả', 'waiting' => 'Chờ nhận', 'active' => 'Đang thuê', 'due' => 'Sắp trả', 'overdue' => 'Quá hạn', 'returned' => 'Đã trả' ) as $value => $label ) : ?>
      <button type="button" data-clothing-filter="<?php echo esc_attr( $value ); ?>" aria-pressed="<?php echo 'all' === $value ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?><span class="clothing-filter-count"><?php echo esc_html( 'all' === $value ? count( $clothing_history ) : ( $clothing_counts[ $value ] ?? 0 ) ); ?></span></button>
    <?php endforeach; ?>
  </div>
  <div class="clothing-history-grid">
  <?php foreach ( $clothing_history as $item ) :
    $status = $item['status']; $image = get_the_post_thumbnail_url( $item['post_id'], 'medium_large' );
    $renewable = in_array( $status, array( 'active', 'due', 'overdue' ), true );
    $rent = $item['rental_price_total'] ?? $item['price'] * max( 1, (int) ( $item['quantity'] ?? 1 ) );
    $pickup = doremon_clothing_date( $item['pickup_date'] );
    $return = doremon_clothing_date( $item['return_date'] );
    $remaining = max( 0, (int) doremon_clothing_date( doremon_clothing_today() )->diff( $return )->format( '%r%a' ) );
  ?>
    <article class="clothing-history-card" data-clothing-status="<?php echo esc_attr( $status ); ?>" id="clothing-rental-<?php echo esc_attr( $item['order_id'] . '-' . $item['item_index'] ); ?>">
      <div class="clothing-history-top">
        <div class="clothing-history-image"><?php if ( $image ) : ?><img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $item['name'] ); ?>" loading="lazy" width="112" height="136"><?php else : ?><span>FASHION</span><?php endif; ?></div>
        <div class="clothing-history-identity">
          <span class="clothing-status is-<?php echo esc_attr( $status ); ?>"><?php echo esc_html( doremon_clothing_status_label( $status ) ); ?></span>
          <h3><?php echo esc_html( $item['name'] ); ?></h3>
          <small>Đơn #<?php echo esc_html( $item['order_id'] ); ?></small>
          <div class="clothing-rental-tags"><span>Size <b><?php echo esc_html( $item['size'] ); ?></b></span><span><?php echo esc_html( $item['rental_days'] ); ?> ngày thuê</span></div>
        </div>
      </div>
      <div class="clothing-history-body">
        <dl class="clothing-rental-calendar">
          <div><dt>Ngày nhận</dt><dd><time datetime="<?php echo esc_attr( $item['pickup_date'] ); ?>"><?php echo esc_html( $pickup->format( 'd/m/Y' ) ); ?></time></dd></div>
          <div><dt>Ngày trả dự kiến</dt><dd><time datetime="<?php echo esc_attr( $item['return_date'] ); ?>"><?php echo esc_html( $return->format( 'd/m/Y' ) ); ?></time></dd></div>
        </dl>
        <dl class="clothing-rental-money"><div><dt>Tiền thuê<?php echo ! empty( $item['extensions'] ) ? ' gồm gia hạn' : ''; ?></dt><dd><?php echo esc_html( number_format_i18n( $rent ) ); ?>đ</dd></div><div><dt>Tiền cọc</dt><dd><?php echo esc_html( number_format_i18n( $item['deposit'] ?? 0 ) ); ?>đ</dd></div></dl>
        <?php if ( 'due' === $status ) : ?><p class="clothing-alert"><span class="clothing-state-dot" aria-hidden="true"></span><?php echo $remaining ? 'Còn ' . esc_html( $remaining ) . ' ngày để trả đồ.' : 'Đến hạn trả đồ hôm nay.'; ?></p>
        <?php elseif ( 'overdue' === $status ) : ?><p class="clothing-alert is-overdue">Chưa được xác nhận trả. Vui lòng liên hệ cửa hàng để hoàn tất trả đồ.</p>
        <?php elseif ( 'active' === $status ) : ?><p class="clothing-rental-message"><span class="clothing-state-dot" aria-hidden="true"></span>Còn <?php echo esc_html( $remaining ); ?> ngày trải nghiệm</p>
        <?php elseif ( 'waiting' === $status ) : ?><p class="clothing-rental-message is-waiting"><span class="clothing-state-dot" aria-hidden="true"></span>Đã giữ lịch · Hẹn bạn vào ngày nhận đồ</p><?php endif; ?>
        <?php if ( 'returned' === $status ) : ?><div class="clothing-return-confirmation"><p>Đã trả ngày <?php echo esc_html( wp_date( 'd/m/Y H:i', $item['returned_at'] ) ); ?></p><p class="clothing-refund"><?php echo empty( $item['deposit_refunded_at'] ) ? 'Chờ hoàn cọc' : 'Đã hoàn cọc'; ?> · <?php echo esc_html( number_format_i18n( $item['deposit'] ?? 0 ) ); ?>đ</p></div><?php endif; ?>
        <details class="clothing-details"><summary>Xem chi tiết</summary><p>Tiền thuê<?php echo ! empty( $item['extensions'] ) ? ' gồm gia hạn' : ''; ?>: <?php echo esc_html( number_format_i18n( $rent ) ); ?>đ</p><p>Tiền cọc: <?php echo esc_html( number_format_i18n( $item['deposit'] ?? 0 ) ); ?>đ</p><p>Tổng đã xác nhận: <?php echo esc_html( number_format_i18n( $rent + ( $item['deposit'] ?? 0 ) ) ); ?>đ</p>
          <?php foreach ( $item['extensions'] ?? array() as $extension ) : ?><p>Gia hạn #<?php echo esc_html( $extension['order_id'] ); ?>: +<?php echo esc_html( $extension['days'] ); ?> ngày · <?php echo esc_html( number_format_i18n( $extension['price'] ) ); ?>đ · Trả mới <?php echo esc_html( $extension['to'] ); ?></p><?php endforeach; ?>
        </details>
        <?php if ( $renewable ) : ?><button type="button" class="rental-btn rental-btn-ghost clothing-renew" data-post-id="<?php echo esc_attr( $item['post_id'] ); ?>" data-renew-order="<?php echo esc_attr( $item['order_id'] ); ?>" data-renew-index="<?php echo esc_attr( $item['item_index'] ); ?>" data-renew-from="<?php echo esc_attr( $item['return_date'] ); ?>" data-size="<?php echo esc_attr( $item['size'] ); ?>">Gia hạn thuê ↗</button><?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
  <p class="clothing-history-empty" id="clothingHistoryEmpty" <?php echo $clothing_history ? 'hidden' : ''; ?>>Chưa có lượt thuê quần áo trong mục này.</p>
</section>
