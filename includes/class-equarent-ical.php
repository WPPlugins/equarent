<?php
/**
 * iCal (RFC 5545) export + parse for calendar sync with the OTA platforms.
 *
 * Export is built in memory (never a file on disk) from our own bookings + manual blocks.
 * Parse reads a platform feed into date ranges, honouring the booking conventions: a DATE or
 * DATETIME value is reduced to a calendar date, and DTEND is EXCLUSIVE (the departure day is free) —
 * so an event maps to the nights [start, end), exactly like a stay.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_ICal {

	/** Build the .ics feed of our occupancy as a string. */
	public static function export() {
		$host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		$host = $host ? $host : 'equarent';
		$stamp = gmdate( 'Ymd\THis\Z' );

		$lines   = array();
		$lines[] = 'BEGIN:VCALENDAR';
		$lines[] = 'VERSION:2.0';
		$lines[] = 'PRODID:-//EquaRent//EN';
		$lines[] = 'CALSCALE:GREGORIAN';
		$lines[] = 'METHOD:PUBLISH';
		foreach ( EquaRent_Availability::export_ranges() as $range ) {
			$lines[] = 'BEGIN:VEVENT';
			$lines[] = 'UID:equarent-' . self::escape_text( $range['uid'] ) . '@' . $host;
			$lines[] = 'DTSTAMP:' . $stamp;
			$lines[] = 'DTSTART;VALUE=DATE:' . self::compact( $range['start'] );
			$lines[] = 'DTEND;VALUE=DATE:' . self::compact( $range['end'] );
			$lines[] = 'SUMMARY:' . self::escape_text( $range['summary'] );
			$lines[] = 'END:VEVENT';
		}
		$lines[] = 'END:VCALENDAR';
		return implode( "\r\n", $lines ) . "\r\n";
	}

	/**
	 * Parse an iCal feed into events: [ [ 'uid', 'start' => Y-m-d, 'end' => Y-m-d (exclusive) ], ... ].
	 * Lines are unfolded first (RFC 5545 continuation = CRLF + space/tab).
	 */
	public static function parse( $text ) {
		$text = (string) $text;
		$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
		$text = preg_replace( "/\n[ \t]/", '', $text ); // unfold.
		$events = array();
		$cur    = null;
		foreach ( explode( "\n", $text ) as $line ) {
			$line = rtrim( $line );
			if ( 'BEGIN:VEVENT' === $line ) {
				$cur = array(
					'uid'   => '',
					'start' => '',
					'end'   => '',
				);
				continue;
			}
			if ( 'END:VEVENT' === $line ) {
				if ( is_array( $cur ) && '' !== $cur['start'] ) {
					if ( '' === $cur['end'] ) {
						$cur['end'] = EquaRent_Availability::add_day( $cur['start'] );
					}
					$events[] = $cur;
				}
				$cur = null;
				continue;
			}
			if ( null === $cur ) {
				continue;
			}
			$pos = strpos( $line, ':' );
			if ( false === $pos ) {
				continue;
			}
			$name = substr( $line, 0, $pos );
			$val  = substr( $line, $pos + 1 );
			$prop = strtoupper( strtok( $name, ';' ) );
			if ( 'UID' === $prop ) {
				$cur['uid'] = trim( $val );
			} elseif ( 'DTSTART' === $prop ) {
				$cur['start'] = self::to_date( $val );
			} elseif ( 'DTEND' === $prop ) {
				$cur['end'] = self::to_date( $val );
			}
		}
		// Drop events whose date could not be parsed.
		return array_values(
			array_filter(
				$events,
				static function ( $e ) {
					return '' !== $e['start'] && '' !== $e['end'];
				}
			)
		);
	}

	/** Y-m-d → Ymd. */
	private static function compact( $date ) {
		return str_replace( '-', '', (string) $date );
	}

	/** A DATE or DATETIME iCal value → Y-m-d (calendar date), or '' if not parseable. */
	private static function to_date( $value ) {
		if ( preg_match( '/(\d{4})(\d{2})(\d{2})/', (string) $value, $m ) ) {
			if ( checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
				return $m[1] . '-' . $m[2] . '-' . $m[3];
			}
		}
		return '';
	}

	/** Escape a text value for iCal (RFC 5545 §3.3.11). */
	private static function escape_text( $text ) {
		$text = str_replace( array( '\\', ';', ',' ), array( '\\\\', '\\;', '\\,' ), (string) $text );
		return str_replace( array( "\r\n", "\n", "\r" ), '\\n', $text );
	}
}
