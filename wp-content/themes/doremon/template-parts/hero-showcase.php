<?php
/**
 * 3D Revolving Glass Showcase (Thang kính xoay 3D trưng bày Game & Quần áo)
 * Thay thế mascot cũ bằng sản phẩm thực tế từ WordPress Admin, nhẹ và tối ưu 100% cho mọi hosting.
 */

// Lấy sản phẩm Game và Quần áo mới nhất đã duyệt từ admin
$games_query = get_posts( array(
	'post_type'      => 'doremon_game',
	'post_status'    => 'publish',
	'posts_per_page' => 4,
	'orderby'        => 'date',
	'order'          => 'DESC',
) );

$clothes_query = get_posts( array(
	'post_type'      => 'doremon_clothing',
	'post_status'    => 'publish',
	'posts_per_page' => 4,
	'orderby'        => 'date',
	'order'          => 'DESC',
) );

$games = array_values( array_filter( $games_query, function( $post ) {
	return ! doremon_is_placeholder_rental_post( $post );
} ) );

$clothes = array_values( array_filter( $clothes_query, function( $post ) {
	return ! doremon_is_placeholder_rental_post( $post );
} ) );

// Đan xen Game và Quần áo (Game, Quần áo, Game, Quần áo...) để vòng xoay đa dạng và cân đối
$showcase_items = array();
$max_count = max( count( $games ), count( $clothes ) );
for ( $i = 0; $i < $max_count; $i++ ) {
	if ( isset( $games[ $i ] ) ) {
		$showcase_items[] = $games[ $i ];
	}
	if ( isset( $clothes[ $i ] ) ) {
		$showcase_items[] = $clothes[ $i ];
	}
}

// Nếu ít hơn 4 sản phẩm, bổ sung thêm từ các sản phẩm đã có để vòng xoay 3D đủ độ cong tròn
if ( count( $showcase_items ) > 0 && count( $showcase_items ) < 4 ) {
	$original = $showcase_items;
	while ( count( $showcase_items ) < 4 ) {
		foreach ( $original as $item ) {
			$showcase_items[] = $item;
			if ( count( $showcase_items ) >= 6 ) break;
		}
	}
}

