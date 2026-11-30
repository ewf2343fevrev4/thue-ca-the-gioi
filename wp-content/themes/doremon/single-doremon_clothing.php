<?php
get_header();

$clothing_id = get_the_ID();
$price = absint( get_post_meta( $clothing_id, '_doremon_rental_price', true ) );
$terms = wp_get_post_terms( $clothing_id, 'doremon_clothing_category' );
$term_names = $terms && ! is_wp_error( $terms ) ? wp_list_pluck( $terms, 'name' ) : array( 'Quần áo' );
$back_url = doremon_rental_page_url( 'quan-ao' );
$gallery_ids = doremon_get_rental_gallery_ids( $clothing_id );
$image_ids = $gallery_ids ? $gallery_ids : ( has_post_thumbnail() ? array( get_post_thumbnail_id() ) : array() );
?>
<main class="single-rental-page">
	<div class="container">
		<a class="single-rental-back" href="<?php echo esc_url( $back_url ); ?>">&#8592; Quay lại danh sách quần áo</a>
		<article class="single-rental-detail">
			<div class="single-rental-media<?php echo $image_ids ? '' : ' is-empty'; ?>">
				<?php if ( $image_ids ) : ?>
					<?php echo wp_get_attachment_image( $image_ids[0], 'large', false, array( 'class' => 'single-rental-main-image', 'loading' => 'eager' ) ); ?>
					<?php if ( count( $image_ids ) > 1 ) : ?><button type="button" class="single-rental-arrow single-rental-arrow-prev" data-gallery-direction="prev" aria-label="Xem ảnh trước">&#8592;</button><button type="button" class="single-rental-arrow single-rental-arrow-next" data-gallery-direction="next" aria-label="Xem ảnh tiếp theo">&#8594;</button><?php endif; ?>
					<?php if ( count( $image_ids ) > 1 ) : ?><div class="single-rental-gallery" aria-label="Các ảnh của quần áo">
						<?php foreach ( $image_ids as $index => $image_id ) : ?>
							<?php $full_url = wp_get_attachment_image_url( $image_id, 'large' ); ?>
							<?php if ( $full_url ) : ?><button type="button" class="single-rental-gallery-thumb<?php echo 0 === $index ? ' is-active' : ''; ?>" data-image-url="<?php echo esc_url( $full_url ); ?>" aria-label="Xem ảnh <?php echo esc_attr( $index + 1 ); ?>"><?php echo wp_get_attachment_image( $image_id, 'thumbnail' ); ?></button><?php endif; ?>
						<?php endforeach; ?>
					</div><?php endif; ?>
				<?php else : ?>
					<span>FASHION</span>
				<?php endif; ?>
			</div>
			<div class="single-rental-content">
				<div class="rental-eyebrow"><span></span> <?php echo esc_html( implode( ' · ', $term_names ) ); ?></div>
				<h1><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?><p class="single-rental-excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
				<div class="single-rental-price"><?php echo $price ? esc_html( number_format_i18n( $price ) . 'đ' ) : 'Liên hệ'; ?><small><?php echo $price ? '/ ngày' : ''; ?></small></div>
				<div class="single-rental-description"><?php the_content(); ?></div>
				<?php if ( $price ) : ?><div class="single-rental-actions"><button class="rental-btn rental-btn-primary rent-btn" type="button" data-product="<?php echo esc_attr( get_the_title() ); ?>" data-price="<?php echo esc_attr( $price ); ?>" data-post-id="<?php echo esc_attr( $clothing_id ); ?>" data-type="doremon_clothing">Thuê quần áo <span>&#8599;</span></button><button class="heart single-rental-heart" type="button" aria-label="Yêu thích" data-name="<?php the_title_attribute(); ?>" data-post-id="<?php echo esc_attr( $clothing_id ); ?>" data-type="doremon_clothing">♡</button></div><?php endif; ?>
			</div>
		</article>
	</div>
</main>
<?php get_footer(); ?>