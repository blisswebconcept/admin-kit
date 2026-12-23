<?php
/**
 * Charts, ReportScreen and DetailScreen. Loaded by run.php.
 * Writes only a throwaway cache entry, removed again.
 *
 * @package BlissWebConcept\AdminKit
 */

use BlissWebConcept\AdminKit\Component\Chart;
use BlissWebConcept\AdminKit\Component\Html;
use BlissWebConcept\AdminKit\Kit;
use BlissWebConcept\AdminKit\Screen\Blocks;
use BlissWebConcept\AdminKit\Screen\ReportScreen;

defined( 'ABSPATH' ) || exit;

bwc_test(
	'charts: line with an estimated start, axis rounded to fours, hover zones, the numbers',
	static function (): void {
		bwc_test_kit();
		$points = array();
		foreach ( array( 2, 5, 9, 7, 13 ) as $i => $value ) {
			$points[] = array(
				'label'     => 'D' . ( $i + 1 ),
				'value'     => $value,
				'estimated' => $i < 2,
			);
		}

		$html = Chart::line(
			array(
				'title'   => 'Active members',
				'summary' => '13 today, at most 13.',
				'points'  => $points,
				'area'    => true,
			)
		);

		bwc_same( 1, preg_match( '/<figure class="bwc-chart bwc-chart--line" aria-labelledby="(bwc-test-chart-\d+)-title" aria-describedby="\1-summary">/', $html ), 'a figure named by its title and described by its summary' );
		bwc_same( true, str_contains( $html, '<p class="bwc-visually-hidden" id="' ) && str_contains( $html, '13 today, at most 13.</p>' ), 'the summary for screen readers' );
		bwc_same( true, str_contains( $html, '<span class="bwc-chart__tick bwc-chart__tick--top">16</span>' ) && str_contains( $html, 'bwc-chart__tick--middle">8<' ), 'axis top rounded up to a multiple of four' );
		bwc_same( true, str_contains( $html, '<path class="bwc-chart__line bwc-chart__line--dashed" vector-effect="non-scaling-stroke" d="M10,87.5 L30,68.75 L50,43.75"/>' ), 'dashed up to the first recorded point, points in the middle of their slots' );
		bwc_same( true, str_contains( $html, '<path class="bwc-chart__line" vector-effect="non-scaling-stroke" d="M50,43.75 L70,56.25 L90,18.75"/>' ), 'solid from there' );
		bwc_same( true, str_contains( $html, '<path class="bwc-chart__area" d="M10,100 L10,87.5' ) && str_contains( $html, 'L90,100 Z"/>' ), 'area under the line' );
		bwc_same( true, str_contains( $html, 'd="M90,18.75 L90,18.75"' ), 'end marker' );
		bwc_same( 5, substr_count( $html, '<span class="bwc-chart__hit">' ), 'a hover zone per point' );
		bwc_same( true, str_contains( $html, 'bwc-chart__tip bwc-chart__tip--start">D1: 2 (estimated)</span>' ), 'tooltips say estimated, and open inwards at the edges' );
		bwc_same( true, str_contains( $html, '<details class="bwc-chart__data"><summary class="bwc-chart__data-summary">Show the numbers</summary>' ), 'the numbers on request' );
		bwc_same( 5, substr_count( $html, '<tr class="bwc-table__row' ), 'a row per point' );
		bwc_same( false, str_contains( $html, 'style=' ), 'no inline style' );
		bwc_same(
			'',
			Chart::line(
				array(
					'title'   => 'x',
					'summary' => 'x',
					'points'  => array(),
				)
			),
			'no points, no chart'
		);
	}
);

