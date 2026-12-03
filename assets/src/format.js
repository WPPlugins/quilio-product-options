const config = window.quilioProductOptions || {};

/**
 * BCP 47 locale of the plugin interface (the language of the user).
 */
export const LOCALE = config.locale || undefined;

/**
 * Full date and time, in the browser's time zone or in the given one.
 *
 * @param {string|null} iso      ISO 8601 date.
 * @param {string}      timeZone Optional time zone: IANA name or a UTC offset like "+05:00" (as WordPress stores it).
 * @return {string} Formatted date or ''.
 */
export function formatDate( iso, timeZone ) {
	let date = parse( iso );
	if ( ! date ) {
		return '';
	}
	const options = { dateStyle: 'medium', timeStyle: 'short' };
	const offset = /^([+-])(\d{2}):(\d{2})$/.exec( timeZone || '' );
	if ( offset ) {
		// Fixed offsets are not valid Intl time zones everywhere: shift the date and format it as UTC.
		const minutes =
			( offset[ 1 ] === '-' ? -1 : 1 ) *
			( Number( offset[ 2 ] ) * 60 + Number( offset[ 3 ] ) );
		date = new Date( date.getTime() + minutes * 60000 );
		options.timeZone = 'UTC';
	} else if ( timeZone ) {
		options.timeZone = timeZone;
	}
	try {
		return new Intl.DateTimeFormat( LOCALE, options ).format( date );
	} catch {
		return date.toLocaleString();
	}
}

/**
 * "5 minutes ago", "in 2 minutes", "yesterday".
 *
 * @param {string|null} iso ISO 8601 date.
 * @return {string} Relative time or ''.
 */
export function formatRelative( iso ) {
	const date = parse( iso );
	if ( ! date ) {
		return '';
	}

	const seconds = Math.round( ( date.getTime() - Date.now() ) / 1000 );
	const units = [
		[ 'year', 31536000 ],
		[ 'month', 2592000 ],
		[ 'week', 604800 ],
		[ 'day', 86400 ],
		[ 'hour', 3600 ],
		[ 'minute', 60 ],
		[ 'second', 1 ],
	];

	try {
		const formatter = new Intl.RelativeTimeFormat( LOCALE, {
			numeric: 'auto',
		} );
		for ( const [ unit, size ] of units ) {
			if ( Math.abs( seconds ) >= size || unit === 'second' ) {
				const value = Math.round( seconds / size );
				return formatter.format(
					unit === 'second' && Math.abs( value ) < 30 ? 0 : value,
					unit
				);
			}
		}
	} catch {
		// Older browsers: fall back to the absolute date.
	}
	return formatDate( iso );
}

/**
 * Formats a number for the interface language.
 *
 * @param {number} value Number.
 * @return {string} Formatted number.
 */
export function formatNumber( value ) {
	try {
		return new Intl.NumberFormat( LOCALE ).format( value || 0 );
	} catch {
		return String( value || 0 );
	}
}

/**
 * File size for people: "1.2 MB".
 *
 * @param {number} bytes Bytes.
 * @return {string} Size.
 */
export function formatBytes( bytes ) {
	const units = [ 'byte', 'kilobyte', 'megabyte', 'gigabyte', 'terabyte' ];
	let value = Number( bytes ) || 0;
	let unit = 0;
	if ( value < 1024 ) {
		return `${ formatNumber( value ) } B`;
	}
	while ( value >= 1024 && unit < units.length - 1 ) {
		value /= 1024;
		unit++;
	}
	try {
		return new Intl.NumberFormat( LOCALE, {
			style: 'unit',
			unit: units[ unit ],
			unitDisplay: 'short',
			maximumFractionDigits: unit < 2 ? 0 : 1,
		} ).format( value );
	} catch {
		return `${ Math.round( value * 10 ) / 10 } ${
			[ 'B', 'KB', 'MB', 'GB', 'TB' ][ unit ]
		}`;
	}
}

/**
 * Splits a URL for display: host and the rest.
 *
 * @param {string} url URL.
 * @return {{host: string, rest: string}} Parts.
 */
export function splitUrl( url ) {
	try {
		const parsed = new URL( url );
		const rest = parsed.pathname + parsed.search;
		return { host: parsed.host, rest: rest === '/' ? '' : rest };
	} catch {
		return { host: url, rest: '' };
	}
}

function parse( iso ) {
	if ( ! iso ) {
		return null;
	}
	const date = new Date( iso );
	return Number.isNaN( date.getTime() ) ? null : date;
}
