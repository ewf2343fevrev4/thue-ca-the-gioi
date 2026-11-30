<?php
/**
 * Template Name: Trang Quần Áo
 * Template Post Type: page
 */
get_header();
?>
<main class="rental-page">
<section class="rental-hero"><div class="container">
<div class="rental-eyebrow"><span></span> FASHION RENTAL</div>
<h1>Mặc khác đi.<br><em>Thuê theo cách của bạn.</em></h1>
<p>Thời trang cho những dịp bạn cần một outfit thật khác — không cần mua, chỉ cần thuê.</p>
<div class="rental-actions clothing-page-actions"><a class="rental-btn rental-btn-primary" href="#clothes-list">Khám phá quần áo <span>↘</span></a><button class="rental-btn rental-btn-ghost" id="cartToggle" type="button">Giỏ thuê <b id="cartCount">0</b></button><a class="rental-btn rental-btn-ghost" href="<?php echo esc_url( doremon_rental_page_url( 'tai-khoan' ) . '#my-clothes' ); ?>">Quần áo đã thuê ↗</a><a class="rental-btn rental-btn-ghost" href="<?php echo esc_url(home_url('/')); ?>">Về trang chủ</a></div>
</div></section>
<section class="rental-toolbar" id="clothes-list"><div class="container">
<div class="rental-section-head"><div><div class="rental-eyebrow">STYLE COLLECTION</div><h2>Quần áo đang cho thuê</h2></div><div class="rental-search"><input id="clothesSearch" type="text" placeholder="Tìm sản phẩm..."></div></div>
<div class="rental-filters" id="clothesFilters"><button class="is-active" data-filter="all">Tất cả</button><button data-filter="streetwear">Streetwear</button><button data-filter="jacket">Áo khoác</button><button data-filter="hoodie">Hoodie</button><button data-filter="shirt">Áo</button></div>
<div class="rental-grid" id="clothesGrid">
<?php
$clothing_query = new WP_Query( array( 'post_type' => 'doremon_clothing', 'post_status' => 'publish', 'posts_per_page' => -1 ) );
if ( $clothing_query->have_posts() ) :
	while ( $clothing_query->have_posts() ) :
		$clothing_query->the_post();
		if ( doremon_is_placeholder_rental_post( get_post() ) ) {
			continue;
		}
		$terms = get_the_terms( get_the_ID(), 'doremon_clothing_category' );
		$category_slugs = $terms && ! is_wp_error( $terms ) ? wp_list_pluck( $terms, 'slug' ) : array( 'all' );
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$normalized_term = sanitize_title( $term->name );
				$filter_aliases = array(
					'ao-khoac' => 'jacket',
					'jacket' => 'jacket',
					'ao' => 'shirt',
					'ao-thun' => 'shirt',
					'shirt' => 'shirt',
					'hoodie' => 'hoodie',
					'streetwear' => 'streetwear',
				);
				if ( isset( $filter_aliases[ $normalized_term ] ) ) {
					$category_slugs[] = $filter_aliases[ $normalized_term ];
				}
			}
		}
		$category_names = $terms && ! is_wp_error( $terms ) ? implode( ' · ', wp_list_pluck( $terms, 'name' ) ) : 'Quần áo';
		$price = absint( get_post_meta( get_the_ID(), '_doremon_rental_price', true ) );
		$featured_image_url = has_post_thumbnail() ? get_the_post_thumbnail_url( get_the_ID(), 'large' ) : '';