$total_items = count( $showcase_items );
if ( 0 === $total_items ) {
	return; // Nếu chưa có sản phẩm nào
}
?>
<div class="hero-showcase" id="heroShowcase" data-count="<?php echo esc_attr( $total_items ); ?>" aria-label="Thang kính xoay 3D trưng bày Game và Quần áo">
	<!-- Hào quang ánh sáng nền -->
	<div class="showcase-ambient-glow" aria-hidden="true"></div>

	<!-- Đôi mắt Demon ma mị nhìn theo con trỏ chuột -->
	<div class="demon-eyes-wrapper" id="demonEyes" aria-hidden="true" title="ĐộReMon Demon Eyes">
		<div class="demon-eyes-aura"></div>
		<svg class="demon-eyes-svg" viewBox="0 0 160 50">
			<defs>
				<radialGradient id="scleraGrad" cx="50%" cy="50%" r="50%">
					<stop offset="0%" stop-color="#140206" />
					<stop offset="80%" stop-color="#080103" />
					<stop offset="100%" stop-color="#ff1744" stop-opacity="0.3" />
				</radialGradient>
				<radialGradient id="irisGrad" cx="50%" cy="45%" r="50%">
					<stop offset="0%" stop-color="#ffffff" />
					<stop offset="25%" stop-color="#ff7b7b" />
					<stop offset="55%" stop-color="#ff1744" />
					<stop offset="85%" stop-color="#b30022" />
					<stop offset="100%" stop-color="#4a000d" />
				</radialGradient>
				<linearGradient id="flameGradLeft" x1="100%" y1="50%" x2="0%" y2="0%">
					<stop offset="0%" stop-color="#ff1744" stop-opacity="0.95" />
					<stop offset="60%" stop-color="#ff0055" stop-opacity="0.45" />
					<stop offset="100%" stop-color="#9d00ff" stop-opacity="0" />
				</linearGradient>
				<linearGradient id="flameGradRight" x1="0%" y1="50%" x2="100%" y2="0%">
					<stop offset="0%" stop-color="#ff1744" stop-opacity="0.95" />
					<stop offset="60%" stop-color="#ff0055" stop-opacity="0.45" />
					<stop offset="100%" stop-color="#9d00ff" stop-opacity="0" />
				</linearGradient>
				<clipPath id="leftEyeClip">
					<path d="M 68 28 C 56 16, 32 15, 18 20 C 30 33, 54 34, 68 28 Z" />
				</clipPath>
				<clipPath id="rightEyeClip">
					<path d="M 92 28 C 104 16, 128 15, 142 20 C 130 33, 106 34, 92 28 Z" />
				</clipPath>
			</defs>

			<!-- Outer Flame Wisps from Eye Corners -->
			<path class="eye-flame" d="M 18 20 C 10 16, 4 9, 0 3 C 7 10, 14 16, 20 19 Z" fill="url(#flameGradLeft)" />
			<path class="eye-flame" d="M 142 20 C 150 16, 156 9, 160 3 C 153 10, 146 16, 140 19 Z" fill="url(#flameGradRight)" />

			<!-- Brow Lines -->
			<path class="eye-brow" d="M 72 23 C 58 12, 32 11, 14 17" fill="none" stroke="#ff1744" stroke-width="1.2" opacity="0.65" stroke-linecap="round" />
			<path class="eye-brow" d="M 88 23 C 102 12, 128 11, 146 17" fill="none" stroke="#ff1744" stroke-width="1.2" opacity="0.65" stroke-linecap="round" />

			<!-- Left Eye -->
			<g class="demon-eye-group" id="leftEyeGroup">
				<path d="M 68 28 C 56 16, 32 15, 18 20 C 30 33, 54 34, 68 28 Z" fill="url(#scleraGrad)" stroke="#ff1744" stroke-width="1.5" />
				<g clip-path="url(#leftEyeClip)">
					<g id="leftPupil">
						<circle cx="43" cy="24" r="10.5" fill="url(#irisGrad)" />
						<ellipse cx="43" cy="24" rx="2.2" ry="9" fill="#080104" />
						<circle cx="41.5" cy="21.5" r="1.3" fill="#ffffff" opacity="0.85" />
					</g>
				</g>
			</g>

			<!-- Right Eye -->
			<g class="demon-eye-group" id="rightEyeGroup">
				<path d="M 92 28 C 104 16, 128 15, 142 20 C 130 33, 106 34, 92 28 Z" fill="url(#scleraGrad)" stroke="#ff1744" stroke-width="1.5" />
				<g clip-path="url(#rightEyeClip)">
					<g id="rightPupil">
						<circle cx="117" cy="24" r="10.5" fill="url(#irisGrad)" />
						<ellipse cx="117" cy="24" rx="2.2" ry="9" fill="#080104" />
						<circle cx="115.5" cy="21.5" r="1.3" fill="#ffffff" opacity="0.85" />
					</g>
				</g>
			</g>
		</svg>
	</div>

	<!-- Vành đĩa kính phía trên (Canopy ring) -->
	<div class="showcase-canopy" aria-hidden="true">
		<div class="canopy-outer"></div>
		<div class="canopy-inner"></div>
		<div class="canopy-core"></div>
	</div>

	<!-- Trục ánh sáng Hologram trung tâm (Center laser axis) -->
	<div class="showcase-axis" aria-hidden="true">
		<div class="axis-beam"></div>
	</div>

	<!-- Khung không gian 3D chứa các thẻ kính sản phẩm -->
	<div class="showcase-stage" id="showcaseStage">
		<div class="showcase-rotor" id="showcaseRotor" style="--total: <?php echo esc_attr( $total_items ); ?>;">
			<?php
			foreach ( $showcase_items as $idx => $item ) :
				$post_id    = $item->ID;
				$is_game    = ( 'doremon_game' === $item->post_type );
				$type_slug  = $is_game ? 'game' : 'fashion';
				$type_text  = $is_game ? 'GAME' : 'FASHION';
				$type_icon  = $is_game ? '🎮' : '👕';
				$title      = get_the_title( $post_id );
				$price      = absint( get_post_meta( $post_id, '_doremon_rental_price', true ) );
				$image_url  = get_the_post_thumbnail_url( $post_id, 'medium_large' );
				$permalink  = get_permalink( $post_id );
				$taxonomy   = $is_game ? 'doremon_game_genre' : 'doremon_clothing_category';
				$terms      = wp_get_post_terms( $post_id, $taxonomy );
				$term_label = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : ( $is_game ? 'Hot Game' : 'Streetwear' );
			?>
			<article class="showcase-card showcase-card-<?php echo esc_attr( $type_slug ); ?>" data-index="<?php echo esc_attr( $idx ); ?>">
				<a href="<?php echo esc_url( $permalink ); ?>" class="card-glass-frame" draggable="false">
					<span class="card-shine" aria-hidden="true"></span>
					
					<div class="card-header">
						<span class="card-badge card-badge-<?php echo esc_attr( $type_slug ); ?>">
							<i><?php echo esc_html( $type_icon ); ?></i> <?php echo esc_html( $type_text ); ?>
						</span>
						<span class="card-category"><?php echo esc_html( $term_label ); ?></span>
					</div>

					<div class="card-media">
						<?php if ( $image_url ) : ?>
							<img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="eager" draggable="false">
						<?php else : ?>
							<div class="card-placeholder card-placeholder-<?php echo esc_attr( $type_slug ); ?>">
								<span><?php echo esc_html( $type_icon ); ?></span>
							</div>
						<?php endif; ?>
						<div class="card-media-overlay" aria-hidden="true"></div>
					</div>

					<div class="card-footer">
						<h4 class="card-title" title="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( $title ); ?></h4>
						<div class="card-pricing">
							<strong><?php echo $price ? esc_html( number_format_i18n( $price ) . 'đ' ) : 'Liên hệ'; ?></strong>
							<span class="pricing-unit"><?php echo $is_game ? '/ kỳ thuê' : '/ ngày'; ?></span>
						</div>
					</div>
				</a>
			</article>
			<?php endforeach; ?>
		</div>
	</div>

	<!-- Bệ đĩa kính phát sáng phía dưới (Bottom pedestal) -->
	<div class="showcase-pedestal" aria-hidden="true">
		<div class="pedestal-disc pedestal-base"></div>
		<div class="pedestal-disc pedestal-glow"></div>
		<div class="pedestal-disc pedestal-rings"></div>
	</div>

	<!-- Nút đẩy xoay thang kính nhanh (Quick push buttons) -->
	<button type="button" class="showcase-nav-btn showcase-btn-prev" id="showcasePrev" aria-label="Quay sang trái">
		<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
	</button>
	<button type="button" class="showcase-nav-btn showcase-btn-next" id="showcaseNext" aria-label="Quay sang phải">
		<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
	</button>

	<!-- Gợi ý tương tác thực tế -->
	<div class="showcase-hint" aria-hidden="true">
		<span class="hint-dot"></span>
		<span>Kéo để đẩy thang kính xoay ✦ Bấm để xem</span>
	</div>
</div>

