<?php
/**
 * Template Name: Trang Game
 * Template Post Type: page
 */
get_header();
?>
<main class="rental-page game-page">
<section class="rental-hero"><div class="container">
<div class="rental-eyebrow"><span></span> GAME RENTAL</div>
<h1>Thuê game.<br><em>Chơi theo cách của bạn.</em></h1>
<p>Khám phá những tựa game đáng chơi và thuê theo ngày — đơn giản, nhanh chóng và linh hoạt.</p>
<div class="rental-actions game-hero-actions">
  <a class="rental-btn rental-btn-primary" href="#game-list">Khám phá game <span aria-hidden="true">↘</span></a>
  <button class="rental-btn rental-btn-ghost game-page-cart" type="button" id="cartToggle">Giỏ thuê <b id="cartCount">0</b></button>
  <a class="rental-btn rental-btn-ghost" href="<?php echo esc_url( doremon_rental_page_url( 'tai-khoan' ) . '#my-games' ); ?>">Game tôi đã thuê <span aria-hidden="true">↗</span></a>
  <a class="rental-btn rental-btn-ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>">Về trang chủ <span aria-hidden="true">←</span></a>
</div>
</div></section>
<section class="rental-toolbar" id="game-list"><div class="container">
<div class="rental-section-head"><div><div class="rental-eyebrow">OUR COLLECTION</div><h2>Game đang cho thuê</h2></div><div class="rental-search"><input id="gameSearch" type="text" placeholder="Tìm game..."></div></div>
<?php
$game_filter_terms = get_terms( array(
	'taxonomy' => 'doremon_game_genre',
	'hide_empty' => false,
	'orderby' => 'name',
	'order' => 'ASC',
) );
$default_game_filters = array(
	'action' => 'Hành động',
	'horror' => 'Kinh dị',
	'multiplayer' => 'Multiplayer',
	'adventure' => 'Phiêu lưu',
);
if ( ! is_wp_error( $game_filter_terms ) && $game_filter_terms ) {
	foreach ( $game_filter_terms as $game_filter_term ) {
		$matching_default_slug = array_search( $game_filter_term->name, $default_game_filters, true );
		if ( false !== $matching_default_slug && $matching_default_slug !== $game_filter_term->slug ) {
			unset( $default_game_filters[ $matching_default_slug ] );
		}
		$default_game_filters[ $game_filter_term->slug ] = $game_filter_term->name;
	}
}
?>
<div class="rental-filters" id="gameFilters"><button class="is-active" data-filter="all">Tất cả</button><?php foreach ( $default_game_filters as $filter_slug => $filter_name ) : ?><button data-filter="<?php echo esc_attr( $filter_slug ); ?>"><?php echo esc_html( $filter_name ); ?></button><?php endforeach; ?></div>
<div class="rental-grid" id="gameGrid">
<?php
$game_query = new WP_Query( array( 'post_type' => 'doremon_game', 'post_status' => 'publish', 'posts_per_page' => -1 ) );
if ( $game_query->have_posts() ) :
	while ( $game_query->have_posts() ) :
		$game_query->the_post();
		if ( doremon_is_placeholder_rental_post( get_post() ) ) {
			continue;
		}
		$terms = wp_get_post_terms( get_the_ID(), 'doremon_game_genre' );
		$category_slugs = $terms && ! is_wp_error( $terms ) ? wp_list_pluck( $terms, 'slug' ) : array( 'all' );
		$category_names = $terms && ! is_wp_error( $terms ) ? implode( ' · ', wp_list_pluck( $terms, 'name' ) ) : 'Game';
		$price = absint( get_post_meta( get_the_ID(), '_doremon_rental_price', true ) );
		$clip_url = esc_url( get_post_meta( get_the_ID(), '_doremon_game_clip_url', true ) );
		$clip_embed_url = $clip_url ? doremon_get_game_clip_embed_url( $clip_url ) : '';