bwc_test(
	'charts: stacked bars focusable when few, grouped percentages, funnel meters, sparkline, strip',
	static function (): void {
		bwc_test_kit();
		$bar  = static fn( string $label, int $a, int $b ): array => array(
			'label' => $label,
			'parts' => array(
				array(
					'series' => 1,
					'value'  => $a,
				),
				array(
					'series' => 2,
					'value'  => $b,
				),
			),
		);
		$html = Chart::bars(
			array(
				'title'   => 'New members',
				'summary' => 'Two weeks.',
				'legend'  => array(
					array(
						'label'  => 'Coupon',
						'series' => 1,
					),
					array(
						'label'  => 'None',
						'series' => 2,
					),
				),
				'bars'    => array( $bar( 'W1', 3, 1 ), $bar( 'W2', 6, 2 ) ),
			)
		);
		bwc_same( true, str_contains( $html, '<span class="bwc-chart__column" tabindex="0" role="img" aria-label="W2: 8 (Coupon 6, None 2)">' ), 'a few bars: focusable, named by their split' );
		bwc_same( true, str_contains( $html, '<rect class="bwc-chart__part bwc-chart__part--s1" x="0" y="25" width="1" height="75"/><rect class="bwc-chart__part bwc-chart__part--s2" x="0" y="0" width="1" height="25"/>' ), 'parts stacked to the top of the axis (8)' );
		bwc_same( true, str_contains( $html, '>Coupon</th>' ) && str_contains( $html, '>Total</th>' ), 'table columns per series, then the total' );

		$many = array();
		for ( $i = 1; $i <= 13; $i++ ) {
			$many[] = $bar( 'W' . $i, 1, 1 );
		}
		$html = Chart::bars(
			array(
				'title'   => 'x',
				'summary' => 'x',
				'bars'    => $many,
			)
		);
		bwc_same( true, str_contains( $html, '<div class="bwc-chart__plot" aria-hidden="true">' ) && ! str_contains( $html, 'bwc-chart__column" tabindex' ), 'many bars: no tab stops; the table carries them' );

		$html = Chart::grouped(
			array(
				'title'   => 'Reached',
				'summary' => 'x',
				'percent' => true,
				'groups'  => array(
					array(
						'label' => 'Lesson 1',
						'bars'  => array(
							array(
								'series' => 1,
								'value'  => 9,
								'max'    => 10,
							),
							array(
								'series' => 2,
								'value'  => 1,
								'max'    => 4,
							),
						),
					),
				),
			)
		);
		bwc_same( true, str_contains( $html, 'bwc-chart__tick--top">100%<' ) && str_contains( $html, 'y="10" width="1" height="90"' ) && str_contains( $html, 'y="75" width="1" height="25"' ), 'grouped: each bar its share of its own max' );

		$html = Chart::funnel(
			array(
				'title'   => 'Funnel',
				'summary' => 'x',
				'steps'   => array(
					array(
						'label' => 'Signed up',
						'value' => 20,
					),
					array(
						'label' => 'Finished',
						'value' => 5,
					),
					array(
						'label'   => 'Reviewed',
						'value'   => 0,
						'unknown' => true,
					),
				),
			)
		);
		bwc_same( true, str_contains( $html, '<meter class="bwc-bar__meter" min="0" max="100" value="25" aria-label="Finished">' ) && str_contains( $html, '5 (25%)' ), 'funnel: a meter and a share per step' );
		bwc_same( true, str_contains( $html, '<span class="bwc-funnel__count"><span aria-hidden="true">—</span><span class="bwc-visually-hidden">Not known</span></span>' ) && ! str_contains( $html, 'bwc-chart__data' ), 'unknown shows a dash; no table needed' );

		bwc_same(
			'<svg class="bwc-chart bwc-chart--spark" viewBox="0 0 100 20" preserveAspectRatio="none" role="img" aria-label="Rising" focusable="false"><path class="bwc-chart__line" vector-effect="non-scaling-stroke" d="M0,19 L50,10 L100,1"/></svg>',
			Chart::spark(
				array(
					'points' => array( 0, 2, 4 ),
					'label'  => 'Rising',
				)
			),
			'sparkline'
		);
		bwc_same(
			'',
			Chart::spark(
				array(
					'points' => array( 1 ),
					'label'  => 'x',
				)
			),
			'one point, no line'
		);

		$strip = Chart::strip(
			array(
				'map'    => '1100111',
				'label'  => 'Watched most of it',
				'marker' => 4,
			)
		);
		bwc_same( true, str_contains( $strip, 'viewBox="0 0 7 1"' ) && str_contains( $strip, '<rect class="bwc-chart__covered" x="0" y="0" width="2" height="1"/><rect class="bwc-chart__covered" x="4" y="0" width="3" height="1"/>' ) && str_contains( $strip, 'd="M4,0 L4,1"' ), 'strip: covered runs and the marker' );
	}
);

/**
 * A report screen over a few blocks, for the tests.
 *
 * @param array<string, mixed> $config Config over the defaults.
 */
