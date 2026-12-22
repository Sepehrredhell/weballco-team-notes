<?php
namespace WebAllCo\TeamNotes\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Jalali (Persian) calendar helper.
 *
 * Storage: Gregorian DATETIME strings in the site timezone (as produced by current_time('mysql')).
 * Display: Jalali. Input: Jalali (converted before saving).
 */
class Jalali {

	const MONTHS = array(
		1  => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد',
		4  => 'تیر', 5 => 'مرداد', 6 => 'شهریور',
		7  => 'مهر', 8 => 'آبان', 9 => 'آذر',
		10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
	);

	/** Keyed by PHP's date('w'): 0 = Sunday. */
	const DAYS = array(
		6 => 'شنبه', 0 => 'یک‌شنبه', 1 => 'دوشنبه', 2 => 'سه‌شنبه',
		3 => 'چهارشنبه', 4 => 'پنج‌شنبه', 5 => 'جمعه',
	);

	/* ------------------------------------------------------------------ */
	/* Helpers                                                             */
	/* ------------------------------------------------------------------ */

	private static function ts( $value ) {
		if ( is_numeric( $value ) ) {
			return (int) $value;
		}
		try {
			$dt = new \DateTime( (string) $value, new \DateTimeZone( 'UTC' ) );
			return $dt->getTimestamp();
		} catch ( \Exception $e ) {
			return 0;
		}
	}

	/** Convert Persian/Arabic digits to ASCII. */
	public static function to_ascii_digits( $str ) {
		return strtr(
			(string) $str,
			array(
				'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
				'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
				'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
				'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
			)
		);
	}

	/** Convert ASCII digits to Persian digits. */
	public static function to_persian_digits( $str ) {
		return strtr(
			(string) $str,
			array(
				'0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
				'5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
			)
		);
	}

	/** Apply digit style from settings. */
	public static function fa( $str ) {
		return 'fa' === Settings::get( 'digits', 'fa' ) ? self::to_persian_digits( $str ) : (string) $str;
	}

	/* ------------------------------------------------------------------ */
	/* Public API                                                          */
	/* ------------------------------------------------------------------ */

	/**
	 * Gregorian -> Jalali string. Tokens: Y y m n d j H i s F l.
	 */
	public static function to_jalali( $datetime, $format = 'Y/m/d', $digits = true ) {
		if ( empty( $datetime ) ) {
			return '';
		}
		$ts = self::ts( $datetime );
		if ( ! $ts ) {
			return '';
		}
		list( $jy, $jm, $jd ) = self::gregorian_to_jalali( (int) gmdate( 'Y', $ts ), (int) gmdate( 'n', $ts ), (int) gmdate( 'j', $ts ) );

		$map = array(
			'Y' => (string) $jy,
			'y' => substr( (string) $jy, -2 ),
			'm' => sprintf( '%02d', $jm ),
			'n' => (string) $jm,
			'd' => sprintf( '%02d', $jd ),
			'j' => (string) $jd,
			'H' => gmdate( 'H', $ts ),
			'i' => gmdate( 'i', $ts ),
			's' => gmdate( 's', $ts ),
			'F' => self::get_month_name( $jm ),
			'l' => self::get_day_name( $ts ),
		);
		$out = strtr( (string) $format, $map );
		return $digits ? self::fa( $out ) : $out;
	}

	/**
	 * Jalali string -> Gregorian 'Y-m-d H:i:s' or null.
	 */
	public static function to_gregorian( $jalali_date, $time = '00:00' ) {
		$jalali_date = str_replace( array( '-', '.' ), '/', self::to_ascii_digits( trim( (string) $jalali_date ) ) );
		if ( ! self::is_valid_jalali( $jalali_date ) ) {
			return null;
		}
		$parts = explode( '/', $jalali_date );
		list( $gy, $gm, $gd ) = self::jalali_to_gregorian( (int) $parts[0], (int) $parts[1], (int) $parts[2] );

		$tp = explode( ':', self::to_ascii_digits( $time ) );
		$h  = isset( $tp[0] ) ? min( 23, max( 0, (int) $tp[0] ) ) : 0;
		$i  = isset( $tp[1] ) ? min( 59, max( 0, (int) $tp[1] ) ) : 0;

		return sprintf( '%04d-%02d-%02d %02d:%02d:00', $gy, $gm, $gd, $h, $i );
	}

