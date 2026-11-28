<?php
/**
 * Pricing engine — PURE computation, no I/O, no database. Amounts are integer cents.
 *
 * quote() takes a settings array + a list of rate rules (injected by the caller) and returns a
 * detailed, deterministic breakdown. Being pure makes it exhaustively unit-testable (see
 * tests/pricing-engine.php) and keeps the money math in one place.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Pricing {

	const LINE_ACCOMMODATION = 'accommodation';
	const LINE_LOS_DISCOUNT  = 'los_discount';
	const LINE_CLEANING      = 'cleaning';
	const LINE_EXTRA_GUEST   = 'extra_guest';
	const LINE_TOURIST_TAX   = 'tourist_tax';

	/**
	 * Compute a quote.
	 *
	 * $settings (all optional, defaults applied): base_price, weekend_price, weekend_days (ints 0=Sun..6=Sat),
	 * cleaning_fee, min_nights, max_nights, included_guests, extra_guest_fee,
	 * tourist_tax_mode (none|per_person_night|percent), tourist_tax_value (cents/person/night, or whole %),
	 * currency.
	 *
	 * $rules: list of [ date_start(Y-m-d), date_end(Y-m-d), price(cents), min_nights(int), priority(int) ].
	 *
	 * @return array{valid:bool,reason:string,currency:string,checkin:string,checkout:string,guests:int,nights:int,lines:array,total:int}
	 */
	public static function quote( array $settings, array $rules, $checkin, $checkout, $guests ) {
		$s      = self::normalize_settings( $settings );
		$guests = max( 1, (int) $guests );

		$result = array(
			'valid'    => false,
			'reason'   => '',
			'currency' => $s['currency'],
			'checkin'  => (string) $checkin,
			'checkout' => (string) $checkout,
			'guests'   => $guests,
			'nights'   => 0,
			'lines'    => array(),
			'total'    => 0,
		);

		$zone = new DateTimeZone( 'UTC' );
		try {
			$ci = new DateTimeImmutable( $checkin . ' 00:00:00', $zone );
			$co = new DateTimeImmutable( $checkout . ' 00:00:00', $zone );
		} catch ( Exception $e ) {
			$result['reason'] = 'dates';
			return $result;
		}
		// Reject anything that is not a clean calendar date (e.g. "2026-02-31" rolls over).
		if ( $ci->format( 'Y-m-d' ) !== $checkin || $co->format( 'Y-m-d' ) !== $checkout ) {
			$result['reason'] = 'dates';
			return $result;
		}
		if ( $co <= $ci ) {
			$result['reason'] = 'dates';
			return $result;
		}

		$nights           = (int) $ci->diff( $co )->days; // checkout is exclusive.
		$result['nights'] = $nights;

		// DoS guard on this PUBLIC endpoint: cap the stay length BEFORE the per-night loop, so a forged
		// range (e.g. 0001-01-01 → 9999-12-31 ≈ 3.6M nights) cannot drive a multi-million-iteration loop
		// and exhaust memory. The ceiling is the configured max_nights, or ~one year when it is unlimited.
		$equarent_ceiling = ( $s['max_nights'] > 0 ) ? (int) $s['max_nights'] : 366;
		if ( $nights > $equarent_ceiling ) {
			$result['reason']        = 'max_nights';
			$result['effective_max'] = $equarent_ceiling;
			return $result;
		}

		$accommodation = 0;
		$effective_min = $s['min_nights'];
		$per_night     = array();
		$cursor        = $ci;
		for ( $i = 0; $i < $nights; $i++ ) {
			$date = $cursor->format( 'Y-m-d' );
			$dow  = (int) $cursor->format( 'w' );
			$rule = self::match_rule( $rules, $date );
			if ( null !== $rule ) {
				$price = (int) $rule['price'];
				if ( ! empty( $rule['min_nights'] ) ) {
					$effective_min = max( $effective_min, (int) $rule['min_nights'] );
				}
			} elseif ( $s['weekend_price'] > 0 && in_array( $dow, $s['weekend_days'], true ) ) {
				$price = $s['weekend_price'];
			} else {
				$price = $s['base_price'];
			}
			$accommodation += $price;
			$per_night[]    = array(
				'date'   => $date,
				'amount' => $price,
			);
			$cursor = $cursor->modify( '+1 day' );
		}

		if ( $nights < $effective_min ) {
			$result['reason']        = 'min_nights';
			$result['effective_min'] = $effective_min;
			return $result;
		}
		if ( $s['max_nights'] > 0 && $nights > $s['max_nights'] ) {
			$result['reason']        = 'max_nights';
			$result['effective_max'] = $s['max_nights'];
			return $result;
		}

		$lines   = array();
		$lines[] = array(
			'type'   => self::LINE_ACCOMMODATION,
			'label'  => 'Accommodation',
			'amount' => $accommodation,
			'meta'   => array(
				'nights'    => $nights,
				'per_night' => $per_night,
			),
		);

		$los_pct = self::los_percent( $s, $nights );
		if ( $los_pct > 0 ) {
			$lines[] = array(
				'type'   => self::LINE_LOS_DISCOUNT,
				'label'  => 'Length-of-stay discount',
				'amount' => - (int) round( $accommodation * $los_pct / 100 ),
				'meta'   => array( 'percent' => $los_pct ),
			);
		}

		if ( $s['cleaning_fee'] > 0 ) {
			$lines[] = array(
				'type'   => self::LINE_CLEANING,
				'label'  => 'Cleaning fee',
				'amount' => $s['cleaning_fee'],
				'meta'   => array(),
			);
		}

		if ( $s['extra_guest_fee'] > 0 && $guests > $s['included_guests'] ) {
			$extra_guests = $guests - $s['included_guests'];
			$lines[]      = array(
				'type'   => self::LINE_EXTRA_GUEST,
				'label'  => 'Extra guests',
				'amount' => $extra_guests * $s['extra_guest_fee'] * $nights,
				'meta'   => array(
					'extra_guests' => $extra_guests,
					'nights'       => $nights,
				),
			);
		}

		$tax = 0;
		if ( 'per_person_night' === $s['tourist_tax_mode'] ) {
			$tax = $s['tourist_tax_value'] * $guests * $nights;
		} elseif ( 'percent' === $s['tourist_tax_mode'] ) {
			$tax = (int) round( $accommodation * $s['tourist_tax_value'] / 100 );
		}
		if ( $tax > 0 ) {
			$lines[] = array(
				'type'   => self::LINE_TOURIST_TAX,
				'label'  => 'Tourist tax',
				'amount' => $tax,
				'meta'   => array(),
			);
		}

		/**
		 * Neutral extension point: a quote is an extensible list of lines (fees, taxes, adjustments).
		 * A third-party extension may add or adjust lines on top of the core total. The core itself names
		 * none of them and ships no such line.
		 */
		$context = array(
			'settings'      => $s,
			'checkin'       => (string) $checkin,
			'checkout'      => (string) $checkout,
			'guests'        => $guests,
			'nights'        => $nights,
			'accommodation' => $accommodation,
		);
		if ( function_exists( 'apply_filters' ) ) {
			$lines = apply_filters( 'equarent_quote_lines', $lines, $context );
		}

		$total = 0;
		foreach ( (array) $lines as $line ) {
			$total += (int) $line['amount'];
		}
		if ( $total < 0 ) {
			$total = 0;
		}

		$result['valid'] = true;
		$result['lines'] = array_values( (array) $lines );
		$result['total'] = $total;
		return $result;
	}

	/** Apply defaults + type discipline to a raw settings array. */
	public static function normalize_settings( array $in ) {
		$weekend_days = array( 5, 6 );
		if ( isset( $in['weekend_days'] ) && is_array( $in['weekend_days'] ) ) {
			$weekend_days = array();
			foreach ( $in['weekend_days'] as $day ) {
				$day = (int) $day;
				if ( $day >= 0 && $day <= 6 ) {
					$weekend_days[] = $day;
				}
			}
		}

		$mode = isset( $in['tourist_tax_mode'] ) ? (string) $in['tourist_tax_mode'] : 'none';
		if ( ! in_array( $mode, array( 'none', 'per_person_night', 'percent' ), true ) ) {
			$mode = 'none';
		}

		// Payment is all-or-nothing: the whole stay is paid online ('full'), or nothing is ('none', the
		// booking is a request the owner confirms by hand). Only these two values are recognised; any
		// other stored value is read back as 'none' so a stale or unexpected setting never silently
		// over-charges a guest.
		$pay_mode = isset( $in['payment_mode'] ) ? (string) $in['payment_mode'] : 'full';
		if ( ! in_array( $pay_mode, array( 'none', 'full' ), true ) ) {
			$pay_mode = 'none';
		}

		// Free-cancellation window: an informational policy shown with the front quote. When on, the
		// guest may cancel free of charge up to N days before check-in (0 days = until check-in day).
		$free_cancel      = ! empty( $in['free_cancellation'] );
		$free_cancel_days = isset( $in['free_cancellation_days'] ) ? max( 0, min( 365, (int) $in['free_cancellation_days'] ) ) : 0;

		return array(
			'payment_mode'           => $pay_mode,
			'free_cancellation'      => $free_cancel,
			'free_cancellation_days' => $free_cancel_days,
			'base_price'        => isset( $in['base_price'] ) ? max( 0, (int) $in['base_price'] ) : 0,
			'weekend_price'     => isset( $in['weekend_price'] ) ? max( 0, (int) $in['weekend_price'] ) : 0,
			'weekend_days'      => $weekend_days,
			'cleaning_fee'      => isset( $in['cleaning_fee'] ) ? max( 0, (int) $in['cleaning_fee'] ) : 0,
			'min_nights'        => isset( $in['min_nights'] ) ? max( 1, (int) $in['min_nights'] ) : 1,
			'max_nights'        => isset( $in['max_nights'] ) ? max( 0, (int) $in['max_nights'] ) : 0,
			'included_guests'   => isset( $in['included_guests'] ) ? max( 1, (int) $in['included_guests'] ) : 1,
			'extra_guest_fee'   => isset( $in['extra_guest_fee'] ) ? max( 0, (int) $in['extra_guest_fee'] ) : 0,
			'tourist_tax_mode'  => $mode,
			'tourist_tax_value' => isset( $in['tourist_tax_value'] ) ? max( 0, (int) $in['tourist_tax_value'] ) : 0,
			'los_weekly_pct'    => isset( $in['los_weekly_pct'] ) ? max( 0, min( 100, (int) $in['los_weekly_pct'] ) ) : 0,
			'los_monthly_pct'   => isset( $in['los_monthly_pct'] ) ? max( 0, min( 100, (int) $in['los_monthly_pct'] ) ) : 0,
			'currency'          => isset( $in['currency'] ) ? strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', (string) $in['currency'] ), 0, 3 ) ) : 'EUR',
		);
	}

	/**
	 * The length-of-stay discount percentage for a stay length (0 if none).
	 * Monthly (28+ nights) takes precedence over weekly (7+ nights).
	 *
	 * @param array $s      Normalized settings.
	 * @param int   $nights Stay length.
	 * @return int Percentage 0-100.
	 */
	public static function los_percent( array $s, $nights ) {
		$monthly = isset( $s['los_monthly_pct'] ) ? (int) $s['los_monthly_pct'] : 0;
		$weekly  = isset( $s['los_weekly_pct'] ) ? (int) $s['los_weekly_pct'] : 0;
		if ( $nights >= 28 && $monthly > 0 ) {
			return $monthly;
		}
		if ( $nights >= 7 && $weekly > 0 ) {
			return $weekly;
		}
		return 0;
	}

	/**
	 * Amount due online NOW for a stay, in cents, from the payment mode:
	 *  - none → 0 (the booking is a request the owner confirms; nothing is charged online)
	 *  - full → the whole total
	 *
	 * @param int   $total    Stay total in cents.
	 * @param array $settings Normalized settings.
	 * @return int Amount due now, in cents.
	 */
	public static function amount_due_now( $total, $settings ) {
		$total = max( 0, (int) $total );
		$mode  = isset( $settings['payment_mode'] ) ? $settings['payment_mode'] : 'full';
		if ( 'none' === $mode ) {
			return 0;
		}
		return $total;
	}

	/** Parse a human money input ("100", "100.50", "1 200,75") into integer cents. */
	public static function cents_from_input( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return 0;
		}
		$value = str_replace( array( ' ', "\xc2\xa0" ), '', $value ); // spaces + non-breaking spaces.
		$value = str_replace( ',', '.', $value );                      // comma decimal separator.
		$value = preg_replace( '/[^0-9.\-]/', '', $value );
		if ( '' === $value || '-' === $value ) {
			return 0;
		}
		return (int) round( ( (float) $value ) * 100 );
	}

	/** Format integer cents as a plain decimal string ("12345" → "123.45"), for form fields. */
	public static function to_display( $cents ) {
		return number_format( ( (int) $cents ) / 100, 2, '.', '' );
	}

	/** Highest-priority rate rule covering a given Y-m-d date, or null. */
	private static function match_rule( array $rules, $date ) {
		$best = null;
		foreach ( $rules as $rule ) {
			if ( empty( $rule['date_start'] ) || empty( $rule['date_end'] ) ) {
				continue;
			}
			if ( $date < $rule['date_start'] || $date > $rule['date_end'] ) {
				continue;
			}
			if (
				null === $best
				|| (int) $rule['priority'] > (int) $best['priority']
				|| ( (int) $rule['priority'] === (int) $best['priority'] && $rule['date_start'] > $best['date_start'] )
			) {
				$best = $rule;
			}
		}
		return $best;
	}
}
