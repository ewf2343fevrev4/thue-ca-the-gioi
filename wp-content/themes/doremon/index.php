<?php
/**
 * Main template — Thuê Cả Thế Giới
 */
get_header();
?>
  <main id="home">
    <section class="hero">
      <div class="hero-orb orb-one"></div>
      <div class="hero-orb orb-two"></div>
      <div class="hero-grid"></div>

      <div class="container hero-content">
        <div class="hero-copy reveal">
          <div class="eyebrow"><span class="pulse-dot"></span> THE RENTAL PLATFORM</div>
          <h1>Thuê bất cứ thứ gì.<br><em>Trải nghiệm mọi thứ.</em></h1>
          <p class="hero-subtitle">
            Game. Thời trang. Và nhiều hơn thế — tất cả trong một nền tảng
            cho thuê đơn giản, linh hoạt và thật chất.
          </p>
          <div class="hero-ctas">
            <a class="btn btn-primary" href="#featured">Khám phá ngay <span>↗</span></a>
            <a class="btn btn-ghost" href="#categories">Xem danh mục <span>↓</span></a>
          </div>
          <div class="hero-trust">
            <div class="avatar-stack">
              <span>Q</span><span>M</span><span>A</span><span>+</span>
            </div>
            <div><strong>2.000+</strong><small>lượt thuê đã hoàn tất</small></div>
          </div>
        </div>

        <div class="hero-visual reveal delay-2">
          <div class="visual-glow"></div>
          <?php get_template_part( 'template-parts/hero-showcase' ); ?>
          <div class="floating-chip chip-one">⚡ Thuê nhanh</div>
          <div class="floating-chip chip-two">✦ 4.9 / 5</div>
        </div>
      </div>

      <a class="scroll-cue" href="#categories"><span></span> Scroll to explore</a>
    </section>

    <section class="marquee" aria-label="Danh mục">
      <div class="marquee-track">
        <div class="marquee-group">
          <span>GAME</span><b>✦</b><span>FASHION</span><b>✦</b><span>EXPERIENCE</span><b>✦</b><span>RENT SMART</span><b>✦</b>
        </div>
      </div>
    </section>

    <section class="section categories" id="categories">
      <div class="container">
        <div class="section-heading reveal">
          <div>
            <span class="section-kicker">01 / EXPLORE</span>
            <h2>Bạn đang tìm gì?</h2>
          </div>
          <p>Một nơi để thuê những thứ bạn muốn trải nghiệm,<br>mà không cần phải mua cả thế giới.</p>
        </div>

        <div class="category-grid">
          <a href="<?php echo esc_url( doremon_rental_page_url( 'game' ) ); ?>" class="category-card game-category reveal">
            <div class="category-top"><span>01</span><span>→</span></div>
            <div class="category-art category-game-art">
              <div class="console-shape"></div>
              <div class="controller-shape"></div>
              <div class="pixel-dot p1"></div><div class="pixel-dot p2"></div><div class="pixel-dot p3"></div>
            </div>
            <div class="category-content">
              <span class="category-tag">DIGITAL / ENTERTAINMENT</span>
              <h3>Thuê Game</h3>
              <p>Từ những tựa game đình đám đến những trải nghiệm mới. Chơi ngay, không cần sở hữu.</p>
              <span class="category-link">Khám phá Game <b>↗</b></span>
            </div>
          </a>

          <a href="<?php echo esc_url( doremon_rental_page_url( 'quan-ao' ) ); ?>" class="category-card fashion-category reveal delay-1">
            <div class="category-top"><span>02</span><span>→</span></div>
            <div class="category-art category-fashion-art">
              <div class="fashion-figure"></div>
              <div class="fashion-halo"></div>
              <span class="fashion-label">WEAR<br>THE<br>MOMENT</span>
            </div>
            <div class="category-content">
              <span class="category-tag">STYLE / LIFESTYLE</span>
              <h3>Thuê Quần Áo</h3>
              <p>Outfit cho mọi dịp. Từ streetwear đến sự kiện — mặc thật chất mà không cần mua.</p>
              <span class="category-link">Khám phá thời trang <b>↗</b></span>
            </div>
          </a>
        </div>
      </div>
    </section>

    <section class="section featured" id="featured">
      <div class="container">
        <div class="section-heading reveal">
          <div>
            <span class="section-kicker">02 / TRENDING NOW</span>
            <h2>Đang được thuê nhiều</h2>
          </div>
        </div>

        <div class="filter-row reveal">
          <button class="filter active" data-filter="all">Tất cả</button>
          <button class="filter" data-filter="game">🎮 Game</button>
          <button class="filter" data-filter="fashion">👕 Quần áo</button>
        </div>

        <div id="productGrid">
          <?php
          $featured_query = new WP_Query( array(
            'post_type' => array( 'doremon_game', 'doremon_clothing' ),
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'date',
            'order' => 'DESC',
          ) );
          if ( $featured_query->have_posts() ) :
            $featured_posts = array_filter( $featured_query->posts, function ( $featured_post ) {
              return ! doremon_is_placeholder_rental_post( $featured_post );
            } );
            if ( empty( $featured_posts ) ) :
          ?>
          <p class="product-empty">Chưa có sản phẩm nào được đăng từ admin.</p>
          <?php else :
            usort( $featured_posts, function ( $first_post, $second_post ) {
              $first_type = 'doremon_game' === $first_post->post_type ? 0 : 1;
              $second_type = 'doremon_game' === $second_post->post_type ? 0 : 1;
              if ( $first_type !== $second_type ) {
                return $first_type <=> $second_type;
              }
              $first_count = absint( get_post_meta( $first_post->ID, '_doremon_rental_count', true ) );
              $second_count = absint( get_post_meta( $second_post->ID, '_doremon_rental_count', true ) );
              if ( $first_count === $second_count ) {
                return (int) $second_post->ID <=> (int) $first_post->ID;
              }
              return $second_count <=> $first_count;
            } );
            $featured_groups = array(
              'doremon_game' => array_slice( array_filter( $featured_posts, function ( $featured_post ) {
                return 'doremon_game' === $featured_post->post_type;
              } ), 0, 3 ),
              'doremon_clothing' => array_slice( array_filter( $featured_posts, function ( $featured_post ) {
                return 'doremon_clothing' === $featured_post->post_type;
              } ), 0, 3 ),
            );
            $featured_index = 0;
            foreach ( $featured_groups as $group_type => $group_posts ) :
              if ( empty( $group_posts ) ) {
                continue;
              }
              ?>
              <section class="featured-group">
                <h3 class="featured-group-title"><?php echo 'doremon_game' === $group_type ? 'Game' : 'Quần áo'; ?></h3>
                <div class="products-grid">
              <?php
            foreach ( $group_posts as $featured_post ) :
              $post = $featured_post;
              setup_postdata( $post );
              $is_game = 'doremon_game' === get_post_type();
              $product_type = $is_game ? 'game' : 'fashion';
              $taxonomy = $is_game ? 'doremon_game_genre' : 'doremon_clothing_category';
              $terms = wp_get_post_terms( get_the_ID(), $taxonomy );
              $term_names = $terms && ! is_wp_error( $terms ) ? implode( ' · ', wp_list_pluck( $terms, 'name' ) ) : ( $is_game ? 'Game' : 'Quần áo' );
              $price = absint( get_post_meta( get_the_ID(), '_doremon_rental_price', true ) );
              $rental_count = absint( get_post_meta( get_the_ID(), '_doremon_rental_count', true ) );
              $summary = get_the_excerpt();
              $image_url = get_the_post_thumbnail_url( get_the_ID(), 'large' );
              $delay_class = $featured_index % 3 ? ' delay-' . ( $featured_index % 3 ) : '';
          ?>
          <article class="product-card<?php echo $is_game ? ' game-card' : ' fashion-card'; ?> reveal<?php echo esc_attr( $delay_class ); ?>" data-category="<?php echo esc_attr( $product_type ); ?>" data-name="<?php the_title_attribute(); ?>">
            <div class="product-media<?php echo $image_url ? '' : ( $is_game ? ' cyberpunk' : ' suit' ); ?>"<?php if ( $image_url ) : ?> style="background-image:url('<?php echo esc_url( $image_url ); ?>');background-size:cover;background-position:center"<?php endif; ?>>
              <span class="product-badge"><?php echo $is_game ? 'GAME' : 'FASHION'; ?></span>
              <?php if ( ! $image_url ) : ?><div class="mock-art"><b><?php echo esc_html( mb_strtoupper( wp_trim_words( get_the_title(), 2, '' ) ) ); ?></b><span><?php echo esc_html( mb_strtoupper( $term_names ) ); ?></span></div><?php endif; ?>
              <button class="heart" aria-label="Yêu thích">♡</button>
            </div>
            <div class="product-info">
              <div><span><?php echo esc_html( mb_strtoupper( $term_names ) ); ?></span><small><?php echo esc_html( $rental_count . ' lượt thuê' ); ?></small></div>
              <h3><?php the_title(); ?></h3>
              <p><?php echo esc_html( $summary ? wp_trim_words( $summary, 18 ) : $term_names ); ?></p>
              <div class="product-bottom"><strong><?php echo $price ? esc_html( number_format_i18n( $price ) . 'đ' ) : 'Liên hệ'; ?><?php if ( $price ) : ?><i> / ngày</i><?php endif; ?></strong><button class="rent-btn" data-product="<?php the_title_attribute(); ?>" data-price="<?php echo esc_attr( $price ); ?>" data-post-id="<?php echo esc_attr( get_the_ID() ); ?>" data-type="<?php echo esc_attr( get_post_type() ); ?>">Thuê →</button></div>
            </div>
          </article>
          <?php
              $featured_index++;
            endforeach;
            ?>
                </div>
              </section>
            <?php
            endforeach;
            endif;
          else :
          ?>
          <p class="product-empty">Chưa có sản phẩm nào được đăng từ admin.</p>
          <?php endif; wp_reset_postdata(); ?>
        </div>
      </div>
    </section>

    <section class="section how" id="how-it-works">
      <div class="container">
        <div class="section-heading reveal">
          <div>
            <span class="section-kicker">03 / HOW IT WORKS</span>
            <h2>Thuê đơn giản như vậy thôi.</h2>
          </div>
          <p>Từ lúc chọn món đồ đến khi nhận hàng,<br>mọi thứ được thiết kế để thật dễ dàng.</p>
        </div>

        <div class="steps">
          <div class="step reveal"><span>01</span><div class="step-icon">⌕</div><h3>Chọn sản phẩm</h3><p>Khám phá game hoặc outfit phù hợp với bạn.</p></div>
          <div class="step-line"></div>
          <div class="step reveal delay-1"><span>02</span><div class="step-icon">◷</div><h3>Chọn thời gian</h3><p>Chọn ngày bắt đầu và khoảng thời gian muốn thuê.</p></div>
          <div class="step-line"></div>
          <div class="step reveal delay-2"><span>03</span><div class="step-icon">✓</div><h3>Đặt thuê</h3><p>Xác nhận thông tin và gửi yêu cầu thuê.</p></div>
          <div class="step-line"></div>
          <div class="step reveal delay-3"><span>04</span><div class="step-icon">↗</div><h3>Nhận & trải nghiệm</h3><p>Nhận sản phẩm, tận hưởng và hoàn trả đúng hẹn.</p></div>
        </div>
      </div>
    </section>

    <section class="section why">
      <div class="container why-layout">
        <div class="why-copy reveal">
          <span class="section-kicker">04 / WHY TCG</span>
          <h2>Không cần sở hữu.<br><em>Chỉ cần trải nghiệm.</em></h2>
          <p>Chúng tôi tin rằng những thứ tuyệt vời nhất không nhất thiết phải thuộc về bạn mãi mãi. Thuê thông minh để có nhiều trải nghiệm hơn.</p>
          <a class="btn btn-primary" href="#featured">Bắt đầu khám phá <span>↗</span></a>
        </div>
        <div class="why-grid">
          <div class="why-card reveal"><span>01</span><b>⚡</b><h3>Nhanh chóng</h3><p>Quy trình đặt thuê đơn giản, rõ ràng.</p></div>
          <div class="why-card reveal delay-1"><span>02</span><b>◈</b><h3>Tiết kiệm</h3><p>Chỉ trả tiền cho khoảng thời gian bạn cần.</p></div>
          <div class="why-card reveal delay-2"><span>03</span><b>⌾</b><h3>An tâm</h3><p>Thông tin và đơn thuê được quản lý minh bạch.</p></div>
          <div class="why-card reveal delay-3"><span>04</span><b>∞</b><h3>Đa dạng</h3><p>Một nền tảng, nhiều thứ để khám phá.</p></div>
        </div>
      </div>
    </section>

    <section class="cta-section">
      <div class="cta-noise"></div>
      <div class="container cta-content reveal">
        <span class="section-kicker">READY WHEN YOU ARE</span>
        <h2>Đừng mua thứ bạn<br><em>chỉ cần dùng một lần.</em></h2>
        <p>Thuê thông minh. Trải nghiệm nhiều hơn.</p>
        <a class="btn btn-light" href="#featured">Khám phá ngay <span>↗</span></a>
      </div>
    </section>
  </main>
<?php get_footer(); ?>
