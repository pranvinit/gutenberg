import {
	__experimentalToggleGroupControl as ToggleGroupControl,
	__experimentalToggleGroupControlOption as ToggleGroupControlOption,
	__experimentalUnitControl as UnitControl,
	__experimentalUseCustomUnits as useCustomUnits,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import type { OverlayDrawerSide, OverlayLayoutControlsProps } from '../types';

/**
 * The units the server accepts for the drawer width.
 */
const DRAWER_WIDTH_UNITS = [ 'px', 'rem', 'em', '%', 'vw' ];

/**
 * The controls for laying out the open overlay: full screen, or a drawer on
 * one side of the screen with a width of its own.
 *
 * @param props                    Component props.
 * @param props.overlayLayout      How the open overlay is laid out.
 * @param props.overlayDrawerSide  The side the drawer opens on.
 * @param props.overlayDrawerWidth The width of the drawer.
 * @param props.setAttributes      Function to update block attributes.
 * @return The overlay layout controls.
 */
export default function OverlayLayoutControls( {
	overlayLayout,
	overlayDrawerSide,
	overlayDrawerWidth,
	setAttributes,
}: OverlayLayoutControlsProps ) {
	const units = useCustomUnits( { availableUnits: DRAWER_WIDTH_UNITS } );
	const isDrawer = overlayLayout === 'drawer';

	return (
		<>
			<ToggleGroupControl
				label={ __( 'Layout' ) }
				value={ isDrawer ? 'drawer' : 'fullscreen' }
				onChange={ ( value ) =>
					setAttributes( {
						// Full screen is the default, so it is not saved.
						overlayLayout:
							value === 'drawer' ? 'drawer' : undefined,
					} )
				}
				help={
					isDrawer
						? __(
								'On screens narrower than 600px, the drawer covers the full screen.'
							)
						: undefined
				}
				isBlock
			>
				<ToggleGroupControlOption
					value="fullscreen"
					label={ __( 'Full screen' ) }
				/>
				<ToggleGroupControlOption
					value="drawer"
					label={ __( 'Drawer' ) }
				/>
			</ToggleGroupControl>

			{ isDrawer && (
				<ToggleGroupControl
					label={ __( 'Side' ) }
					value={ overlayDrawerSide === 'start' ? 'start' : 'end' }
					onChange={ ( value ) =>
						setAttributes( {
							overlayDrawerSide: value as OverlayDrawerSide,
						} )
					}
					help={ __(
						'Start is the left side in languages written from left to right.'
					) }
					isBlock
				>
					<ToggleGroupControlOption
						value="start"
						label={ __( 'Start' ) }
					/>
					<ToggleGroupControlOption
						value="end"
						label={ __( 'End' ) }
					/>
				</ToggleGroupControl>
			) }

			{ isDrawer && (
				<UnitControl
					label={ __( 'Width' ) }
					value={ overlayDrawerWidth ?? '' }
					units={ units }
					min={ 0 }
					onChange={ ( value ) =>
						setAttributes( {
							overlayDrawerWidth: value || undefined,
						} )
					}
					help={ __( 'Leave empty for 400px.' ) }
				/>
			) }
		</>
	);
}
