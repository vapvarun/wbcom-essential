/**
 * Greyed sample text for an empty field in the editor preview. It is never saved, so visitors do not see it.
 *
 * @package wbcom-essential
 */

export default function Hint( { value, children } ) {
	return value || <span style={ { opacity: 0.55 } }>{ children }</span>;
}