function bwc_test_report( array $config = array() ) {
	$kit    = Kit::instance();
	$detail = $kit->detail_screen(
		array(
			'param'   => 'member',
			'load'    => static fn( $id ): ?array => '7' === (string) $id ? array( 'name' => 'Ama' ) : null,
			'title'   => static fn( array $row ): string => $row['name'],
			'back'    => 'All members',
			'missing' => 'That member no longer exists.',
			'blocks'  => static fn( array $row ): array => array(
				array(
					'type'   => 'profile',
					'avatar' => $row['name'],
					'facts'  => array( 'Coupon' => 'VELO50' ),
				),
			),
		)
	);

	return $kit->report_screen(
		$config + array(
			'id'      => 'insights',
			'label'   => 'Insights',
			'title'   => 'Insights',
			'persist' => array( 'team' ),
			'data'    => array( 'test_report' ),
			'tabs'    => array(
				'overview' => array(
					'label'  => 'Overview',
					'blocks' => static fn( array $view ): array => array(
						array(
							'type'  => 'tiles',
							'items' => array(
								array(
									'label' => 'Members',
									'value' => '24',
								),
							),
						),
						array(
							'type'  => 'notes',
							'items' => array(
								array(
									'tone' => 'warning',
									'text' => '4 are stuck.',
									'link' => array(
										'label' => 'See them',
										'url'   => 'https://example.com/stuck',
									),
								),
							),
						),
						array(
							'type' => 'html',
							'half' => true,
							'html' => '<p>Left</p>',
						),
						array(
							'type' => 'html',
							'half' => true,
							'html' => '<p>Right</p>',
						),
						array(
							'type'   => 'section',
							'title'  => 'More',
							'blocks' => array(
								array(
									'type'  => 'facts',
									'items' => array( 'Team' => empty( $view['persist']['team'] ) ? 'hidden' : 'shown' ),
								),
							),
						),
					),
				),
				'members'  => array(
					'label'   => 'Members',
					'filters' => array(
						array(
							'id'       => 'segment',
							'label'    => 'Segment',
							'type'     => 'enum',
							'elements' => array(
								'active' => 'Active',
								'stuck'  => 'Stuck',
							),
							'filterBy' => array(
								'operators' => array( 'is' ),
								'control'   => 'chips',
							),
						),
					),
					'blocks'  => static fn(): array => array(
						array(
							'type'   => 'table',
							'title'  => 'Members',
							'fields' => array(
								array(
									'id'    => 'name',
									'label' => 'Name',
								),
								array(
									'id'    => 'n',
									'label' => 'Lessons',
									'type'  => 'integer',
								),
							),
							'items'  => array(
								array(
									'name' => 'Ama',
									'n'    => 1200,
								),
							),
						),
					),
					'detail'  => $detail,
				),
			),
		)
	);
}

bwc_test(
	'report screen: tabs, blocks in order and in pairs, filters, persisted params, freshness with Refresh',
	static function (): void {
		$kit = bwc_test_kit();
		wp_set_current_user( 1 );
		$kit->cache()->forget_all();
		$kit->cache()->remember( 'test_report', 1, 60, static fn(): array => array( 1 ) );
		$report = bwc_test_report();

		$_GET = array( 'team' => '1' );
		$html = $report->render();
		bwc_same( true, str_contains( $html, '<nav class="bwc-nav bwc-nav--tabs" aria-label="Insights"' ), 'report tabs' );
		bwc_same( true, str_contains( $html, 'tab=members' ) && (bool) preg_match( '/href="[^"]*team=1[^"]*tab=members|href="[^"]*tab=members[^"]*team=1/', $html ), 'tab links keep the persisted team switch' );
		bwc_same( true, str_contains( $html, '<section class="bwc-tiles"' ) && strpos( $html, 'bwc-tiles' ) < strpos( $html, '4 are stuck.' ), 'blocks in their order' );
		bwc_same( true, str_contains( $html, '<a href="https://example.com/stuck">See them</a>' ), 'a note with its link' );
		bwc_same( true, str_contains( $html, '<div class="bwc-report__row"><p>Left</p><p>Right</p></div>' ), 'two half blocks share a row' );
		bwc_same( true, str_contains( $html, '<h2 class="bwc-report__section-title">More</h2>' ) && str_contains( $html, 'shown' ), 'a section, and the view reached the blocks' );
		bwc_same( true, str_contains( $html, '<time class="bwc-freshness__text"' ) && str_contains( $html, 'Data read ' ) && str_contains( $html, 'value="bwc_test_bwc_refresh"' ), 'freshness and Refresh' );

		$_GET = array( 'tab' => 'members' );
		$html = $report->render();
		bwc_same( true, str_contains( $html, 'filters%5Bsegment%5D=stuck' ) && str_contains( $html, '>1,200<' ), 'chips filter the tab; table cells formatted as in lists' );

		$_GET = array(
			'tab'     => 'members',
			'filters' => array( 'segment' => 'stuck' ),
			'member'  => '7',
		);
		$html = $report->render();
		bwc_same( true, str_contains( $html, '<h2 class="bwc-detail__title">Ama</h2>' ) && str_contains( $html, 'bwc-avatar' ), 'the detail view, in place' );
		bwc_same( 1, preg_match( '/<a class="bwc-detail__back" href="([^"]*)">/', $html, $back ), 'a back link' );
		bwc_same( true, str_contains( $back[1], 'filters%5Bsegment%5D=stuck' ) && ! str_contains( $back[1], 'member=' ), 'which keeps the filters and drops the record' );

		$_GET = array(
			'tab'    => 'members',
			'member' => '99',
		);
		bwc_same( true, str_contains( $report->render(), 'That member no longer exists.' ), 'a record that\'s gone' );

		$_GET = array();
		$kit->cache()->forget_all();
	}
);

