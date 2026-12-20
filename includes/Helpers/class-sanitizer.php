<?php
namespace WebAllCo\TeamNotes\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Sanitizer {

	const COLORS     = array( 'yellow', 'navy', 'teal', 'white', 'rose', 'green' );
	const PRIORITIES = array( 'urgent', 'important', 'normal' );
	const STATUSES   = array( 'pending', 'progress', 'done' );

	/**
	 * Whitelist picker.
	 */
	public static function pick( $value, array $allowed, $default ) {
		$value = is_string( $value ) ? sanitize_key( $value ) : '';
		return in_array( $value, $allowed, true ) ? $value : $default;
	}

	public static function text( $value ) {
		return sanitize_text_field( wp_unslash( (string) $value ) );
	}

	public static function textarea( $value ) {
		return sanitize_textarea_field( wp_unslash( (string) $value ) );
	}

	public static function content( $value ) {
		return wp_kses_post( wp_unslash( (string) $value ) );
	}

	public static function category( $value ) {
		return self::pick( $value, array_keys( Settings::categories() ), 'general' );
	}

	/**
	 * Accept a Jalali date (or empty) and return a Gregorian MySQL datetime or null.
	 *
	 * @return string|null|false false when invalid.
	 */
	public static function due_date( $jalali, $time = '00:00' ) {
		$jalali = trim( wp_unslash( (string) $jalali ) );
		if ( '' === $jalali ) {
			return null;
		}
		$time = preg_match( '/^\d{1,2}:\d{2}$/', $time ) ? $time : '00:00';
		$out  = Jalali::to_gregorian( $jalali, $time );
		return $out ? $out : false;
	}

	public static function slug( $value ) {
		return sanitize_key( $value );
	}
}
