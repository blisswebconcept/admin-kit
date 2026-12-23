<?php
/**
 * Typed blocks that reports and detail views are built from.
 *
 * @package BlissWebConcept\AdminKit
 */

namespace BlissWebConcept\AdminKit\Screen;

use BlissWebConcept\AdminKit\Component\Avatar;
use BlissWebConcept\AdminKit\Component\Card;
use BlissWebConcept\AdminKit\Component\Chart;
use BlissWebConcept\AdminKit\Component\EmptyState;
use BlissWebConcept\AdminKit\Component\Facts;
use BlissWebConcept\AdminKit\Component\Html;
use BlissWebConcept\AdminKit\Component\Notice;
use BlissWebConcept\AdminKit\Component\Pagination;
use BlissWebConcept\AdminKit\Component\Pill;
use BlissWebConcept\AdminKit\Component\ProgressBar;
use BlissWebConcept\AdminKit\Component\Table;
use BlissWebConcept\AdminKit\Component\Tiles;
use BlissWebConcept\AdminKit\Component\Timeline;
use BlissWebConcept\AdminKit\Kit;

defined( 'ABSPATH' ) || exit;

/**
 * Blocks. A report tab or a
 * detail view returns an ordered list of blocks; each is drawn with its
 * component. Blocks with `half` sit two to a row on wide screens.
 *
 * Types: tiles, chart, table, cards, notes, facts, section, html, and for
 * detail views profile, progress and timeline.
 *
 * Every block drawn in a panel (chart, table, facts, progress, profile,
 * timeline, and notes with a title) also takes `id` (on the panel, for links
 * to it), `foot` (a line under it) and `actions_html` (escaped HTML from the
 * plugin, beside the title, so the block needs one; under the facts in a
 * profile).
 */
final class Blocks {

	/**
	 * Blocks as HTML.
	 *
	 * @param list<array<string, mixed>> $blocks Blocks.
	 * @param callable(array<string, scalar|null>): string $url Builds a link to the current view with changes (for timeline pages).
	 */
	public static function render( array $blocks, callable $url ): string {
		$html = '';
		$row  = array();

		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}

			$one = self::block( $block, $url );
			if ( '' === $one ) {
				continue;
			}

			if ( ! empty( $block['half'] ) ) {
				$row[] = $one;
				if ( 2 === count( $row ) ) {
					$html .= '<div class="bwc-report__row">' . implode( '', $row ) . '</div>';
					$row   = array();
				}
				continue;
			}