bwc_test(
	'detail screen: a list opens one in place, and the timeline pages keep the record',
	static function (): void {
		$kit = bwc_test_kit();
		wp_set_current_user( 1 );
		$detail = $kit->detail_screen(
			array(
				'param'  => 'member',
				'load'   => static fn( $id ): array => array( 'name' => 'Row ' . $id ),
				'title'  => static fn( array $row ): string => $row['name'],
				'blocks' => static fn(): array => array(
					array(
						'type'    => 'timeline',
						'title'   => 'What they did',
						'days'    => array(
							array(
								'label'  => 'Monday',
								'events' => array(
									array(
										'time' => '9:00',
										'text' => 'Opened lesson 1',
									),
								),
							),
						),
						'param'   => 'events',
						'perPage' => 10,
						'total'   => 30,
						'page'    => 2,
					),
				),
			)
		);
		$list   = bwc_test_list_screen( array( 'detail' => $detail ) );

		$_GET = array(
			'member'  => '3',
			'filters' => array( 'kind' => 'main' ),
		);
		$html = $list->render();
		bwc_same( true, str_contains( $html, '<h2 class="bwc-detail__title">Row 3</h2>' ) && ! str_contains( $html, 'bwc-list__toolbar' ), 'the detail instead of the list' );
		bwc_same( true, str_contains( $html, 'id="bwc-timeline"' ) && (bool) preg_match( '/href="[^"]*member=3[^"]*events=3[^"]*#bwc-timeline"/', $html ), 'the next timeline page keeps the record and the reader\'s place' );
		$_GET = array();
	}
);

/**
 * Blocks as HTML, with ids counted from one.
 *
 * @param array<string, mixed> ...$blocks Blocks.
 */
function bwc_test_blocks( array ...$blocks ): string {
	Html::reset_ids();

	return Blocks::render( $blocks, static fn(): string => '#' );
}

bwc_test(
	'blocks: id, foot and actions on every panel, and nothing new without them',
	static function (): void {
		bwc_test_kit();
		$blocks = array(
			'chart'    => array(
				'type'    => 'chart',
				'kind'    => 'line',
				'title'   => 'Active',
				'summary' => 'x',
				'legend'  => array( array( 'label' => 'Recorded' ) ),
				'points'  => array( array( 'value' => 1 ) ),
			),
			'table'    => array(
				'type'  => 'table',
				'title' => 'Rows',
				'empty' => 'None yet.',
			),
			'facts'    => array(
				'type'  => 'facts',
				'title' => 'Facts',
				'items' => array( 'A' => 'B' ),
			),
			'progress' => array(
				'type'  => 'progress',
				'title' => 'Progress',
				'items' => array( array( 'label' => 'Lessons' ) ),
			),
			'profile'  => array(
				'type' => 'profile',
				'name' => 'Ama',
			),
			'timeline' => array(
				'type'  => 'timeline',
				'title' => 'History',
				'empty' => 'Nothing.',
			),
			'notes'    => array(
				'type'  => 'notes',
				'title' => 'Notes',
				'items' => array( array( 'text' => 'One.' ) ),
			),
		);
		$extra  = array(
			'id'           => 'my "id',
			'foot'         => 'A <b>foot</b>',
			'actions_html' => '<a href="#x">Do it</a>',
		);

		foreach ( $blocks as $name => $block ) {
			$html = bwc_test_blocks( $block + $extra );
			bwc_same( 1, preg_match( '/<(?:div|section) class="bwc-card" id="myid"/', $html ), $name . ': the id, sanitized, on the panel' );
			bwc_same( true, str_contains( $html, '<footer class="bwc-card__foot">A &lt;b&gt;foot&lt;/b&gt;</footer>' ), $name . ': the foot, escaped' );
			bwc_same( 1, substr_count( $html, '<a href="#x">Do it</a>' ), $name . ': the actions, once' );

			$plain = bwc_test_blocks( $block );
			bwc_same( 0, preg_match( '/__foot|__actions|__aside|__head"><h3 class="bwc-timeline|profile-pills|class="bwc-card" id=/', $plain ), $name . ': none of it without them' );
		}

		$in_head = static fn( string $name ): string => bwc_test_blocks( $blocks[ $name ] + $extra );
		bwc_same( true, str_contains( $in_head( 'facts' ), '</div><div class="bwc-card__actions"><a href="#x">Do it</a></div></header>' ), 'beside a card\'s title' );
		bwc_same( true, str_contains( $in_head( 'chart' ), 'Recorded</li></ul><div class="bwc-chart__actions"><a href="#x">Do it</a></div></div></figcaption>' ), 'beside a chart\'s title, after the legend' );
		bwc_same( true, str_contains( $in_head( 'timeline' ), 'History</h3><div class="bwc-timeline__actions"><a href="#x">Do it</a></div></div>' ), 'beside a timeline\'s title' );
		bwc_same( true, str_contains( $in_head( 'timeline' ), 'id="bwc-timeline"' ), 'whose own anchor stays' );
	}
);

