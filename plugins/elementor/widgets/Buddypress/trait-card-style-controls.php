<?php
/**
 * Style tab sections shared by the BuddyPress member and group widgets: name, details, description and
 * action button, each with typography and colours (hover for the clickable ones).
 *
 * @package wbcom-essential
 */

namespace WBCOM_ESSENTIAL\ELEMENTOR\Widgets\Buddypress;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

defined( 'ABSPATH' ) || exit;

/**
 * Card style controls.
 */
trait Card_Style_Controls {

	/**
	 * Add the sections. Each part is skipped when its selector is empty.
	 *
	 * @param array $selectors Part => CSS selector inside the widget: name, meta, desc, button.
	 */
	protected function add_card_style_controls( array $selectors ) {
		$labels = array(
			'name'   => __( 'Name', 'wbcom-essential' ),
			'meta'   => __( 'Details', 'wbcom-essential' ),
			'desc'   => __( 'Description', 'wbcom-essential' ),
			'button' => __( 'Button', 'wbcom-essential' ),
		);
		foreach ( $labels as $part => $label ) {
			if ( empty( $selectors[ $part ] ) ) {
				continue;
			}
			$target = implode( ', ', array_map( static fn( $s ) => '{{WRAPPER}} ' . trim( $s ), explode( ',', $selectors[ $part ] ) ) );
			$hover  = implode( ', ', array_map( static fn( $s ) => '{{WRAPPER}} ' . trim( $s ) . ':hover', explode( ',', $selectors[ $part ] ) ) );
			$id     = 'wbe_card_' . $part;

			$this->start_controls_section(
				$id . '_style',
				array(
					'label' => $label,
					'tab'   => Controls_Manager::TAB_STYLE,
				)
			);
			$this->add_group_control(
				Group_Control_Typography::get_type(),
				array(
					'name'     => $id . '_typography',
					'selector' => $target,
				)
			);
			$this->add_control(
				$id . '_color',
				array(
					'label'     => __( 'Colour', 'wbcom-essential' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $target => 'color: {{VALUE}};' ),
				)
			);
			if ( in_array( $part, array( 'name', 'button' ), true ) ) {
				$this->add_control(
					$id . '_hover_color',
					array(
						'label'     => __( 'Colour on hover', 'wbcom-essential' ),
						'type'      => Controls_Manager::COLOR,
						'selectors' => array( $hover => 'color: {{VALUE}};' ),
					)
				);
			}
			if ( 'button' === $part ) {
				$this->add_control(
					$id . '_bg',
					array(
						'label'     => __( 'Background', 'wbcom-essential' ),
						'type'      => Controls_Manager::COLOR,
						'selectors' => array( $target => 'background-color: {{VALUE}};' ),
					)
				);
				$this->add_control(
					$id . '_hover_bg',
					array(
						'label'     => __( 'Background on hover', 'wbcom-essential' ),
						'type'      => Controls_Manager::COLOR,
						'selectors' => array( $hover => 'background-color: {{VALUE}};' ),
					)
				);
				$this->add_responsive_control(
					$id . '_radius',
					array(
						'label'      => __( 'Corner radius', 'wbcom-essential' ),
						'type'       => Controls_Manager::DIMENSIONS,
						'size_units' => array( 'px', '%' ),
						'selectors'  => array( $target => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
					)
				);
			}
			$this->end_controls_section();
		}
	}
}
