<?php
/**
 * The Wbcom Collection offer: one card, on the Help screen only.
 *
 * @package Wbcom_Essential
 */

namespace WBCOM_ESSENTIAL;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the offer, the same card our other plugins show on their Add-ons page.
 */
final class Wbcom_Essential_Collection_Offer {

	/** When the sale ends: 12 January 2027, 23:59:59 India time. */
	private const SALE_ENDS = '2027-01-12T18:29:59Z';

	private const SALE_CODE = 'XMASSALE';

	/** Product logos shown on the card, from admin/images/companions. */
	private const LOGOS = array( 'buddynext', 'wpmediaverse', 'jetonomy', 'wb-gamification', 'learnomy', 'eventonomy', 'wb-listora', 'wp-career-board' );

	/** The paid plugins in the Collection: folder of the free plugin => name of its Pro edition. */
	private const PRO = array(
		'buddynext'       => 'BuddyNext Pro',
		'wpmediaverse'    => 'MediaVerse Pro',
		'jetonomy'        => 'Jetonomy Pro',
		'learnomy'        => 'Learnomy Pro',
		'eventonomy'      => 'Eventonomy Pro',
		'wb-listora'      => 'Listora Pro',
		'wp-career-board' => 'WP Career Board Pro',
	);

	/**
	 * Whether the sale is running.
	 *
	 * @param int|null $now Unix time, defaults to now.
	 * @return bool
	 */
	public static function on_sale( ?int $now = null ): bool {
		return ( $now ?? time() ) <= (int) strtotime( self::SALE_ENDS );
	}

	/**
	 * The Collection page, tagged with where the click came from.
	 *
	 * @param int|null $now Unix time, defaults to now.
	 * @return string
	 */
	public static function url( ?int $now = null ): string {
		return add_query_arg(
			array(
				'utm_source'   => 'wbcom-essential',
				'utm_medium'   => 'help',
				'utm_campaign' => self::on_sale( $now ) ? 'xmas-2026' : 'collection',
			),
			'https://wbcomdesigns.com/downloads/wbcom-collection/'
		);
	}

	/**
	 * The Collection card, worded for what this site already has. The sale line and code show only
	 * while the sale runs, and a site with every Pro plugin sees no card.
	 *
	 * @param int|null      $now   Unix time, defaults to now.
	 * @param string[]|null $owned Keys of self::PRO present here, defaults to the plugins folder.
	 * @return bool Whether the card was shown.
	 */
	public static function render_card( ?int $now = null, ?array $owned = null ): bool {
		$owned ??= self::owned();
		$has     = array_intersect_key( self::PRO, array_flip( $owned ) );
		if ( count( $has ) === count( self::PRO ) ) {
			return false;
		}
		?>
		<section class="wbe-offer" aria-labelledby="wbe-offer-title">
			<div class="wbe-offer__body">
				<?php if ( self::on_sale( $now ) ) : ?>
					<p class="wbe-offer__sale"><?php esc_html_e( 'Limited time: 25% off', 'wbcom-essential' ); ?></p>
				<?php endif; ?>
				<h2 class="wbe-offer__title" id="wbe-offer-title"><?php esc_html_e( 'The whole Wbcom Collection. One lifetime license.', 'wbcom-essential' ); ?></h2>
				<p class="wbe-offer__desc">
					<?php
					if ( $has ) {
						/* translators: %s: list of product names, e.g. BuddyNext Pro and Jetonomy Pro. */
						echo esc_html( sprintf( __( 'You already have %s. The Collection adds every other Pro plugin and our community themes. Pay once.', 'wbcom-essential' ), wp_sprintf( '%l', $has ) ) );
					} else {
						esc_html_e( 'BuddyNext Pro, forums, media, courses, events, listings, jobs and our community themes. Pay once.', 'wbcom-essential' );
					}
					?>
				</p>
				<div class="wbe-offer__logos" aria-hidden="true">
					<?php foreach ( $has ? array_keys( array_diff_key( self::PRO, $has ) ) : self::LOGOS as $logo ) : ?>
						<img src="<?php echo esc_url( WBCOM_ESSENTIAL_URL . 'admin/images/companions/' . $logo . '.svg' ); ?>" alt="" width="30" height="30" />
					<?php endforeach; ?>
				</div>
			</div>
			<div class="wbe-offer__action">
				<a class="wbe-offer__button" href="<?php echo esc_url( self::url( $now ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See the Wbcom Collection', 'wbcom-essential' ); ?></a>
				<?php if ( self::on_sale( $now ) ) : ?>
					<p class="wbe-offer__code"><?php esc_html_e( 'Code', 'wbcom-essential' ); ?> <code><?php echo esc_html( self::SALE_CODE ); ?></code></p>
				<?php endif; ?>
			</div>
		</section>
		<?php
		return true;
	}

	/**
	 * The Pro plugins present on this site, switched on or not.
	 *
	 * @return string[]
	 */
	private static function owned(): array {
		return array_values(
			array_filter(
				array_keys( self::PRO ),
				static fn( string $slug ): bool => file_exists( WP_PLUGIN_DIR . "/{$slug}-pro/{$slug}-pro.php" )
			)
		);
	}
}
