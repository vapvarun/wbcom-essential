<?php
/**
 * Server-side render for the Profile Completion block.
 *
 * Shows the signed-in member how complete their profile is, as a bar or a ring, with a link to each
 * step still missing. Visitors see nothing. The numbers come from wbcom_essential_profile_progress(),
 * which the Profile Completion Elementor widget uses too.
 *
 * @package WBCOM_Essential
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block content.
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() || wbcom_essential_bp_block_unavailable( 'xprofile' ) ) {
	return;
}

$progress = wbcom_essential_profile_progress(
	get_current_user_id(),
	array(
		'photo'  => ! empty( $attributes['countPhoto'] ),
		'cover'  => ! empty( $attributes['countCover'] ),
		'groups' => empty( $attributes['fieldGroups'] ) ? null : (array) $attributes['fieldGroups'],
	)
);

if ( ! $progress ) {
	wbcom_essential_block_owner_notice( __( 'Nothing to count yet: turn on at least one step in the block settings, or add profile fields in BuddyPress.', 'wbcom-essential' ) );
	return;
}

// Done profiles hide on the site; the editor keeps showing the block so it can still be styled.
$is_editor = defined( 'REST_REQUEST' ) && REST_REQUEST;
if ( 100 === $progress['percent'] && ! empty( $attributes['hideComplete'] ) && ! $is_editor ) {
	return;
}

$unique_id = ! empty( $attributes['uniqueId'] ) ? $attributes['uniqueId'] : '';
\WBCOM_ESSENTIAL\Gutenberg\WBE_CSS::add( $unique_id, $attributes );

$display_style = 'ring' === ( $attributes['displayStyle'] ?? 'bar' ) ? 'ring' : 'bar';
$heading       = '' !== trim( (string) ( $attributes['heading'] ?? '' ) ) ? $attributes['heading'] : __( 'Complete your profile', 'wbcom-essential' );
$button_text   = '' !== trim( (string) ( $attributes['buttonText'] ?? '' ) ) ? $attributes['buttonText'] : __( 'Finish profile', 'wbcom-essential' );
$todo          = wp_list_filter( $progress['steps'], array( 'done' => false ) );
$left          = count( $todo );
$next_url      = $todo ? reset( $todo )['link'] : $progress['edit_url'];

$style = '--wbe-pcb-percent:' . $progress['percent'] . ';';
foreach ( array(
	'progressColor' => '--wbe-pcb-progress',
	'trackColor'    => '--wbe-pcb-track',
	'cardBg'        => '--wbe-pcb-card-bg',
) as $attr => $var ) {
	if ( \WBCOM_ESSENTIAL\Gutenberg\WBE_Elements::is_color( $attributes[ $attr ] ?? '' ) ) {
		$style .= $var . ':' . $attributes[ $attr ] . ';';
	}
}

$wrapper = get_block_wrapper_attributes(
	array(
		'class' => trim( 'wbe-block-' . $unique_id . ' wbe-profile-completion wbe-profile-completion--' . $display_style . ( 100 === $progress['percent'] ? ' is-complete' : '' ) . ' ' . \WBCOM_ESSENTIAL\Gutenberg\WBE_CSS::get_visibility_classes( $attributes ) ),
		'style' => $style,
	)
);

/* translators: %d: profile completion percentage. */
$percent_label = sprintf( __( '%d%% complete', 'wbcom-essential' ), $progress['percent'] );
?>
<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<div class="wbe-profile-completion__head">
		<?php if ( 'ring' === $display_style ) : ?>
			<div class="wbe-profile-completion__ring" role="img" aria-label="<?php echo esc_attr( $percent_label ); ?>">
				<span class="wbe-profile-completion__percent" aria-hidden="true"><?php echo esc_html( $progress['percent'] . '%' ); ?></span>
			</div>
		<?php endif; ?>
		<div class="wbe-profile-completion__title">
			<p class="wbe-profile-completion__heading"><?php echo esc_html( $heading ); ?></p>
			<?php if ( 'ring' === $display_style ) : ?>
				<p class="wbe-profile-completion__remaining">
					<?php
					echo esc_html(
						$left
							/* translators: %d: number of profile steps still to do. */
							? sprintf( _n( '%d step left', '%d steps left', $left, 'wbcom-essential' ), $left )
							: __( 'All done', 'wbcom-essential' )
					);
					?>
				</p>
			<?php endif; ?>
		</div>
		<?php if ( 'bar' === $display_style ) : ?>
			<span class="wbe-profile-completion__percent"><?php echo esc_html( $progress['percent'] . '%' ); ?></span>
		<?php else : ?>
			<a class="wbe-profile-completion__button" href="<?php echo esc_url( $next_url ); ?>"><?php echo esc_html( $button_text ); ?></a>
		<?php endif; ?>
	</div>

	<?php if ( 'bar' === $display_style ) : ?>
		<div class="wbe-profile-completion__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( $progress['percent'] ); ?>" aria-label="<?php echo esc_attr( $heading ); ?>">
			<span class="wbe-profile-completion__fill"></span>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $attributes['showSteps'] ) ) : ?>
		<ul class="wbe-profile-completion__steps">
			<?php foreach ( $progress['steps'] as $step ) : ?>
				<li class="wbe-profile-completion__step<?php echo $step['done'] ? ' is-done' : ''; ?>">
					<span class="wbe-profile-completion__check" aria-hidden="true"></span>
					<span class="wbe-profile-completion__step-label">
						<?php
						echo esc_html( $step['label'] );
						if ( $step['total'] > 1 ) {
							/* translators: 1: completed fields, 2: total fields. */
							echo ' <span class="wbe-profile-completion__count">' . esc_html( sprintf( __( '(%1$d of %2$d)', 'wbcom-essential' ), $step['completed'], $step['total'] ) ) . '</span>';
						}
						?>
						<span class="screen-reader-text"><?php echo esc_html( $step['done'] ? __( 'Done', 'wbcom-essential' ) : __( 'Not done', 'wbcom-essential' ) ); ?></span>
					</span>
					<?php if ( ! $step['done'] ) : ?>
						<a class="wbe-profile-completion__step-link" href="<?php echo esc_url( $step['link'] ); ?>">
							<?php echo esc_html( $step['completed'] ? __( 'Edit', 'wbcom-essential' ) : __( 'Add', 'wbcom-essential' ) ); ?>
							<span class="screen-reader-text"><?php echo esc_html( $step['label'] ); ?></span>
						</a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