bwc_test(
	'blocks: row states, an empty table, facts as HTML, titled notes, a profile\'s pills and buttons, card lines, half sections',
	static function (): void {
		bwc_test_kit();

		$table = array(
			'type'        => 'table',
			'title'       => 'Rows',
			'description' => 'Under the title.',
			'foot'        => 'Under the table.',
			'empty'       => 'None yet.',
			'fields'      => array(
				array(
					'id'    => 'n',
					'label' => 'N',
				),
			),
		);
		$html  = bwc_test_blocks(
			array(
				'items' => array(
					array(
						'n'      => 'a',
						'_state' => 'current',
					),
					array(
						'n'      => 'b',
						'_state' => 'quiet',
					),
					array(
						'n'      => 'c',
						'_state' => '"><script>',
					),
				),
			) + $table
		);
		bwc_same( true, str_contains( $html, '<tr class="bwc-table__row is-current"><td>a</td>' ) && str_contains( $html, '<tr class="bwc-table__row is-quiet"><td>b</td>' ) && str_contains( $html, '<tr class="bwc-table__row"><td>c</td>' ), 'two states, anything else none' );
		$html = bwc_test_blocks( $table );
		bwc_same( true, str_contains( $html, 'Under the title.' ) && str_contains( $html, 'None yet.' ) && str_contains( $html, 'Under the table.' ), 'an empty table keeps its description and foot' );

		$html = bwc_test_blocks(
			array(
				'type'  => 'facts',
				'items' => array(
					array(
						'term'       => 'Coupon',
						'value_html' => '<a href="#c">VELO50</a>',
					),
					array(
						'term'  => 'Name',
						'value' => '<b>Ama</b>',
					),
				),
			)
		);
		bwc_same( true, str_contains( $html, '<dd class="bwc-facts__value"><a href="#c">VELO50</a></dd>' ) && str_contains( $html, '&lt;b&gt;Ama&lt;/b&gt;' ), 'value_html as it is, value escaped' );

		$notes = array(
			'type'        => 'notes',
			'title'       => 'Worth a <i>look</i>',
			'description' => 'Checked today.',
			'empty'       => 'All fine.',
		);
		$html  = bwc_test_blocks(
			array(
				'items' => array(
					array(
						'title' => 'Stuck <i>now</i>.',
						'text'  => '4 members.',
					),
				),
			) + $notes
		);
		bwc_same( true, str_contains( $html, 'Worth a &lt;i&gt;look&lt;/i&gt;</h3><p class="bwc-card__subtitle">Checked today.</p>' ) && str_contains( $html, '<strong class="bwc-notice__title">Stuck &lt;i&gt;now&lt;/i&gt;.</strong> 4 members.' ) && ! str_contains( $html, 'All fine.' ), 'notes in a titled panel, each with a title' );
		bwc_same( true, str_contains( bwc_test_blocks( $notes ), 'All fine.' ), 'the title and "empty" when there are none' );
		bwc_same( '', bwc_test_blocks( array( 'title' => '' ) + $notes ), 'no title, no notes: nothing' );

		// A few at a time.
		$many  = array(
			'perPage' => 3,
			'param'   => 'look',
			'items'   => array_map( static fn( int $n ): array => array( 'text' => "Note $n." ), range( 1, 7 ) ),
		) + $notes;
		$shown = static function ( $page ) use ( $many ): array {
			if ( null === $page ) {
				unset( $_GET['look'] );
			} else {
				$_GET['look'] = $page;
			}
			$html = bwc_test_blocks( $many );
			unset( $_GET['look'] );
			preg_match_all( '/Note (\d)\./', $html, $found );
			return array( implode( '', $found[1] ), $html );
		};
		bwc_same( '123', $shown( null )[0], 'the first three' );
		bwc_same( array( '456', '7' ), array( $shown( '2' )[0], $shown( '3' )[0] ), 'then the rest' );
		foreach ( array( '0', '-1', 'x', '"><script>', array( '2' ) ) as $odd ) {
			bwc_same( true, in_array( $shown( $odd )[0], array( '123' ), true ), 'an odd page is the first' );
		}
		bwc_same( '7', $shown( '99' )[0], 'past the end is the last' );
		$html = $shown( null )[1];
		bwc_same( true, str_contains( $html, 'id="bwc-look"' ) && str_contains( $html, '#bwc-look' ) && str_contains( $html, 'aria-label="Worth a &lt;i&gt;look&lt;/i&gt;"' ), 'links come back to the panel, and the pages are named after it' );
		bwc_same( false, str_contains( bwc_test_blocks( array( 'items' => array_slice( $many['items'], 0, 3 ) ) + $many ), 'bwc-pagination' ), 'no pages when they all fit' );

		$html = bwc_test_blocks(
			array(
				'type'         => 'profile',
				'name'         => 'Ama',
				'line'         => 'Since May',
				'pills'        => array(
					array(
						'text' => 'Stuck <b>',
						'tone' => 'warning',
					),
					'not a pill',
				),
				'actions_html' => '<a href="#x">Write</a>',
			)
		);
		bwc_same( true, str_contains( $html, 'Since May</p><div class="bwc-report__profile-pills"><span class="bwc-pill bwc-pill--warning">Stuck &lt;b&gt;</span></div><div class="bwc-report__profile-actions"><a href="#x">Write</a></div>' ), 'pills under the line, then the buttons' );

		$html = bwc_test_blocks(
			array(
				'type'  => 'cards',
				'items' => array(
					array(
						'title' => 'One',
						'meta'  => array( '5 members', '', '<b>60%</b>' ),
					),
					array(
						'title' => 'Two',
						'meta'  => 'A line',
					),
				),
			)
		);
		bwc_same( true, str_contains( $html, 'One</span><span class="bwc-report__card-meta">5 members</span><span class="bwc-report__card-meta">&lt;b&gt;60%&lt;/b&gt;</span></span>' ) && str_contains( $html, 'Two</span><span class="bwc-report__card-meta">A line</span></span>' ), 'a card\'s lines' );

		$section = array(
			'type'   => 'section',
			'half'   => true,
			'title'  => 'S',
			'blocks' => array(
				array(
					'type' => 'html',
					'html' => 'x',
				),
			),
		);
		$one     = '<section class="bwc-report__section"><h2 class="bwc-report__section-title">S</h2>x</section>';
		bwc_same( '<div class="bwc-report__row">' . $one . $one . '</div>', bwc_test_blocks( $section, $section ), 'two half sections share a row' );
	}
);

