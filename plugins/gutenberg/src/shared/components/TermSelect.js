import { __ } from '@wordpress/i18n';
import { SelectControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';

/**
 * Multi-select of a taxonomy's terms, stored as term IDs. Renders nothing while loading or when the
 * taxonomy has no terms.
 *
 * @param {Object}   props
 * @param {string}   props.taxonomy Taxonomy name (category, product_cat...).
 * @param {number[]} props.value    Selected term IDs.
 * @param {Function} props.onChange Receives the new term IDs.
 * @param {string}   props.label    Control label.
 */
export default function TermSelect( { taxonomy, value = [], onChange, label = __( 'Select Categories', 'wbcom-essential' ) } ) {
	const terms = useSelect(
		( select ) => ( taxonomy ? select( 'core' ).getEntityRecords( 'taxonomy', taxonomy, { per_page: -1, hide_empty: false } ) : null ),
		[ taxonomy ]
	);

	if ( ! terms || ! terms.length ) {
		return null;
	}

	return (
		<SelectControl
			multiple
			label={ label }
			value={ value.map( String ) }
			options={ terms.map( ( term ) => ( { value: String( term.id ), label: term.name } ) ) }
			onChange={ ( ids ) => onChange( ids.map( Number ) ) }
			help={ __( 'Hold Ctrl/Cmd to select multiple. Leave empty for all.', 'wbcom-essential' ) }
			__nextHasNoMarginBottom
		/>
	);
}
