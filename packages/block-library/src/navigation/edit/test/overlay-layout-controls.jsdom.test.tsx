import { describe, expect, it, vi } from 'vitest';
import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import OverlayLayoutControls from '../overlay-layout-controls';

globalThis.wpVitest.mockResizeObserver();

describe( 'OverlayLayoutControls', () => {
	it( 'shows only the layout while the overlay covers the full screen', async () => {
		render( <OverlayLayoutControls setAttributes={ vi.fn() } /> );

		expect(
			await screen.findByRole( 'radio', { name: 'Full screen' } )
		).toBeChecked();
		expect(
			screen.queryByRole( 'radio', { name: 'Start' } )
		).not.toBeInTheDocument();
		expect(
			screen.queryByRole( 'spinbutton', { name: 'Width' } )
		).not.toBeInTheDocument();
	} );

	it( 'saves the drawer layout when it is chosen', async () => {
		const user = userEvent.setup();
		const setAttributes = vi.fn();
		render( <OverlayLayoutControls setAttributes={ setAttributes } /> );

		await user.click( screen.getByRole( 'radio', { name: 'Drawer' } ) );

		expect( setAttributes ).toHaveBeenCalledWith( {
			overlayLayout: 'drawer',
		} );
	} );

	it( 'does not save the default layout', async () => {
		const user = userEvent.setup();
		const setAttributes = vi.fn();
		render(
			<OverlayLayoutControls
				overlayLayout="drawer"
				setAttributes={ setAttributes }
			/>
		);

		await user.click(
			screen.getByRole( 'radio', { name: 'Full screen' } )
		);

		expect( setAttributes ).toHaveBeenCalledWith( {
			overlayLayout: undefined,
		} );
	} );

	it( 'offers the side and width of a drawer', async () => {
		const user = userEvent.setup();
		const setAttributes = vi.fn();
		render(
			<OverlayLayoutControls
				overlayLayout="drawer"
				setAttributes={ setAttributes }
			/>
		);

		// The drawer opens on the end side unless another side is chosen.
		expect( screen.getByRole( 'radio', { name: 'End' } ) ).toBeChecked();
		expect(
			screen.getByRole( 'spinbutton', { name: 'Width' } )
		).toBeInTheDocument();

		await user.click( screen.getByRole( 'radio', { name: 'Start' } ) );

		expect( setAttributes ).toHaveBeenCalledWith( {
			overlayDrawerSide: 'start',
		} );
	} );
} );