bwc_test(
	'charts: a marker on a line chart, drawn at a percentage and said in the summary',
	static function (): void {
		bwc_test_kit();
		$line = static fn( mixed $marker ): string => Chart::line(
			array(
				'title'   => 'Still watching',
				'summary' => 'Half finished.',
				'points'  => array( array( 'value' => 1 ), array( 'value' => 2 ) ),
				'marker'  => $marker,
			)
		);
		$at   = static fn( mixed $where ): string => $line(
			array(
				'at'    => $where,
				'label' => 'Unlock point (80%)',
			)
		);

		$html = $at( 80 );
		bwc_same( true, str_contains( $html, '<line class="bwc-chart__marker bwc-chart__marker--dashed" x1="80%" y1="0" x2="80%" y2="100%"/>' ), 'a vertical line' );
		bwc_same( true, str_contains( $html, 'x="80%" y="14" dx="-6" text-anchor="end" direction="ltr">Unlock point (80%)</text>' ), 'its label on the side with more room' );
		bwc_same( true, str_contains( $html, '>Half finished. Unlock point (80%)</p>' ), 'and in the summary, for screen readers' );
		bwc_same( false, str_contains( $html, 'style=' ), 'no inline style' );
		bwc_same( true, str_contains( $at( 0 ), 'x="0%" y="14" dx="6" text-anchor="start"' ) && str_contains( $at( '100' ), 'x="100%" y="14" dx="-6" text-anchor="end"' ), 'inside the plot at both edges' );

		foreach ( array( -5, 500, 'abc', '80"><script>', NAN, null, array( 80 ), true ) as $bad ) {
			$html = $at( $bad );
			bwc_same( false, str_contains( $html, 'bwc-chart__marker' ) || str_contains( $html, 'Unlock point' ), 'ignored: ' . wp_json_encode( is_float( $bad ) ? 'NAN' : $bad ) );
		}
		bwc_same( false, str_contains( $line( 'abc' ), 'bwc-chart__marker' ), 'a marker that isn\'t one' );

		$html = $line(
			array(
				'at'    => 50,
				'label' => '"><script>x</script>',
			)
		);
		bwc_same( array( false, 2 ), array( str_contains( $html, '<script' ), substr_count( $html, '&lt;script&gt;' ) ), 'the label escaped in both places' );
	}
);

