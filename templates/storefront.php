<?php
namespace SageCattery;

defined( 'ABSPATH' ) || exit;

$s       = settings();
$home    = is_front_page();
$cats    = $home ? published_cats() : array();
$groups  = $home ? family_groups( $cats ) : array();
$parents = array_filter( $cats, function ( $cat ) {
	return in_array( cat_meta( $cat->ID, 'role' ), array( 'mother', 'father' ), true );
} );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php if ( ! current_theme_supports( 'title-tag' ) ) : ?><title><?php echo esc_html( $home ? $s['name'] : get_the_title() . ' | ' . $s['name'] ); ?></title><?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'sage-storefront' ); ?>>
<?php wp_body_open(); ?>
<a class="sage-skip" href="#main">Skip to content</a>
<header class="sage-header sage-shell">
	<a class="sage-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
		<?php if ( $s['logo'] ) : ?><?php echo wp_get_attachment_image( $s['logo'], 'thumbnail', false, array( 'class' => 'sage-logo', 'alt' => '' ) ); ?><?php endif; ?>
		<span><?php echo esc_html( $s['name'] ); ?><small>A home for extraordinary cats</small></span>
	</a>
	<nav aria-label="Main navigation">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" <?php if ( $home ) : ?>aria-current="page"<?php endif; ?>>Home</a>
		<a href="<?php echo esc_url( home_url( '/#kittens' ) ); ?>">Our kittens</a>
		<?php foreach ( $s['nav_pages'] as $page_id => $label ) : ?>
			<?php if ( 'publish' === get_post_status( $page_id ) && ! post_password_required( $page_id ) ) : ?>
				<a href="<?php echo esc_url( get_permalink( $page_id ) ); ?>" <?php if ( ! $home && get_queried_object_id() === (int) $page_id ) : ?>aria-current="page"<?php endif; ?>><?php echo esc_html( $label ); ?></a>
			<?php endif; ?>
		<?php endforeach; ?>
	</nav>
</header>
<main id="main">
	<?php if ( $home ) : ?>
		<?php if ( isset( $_GET['cattery_inquiry'] ) && 'received' === $_GET['cattery_inquiry'] ) : ?>
			<div class="sage-notice sage-shell" id="inquiry-result" role="status">Thank you. Your inquiry has been received and saved. We look forward to replying to you by email.</div>
		<?php endif; ?>
		<section class="sage-hero sage-shell" aria-labelledby="hero-title">
			<div class="sage-hero-copy">
				<p class="sage-eyebrow"><span aria-hidden="true">&#10035;</span> Thoughtfully raised. Deeply loved.</p>
				<h1 id="hero-title"><?php echo esc_html( $s['tagline'] ); ?></h1>
				<p class="sage-intro"><?php echo esc_html( $s['intro'] ); ?></p>
				<a class="sage-button" href="#kittens">Meet our kittens <span aria-hidden="true">&searr;</span></a>
				<p class="sage-hero-note">Small paws. A lifelong place in your heart.</p>
			</div>
			<div class="sage-hero-art <?php echo $s['hero'] ? '' : 'sage-hero-empty'; ?>">
				<?php if ( $s['hero'] ) : ?>
					<?php echo wp_get_attachment_image( $s['hero'], 'full', false, array( 'loading' => 'eager', 'fetchpriority' => 'high', 'class' => 'sage-hero-image' ) ); ?>
				<?php else : ?>
					<div class="sage-botanical" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>
					<p>A little wild.<br>A lot of love.</p>
				<?php endif; ?>
				<span class="sage-hero-caption">The beginning of a beautiful friendship</span>
			</div>
		</section>
		<div class="sage-ribbon"><span>Our cats. Our family.</span><span aria-hidden="true">&#10035;</span><span>Your next chapter.</span></div>
		<section id="kittens" class="sage-families sage-shell" aria-labelledby="kittens-title">
			<div class="sage-section-heading"><div><p class="sage-eyebrow">From our family to yours</p><h2 id="kittens-title">Little ones, big personalities.</h2></div><p>Meet the parents and their kittens.<br>Every beautiful story starts with family.</p></div>
			<?php if ( ! $groups ) : ?>
				<div class="sage-empty"><h3>Good things take a little time.</h3><p>Our next chapter is on its way. Visit again soon to meet our kittens.</p></div>
			<?php endif; ?>
			<?php foreach ( $groups as $group ) : ?>
				<section class="sage-family" aria-label="<?php echo esc_attr( $group['mother'] || $group['father'] ? 'Family of ' . implode( ' and ', array_filter( array( $group['mother'] ? get_the_title( $group['mother'] ) : '', $group['father'] ? get_the_title( $group['father'] ) : '' ) ) ) : 'Our kittens' ); ?>">
					<?php if ( $group['mother'] || $group['father'] ) : ?>
						<div class="sage-parent-pair">
							<?php if ( $group['mother'] ) { cat_card( $group['mother'], 'Mom' ); } ?>
							<?php if ( $group['mother'] && $group['father'] ) : ?><span class="sage-pair-mark" aria-hidden="true">&amp;</span><?php endif; ?>
							<?php if ( $group['father'] ) { cat_card( $group['father'], 'Dad' ); } ?>
						</div>
						<div class="sage-tree-line" aria-hidden="true"><span></span></div>
						<p class="sage-offspring-label">Their kittens</p>
					<?php endif; ?>
					<div class="sage-kitten-grid">
						<?php foreach ( $group['kittens'] as $kitten ) { cat_card( $kitten ); } ?>
					</div>
				</section>
			<?php endforeach; ?>
		</section>
		<?php
		$unlisted_parents = array_filter( $parents, function ( $parent ) use ( $groups ) {
			foreach ( $groups as $group ) {
				if ( ( $group['mother'] && $group['mother']->ID === $parent->ID ) || ( $group['father'] && $group['father']->ID === $parent->ID ) ) {
					return false;
				}
			}
			return true;
		} );
		if ( $unlisted_parents ) :
			?>
			<section class="sage-shell sage-parents-section" aria-labelledby="parents-title">
				<p class="sage-eyebrow">At the heart of it all</p><h2 id="parents-title">Meet our feline family.</h2>
				<div class="sage-kitten-grid"><?php foreach ( $unlisted_parents as $parent ) { cat_card( $parent, 'mother' === cat_meta( $parent->ID, 'role' ) ? 'Mom' : 'Dad' ); } ?></div>
			</section>
		<?php endif; ?>
		<?php if ( $cats ) { inquiry_form( $cats ); } ?>
	<?php else : ?>
		<article class="sage-page sage-shell">
			<?php while ( have_posts() ) : the_post(); ?>
				<p class="sage-eyebrow"><?php echo esc_html( $s['name'] ); ?></p>
				<h1><?php the_title(); ?></h1>
				<div class="sage-page-content"><?php the_content(); ?></div>
			<?php endwhile; ?>
		</article>
	<?php endif; ?>
</main>
<footer class="sage-footer">
	<div class="sage-shell"><div><a class="sage-footer-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( $s['name'] ); ?></a><p>Small paws. Lasting love.</p></div><p>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . $s['name'] ); ?><?php if ( get_privacy_policy_url() ) : ?><br><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">Privacy policy</a><?php endif; ?></p></div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
