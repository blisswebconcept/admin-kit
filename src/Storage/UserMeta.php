<?php
/**
 * Fields in a section of the user profile screen.
 *
 * @package BlissWebConcept\AdminKit
 */

namespace BlissWebConcept\AdminKit\Storage;

use BlissWebConcept\AdminKit\Field\Form;
use BlissWebConcept\AdminKit\Kit;

defined( 'ABSPATH' ) || exit;

/**
 * User meta. UserMeta::fields() adds a titled section to
 * profile screens and saves it. "who": self (people edit their own), admins
 * (users who can edit_users, on any profile) or both. "show" limits it to some
 * profiles (only admins' own). A field's words can depend on whose profile it
 * is ("Notify me" on your own, "Notify them" on someone else's). Not in the
 * REST API unless asked: user data is personal.
 */
final class UserMeta extends MetaStorage {

	/**
	 * Field keys whose words may be a closure given the profile.
	 */
	private const WORDS = array( 'label', 'description', 'checkbox_label', 'placeholder' );

	/**
	 * User meta.
	 */
	protected function meta_type(): string {
		return 'user';
	}

	/**
	 * Allowed to edit this user.
	 */
	public function can_edit(): bool {
		return current_user_can( 'edit_user', $this->object_id );
	}

	/**
	 * Adds a section to profile screens.
	 *
	 * Each field's label, description, checkbox_label and placeholder may be a
	 * closure, given the profile's user ID and whether it's the viewer's own:
	 * fn( int $user_id, bool $own ): string (user 0 when it describes the meta
	 * key to the REST API). After a save the kit fires "{hook}_bwc_user_{id}_saved"
	 * with the user ID and the section's values after and before.
	 *
	 * @param Kit                  $kit    The kit.
	 * @param array<string, mixed> $config id, title, fields, who (self|admins|both), capability, show (callable( int $user_id ): bool, whether this profile gets the section), prefix, show_in_rest.
	 */
	public static function fields( Kit $kit, array $config ): void {
		$set           = array_merge(
			array(
				'who'          => 'admins',
				'capability'   => '',
				'show'         => null,
				'prefix'       => $kit->hook(),
				'show_in_rest' => false,
			),
			$config
		);
		$set['id']     = sanitize_key( (string) $set['id'] );
		$set['fields'] = Form::without_secrets( (array) $set['fields'], 'a profile form' );

		if ( null !== $set['show'] && ! is_callable( $set['show'] ) ) {
			_doing_it_wrong( __METHOD__, esc_html( "Admin Kit: the profile section \"{$set['id']}\" has a \"show\" that isn't callable, so it's shown to no one." ), '0.4.0' );
			$set['show'] = '__return_false';
		}

		add_action( 'show_user_profile', static fn( $user ) => self::render( $kit, $set, (int) $user->ID ) );
		add_action( 'edit_user_profile', static fn( $user ) => self::render( $kit, $set, (int) $user->ID ) );
		add_action( 'personal_options_update', static fn( $user_id ) => self::save( $kit, $set, (int) $user_id ) );
		add_action( 'edit_user_profile_update', static fn( $user_id ) => self::save( $kit, $set, (int) $user_id ) );

		$kit->assets()->load_when( static fn( string $hook ): bool => in_array( $hook, array( 'profile.php', 'user-edit.php' ), true ) );

		self::on_init(
			static function () use ( $kit, $set ): void {
				// The same test as the form: who may change it (self, admins, both) and the set's capability.
				// The meta keys' REST descriptions take the words for someone else's profile (user 0).
				self::register_keys( $kit, 'user', '', self::for_user( (array) $set['fields'], 0 ), (string) $set['prefix'], (bool) $set['show_in_rest'], static fn( $allowed, $key, $user_id ): bool => self::allowed( $set, (int) $user_id ) );

				$kit->fields()->allow_search(
					(array) $set['fields'],
					static fn(): bool => ( 'admins' === (string) $set['who'] ? current_user_can( 'edit_users' ) : is_user_logged_in() )
						&& ( '' === $set['capability'] || current_user_can( (string) $set['capability'] ) )
				);
			}
		);
	}

