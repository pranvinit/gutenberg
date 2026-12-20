import { __ } from '@wordpress/i18n';
import {
	trash,
	drafts,
	published,
	scheduled,
	pending,
	notAllowed,
	lock,
} from '@wordpress/icons';
import { Icon, Stack, Text } from '@wordpress/ui';
import type { PostWithStatus } from './types';
import styles from './style.module.css';

const ICONS: Record< string, typeof drafts > = {
	draft: drafts,
	future: scheduled,
	pending,
	private: notAllowed,
	publish: published,
	trash,
};

/*
 * The status of a post, laid out with `Stack` and `Icon` from `@wordpress/ui`. The labels come from the elements of the
 * field, declared on the server; the icons, which cannot be serialized, from
 * this module. A password is not a status, so a post that has one says so on a
 * line of its own.
 */
export default function StatusView( {
	item,
	field,
}: {
	item: PostWithStatus;
	field: {
		getValue: ( args: { item: PostWithStatus } ) => string;
		elements?: { value: unknown; label: string }[];
	};
} ) {
	const currentStatus = field.getValue( { item } );
	const status = field.elements?.find(
		( { value } ) => value === currentStatus
	);
	const label = status?.label || currentStatus;
	const icon = ICONS[ currentStatus ];
	const statusView = (
		<Stack direction="row" gap="xs" align="flex-start" justify="flex-start">
			{ icon && (
				<div className={ styles.icon }>
					<Icon icon={ icon } />
				</div>
			) }
			<span>{ label }</span>
		</Stack>
	);

	if ( ! item.password ) {
		return statusView;
	}

	return (
		<Stack direction="column" gap="xs">
			{ statusView }
			<Stack
				direction="row"
				gap="xs"
				align="flex-start"
				justify="flex-start"
				className={ styles.password }
			>
				<div className={ styles.icon }>
					<Icon icon={ lock } />
				</div>
				<Text variant="body-sm">{ __( 'Password protected' ) }</Text>
			</Stack>
		</Stack>
	);
}
