import { forwardRef, useRef } from '@wordpress/element';
import { Field, SearchableChipSelect } from '../primitives';
import { Positioner } from '../primitives/combobox/positioner';
import { ITEM_POPUP_POSITIONER_PROPS } from '../primitives/constants';
import type { SearchableChipSelectControlProps } from './types';

/**
 * Gets the distance from the top of the label to the top of the control below
 * it.
 *
 * @param label The label element.
 *
 * @return The distance in pixels.
 */
function getLabelOffset( label: HTMLLabelElement | null ): number {
	const control = label?.nextElementSibling;
	if ( ! label || ! control ) {
		return 0;
	}
	return Math.max(
		control.getBoundingClientRect().top - label.getBoundingClientRect().top,
		0
	);
}

/**
 * A complete searchable multi-select field with chips, integrated label,
 * and description.
 */
export const SearchableChipSelectControl = forwardRef<
	HTMLInputElement,
	SearchableChipSelectControlProps
>( function UnforwardedSearchableChipSelectControl(
	{
		className,
		label,
		description,
		details,
		hideLabelFromVision,
		positioner,
		...restProps
	},
	ref
) {
	const labelRef = useRef< HTMLLabelElement >( null );

	return (
		<Field.Root className={ className }>
			<Field.Label
				ref={ labelRef }
				hideFromVision={ hideLabelFromVision }
			>
				{ label }
			</Field.Label>
			<SearchableChipSelect
				ref={ ref }
				positioner={
					positioner ?? (
						<Positioner
							// The popup opens above the field when there's no
							// room below. Open it above the label too, so the
							// label stays visible.
							sideOffset={ ( { side } ) =>
								ITEM_POPUP_POSITIONER_PROPS.sideOffset +
								( side === 'top' && ! hideLabelFromVision
									? getLabelOffset( labelRef.current )
									: 0 )
							}
						/>
					)
				}
				{ ...restProps }
			/>
			{ description && (
				<Field.Description>{ description }</Field.Description>
			) }
			{ details && <Field.Details>{ details }</Field.Details> }
		</Field.Root>
	);
} );
