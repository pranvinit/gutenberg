import { describe, expect, it } from 'vitest';
import { compositeIsDark, getGradientColor } from '../edit/color-utils';

describe( 'getGradientColor', () => {
	it.each( [
		[ 'linear-gradient(135deg,#000 0%,#fff 100%)', 127.5 ],
		[ 'linear-gradient(to right, black, white)', 127.5 ],
		[ 'radial-gradient(circle at 50% 50%, rgb(0, 0, 0), white)', 127.5 ],
		[ 'conic-gradient(#000 0deg, #fff 360deg)', 127.5 ],
		// Black only covers the first tenth.
		[ 'linear-gradient(#000 0% 10%, #fff 10% 100%)', 229.5 ],
		// White fills the space after its position.
		[ 'linear-gradient(#000 0%, #fff 50%)', 191.25 ],
		// The middle color is placed halfway.
		[ 'linear-gradient(#000, #fff, #fff)', 191.25 ],
		// A color hint is ignored.
		[ 'linear-gradient(#000, 20%, #fff)', 127.5 ],
	] )( 'averages %s', ( gradient, expected ) => {
		const color = getGradientColor( gradient )!;
		expect( color.r ).toBeCloseTo( expected );
		expect( color.g ).toBeCloseTo( expected );
		expect( color.b ).toBeCloseTo( expected );
		expect( color.a ).toBeCloseTo( 1 );
	} );

	it( 'weights colors by their alpha', () => {
		expect(
			getGradientColor( 'linear-gradient(#fff, rgba(0,0,0,0))' )
		).toEqual( { r: 255, g: 255, b: 255, a: 0.5 } );
	} );

	it.each( [
		undefined,
		'',
		'none',
		'var(--wp--preset--gradient--light)',
		'linear-gradient(135deg, var(--a), #fff)',
		'linear-gradient(#000, #fff), linear-gradient(#fff, #000)',
	] )( 'returns undefined for %s', ( gradient ) => {
		expect( getGradientColor( gradient ) ).toBeUndefined();
	} );
} );

describe( 'compositeIsDark', () => {
	const light = 'linear-gradient(135deg,#fff5cb 0%,#b6e3d4 50%,#fff 100%)';
	const dark = 'linear-gradient(135deg,#020381 0%,#2874fc 100%)';

	it( 'uses the gradient when there is no overlay color', () => {
		expect( compositeIsDark( 100, undefined, '#FFF', light ) ).toBe(
			false
		);
		expect( compositeIsDark( 100, undefined, '#FFF', dark ) ).toBe( true );
	} );

	it( 'blends the gradient with the background by opacity', () => {
		expect( compositeIsDark( 10, undefined, '#000', light ) ).toBe( true );
		expect( compositeIsDark( 10, undefined, '#FFF', dark ) ).toBe( false );
	} );

	it( 'shows the overlay color through a transparent gradient', () => {
		const transparent = 'linear-gradient(rgba(255,255,255,0),#ffffff1a)';
		expect( compositeIsDark( 100, '#000', '#FFF', transparent ) ).toBe(
			true
		);
	} );

	it( 'falls back to the overlay color for an unreadable gradient', () => {
		const unreadable = 'linear-gradient(var(--a), var(--b))';
		expect( compositeIsDark( 100, '#fff', '#000', unreadable ) ).toBe(
			false
		);
		expect( compositeIsDark( 100, '#000', '#FFF', unreadable ) ).toBe(
			true
		);
	} );
} );
