<?php
/**
 * The report screen: tabs of tiles, charts, tables and notes.
 *
 * @package BlissWebConcept\AdminKit
 */

namespace BlissWebConcept\AdminKit\Screen;

use BlissWebConcept\AdminKit\Component\Button;
use BlissWebConcept\AdminKit\Component\Chips;
use BlissWebConcept\AdminKit\Component\Freshness;
use BlissWebConcept\AdminKit\Component\Segmented;
use BlissWebConcept\AdminKit\Component\Select;
use BlissWebConcept\AdminKit\Kit;
use BlissWebConcept\AdminKit\Service\Actions;
use BlissWebConcept\AdminKit\Shell\Nav;
use BlissWebConcept\AdminKit\Shell\PageHead;

defined( 'ABSPATH' ) || exit;

/**
 * ReportScreen. Each tab's `blocks` callback
 * gets the view and returns typed blocks (Blocks); the kit draws them, the
 * tab's filters, the header actions and the freshness line. A tab can also be
 * a ListScreen: it keeps everything it does on its own, on the report's page.
 *
 * URL: `tab`, the tab's filters (as in ListScreen), the `persist` params, the
 * tab's own `params`, and a tab's detail parameter.
 *
 * @phpstan-type ReportTab array{ blocks: ?callable, fields: array<string, array<string, mixed>>, defaults: array<string, mixed>, params: array<string, string>, detail: ?DetailScreen }
 */
final class ReportScreen extends BaseScreen {

	/**
	 * Types a tab's own URL parameter can have.
	 */
	private const PARAM_TYPES = array( 'key', 'text', 'int' );

	/**
	 * URL parameters the kit reads or writes itself.
	 */
	private const OWN_PARAMS = array( 'page', 'tab', 'search', 'filters', 'orderby', 'order', 'paged', 'per_page', 'view', 'action', '_wpnonce' );

	/**
	 * Tabs by key as described, the first is the default. Each is read
	 * (fields normalised, defaults worked out) only when it's first used, as
	 * ListScreen does with its lists.
	 *
	 * @var array<string, array<string, mixed>|ListScreen>
	 */
	private array $tabs = array();

	/**
	 * Tabs already read, by key.
	 *
	 * @var array<string, ReportTab>
	 */
	private array $read = array();

	/**
	 * Constructor.
	 *
	 * @param Kit                  $kit    The kit.
	 * @param array<string, mixed> $config id, label, title, intro, tabs, persist, data, header_actions, capability.
	 */
	public function __construct( Kit $kit, array $config ) {
		parent::__construct( $kit, $config );

		foreach ( (array) ( $config['tabs'] ?? array() ) as $key => $tab ) {
			$key = sanitize_key( (string) $key );

			if ( $tab instanceof ListScreen ) {
				$tab->embed( $this, $key );
			} elseif ( is_array( $tab ) ) {
				$tab['params'] = $this->checked_params( $key, (array) ( $tab['params'] ?? array() ) );
			} else {
				continue;
			}

			$this->tabs[ $key ] = $tab;
		}
	}

	/**
	 * Registers the export action, when a tab has one, and the actions of the
	 * tabs that are lists (each with the list's own capability).
	 */
	public function register(): void {
		foreach ( $this->tabs as $tab ) {
			if ( $tab instanceof ListScreen ) {
				$tab->register();
			}
		}

		if ( ! $this->exports() ) {
			return;
		}

		$input = array(
			'tab'     => 'key',
			'search'  => 'text',
			'filters' => 'array',
		) + $this->persist_input();

		foreach ( $this->tabs as $tab ) {
			foreach ( is_array( $tab ) ? $tab['params'] : array() as $name => $type ) {
				// Two tabs may give a name different types; the tab's view() reads it again by its own.
				$input[ $name ] = isset( $input[ $name ] ) && $input[ $name ] !== $type ? 'text' : $type;
			}
		}

		$this->kit->actions()->register(
			'export_' . $this->hook(),
			array( $this, 'run_export' ),
			array(
				'capability' => $this->capability(),
				'method'     => 'get',
				'input'      => $input,
			)
		);
	}

	/**
	 * The tab this request shows: ?tab=, or the first the user may see.
	 */
	public function current_tab(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which tab to show; nothing is changed.
		$key = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		$tabs = $this->allowed_tabs();

		return isset( $tabs[ $key ] ) ? $key : (string) array_key_first( $tabs );
	}

