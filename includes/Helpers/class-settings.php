<?php
namespace WebAllCo\TeamNotes\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin settings wrapper (single option row).
 */
class Settings {

	const OPTION = 'wac_settings';

	/** @var array|null */
	private static $cache = null;

	public static function defaults() {
		return array(
			'calendar'    => 'jalali',   // jalali | gregorian | both.
			'separator'   => '/',        // / - .
			'digits'      => 'fa',       // fa | en.
			'rate_limit'  => 30,         // write actions per minute per user.
			'mentions'    => 1,
			'categories'  => self::default_categories(),
		);
	}

	public static function default_categories() {
		return array(
			'brand'     => 'برند',
			'web'       => 'وب',
			'client'    => 'مشتری',
			'finance'   => 'مالی',
			'marketing' => 'بازاریابی',
			'general'   => 'عمومی',
		);
	}

	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
			if ( empty( self::$cache['categories'] ) || ! is_array( self::$cache['categories'] ) ) {
				self::$cache['categories'] = self::default_categories();
			}
		}
		return self::$cache;
	}

	public static function get( $key, $default = null ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	public static function update( array $values ) {
		$new = array_merge( self::all(), $values );
		update_option( self::OPTION, $new );
		self::$cache = null;
	}

	public static function flush_cache() {
		self::$cache = null;
	}

	public static function categories() {
		return (array) self::get( 'categories', array() );
	}
}