/**
 * A report with two tabs that have URL parameters of their own.
 *
 * @param array<string, mixed> $seen What the callbacks got, by reference.
 */
function bwc_test_params_report( array &$seen ): ReportScreen {
	$kit    = Kit::instance();
	$blocks = static function ( string $tab ) use ( &$seen ): callable {
		return static function ( array $view ) use ( &$seen, $tab ): array {
			$seen[ $tab ] = $view['params'];
			return array();
		};
	};

	return $kit->report_screen(
		array(
			'id'      => 'insights',
			'label'   => 'Insights',
			'title'   => 'Insights',
			'persist' => array( 'team' ),
			'tabs'    => array(
				'overview' => array(
					'label'  => 'Overview',
					'blocks' => $blocks( 'overview' ),
				),
				'coupons'  => array(
					'label'   => 'Coupons',
					'params'  => array(
						'coupon' => 'text',
						'group'  => 'key',
						'lesson' => 'int',
					),
					'filters' => array(
						array(
							'id'       => 'segment',
							'label'    => 'Segment',
							'type'     => 'enum',
							'elements' => static function () use ( &$seen ): array {
								$seen['read'] = ( $seen['read'] ?? 0 ) + 1;
								return array( 'stuck' => 'Stuck' );
							},
							'filterBy' => array( 'operators' => array( 'is' ) ),
						),
						array(
							'id'       => 'plan',
							'label'    => 'Plan',
							'type'     => 'enum',
							'elements' => array( 'pro' => 'Pro' ),
							'filterBy' => array(
								'operators' => array( 'is' ),
								'control'   => 'chips',
							),
						),
					),
					'blocks'  => $blocks( 'coupons' ),
					'detail'  => $kit->detail_screen(
						array(
							'param' => 'member',
							'load'  => static fn(): ?array => null,
						)
					),
					'export'  => array(
						'rows' => static function ( array $view ) use ( &$seen ): never {
							$seen['export'] = $view;
							throw new RuntimeException( 'Enough.' ); // The download would end the request.
						},
					),
				),
				'lessons'  => array(
					'label'  => 'Lessons',
					'params' => array(
						'lesson' => 'text',
						'video'  => 'key',
					),
					'blocks' => $blocks( 'lessons' ),
				),
			),
		)
	);
}

