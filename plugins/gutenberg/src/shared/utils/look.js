/**
 * Classes of a ready-made look: "photo" gives " wbe-hero--look-photo". No look, no class, so blocks saved before
 * looks existed stay valid. Several names, separated by spaces, build on each other.
 *
 * @param {string} base Block class, such as wbe-hero.
 * @param {string} look The block's look attribute.
 * @return {string} Classes with a leading space, or an empty string.
 */
export default function lookClass( base, look ) {
	return look ? look.split( ' ' ).map( ( name ) => ` ${ base }--look-${ name }` ).join( '' ) : '';
}