	/**
	 * Whether the current user may see and change this section on this profile.
	 *
	 * @param array<string, mixed> $set     Configuration.
	 * @param int                  $user_id Profile being edited.
	 */
	public static function allowed( array $set, int $user_id ): bool {
		$own = get_current_user_id() === $user_id;

		$who = match ( (string) $set['who'] ) {
			'self'  => $own,
			'both'  => $own || current_user_can( 'edit_users' ),
			default => current_user_can( 'edit_users' ),
		};

		return $who
			&& current_user_can( 'edit_user', $user_id )
			&& ( '' === $set['capability'] || current_user_can( (string) $set['capability'] ) )
			&& ( empty( $set['show'] ) || (bool) call_user_func( $set['show'], $user_id ) );
	}

	/**
	 * The fields with their words for one profile: each closure among a
	 * field's words (and its sub-fields') is called with the user ID and
	 * whether it's the viewer's own profile.
	 *
	 * @param list<mixed> $fields  Field descriptions.
	 * @param int         $user_id Profile user.
	 * @return list<mixed>
	 */
	public static function for_user( array $fields, int $user_id ): array {
		$own = $user_id > 0 && get_current_user_id() === $user_id;

		foreach ( $fields as $index => $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}
			foreach ( self::WORDS as $key ) {
				if ( isset( $field[ $key ] ) && $field[ $key ] instanceof \Closure ) {
					$field[ $key ] = (string) ( $field[ $key ] )( $user_id, $own );
				}
			}
			if ( isset( $field['fields'] ) && is_array( $field['fields'] ) ) {
				$field['fields'] = self::for_user( $field['fields'], $user_id );
			}
			$fields[ $index ] = $field;
		}

		return $fields;
	}

	/**
	 * The section: a heading and a form table.
	 *
	 * @param Kit                  $kit     The kit.
	 * @param array<string, mixed> $set     Configuration.
	 * @param int                  $user_id Profile user.
	 */
	private static function render( Kit $kit, array $set, int $user_id ): void {
		if ( ! self::allowed( $set, $user_id ) ) {
			return;
		}

		$messages = Kit::instance()->notices()->take_fields( 'user:' . $set['id'] . ':' . $user_id );
		$fields   = self::for_user( (array) $set['fields'], $user_id );

		echo '<h2>' . esc_html( (string) $set['title'] ) . '</h2>';
		wp_nonce_field( $kit->name( 'user_' . $set['id'] ), $kit->name( 'nonce_' . $set['id'] ) );
		$rows = Form::markup(
			array(
				'fields'  => $fields,
				'storage' => new self( $kit, $user_id, $fields, (string) $set['prefix'] ),
				'set'     => $set['id'],
				'errors'  => $messages['errors'],
				'notes'   => $messages['notes'],
				'layout'  => 'table',
				'scoped'  => true,
			)
		);
		echo '<table class="form-table" role="presentation"><tbody>' . $rows . '</tbody></table>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the form.
	}

	/**
	 * Saves the section: nonce and rights first.
	 *
	 * @param Kit                  $kit     The kit.
	 * @param array<string, mixed> $set     Configuration.
	 * @param int                  $user_id Profile user.
	 */
	private static function save( Kit $kit, array $set, int $user_id ): void {
		$nonce = $kit->name( 'nonce_' . $set['id'] );

		if ( ! isset( $_POST[ $nonce ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ $nonce ] ) ), $kit->name( 'user_' . $set['id'] ) ) ) {
			return;
		}

		if ( ! self::allowed( $set, $user_id ) ) {
			return;
		}

		$fields = self::for_user( (array) $set['fields'], $user_id );
		$saved  = ( new self( $kit, $user_id, $fields, (string) $set['prefix'] ) )->save_posted( (string) $set['id'], 'user:' . $set['id'] . ':' . $user_id );

		/**
		 * After a profile section is saved, for what has to follow a change
		 * (subscribing someone who turned a notice on).
		 *
		 * @param int                  $user_id Profile user.
		 * @param array<string, mixed> $after   The section's values now.
		 * @param array<string, mixed> $before  Its values before the save.
		 */
		do_action( $kit->name( 'user_' . $set['id'] . '_saved' ), $user_id, $saved['after'], $saved['before'] );
	}
}
