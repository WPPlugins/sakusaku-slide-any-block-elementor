<?php

/**
 * Plugin Name: Sakusaku Slide Any Block for Elementor
 * Description: This plugin converts any group of elements created with Elementor (Sections, Inner Sections, and Containers supported) into a Swiper slider on the front end.
 * Version: 1.0.4
 * Author: sampei1089
 * Author URI: https://sampei1089.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires Plugins: elementor
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function sakusaku_elementor_bootstrap() {
	add_action( 'wp_enqueue_scripts', 'sakusaku_enqueue_swiper_assets' );
}

add_action( 'plugins_loaded', function () {
	if ( did_action( 'elementor/loaded' ) ) {
		sakusaku_elementor_bootstrap();
		return;
	}

	add_action( 'elementor/loaded', 'sakusaku_elementor_bootstrap' );
}, 11 );

/**
 * Loads Swiper’s CSS and JavaScript, along with the initialization script that converts the selected block into a slider
 */
function sakusaku_enqueue_swiper_assets() {

	// Frontend only (you can apply conditional loading here if needed)
	if ( is_admin() ) {
		return;
	}

	// Swiper CSS
	wp_enqueue_style(
		'sakusaku-swiper',
		plugin_dir_url( __FILE__ ) . 'assets/swiper/swiper-bundle.min.css',
		array(),
		'12.1.2'
	);

	// Swiper JS
	wp_enqueue_script(
		'sakusaku-swiper',
		plugin_dir_url( __FILE__ ) . 'assets/swiper/swiper-bundle.min.js',
		array(),
		'12.1.2',
		true
	);

	// Adds the script inline
	$init_js = '
document.addEventListener(\'DOMContentLoaded\', function() {

	function initSlideBlocksSwiper() {

		// Retrieves all blocks targeted for slider conversion
		var blocks = Array.prototype.slice.call(
			document.querySelectorAll(\'.my-slide-block\')
		);

		// If there are fewer than two blocks, there’s no point in converting them into a slider, so the process exits
		if (blocks.length < 2) {
			return;
		}

		// Uses the first block as the reference point
		var firstBlock = blocks[0];

		// If it’s already wrapped, do nothing (just in case)
		if (firstBlock.parentNode && firstBlock.parentNode.classList.contains(\'swiper-slide\')) {
			return;
		}

		// Using the first block’s parent as the reference, insert the Swiper container there
		var parent = firstBlock.parentNode;

		// Creates the elements required for Swiper
		var swiperEl   = document.createElement(\'div\');
		var wrapperEl  = document.createElement(\'div\');
		var pagEl      = document.createElement(\'div\');
		var prevEl     = document.createElement(\'div\');
		var nextEl     = document.createElement(\'div\');

		swiperEl.className  = \'swiper my-swiper-from-blocks\';
		wrapperEl.className = \'swiper-wrapper\';
		pagEl.className     = \'swiper-pagination\';
		prevEl.className    = \'swiper-button-prev\';
		nextEl.className    = \'swiper-button-next\';

		// Insert the main Swiper container into the DOM first
		swiperEl.appendChild(wrapperEl);
		swiperEl.appendChild(pagEl);
		swiperEl.appendChild(prevEl);
		swiperEl.appendChild(nextEl);

		// Insert it immediately before the first block, rather than at the beginning of the parent
		parent.insertBefore(swiperEl, firstBlock);

		// Wrap each existing block in a swiper-slide element one by one and move it into place
		blocks.forEach(function(block) {
			var slideEl = document.createElement(\'div\');
			slideEl.className = \'swiper-slide\';

			// Move them as-is so that any classes added to the Elementor sections or containers are preserved
			slideEl.appendChild(block); // Move the block into the slide
			wrapperEl.appendChild(slideEl);
		});

		// Initialize Swiper
		new Swiper(swiperEl, {
			loop: true,
			speed: 600,
			autoplay: {
				delay: 4000,
				disableOnInteraction: false
			},
			slidesPerView: 1,
			spaceBetween: 0,
			pagination: {
				el: pagEl,
				clickable: true
			},
			navigation: {
				nextEl: nextEl,
				prevEl: prevEl
			}
		});
	}

	// Standard front
	initSlideBlocksSwiper();

	// If you also want it to work in Elementor’s editor live preview
	if (window.elementorFrontend && window.elementorFrontend.hooks) {
		window.elementorFrontend.hooks.addAction(\'frontend/element_ready/global\', function() {
			initSlideBlocksSwiper();
		});
	}
});
';

	// Insert the initialization script after the Swiper core script registered above
	wp_add_inline_script( 'sakusaku-swiper', $init_js );
}