	/**
	 * Relative Persian time ("۲ ساعت پیش", "دیروز", "فردا"...).
	 */
	public static function format_relative( $datetime ) {
		if ( empty( $datetime ) ) {
			return '';
		}
		$ts = self::ts( $datetime );
		if ( ! $ts ) {
			return '';
		}
		$now  = self::now_ts();
		$diff = $now - $ts;

		if ( $diff < 0 ) {
			$diff = abs( $diff );
			if ( $diff < HOUR_IN_SECONDS ) {
				return self::fa( sprintf( '%d دقیقه دیگر', max( 1, (int) ( $diff / MINUTE_IN_SECONDS ) ) ) );
			}
			if ( $diff < DAY_IN_SECONDS ) {
				return self::fa( sprintf( '%d ساعت دیگر', (int) ( $diff / HOUR_IN_SECONDS ) ) );
			}
			$d = (int) ( $diff / DAY_IN_SECONDS );
			if ( 1 === $d ) {
				return 'فردا';
			}
			if ( $d < 7 ) {
				return self::fa( sprintf( '%d روز دیگر', $d ) );
			}
			return self::display( $datetime );
		}

		if ( $diff < MINUTE_IN_SECONDS ) {
			return 'همین الان';
		}
		if ( $diff < HOUR_IN_SECONDS ) {
			return self::fa( sprintf( '%d دقیقه پیش', (int) ( $diff / MINUTE_IN_SECONDS ) ) );
		}
		if ( $diff < DAY_IN_SECONDS ) {
			return self::fa( sprintf( '%d ساعت پیش', (int) ( $diff / HOUR_IN_SECONDS ) ) );
		}
		if ( $diff < 2 * DAY_IN_SECONDS ) {
			return 'دیروز';
		}
		if ( $diff < 7 * DAY_IN_SECONDS ) {
			return self::fa( sprintf( '%d روز پیش', (int) ( $diff / DAY_IN_SECONDS ) ) );
		}
		return self::display( $datetime );
	}

	/** Current site-local timestamp (shifted, consistent with stored site-local strings). */
	public static function now_ts() {
		return self::ts( current_time( 'mysql' ) );
	}

	public static function today_jalali( $format = 'Y/m/d' ) {
		return self::to_jalali( current_time( 'mysql' ), $format );
	}

	public static function is_leap_jalali( $jy ) {
		list( $gy, $gm, $gd ) = self::jalali_to_gregorian( (int) $jy, 12, 30 );
		$back                 = self::gregorian_to_jalali( $gy, $gm, $gd );
		return ( $back[0] === (int) $jy && 12 === $back[1] && 30 === $back[2] );
	}

	public static function days_in_month( $jy, $jm ) {
		if ( $jm <= 6 ) {
			return 31;
		}
		if ( $jm <= 11 ) {
			return 30;
		}
		return self::is_leap_jalali( $jy ) ? 30 : 29;
	}

	public static function is_valid_jalali( $date ) {
		$date = str_replace( array( '-', '.' ), '/', self::to_ascii_digits( trim( (string) $date ) ) );
		if ( ! preg_match( '/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/', $date, $m ) ) {
			return false;
		}
		$y  = (int) $m[1];
		$mo = (int) $m[2];
		$d  = (int) $m[3];
		if ( $y < 1300 || $y > 1500 || $mo < 1 || $mo > 12 || $d < 1 ) {
			return false;
		}
		return $d <= self::days_in_month( $y, $mo );
	}

	public static function diff_in_days( $d1, $d2 ) {
		$t1 = (int) floor( self::ts( $d1 ) / DAY_IN_SECONDS );
		$t2 = (int) floor( self::ts( $d2 ) / DAY_IN_SECONDS );
		return $t1 - $t2;
	}

	public static function get_month_name( $m ) {
		return self::MONTHS[ (int) $m ] ?? '';
	}

