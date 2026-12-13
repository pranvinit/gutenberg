import { describe, expect, it } from 'vitest';
import { screen, waitFor } from '@testing-library/react';
import { render } from 'vitest-browser-react';
import { userEvent } from 'vitest/browser';
import { SearchableChipSelectControl } from '../index';

const ITEMS = Array.from( { length: 8 }, ( _, index ) => ( {
	value: `item-${ index }`,
	label: `Item ${ index }`,
} ) );

function Example( { position }: { position: 'top' | 'bottom' } ) {
	return (
		<div
			style={ {
				position: 'fixed',
				[ position ]: 0,
				left: 0,
				width: 240,
			} }
		>
			<SearchableChipSelectControl
				label="Tags"
				items={ ITEMS }
				defaultValue={ [ ITEMS[ 0 ] ] }
			/>
		</div>
	);
}

async function openPopup() {
	await userEvent.click( screen.getByRole( 'combobox', { name: 'Tags' } ) );
	const listbox = await screen.findByRole( 'listbox' );
	await expect.element( listbox ).toBeVisible();
	return listbox;
}

describe( 'SearchableChipSelectControl', () => {
	it( 'keeps the label visible when the popup opens above the field', async () => {
		await render( <Example position="bottom" /> );
		const listbox = await openPopup();

		await waitFor( () =>
			expect(
				listbox.getBoundingClientRect().bottom
			).toBeLessThanOrEqual(
				screen.getByText( 'Tags' ).getBoundingClientRect().top
			)
		);
	} );

	it( 'opens the popup right below the field when there is room', async () => {
		await render( <Example position="top" /> );
		const group = screen.getByRole( 'group' );
		const listbox = await openPopup();

		await waitFor( () =>
			expect(
				listbox.getBoundingClientRect().top -
					group.getBoundingClientRect().bottom
			).toBeLessThan( 20 )
		);
	} );
} );