bwc_test(
	'report tab params: read by type, only the tab\'s own, carried by its links, form and export',
	static function (): void {
		$kit = bwc_test_kit();
		wp_set_current_user( 1 );
		$seen   = array();
		$report = bwc_test_params_report( $seen );
		$query  = static function ( string $url ): array {
			parse_str( (string) wp_parse_url( html_entity_decode( $url ), PHP_URL_QUERY ), $args );
			return $args;
		};

		$_GET = array(
			'team'   => '1',
			'coupon' => 'VELO 50',
		);
		$html = $report->render();
		bwc_same( array( 'overview' => array() ), $seen, 'a tab without params has none; another tab\'s filter options aren\'t read' );
		bwc_same( false, str_contains( $html, 'coupon=' ), 'nor are another tab\'s params carried' );

		$_GET += array(
			'tab'    => 'coupons',
			'group'  => 'Up_1!',
			'video'  => 'intro',
			'lesson' => array( '3' ),
		);
		$html  = $report->render();
		$want  = array(
			'coupon' => 'VELO 50',
			'group'  => 'up_1',
			'lesson' => 0,
		);
		bwc_same( array( $want, 1 ), array( $seen['coupons'], $seen['read'] ), 'every declared name, by its type; not another tab\'s; options read once' );

		$args = $query( $report->link( $report->view( 'coupons' ) ) );
		bwc_same(
			array(
				'team'   => '1',
				'coupon' => 'VELO 50',
				'group'  => 'up_1',
				'tab'    => 'coupons',
			),
			$args,
			'a link carries those with a value'
		);
		$args = $query(
			$report->link(
				$report->view( 'coupons' ),
				array(
					'coupon' => null,
					'lesson' => 4,
				)
			)
		);
		bwc_same( array( false, '4' ), array( isset( $args['coupon'] ), $args['lesson'] ), 'changes override; null drops' );
		bwc_same( true, str_contains( $html, '<input type="hidden" name="coupon" value="VELO 50">' ) && str_contains( $html, '<input type="hidden" name="group" value="up_1">' ) && ! str_contains( $html, 'name="lesson"' ), 'the filter form carries them too' );
		preg_match_all( '/<a class="bwc-nav__item[^"]*" href="([^"]*)"/', $html, $tabs );
		bwc_same( false, str_contains( implode( ' ', $tabs[1] ), 'coupon=' ), 'links to the tabs don\'t' );
		preg_match( '/href="([^"]*filters%5Bplan%5D=pro[^"]*)"/', $html, $chip );
		bwc_same( 'VELO 50', $query( $chip[1] )['coupon'], 'a chip does' );

		preg_match( '/href="([^"]*bwc_test_bwc_export_insights[^"]*)"/', $html, $export );
		$args = $query( $export[1] );
		bwc_same( array( 'VELO 50', 'up_1', 'coupons', '1' ), array( $args['coupon'], $args['group'], $args['tab'], $args['team'] ), 'so does the export link' );
		$args['_wpnonce'] = wp_create_nonce( 'bwc_test_bwc_export_insights' );
		bwc_throws( static fn() => $kit->actions()->dispatch( 'export_insights', $args ), 'the export ran' );
		bwc_same( array( $want, array( 'team' => '1' ) ), array( $seen['export']['params'], $seen['export']['persist'] ), 'which sees the same view' );
		bwc_throws( static fn() => $kit->actions()->dispatch( 'export_insights', array( 'lesson' => '12abc' ) + $args ), 'the export ran again' );
		bwc_same( 12, $seen['export']['params']['lesson'], 'by the tab\'s own type, though another tab calls it text' );

		$_GET['member'] = '9';
		$_GET['lesson'] = '7';
		preg_match( '/<a class="bwc-detail__back" href="([^"]*)">/', $report->render(), $back );
		$args = $query( $back[1] );
		bwc_same( array( 'VELO 50', '7', false ), array( $args['coupon'], $args['lesson'], isset( $args['member'] ) ), 'a record\'s back link keeps them' );

		$_GET = array(
			'tab'    => 'coupons',
			'coupon' => '"><script>alert(1)</script>',
			'group'  => '"><script>',
			'lesson' => '1 OR 1=1',
		);
		$html = $report->render();
		bwc_same( array( '">', 'script', 1 ), array_values( $seen['coupons'] ), 'hostile values, cleaned' );
		bwc_same( false, str_contains( $html, '<script' ) || str_contains( $html, 'value="">' ), 'and escaped' );

		$_GET = array();
		remove_all_actions( 'admin_post_bwc_test_bwc_export_insights' );
	}
);

bwc_test(
	'report tab params: a name the kit uses, or a type it doesn\'t have, is refused with a message',
	static function (): void {
		$kit    = bwc_test_kit();
		$wrong  = 0;
		$count  = static function () use ( &$wrong ): void {
			++$wrong;
		};
		$params = array_fill_keys( array( 'page', 'tab', 'search', 'filters', 'orderby', 'order', 'paged', 'per_page', 'view', 'action', '_wpnonce', 'team', 'Bad Name', '' ), 'text' ) + array(
			0       => 'text',
			'list'  => 'array',
			'none'  => null,
			'group' => 'key',
		);

		add_filter( 'doing_it_wrong_trigger_error', '__return_false' );
		add_action( 'doing_it_wrong_run', $count );
		try {
			$report = $kit->report_screen(
				array(
					'id'      => 'insights',
					'persist' => array( 'team' ),
					'tabs'    => array( 'one' => array( 'params' => $params ) ),
				)
			);
		} finally {
			remove_filter( 'doing_it_wrong_trigger_error', '__return_false' );
			remove_action( 'doing_it_wrong_run', $count );
		}
		bwc_same( array( 17, array( 'group' => '' ) ), array( $wrong, $report->view( 'one', array() )['params'] ), 'each one named; only the good one kept' );
	}
);