?>
<article class="rental-card" data-category="<?php echo esc_attr( implode( ' ', $category_slugs ) ); ?>" data-name="<?php the_title_attribute(); ?>">
<div class="rental-thumb thumb-purple<?php echo $clip_url ? ' has-game-clip' : ''; ?>"<?php if ( has_post_thumbnail() ) : ?> style="background-image:url('<?php echo esc_url( get_the_post_thumbnail_url( get_the_ID(), 'large' ) ); ?>');background-size:cover;background-position:center"<?php endif; ?>><span>GAME</span><strong><?php the_title(); ?></strong><?php if ( $clip_url ) : ?><div class="game-clip-bubble" aria-label="Clip giới thiệu <?php the_title_attribute(); ?>"><?php if ( $clip_embed_url ) : ?><iframe src="<?php echo esc_url( $clip_embed_url ); ?>" title="Clip giới thiệu <?php the_title_attribute(); ?>" allow="autoplay; fullscreen" loading="lazy"></iframe><?php else : ?><video src="<?php echo esc_url( $clip_url ); ?>" muted loop playsinline preload="metadata"></video><?php endif; ?><span class="game-clip-label">Xem clip</span></div><?php endif; ?></div>
<div class="rental-card-body"><div><h3><?php the_title(); ?></h3><p><?php echo esc_html( $category_names ); ?></p></div><strong class="rental-price"><?php echo $price ? esc_html( number_format_i18n( $price / 1000, 0 ) . 'K' ) : 'Liên hệ'; ?><small><?php echo $price ? '/ngày' : ''; ?></small></strong></div>
<a href="<?php the_permalink(); ?>" class="rental-card-link">Xem game <span>↗</span></a>
<?php if ( $price ) : ?><button class="rent-btn game-card-rent" type="button" data-product="<?php the_title_attribute(); ?>" data-price="<?php echo esc_attr( $price ); ?>" data-post-id="<?php echo esc_attr( get_the_ID() ); ?>" data-type="doremon_game">Thuê Game ↗</button><?php endif; ?></article>
<?php endwhile; else : ?>
<article class="rental-card" data-category="horror multiplayer" data-name="Panicore">
<div class="rental-thumb thumb-purple"><span>GAME</span><strong>PANICORE</strong></div>
<div class="rental-card-body"><div><h3>Panicore</h3><p>Kinh dị · Multiplayer</p></div><strong class="rental-price">50K<small>/ngày</small></strong></div>
<a href="#game-list" class="rental-card-link">Xem game <span>↗</span></a></article>
<article class="rental-card" data-category="action adventure" data-name="Elden Ring">
<div class="rental-thumb thumb-green"><span>GAME</span><strong>ELDEN RING</strong></div>
<div class="rental-card-body"><div><h3>Elden Ring</h3><p>Action · Adventure</p></div><strong class="rental-price">70K<small>/ngày</small></strong></div>
<a href="#game-list" class="rental-card-link">Xem game <span>↗</span></a></article>
<article class="rental-card" data-category="action multiplayer" data-name="Tekken 8">
<div class="rental-thumb thumb-orange"><span>GAME</span><strong>TEKKEN 8</strong></div>
<div class="rental-card-body"><div><h3>Tekken 8</h3><p>Đối kháng · Multiplayer</p></div><strong class="rental-price">45K<small>/ngày</small></strong></div>
<a href="#game-list" class="rental-card-link">Xem game <span>↗</span></a></article>
<article class="rental-card" data-category="horror" data-name="Devour">
<div class="rental-thumb thumb-red"><span>GAME</span><strong>DEVOUR</strong></div>
<div class="rental-card-body"><div><h3>Devour</h3><p>Kinh dị · Co-op</p></div><strong class="rental-price">40K<small>/ngày</small></strong></div>
<a href="#game-list" class="rental-card-link">Xem game <span>↗</span></a></article>
<article class="rental-card" data-category="adventure" data-name="Red Dead Redemption 2">
<div class="rental-thumb thumb-blue"><span>GAME</span><strong>RDR 2</strong></div>
<div class="rental-card-body"><div><h3>Red Dead Redemption 2</h3><p>Adventure · Open World</p></div><strong class="rental-price">60K<small>/ngày</small></strong></div>
<a href="#game-list" class="rental-card-link">Xem game <span>↗</span></a></article>
<article class="rental-card" data-category="multiplayer action" data-name="It Takes Two">
<div class="rental-thumb thumb-pink"><span>GAME</span><strong>IT TAKES TWO</strong></div>
<div class="rental-card-body"><div><h3>It Takes Two</h3><p>Co-op · Multiplayer</p></div><strong class="rental-price">35K<small>/ngày</small></strong></div>
<a href="#game-list" class="rental-card-link">Xem game <span>↗</span></a></article>
<?php endif; wp_reset_postdata(); ?>
</div><p class="rental-empty" id="gameEmpty">Không tìm thấy game phù hợp.</p>
</div></section>
</main>
<div class="game-mascots">
<button class="game-mascot game-mascot-scout" id="gameMascotScout" type="button" aria-label="Chạm vào Scout để đổi biểu cảm" title="Chạm vào mình nhé!" hidden>
  <span class="game-mascot-body" aria-hidden="true">
    <span class="game-mascot-sheet game-mascot-directions"></span>
    <span class="game-mascot-sheet game-mascot-reactions"></span>
  </span>
</button>
<button class="game-mascot game-mascot-knight" id="gameMascotKnight" type="button" aria-label="Chạm vào hiệp sĩ để đổi biểu cảm" title="Chạm vào mình nhé!" hidden>
  <span class="game-mascot-body" aria-hidden="true">
    <span class="game-mascot-sheet game-mascot-directions"></span>
    <span class="game-mascot-sheet game-mascot-reactions"></span>
  </span>
</button>
<button class="game-mascot" id="gameMascot" type="button" aria-label="Chạm vào robot để đổi biểu cảm" title="Chạm vào mình nhé!" hidden>
  <span class="game-mascot-body" aria-hidden="true">
    <span class="game-mascot-sheet game-mascot-directions"></span>
    <span class="game-mascot-sheet game-mascot-reactions"></span>
  </span>
</button>
</div>
<?php get_footer(); ?>