?>
<article class="rental-card" data-category="<?php echo esc_attr( implode( ' ', $category_slugs ) ); ?>" data-name="<?php the_title_attribute(); ?>">
<div class="rental-thumb thumb-black<?php echo $featured_image_url ? ' has-clothing-gallery' : ''; ?>"<?php if ( $featured_image_url ) : ?> style="background-image:url('<?php echo esc_url( $featured_image_url ); ?>');background-size:cover;background-position:center"<?php endif; ?>><span>FASHION</span><strong><?php the_title(); ?></strong><?php if ( $featured_image_url ) : ?><div class="clothing-image-bubble" aria-label="Xem ảnh <?php the_title_attribute(); ?>"><div class="clothing-image-stack"><img src="<?php echo esc_url( $featured_image_url ); ?>" class="is-visible" alt="<?php the_title_attribute(); ?>" loading="lazy"></div><span class="clothing-image-label">Ảnh chính</span></div><?php endif; ?></div>
<div class="rental-card-body"><div><h3><?php the_title(); ?></h3><p><?php echo esc_html( $category_names ); ?></p></div><strong class="rental-price"><?php echo $price ? esc_html( number_format_i18n( $price / 1000, 0 ) . 'K' ) : 'Liên hệ'; ?><small><?php echo $price ? '/ngày' : ''; ?></small></strong></div>
<a href="<?php the_permalink(); ?>" class="rental-card-link">Xem sản phẩm <span>↗</span></a><?php if ( $price ) : ?><button class="rent-btn clothing-card-rent" type="button" data-product="<?php the_title_attribute(); ?>" data-price="<?php echo esc_attr( $price ); ?>" data-post-id="<?php echo esc_attr( get_the_ID() ); ?>" data-type="doremon_clothing">Thuê quần áo ↗</button><?php endif; ?></article>
<?php endwhile; else : ?>
<article class="rental-card" data-category="streetwear hoodie" data-name="Oversized Black Hoodie">
<div class="rental-thumb thumb-black"><span>FASHION</span><strong>HOODIE</strong></div>
<div class="rental-card-body"><div><h3>Oversized Black Hoodie</h3><p>Streetwear · Hoodie</p></div><strong class="rental-price">70K<small>/ngày</small></strong></div>
<a href="#clothes-list" class="rental-card-link">Xem sản phẩm <span>↗</span></a></article>
<article class="rental-card" data-category="jacket streetwear" data-name="Vintage Leather Jacket">
<div class="rental-thumb thumb-brown"><span>FASHION</span><strong>LEATHER</strong></div>
<div class="rental-card-body"><div><h3>Vintage Leather Jacket</h3><p>Streetwear · Jacket</p></div><strong class="rental-price">100K<small>/ngày</small></strong></div>
<a href="#clothes-list" class="rental-card-link">Xem sản phẩm <span>↗</span></a></article>
<article class="rental-card" data-category="shirt streetwear" data-name="Graphic Oversized Tee">
<div class="rental-thumb thumb-white"><span>FASHION</span><strong>TEE</strong></div>
<div class="rental-card-body"><div><h3>Graphic Oversized Tee</h3><p>Streetwear · T-Shirt</p></div><strong class="rental-price">50K<small>/ngày</small></strong></div>
<a href="#clothes-list" class="rental-card-link">Xem sản phẩm <span>↗</span></a></article>
<article class="rental-card" data-category="jacket" data-name="Bomber Jacket">
<div class="rental-thumb thumb-blue"><span>FASHION</span><strong>BOMBER</strong></div>
<div class="rental-card-body"><div><h3>Bomber Jacket</h3><p>Jacket · Unisex</p></div><strong class="rental-price">90K<small>/ngày</small></strong></div>
<a href="#clothes-list" class="rental-card-link">Xem sản phẩm <span>↗</span></a></article>
<article class="rental-card" data-category="hoodie" data-name="Grey Essential Hoodie">
<div class="rental-thumb thumb-grey"><span>FASHION</span><strong>ESSENTIAL</strong></div>
<div class="rental-card-body"><div><h3>Grey Essential Hoodie</h3><p>Basic · Hoodie</p></div><strong class="rental-price">65K<small>/ngày</small></strong></div>
<a href="#clothes-list" class="rental-card-link">Xem sản phẩm <span>↗</span></a></article>
<article class="rental-card" data-category="shirt" data-name="Classic White Shirt">
<div class="rental-thumb thumb-cream"><span>FASHION</span><strong>SHIRT</strong></div>
<div class="rental-card-body"><div><h3>Classic White Shirt</h3><p>Formal · Shirt</p></div><strong class="rental-price">55K<small>/ngày</small></strong></div>
<a href="#clothes-list" class="rental-card-link">Xem sản phẩm <span>↗</span></a></article>
<?php endif; wp_reset_postdata(); ?>
</div><p class="rental-empty" id="clothesEmpty">Không tìm thấy sản phẩm phù hợp.</p>
</div></section>
</main>
<div class="game-mascots">
<button class="game-mascot game-mascot-skater" id="clothingMascotSkater" type="button" aria-label="Chạm vào Skater để đổi biểu cảm" title="Chạm vào mình nhé!" hidden>
  <span class="game-mascot-body" aria-hidden="true">
    <span class="game-mascot-sheet game-mascot-directions"></span>
    <span class="game-mascot-sheet game-mascot-reactions"></span>
  </span>
</button>
<button class="game-mascot game-mascot-kamran" id="clothingMascotKamran" type="button" aria-label="Chạm vào Kamran để đổi biểu cảm" title="Chạm vào mình nhé!" hidden>
  <span class="game-mascot-body" aria-hidden="true">
    <span class="game-mascot-sheet game-mascot-directions"></span>
    <span class="game-mascot-sheet game-mascot-reactions"></span>
  </span>
</button>
<button class="game-mascot game-mascot-ballerina" id="clothingMascotBallerina" type="button" aria-label="Chạm vào nàng ballerina để đổi biểu cảm" title="Chạm vào mình nhé!" hidden>
  <span class="game-mascot-body" aria-hidden="true">
    <span class="game-mascot-sheet game-mascot-directions"></span>
    <span class="game-mascot-sheet game-mascot-reactions"></span>
  </span>
</button>
</div>
<?php get_footer(); ?>