	/**
	 * The view: the tab's filters from the URL, the tab, the persisted params
	 * and the tab's own. A tab that is a list has the list's view.
	 *
	 * @param string               $tab  Tab key.
	 * @param array<string, mixed> $args Query arguments; the request's when null.
	 * @return array<string, mixed>
	 */
	public function view( string $tab, ?array $args = null ): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the view is read-only state in the URL; ListView checks every part.
		$args = null === $args ? (array) wp_unslash( $_GET ) : $args;
		$list = $this->list_in( $tab );
		if ( null !== $list ) {
			return $list->view( $list->current_list() );
		}

		$def  = $this->read_tab( $tab );
		$view = ListView::parse( $args, $def['fields'], $def['defaults'], array( 20 ) );

		$view['tab']     = $tab;
		$view['persist'] = $this->persisted( $args );
		$view['params']  = Actions::input( $def['params'], $args );

		return $view;
	}

	/**
	 * The persisted params in a request: only the declared names, sanitized.
	 *
	 * @param array<string, mixed>|null $args Query arguments, unslashed; the request's when null.
	 * @return array<string, string>
	 */
	public function persisted( ?array $args = null ): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only state in the URL, sanitized below.
		$args = null === $args ? (array) wp_unslash( $_GET ) : $args;
		$out  = array();
		foreach ( $this->persisted_names() as $name ) {
			if ( isset( $args[ $name ] ) && is_scalar( $args[ $name ] ) && '' !== (string) $args[ $name ] ) {
				$out[ $name ] = sanitize_text_field( (string) $args[ $name ] );
			}
		}

		return $out;
	}

	/**
	 * The persisted params as an action declares its input.
	 *
	 * @return array<string, string>
	 */
	public function persist_input(): array {
		return array_fill_keys( $this->persisted_names(), 'text' );
	}

	/**
	 * Link to a tab with a view, keeping the persisted params and the tab's own; null drops an argument.
	 *
	 * @param array<string, mixed>       $view    The view.
	 * @param array<string, scalar|null> $changes Arguments to add or (null) remove.
	 */
	public function link( array $view, array $changes = array() ): string {
		$tab  = (string) ( $view['tab'] ?? $this->current_tab() );
		$list = $this->list_in( $tab );
		if ( null !== $list ) {
			return $list->link( $list->current_list(), $view, $changes );
		}

		return $this->url( array_merge( $this->args( $tab, $view ), $this->tab_arg( $tab ), $changes ) );
	}

	/**
	 * A view of a tab as URL arguments: what differs from the tab's defaults,
	 * the persisted params, and the tab's own that have a value.
	 *
	 * @param string               $tab  Tab key.
	 * @param array<string, mixed> $view The view.
	 * @return array<string, mixed>
	 */
	private function args( string $tab, array $view ): array {
		$def    = $this->read_tab( $tab );
		$params = array_intersect_key( (array) ( $view['params'] ?? array() ), $def['params'] );

		return ListView::args( $view, $def['defaults'], $def['fields'] )
			+ (array) ( $view['persist'] ?? array() )
			+ array_filter( $params, static fn( $value ): bool => '' !== $value && 0 !== $value );
	}

	/**
	 * The `tab` argument, left out for the default tab.
	 *
	 * @param string $tab Tab key.
	 * @return array<string, string>
	 */
	private function tab_arg( string $tab ): array {
		return array_key_first( $this->allowed_tabs() ) === $tab ? array() : array( 'tab' => $tab );
	}

	/**
	 * The screen's body.
	 */
	public function render(): string {
		$tabs = $this->allowed_tabs();
		if ( ! $tabs ) {
			return '';
		}

		$tab  = $this->current_tab();
		$list = $this->list_in( $tab );

		if ( null !== $list ) {
			// The list draws itself; its actions go in the report's head.
			$parts = $list->parts();
			$view  = $parts['view'];
			$body  = $parts['html'];
			$head  = $parts['detail'] ? '' : $this->head( $view, $parts['actions_html'], $parts['meta'] );
		} else {
			[ $view, $head, $body ] = $this->tab_parts( $tab );
		}

		$nav = '';
		if ( count( $tabs ) > 1 ) {
			$items = array();
			foreach ( $tabs as $key => $one ) {
				$items[ $key ] = array(
					'label' => $one instanceof ListScreen ? $one->label() : (string) ( $one['label'] ?? $key ),
					'url'   => $this->url( $view['persist'] + $this->tab_arg( (string) $key ) ),
				);
			}
			$nav = '<div class="bwc-report__tabs">' . Nav::markup(
				array(
					'label'   => (string) ( $this->config['title'] ?? $this->label ),
					'current' => $tab,
					'items'   => $items,
				)
			) . '</div>';
		}

		// The header comes first, then the report tabs; a record opened in place has its own title.
		return '<div class="bwc-report">' . $head . $nav . $body . $this->freshness() . '</div>';
	}

	/**
	 * A tab of blocks: its view, the report's head (none over an open record)
	 * and its body.
	 *
	 * @param string $tab Tab key.
	 * @return array{0: array<string, mixed>, 1: string, 2: string}
	 */
	private function tab_parts( string $tab ): array {
		$def  = $this->read_tab( $tab );
		$view = $this->view( $tab );
		$url  = function ( array $changes ) use ( $view, $def ): string {
			$own = array_merge( array( 'page', 'tab', 'search', 'filters', 'orderby', 'order', 'paged', 'per_page' ), array_keys( $def['params'] ) );
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- links keep the open record and pages; nothing is changed.
			$keep = array_diff_key( array_map( static fn( $value ) => is_scalar( $value ) ? sanitize_text_field( (string) $value ) : null, (array) wp_unslash( $_GET ) ), array_flip( $own ) );
			return $this->link( $view, array_merge( array_filter( $keep, static fn( $value ): bool => null !== $value ), $changes ) );
		};

		$detail = $def['detail'];
		$id     = null === $detail ? null : $detail->requested();

		if ( null !== $detail && null !== $id ) {
			return array( $view, '', $detail->render( $id, $view, $url ) );
		}

		$blocks = null === $def['blocks'] ? array() : (array) ( $def['blocks'] )( $view );
		$body   = $this->toolbar( $view ) . '<div class="bwc-report__body">' . Blocks::render( array_values( array_filter( $blocks, 'is_array' ) ), $url ) . '</div>';

		return array( $view, $this->head( $view, $this->export_button( $view ) ), $body );
	}

	/**
	 * The export action's handler: the tab's rows as CSV. Ends the request.
	 *
	 * @param array<string, mixed> $input The view's URL arguments.
	 */
	public function run_export( array $input ): void {
		$tabs   = $this->exports();
		$tab    = isset( $tabs[ (string) $input['tab'] ] ) ? (string) $input['tab'] : (string) array_key_first( $tabs );
		$export = $tabs[ $tab ];
		$view   = $this->view( $tab, $input );
		$fields = ListView::fields( (array) ( $export['fields'] ?? array() ) );
		$items  = is_callable( $export['rows'] ?? null ) ? $export['rows']( $view ) : array();
		$file   = is_callable( $export['filename'] ?? null ) ? (string) $export['filename']( $view ) : $this->kit->id() . '-' . $this->id . '-' . $tab . '-' . wp_date( 'Y-m-d' );

		$rows = ( static function () use ( $items, $fields ): \Generator {
			foreach ( $items as $item ) {
				$row = array();
				foreach ( $fields as $field ) {
					$row[] = is_callable( $field['csv'] ) ? ( $field['csv'] )( $item ) : ListScreen::value( $field, (array) $item );
				}
				yield $row;
			}
		} )();

		$this->kit->csv()->download( $file, array_values( array_map( static fn( array $field ): string => $field['label'], $fields ) ), $rows );
	}

	/**
	 * Title, intro and header actions: the plugin's, then the tab's.
	 *
	 * @param array<string, mixed> $view    The view.
	 * @param string               $actions The tab's own actions, escaped HTML: Export, a list's buttons.
	 * @param string               $meta    A list's line by the title.
	 */
	private function head( array $view, string $actions, string $meta = '' ): string {
		$actions = ( is_callable( $this->config['header_actions'] ?? null ) ? (string) $this->config['header_actions']( $view, $this ) : '' ) . $actions;

		if ( empty( $this->config['title'] ) && '' === $actions && '' === $meta ) {
			return '';
		}

		$tab = $this->tabs[ $view['tab'] ];

		return PageHead::markup(
			array(
				'title'        => (string) ( $this->config['title'] ?? ( $tab instanceof ListScreen ? $tab->label() : $tab['label'] ?? $view['tab'] ) ),
				'description'  => (string) ( $this->config['intro'] ?? '' ),
				'meta'         => $meta,
				'actions_html' => $actions,
			)
		);
	}

	/**
	 * A tab's Export button, or '' when it has no export.
	 *
	 * @param array<string, mixed> $view The view.
	 */
	private function export_button( array $view ): string {
		$export = $this->exports()[ $view['tab'] ] ?? null;
		if ( null === $export ) {
			return '';
		}

		return Button::markup(
			array(
				'label'   => (string) ( $export['label'] ?? $this->kit->strings()->get( 'export_csv' ) ),
				'url'     => $this->kit->actions()->url( 'export_' . $this->hook(), array_merge( $this->args( $view['tab'], $view ), array( 'tab' => $view['tab'] ) ) ),
				'variant' => 'outline',
				'icon'    => 'download',
			)
		);
	}

	/**
	 * The tab's filters: chips and segmented controls as links, selects that
	 * submit themselves (a Filter button without scripts).
	 *
	 * @param array<string, mixed> $view The view.
	 */
	private function toolbar( array $view ): string {
		$def     = $this->read_tab( $view['tab'] );
		$strings = $this->kit->strings();
		$links   = '';
		$selects = '';
		$in_form = array();

		foreach ( $def['fields'] as $id => $field ) {
			if ( null === $field['filterBy'] ) {
				continue;
			}

			$filter  = ListView::find( $view, $id );
			$current = null !== $filter && in_array( $filter['operator'], array( 'is', 'isAny' ), true ) && is_scalar( $filter['value'] ) ? (string) $filter['value'] : '';
			$control = $field['filterBy']['control'];

			if ( 'select' === $control ) {
				$in_form[] = $id;
				$selects  .= Select::markup(
					array(
						'id'          => $this->kit->id() . '-' . $this->id . '-filter-' . $id,
						'name'        => 'filters[' . $id . ']',
						'label'       => $field['label'],
						'value'       => $current,
						'options'     => array( '' => '' !== $field['label_all'] ? $field['label_all'] : $strings->get( 'filter_all', $field['label'] ) ) + $field['elements'],
						'auto_submit' => true,
					)
				);
				continue;
			}

			$without = $view;

			$without['filters'] = array_values( array_filter( $view['filters'], static fn( array $one ): bool => $one['field'] !== $id ) );

			$items = array(
				'' => array(
					'label' => '' !== $field['label_all'] ? $field['label_all'] : $strings->get( 'all' ),
					'url'   => $this->link( $without ),
				),
			);
			foreach ( $field['elements'] as $value => $label ) {
				$with                     = $without;
				$with['filters'][]        = array(
					'field'    => $id,
					'operator' => $field['filterBy']['operators'][0],
					'value'    => (string) $value,
				);
				$items[ (string) $value ] = array(
					'label' => $label,
					'url'   => $this->link( $with ),
				);
			}

			$props  = array(
				'label'   => $field['label'],
				'current' => $current,
				'items'   => $items,
			);
			$links .= 'segmented' === $control ? Segmented::markup( $props ) : Chips::markup( $props );
		}

		if ( '' === $links && '' === $selects ) {
			return '';
		}

		$form = '';
		if ( '' !== $selects ) {
			$url = wp_parse_url( $this->link( $view ) );
			parse_str( (string) ( $url['query'] ?? '' ), $hidden );
			$inputs = '';
			foreach ( $hidden as $name => $value ) {
				if ( 'filters' !== $name && is_scalar( $value ) ) {
					$inputs .= '<input type="hidden" name="' . esc_attr( (string) $name ) . '" value="' . esc_attr( (string) $value ) . '">';
				}
			}
			// Filters chosen with chips or segments ride along, so changing a select keeps them.
			foreach ( (array) ( $hidden['filters'] ?? array() ) as $name => $value ) {
				if ( ! in_array( (string) $name, $in_form, true ) ) {
					$inputs .= self::hidden_inputs( 'filters[' . $name . ']', $value );
				}
			}
			$form = '<form class="bwc-report__filters" method="get" action="' . esc_url( (string) strtok( $this->link( $view ), '?' ) ) . '" role="search" aria-label="' . esc_attr( $strings->get( 'filter' ) ) . '">' . $inputs . $selects
				. '<button type="submit" class="bwc-button bwc-button--outline" data-bwc-filter-submit><span class="bwc-button__label">' . esc_html( $strings->get( 'filter' ) ) . '</span></button></form>';
		}

		return '<div class="bwc-report__toolbar">' . $links . $form . '</div>';
	}

	/**
	 * "Data read 4 minutes ago. Refresh data", for the Cache entries the screen names.
	 */
	private function freshness(): string {
		$names = array_values( array_filter( array_map( 'strval', (array) ( $this->config['data'] ?? array() ) ) ) );
		if ( ! $names ) {
			return '';
		}

		$cache = $this->kit->cache();
		$built = array_filter( array_map( static fn( string $name ): ?int => $cache->built( $name ), $names ) );

		return Freshness::markup(
			array(
				'built'        => $built ? min( $built ) : null,
				'refresh_html' => $cache->refresh_button( $names ),
			)
		);
	}

	/**
	 * Params carried on every link (a team switch, a date range).
	 *
	 * @return list<string>
	 */
	private function persisted_names(): array {
		return array_values( array_filter( array_map( 'sanitize_key', array_map( 'strval', (array) ( $this->config['persist'] ?? array() ) ) ) ) );
	}

	/**
	 * The tabs the current user may see: a list may need more than the report.
	 *
	 * @return array<string, array<string, mixed>|ListScreen>
	 */
	private function allowed_tabs(): array {
		return array_filter( $this->tabs, static fn( $tab ): bool => ! $tab instanceof ListScreen || $tab->can() );
	}

	/**
	 * The list a tab is, or null for a tab of blocks.
	 *
	 * @param string $tab Tab key.
	 */
	private function list_in( string $tab ): ?ListScreen {
		$one = $this->tabs[ $tab ] ?? null;

		return $one instanceof ListScreen ? $one : null;
	}

	/**
	 * The report's own exports, by tab. A list's export is the list's action.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function exports(): array {
		return array_filter( array_map( static fn( $tab ): ?array => is_array( $tab ) && is_array( $tab['export'] ?? null ) ? $tab['export'] : null, $this->tabs ), 'is_array' );
	}

	/**
	 * A tab of blocks, normalised: its filter fields (options from a callable
	 * are read now), default view, blocks, params and detail.
	 *
	 * @param string $key Tab key.
	 * @return array<string, mixed>
	 * @phpstan-return ReportTab
	 */
	private function read_tab( string $key ): array {
		$key = isset( $this->tabs[ $key ] ) ? $key : (string) array_key_first( $this->tabs );

		if ( ! isset( $this->read[ $key ] ) ) {
			$tab    = is_array( $this->tabs[ $key ] ) ? $this->tabs[ $key ] : array();
			$fields = ListView::fields( (array) ( $tab['filters'] ?? array() ) );

			$this->read[ $key ] = array(
				'blocks'   => isset( $tab['blocks'] ) && is_callable( $tab['blocks'] ) ? $tab['blocks'] : null,
				'fields'   => $fields,
				'defaults' => ListView::defaults( (array) ( $tab['view'] ?? array() ), $fields, array( 20 ) ),
				'params'   => $tab['params'] ?? array(),
				'detail'   => ( $tab['detail'] ?? null ) instanceof DetailScreen ? $tab['detail'] : null,
			);
		}

		return $this->read[ $key ];
	}

	/**
	 * A tab's own URL parameters that are declared right; the others are left
	 * out, with a message for the developer.
	 *
	 * @param string              $tab    Tab key.
	 * @param array<mixed, mixed> $params Name => type, as described.
	 * @return array<string, string>
	 */
	private function checked_params( string $tab, array $params ): array {
		$taken = array_merge( self::OWN_PARAMS, $this->persisted_names() );
		$out   = array();

		foreach ( $params as $name => $type ) {
			if ( ! is_string( $name ) || '' === $name || sanitize_key( $name ) !== $name || in_array( $name, $taken, true ) || ! in_array( $type, self::PARAM_TYPES, true ) ) {
				_doing_it_wrong( __METHOD__, esc_html( "Admin Kit: the report tab \"{$tab}\" can't have the parameter \"{$name}\": it needs a name of its own in lowercase letters, digits, hyphens and underscores, and the type key, text or int." ), '0.5.0' );
				continue;
			}
			$out[ $name ] = $type;
		}

		return $out;
	}
}
