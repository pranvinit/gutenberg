import { colord, extend } from 'colord';
import type { RgbaColor } from 'colord';
import namesPlugin from 'colord/plugins/names';
import { FastAverageColor } from 'fast-average-color';
import memoize from 'memize';
import { applyFilters } from '@wordpress/hooks';

extend( [ namesPlugin ] );

/**
 * Fallback color when the average color can't be computed. The image may be
 * rendering as transparent, and most sites have a light color background.
 */
export const DEFAULT_BACKGROUND_COLOR = '#FFF';

/**
 * Default dim color specified in style.css.
 */
export const DEFAULT_OVERLAY_COLOR = '#000';

/**
 * Performs a Porter Duff composite source over operation on two rgba colors.
 *
 * @see {@link https://www.w3.org/TR/compositing-1/#porterduffcompositingoperators_srcover}
 *
 * @param source Source color.
 * @param dest   Destination color.
 *
 * @return Composite color.
 */
export function compositeSourceOver(
	source: RgbaColor,
	dest: RgbaColor
): RgbaColor {
	return {
		r: source.r * source.a + dest.r * dest.a * ( 1 - source.a ),
		g: source.g * source.a + dest.g * dest.a * ( 1 - source.a ),
		b: source.b * source.a + dest.b * dest.a * ( 1 - source.a ),
		a: source.a + dest.a * ( 1 - source.a ),
	};
}

let fastAverageColor: FastAverageColor | undefined;

/**
 * Retrieves the FastAverageColor singleton.
 *
 * @return The FastAverageColor singleton.
 */
export function retrieveFastAverageColor(): FastAverageColor {
	if ( ! fastAverageColor ) {
		fastAverageColor = new FastAverageColor();
	}
	return fastAverageColor;
}

/**
 * Computes the average color of an image.
 *
 * @param url The url of the image.
 *
 * @return Promise of an average color as a hex string.
 */
export const getMediaColor = memoize(
	async ( url?: string ): Promise< string > => {
		if ( ! url ) {
			return DEFAULT_BACKGROUND_COLOR;
		}

		// making the default color rgb for compat with FAC
		const { r, g, b, a } = colord( DEFAULT_BACKGROUND_COLOR ).toRgb();

		try {
			const imgCrossOrigin = applyFilters(
				'media.crossOrigin',
				undefined,
				url
			) as 'anonymous' | 'use-credentials' | undefined;
			const color = await retrieveFastAverageColor().getColorAsync( url, {
				// The default color is white, which is the color
				// that is returned if there's an error.
				// colord returns alpga 0-1, FAC needs 0-255
				defaultColor: [ r, g, b, a * 255 ],
				// Errors that come up don't reject the promise,
				// so error logging has to be silenced
				// with this option.
				silent: process.env.NODE_ENV === 'production',
				crossOrigin: imgCrossOrigin,
			} );
			return color.hex;
		} catch {
			// If there's an error return the fallback color.
			return DEFAULT_BACKGROUND_COLOR;
		}
	}
);

/**
 * Splits a CSS argument list on its top-level commas.
 *
 * @param list The argument list.
 *
 * @return The arguments, or undefined if the parentheses don't match.
 */
function splitArguments( list: string ): string[] | undefined {
	const args = [ '' ];
	let depth = 0;
	for ( const character of list ) {
		if ( character === ',' && depth === 0 ) {
			args.push( '' );
			continue;
		}
		if ( character === '(' ) {
			depth++;
		} else if ( character === ')' ) {
			depth--;
		}
		if ( depth < 0 ) {
			return undefined;
		}
		args[ args.length - 1 ] += character;
	}
	return depth === 0 ? args.map( ( arg ) => arg.trim() ) : undefined;
}

/**
 * Computes the average color of a CSS gradient, weighting each color by how
 * much of the gradient line it covers.
 *
 * @param gradient CSS gradient string.
 *
 * @return The average color, or undefined if the gradient can't be read, such
 *         as when it uses CSS variables or has several layers.
 */