			$html .= self::flush( $row ) . $one;
			$row   = array();
		}

		return $html . self::flush( $row );
	}

	/**
	 * A half block left without a partner takes the whole row.
	 *
	 * @param list<string> $row Blocks waiting for a partner.
	 */
	private static function flush( array $row ): string {
		return $row ? '<div class="bwc-report__row">' . implode( '', $row ) . '</div>' : '';
	}

	/**
	 * One block.
	 *
	 * @param array<string, mixed>                          $block Block.
	 * @param callable(array<string, scalar|null>): string $url   Link builder.
	 */
	private static function block( array $block, callable $url ): string {
		$type  = (string) ( $block['type'] ?? '' );
		$title = (string) ( $block['title'] ?? '' );

		switch ( $type ) {
			case 'tiles':
				return Tiles::markup(
					array(
						'label'   => '' === $title ? Kit::instance()->strings()->get( 'summary' ) : $title,
						'tiles'   => array_values( (array) ( $block['items'] ?? array() ) ),
						'columns' => 6 === (int) ( $block['columns'] ?? 4 ) ? 'six' : 'auto',
					)
				);

			case 'chart':
				$chart = Chart::markup( $block );
				return '' === $chart ? '' : self::panel( $chart, $block );

			case 'table':
				return self::panel( self::table( $block ), $block, $title, (string) ( $block['description'] ?? '' ) );

			case 'cards':
				return self::cards( $block );

			case 'notes':
				return self::notes( $block, $title, $url );

			case 'facts':
				$items = array();
				foreach ( (array) ( $block['items'] ?? array() ) as $term => $item ) {
					$items[] = is_array( $item ) ? array(
						'label' => (string) ( $item['term'] ?? $item['label'] ?? '' ),
						'value' => (string) ( $item['description'] ?? $item['value'] ?? '' ),
					) + array_intersect_key( $item, array( 'value_html' => true ) ) : array(
						'label' => (string) $term,
						'value' => (string) $item,
					);
				}
				return self::panel( Facts::markup( array( 'items' => $items ) ), $block, $title );

			case 'section':
				$inner = self::render( array_values( array_filter( (array) ( $block['blocks'] ?? array() ), 'is_array' ) ), $url );
				return '<section class="bwc-report__section">'
					. ( '' === $title ? '' : '<h2 class="bwc-report__section-title">' . esc_html( $title ) . '</h2>' )
					. ( empty( $block['intro'] ) ? '' : '<p class="bwc-report__section-intro">' . esc_html( (string) $block['intro'] ) . '</p>' )
					. $inner . '</section>';

			case 'html':
				return (string) ( $block['html'] ?? '' );

			case 'profile':
				return self::profile( $block );

			case 'progress':
				$list = '';
				foreach ( (array) ( $block['items'] ?? array() ) as $item ) {
					if ( ! is_array( $item ) || ! isset( $item['label'] ) ) {
						continue;
					}
					$list .= '<li class="bwc-report__progress-item"><span class="bwc-report__progress-label">' . esc_html( (string) $item['label'] ) . '</span>'
						. ProgressBar::markup(
							array(
								'value' => (float) ( $item['value'] ?? 0 ),
								'max'   => (float) ( $item['max'] ?? 100 ),
								'label' => (string) $item['label'],
								'tone'  => (string) ( $item['tone'] ?? 'accent' ),
							)
						)
						. ( empty( $item['note'] ) ? '' : '<span class="bwc-report__progress-note">' . esc_html( (string) $item['note'] ) . '</span>' )
						. '</li>';
				}
				return '' === $list ? '' : self::panel( '<ul class="bwc-report__progress">' . $list . '</ul>', $block, $title );

			case 'timeline':
				return self::timeline( $block, $url );
		}

		return '';
	}

	/**
	 * A block's white panel, with a title when it has one.
	 *
	 * @param string               $content     Escaped HTML.
	 * @param array<string, mixed> $block       Block, for its id, foot and (beside the panel's title) actions_html.
	 * @param string               $title       Title; '' when the content has its own.
	 * @param string               $description Line under the title.
	 * @param string               $anchor      Id on the box around the panel.
	 */
	private static function panel( string $content, array $block, string $title = '', string $description = '', string $anchor = '' ): string {
		if ( '' === $content ) {
			return '';
		}

		$props = array( 'content_html' => $content ) + array_intersect_key(
			$block,
			array(
				'id'   => true,
				'foot' => true,
			)
		);
		if ( '' !== $title ) {
			$props['title']             = $title;
			$props['level']             = 3;
			$props['head_actions_html'] = (string) ( $block['actions_html'] ?? '' );
		}
		if ( '' !== $description ) {
			$props['subtitle'] = $description;
		}

		return '<div class="bwc-report__block"' . ( '' === $anchor ? '' : ' id="' . esc_attr( $anchor ) . '"' ) . '>' . Card::markup( $props ) . '</div>';
	}

	/**
	 * Notes: a stack of notices, in a panel when the block has a title. With
	 * `perPage`, a few at a time; the page is read from `param` in the URL, so
	 * each paged block on a screen needs its own.
	 *
	 * @param array<string, mixed>                          $block Block: items (tone, title, text, link), description, empty (said in the panel when there are none), perPage, param (default "notes").
	 * @param string                                        $title Title.
	 * @param callable(array<string, scalar|null>): string $url   Link builder.
	 */
	private static function notes( array $block, string $title, callable $url ): string {
		$items = array_values( array_filter( (array) ( $block['items'] ?? array() ), static fn( $note ): bool => is_array( $note ) && ! empty( $note['text'] ) ) );
		$total = count( $items );
		$per   = (int) ( $block['perPage'] ?? 0 );
		$pages = '';
		$box   = '';

		if ( $per > 0 && $total > $per ) {
			$param = sanitize_key( (string) ( $block['param'] ?? 'notes' ) );
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which page to show; nothing is changed.
			$asked = isset( $_GET[ $param ] ) && is_scalar( $_GET[ $param ] ) ? absint( $_GET[ $param ] ) : 1;
			$page  = min( max( 1, $asked ), (int) ceil( $total / $per ) );
			$box   = 'bwc-' . $param;
			$items = array_slice( $items, ( $page - 1 ) * $per, $per );
			$props = array(
				'page'     => $page,
				'per_page' => $per,
				'total'    => $total,
				'url'      => static fn( int $to ): string => $url( array( $param => $to > 1 ? $to : null ) ),
				'anchor'   => $box,
			);
			if ( '' !== $title ) {
				$props['label'] = $title;
			}
			$pages = Pagination::markup( $props );
		}

		$notes = '';
		foreach ( $items as $note ) {
			$props = array(
				'tone'  => (string) ( $note['tone'] ?? 'info' ),
				'title' => (string) ( $note['title'] ?? '' ),
				'text'  => (string) $note['text'],
			);
			if ( ! empty( $note['link']['url'] ) ) {
				$props['actions_html'] = '<a href="' . esc_url( (string) $note['link']['url'] ) . '">' . esc_html( (string) ( $note['link']['label'] ?? '' ) ) . '</a>';
			}
			$notes .= Notice::markup( $props );
		}

		if ( '' !== $notes ) {
			$id    = '' === $title && '' !== $box ? ' id="' . esc_attr( $box ) . '"' : '';
			$notes = '<div class="bwc-report__notes"' . $id . '>' . $notes . $pages . '</div>';
		} elseif ( '' !== $title && ! empty( $block['empty'] ) ) {
			$notes = EmptyState::markup( array( 'text' => (string) $block['empty'] ) );
		}

		return '' === $title ? $notes : self::panel( $notes, $block, $title, (string) ( $block['description'] ?? '' ), $box );
	}

	/**
	 * A table block: list fields over items, cells formatted as in ListScreen.
	 *
	 * @param array<string, mixed> $block Block.
	 */
	private static function table( array $block ): string {
		$fields = ListView::fields( (array) ( $block['fields'] ?? array() ) );
		$items  = array_values( array_filter( (array) ( $block['items'] ?? array() ), 'is_array' ) );

		if ( ! $items ) {
			return EmptyState::markup( array( 'text' => (string) ( $block['empty'] ?? Kit::instance()->strings()->get( 'nothing_to_show' ) ) ) );
		}

		$columns = array();
		foreach ( $fields as $id => $field ) {
			if ( $field['column'] ) {
				$columns[ $id ] = array(
					'label' => $field['label'],
					'align' => $field['align'],
					'width' => $field['width'],
				);
			}
		}

		$rows = array();
		foreach ( $items as $item ) {
			$cells = array();
			foreach ( array_keys( $columns ) as $id ) {
				$cells[ $id ] = ListScreen::cell( $fields[ $id ], $item );
			}
			$rows[] = array(
				'cells' => $cells,
				'state' => (string) Html::pick( $item['_state'] ?? 'default', array( 'current', 'quiet' ), 'default' ),
			);
		}

		return Table::markup(
			array(
				'caption'   => (string) ( $block['title'] ?? '' ),
				'columns'   => $columns,
				'rows'      => $rows,
				'compact'   => ! empty( $block['compact'] ),
				'min_width' => (string) ( $block['min_width'] ?? 'medium' ),
			)
		);
	}

	/**
	 * Cards that link somewhere, used as navigation.
	 *
	 * @param array<string, mixed> $block Block.
	 */
	private static function cards( array $block ): string {
		$cards = '';
		foreach ( (array) ( $block['items'] ?? array() ) as $item ) {
			if ( ! is_array( $item ) || empty( $item['title'] ) ) {
				continue;
			}
			$current = ! empty( $item['current'] );
			$inner   = '<span class="bwc-report__card-title">' . esc_html( (string) $item['title'] ) . '</span>';
			// One line, or a list of them.
			foreach ( array_filter( (array) ( $item['meta'] ?? array() ) ) as $line ) {
				$inner .= '<span class="bwc-report__card-meta">' . esc_html( (string) $line ) . '</span>';
			}

			$cards .= empty( $item['url'] )
				? '<span class="bwc-report__card">' . $inner . '</span>'
				: '<a' . Html::attributes(
					array(
						'class'        => 'bwc-report__card' . ( $current ? ' is-current' : '' ),
						'href'         => esc_url( (string) $item['url'] ),
						'aria-current' => $current ? 'page' : null,
					)
				) . '>' . $inner . '</a>';
		}

		if ( '' === $cards ) {
			return '';
		}

		$title = (string) ( $block['title'] ?? '' );

		return '<nav class="bwc-report__cards"' . ( '' === $title ? '' : ' aria-label="' . esc_attr( $title ) . '"' ) . '>' . $cards . '</nav>';
	}

	/**
	 * A person or thing: avatar with initials, name, pills, facts, buttons.
	 *
	 * @param array<string, mixed> $block Block: avatar, line, pills (Pill props), facts, actions_html (escaped HTML).
	 */
	private static function profile( array $block ): string {
		$name  = (string) ( $block['avatar'] ?? $block['name'] ?? '' );
		$facts = array();
		foreach ( (array) ( $block['facts'] ?? array() ) as $term => $value ) {
			$facts[] = array(
				'label' => (string) $term,
				'value' => (string) $value,
			);
		}

		$pills = implode( '', array_map( array( Pill::class, 'markup' ), array_filter( (array) ( $block['pills'] ?? array() ), 'is_array' ) ) );

		return self::panel(
			'<div class="bwc-report__profile">'
				. ( '' === $name ? '' : Avatar::markup(
					array(
						'name' => $name,
						'size' => 'large',
					)
				) )
				. '<div class="bwc-report__profile-body">'
				. ( empty( $block['line'] ) ? '' : '<p class="bwc-report__profile-line">' . esc_html( (string) $block['line'] ) . '</p>' )
				. ( '' === $pills ? '' : '<div class="bwc-report__profile-pills">' . $pills . '</div>' )
				. ( $facts ? Facts::markup(
					array(
						'items'  => $facts,
						'layout' => 'columns',
					)
				) : '' )
				. ( empty( $block['actions_html'] ) ? '' : '<div class="bwc-report__profile-actions">' . $block['actions_html'] . '</div>' )
				. '</div></div>',
			$block
		);
	}

	/**
	 * A timeline with its own page parameter; paging keeps the reader's place.
	 *
	 * @param array<string, mixed>                          $block Block: title, days (label, events), param, perPage, total, page, empty, id, foot, actions_html.
	 * @param callable(array<string, scalar|null>): string $url   Link builder.
	 */
	private static function timeline( array $block, callable $url ): string {
		$param = sanitize_key( (string) ( $block['param'] ?? 'events' ) );
		$props = array(
			'title' => (string) ( $block['title'] ?? '' ),
			'level' => 3,
			'days'  => array_values( array_filter( (array) ( $block['days'] ?? $block['items'] ?? array() ), 'is_array' ) ),
		);
		if ( ! empty( $block['empty'] ) ) {
			$props['empty'] = (string) $block['empty'];
		}
		if ( ! empty( $block['actions_html'] ) ) {
			$props['actions_html'] = (string) $block['actions_html'];
		}

		$total = (int) ( $block['total'] ?? 0 );
		$per   = max( 1, (int) ( $block['perPage'] ?? 25 ) );
		if ( $total > $per ) {
			$props['pagination'] = array(
				'page'     => max( 1, (int) ( $block['page'] ?? 1 ) ),
				'per_page' => $per,
				'total'    => $total,
				'url'      => static fn( int $page ): string => $url( array( $param => $page > 1 ? $page : null ) ),
				'anchor'   => 'bwc-timeline',
			);
		}

		// The wrapper keeps the pages' anchor; the block's own id goes on the panel in it.
		return self::panel( Timeline::markup( $props ), $block, '', '', 'bwc-timeline' );
	}
}