	public static function get_day_name( $datetime ) {
		return self::DAYS[ (int) gmdate( 'w', self::ts( $datetime ) ) ] ?? '';
	}

	/**
	 * Display a stored datetime according to the "calendar" + "separator" settings.
	 *
	 * @param string $datetime  Stored Gregorian datetime.
	 * @param bool   $with_time Include HH:MM.
	 */
	public static function display( $datetime, $with_time = false ) {
		if ( empty( $datetime ) ) {
			return '';
		}
		$sep      = Settings::get( 'separator', '/' );
		$sep      = in_array( $sep, array( '/', '-', '.' ), true ) ? $sep : '/';
		$calendar = Settings::get( 'calendar', 'jalali' );
		$ts       = self::ts( $datetime );

		$j = str_replace( '/', $sep, self::to_jalali( $datetime, $with_time ? 'Y/m/d - H:i' : 'Y/m/d' ) );
		$g = str_replace( '/', $sep, gmdate( $with_time ? 'Y/m/d - H:i' : 'Y/m/d', $ts ) );

		if ( 'gregorian' === $calendar ) {
			return $g;
		}
		if ( 'both' === $calendar ) {
			return $j . ' (' . $g . ')';
		}
		return $j;
	}

	/* ------------------------------------------------------------------ */
	/* Core algorithms (33-year arithmetic, valid for 1300–1500 AP)        */
	/* ------------------------------------------------------------------ */

	public static function gregorian_to_jalali( $gy, $gm, $gd ) {
		$g_d_m = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
		$gy2   = ( $gm > 2 ) ? ( $gy + 1 ) : $gy;
		$days  = 355666 + ( 365 * $gy )
			+ (int) ( ( $gy2 + 3 ) / 4 )
			- (int) ( ( $gy2 + 99 ) / 100 )
			+ (int) ( ( $gy2 + 399 ) / 400 )
			+ $gd + $g_d_m[ $gm - 1 ];
		$jy    = -1595 + ( 33 * (int) ( $days / 12053 ) );
		$days %= 12053;
		$jy   += 4 * (int) ( $days / 1461 );
		$days %= 1461;
		if ( $days > 365 ) {
			$jy  += (int) ( ( $days - 1 ) / 365 );
			$days = ( $days - 1 ) % 365;
		}
		if ( $days < 186 ) {
			$jm = 1 + (int) ( $days / 31 );
			$jd = 1 + ( $days % 31 );
		} else {
			$jm = 7 + (int) ( ( $days - 186 ) / 30 );
			$jd = 1 + ( ( $days - 186 ) % 30 );
		}
		return array( $jy, $jm, $jd );
	}

	public static function jalali_to_gregorian( $jy, $jm, $jd ) {
		$jy  += 1595;
		$days = -355668 + ( 365 * $jy )
			+ ( (int) ( $jy / 33 ) * 8 )
			+ (int) ( ( ( $jy % 33 ) + 3 ) / 4 )
			+ $jd
			+ ( ( $jm < 7 ) ? ( $jm - 1 ) * 31 : ( ( $jm - 7 ) * 30 ) + 186 );
		$gy   = 400 * (int) ( $days / 146097 );
		$days %= 146097;
		if ( $days > 36524 ) {
			--$days;
			$gy   += 100 * (int) ( $days / 36524 );
			$days %= 36524;
			if ( $days >= 365 ) {
				++$days;
			}
		}
		$gy  += 4 * (int) ( $days / 1461 );
		$days %= 1461;
		if ( $days > 365 ) {
			$gy  += (int) ( ( $days - 1 ) / 365 );
			$days = ( $days - 1 ) % 365;
		}
		$gd    = $days + 1;
		$sal_a = array(
			0, 31,
			( ( 0 === $gy % 4 && 0 !== $gy % 100 ) || 0 === $gy % 400 ) ? 29 : 28,
			31, 30, 31, 30, 31, 31, 30, 31, 30, 31,
		);
		for ( $gm = 0; $gm < 13 && $gd > $sal_a[ $gm ]; $gm++ ) {
			$gd -= $sal_a[ $gm ];
		}
		return array( $gy, $gm, $gd );
	}
}