export function getGradientColor(
	gradient: string | undefined
): RgbaColor | undefined {
	const args = gradient?.match(
		/^\s*(?:repeating-)?(?:linear|radial|conic)-gradient\((.*)\)\s*$/is
	)?.[ 1 ];
	const parts = args && splitArguments( args );
	if ( ! parts ) {
		return undefined;
	}

	const stops: { color: RgbaColor; position?: number }[] = [];
	for ( const [ index, part ] of parts.entries() ) {
		const [ , value, rest ] =
			part.match( /^(#[\da-f]+|[a-z-]+(?:\([^()]*\))?)(.*)$/is ) ?? [];
		const color = value ? colord( value ) : undefined;
		if ( ! color?.isValid() ) {
			// The first argument can be the direction or shape, and a lone
			// position between two colors is a hint. Anything else is a color
			// that can't be read.
			if ( index === 0 || /^-?[\d.]+(%|[a-z]+)$/i.test( part ) ) {
				continue;
			}
			return undefined;
		}
		// Positions in other units depend on the size of the block, so those
		// colors are spread evenly instead.
		const positions = [ ...rest.matchAll( /(-?[\d.]+)(%|deg)/gi ) ].map(
			( [ , number, unit ] ) =>
				Number( number ) / ( unit === '%' ? 100 : 360 )
		);
		for ( const position of positions.length ? positions : [ undefined ] ) {
			stops.push( { color: color.toRgb(), position } );
		}
	}
	if ( ! stops.length ) {
		return undefined;
	}

	// Place the colors as browsers do: the ends default to 0 and 1, no color
	// comes before the previous one, and the rest are spread evenly.
	const positions = stops.map( ( { position } ) => position );
	positions[ 0 ] ??= 0;
	positions[ positions.length - 1 ] ??= 1;
	let previous = 0;
	for ( let index = 1; index < positions.length; index++ ) {
		if ( positions[ index ] === undefined ) {
			continue;
		}
		const from = positions[ previous ]!;
		const to = Math.max( positions[ index ]!, from );
		for ( let between = previous + 1; between <= index; between++ ) {
			positions[ between ] =
				from +
				( ( to - from ) * ( between - previous ) ) /
					( index - previous );
		}
		previous = index;
	}

	// The end colors fill the space before and after them.
	const points = [
		{ color: stops[ 0 ].color, position: 0 },
		...stops.map( ( { color }, index ) => ( {
			color,
			position: Math.min( Math.max( positions[ index ]!, 0 ), 1 ),
		} ) ),
		{ color: stops[ stops.length - 1 ].color, position: 1 },
	];

	// Colors are weighted by their alpha, so that a transparent end doesn't
	// count as black.
	const total = { r: 0, g: 0, b: 0, a: 0 };
	for ( let index = 1; index < points.length; index++ ) {
		const width = points[ index ].position - points[ index - 1 ].position;
		for ( const { color } of [ points[ index - 1 ], points[ index ] ] ) {
			const weight = ( width / 2 ) * color.a;
			total.r += color.r * weight;
			total.g += color.g * weight;
			total.b += color.b * weight;
			total.a += weight;
		}
	}
	if ( total.a === 0 ) {
		return { r: 0, g: 0, b: 0, a: 0 };
	}
	return {
		r: total.r / total.a,
		g: total.g / total.a,
		b: total.b / total.a,
		a: total.a,
	};
}

/**
 * Computes if the color combination of the overlay and background color is dark.
 *
 * @param dimRatio        Opacity of the overlay between 0 and 100.
 * @param overlayColor    CSS color string for the overlay.
 * @param backgroundColor CSS color string for the background.
 * @param gradient        CSS gradient string for the overlay, shown on top of
 *                        the overlay color.
 *
 * @return true if the color combination composite result is dark.
 */
export function compositeIsDark(
	dimRatio: number | undefined,
	overlayColor: string | undefined,
	backgroundColor: string,
	gradient?: string
): boolean {
	const gradientColor = getGradientColor( gradient );
	if ( gradientColor ) {
		// An overlay color shows through the transparent parts of a gradient.
		const overlay = overlayColor
			? compositeSourceOver(
					gradientColor,
					colord( overlayColor ).toRgb()
				)
			: gradientColor;
		const composite = compositeSourceOver(
			{ ...overlay, a: ( overlay.a * ( dimRatio ?? 100 ) ) / 100 },
			colord( backgroundColor ).toRgb()
		);
		return colord( composite ).isDark();
	}
	// Opacity doesn't matter if you're overlaying the same color on top of itself.
	// And background doesn't matter when overlay is fully opaque.
	if ( overlayColor === backgroundColor || dimRatio === 100 ) {
		return colord( overlayColor! ).isDark();
	}
	const overlay = colord( overlayColor! )
		.alpha( ( dimRatio as number ) / 100 )
		.toRgb();
	const background = colord( backgroundColor ).toRgb();
	const composite = compositeSourceOver( overlay, background );
	return colord( composite ).isDark();
}
