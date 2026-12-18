<?php
/**
 * Inspection Watch: what Ofsted inspectors are praising and marking down in
 * nurseries, counted from the latest report cards and updated monthly.
 *
 * Built for this title alone (JB, 18 Dec 2026), on the pattern of the parent's
 * contract list gate (cogent-base/inc/leads.php), which it does not touch.
 *
 * The page at /inspection-watch/ shows the headline figures, grades by area
 * and the first few items of each section to anyone. The rest sits behind a
 * sign-up box: a reader gives an address, we email a private link, and opening
 * it shows everything and puts them on the newsletter with the tag
 * inspection-watch. The browser that opened it is remembered (in localStorage,
 * because the host caches this page), so they come straight in next month.
 *
 * The locked parts are never in the public page. What shows blurred behind the
 * box is scrambled text of the right length, not the real items.
 *
 * The issue arrives from the app (lib/inspection-watch.js) as JSON POSTed to
 * /wp-json/nursery-daily/v1/inspection-watch by a user who can edit others'
 * posts, and lives in one option. nd_iw_clean() is its shape.
 *
 * Fairness, from the brief: praise may name a nursery and link its report;
 * problems are counted, never named. Nothing here can name a nursery in the
 * reasons section, because the issue carries no names there.
 *
 * @package nursery-daily
 */

defined( 'ABSPATH' ) || exit;

const ND_IW_OPTION = 'nd_inspection_watch';
const ND_IW_PASS   = 'nd_iw_pass';
const ND_IW_SLUG   = 'inspection-watch';
const ND_IW_TAG    = 'inspection-watch';

/** How much of each section anyone can read. */
const ND_IW_FREE = array(
	'reasons'     => 3,
	'checks'      => 4,
	'practices'   => 4,
	'exceptional' => 2,
);

const ND_IW_PER_ADDRESS = 3;
const ND_IW_PER_DAY     = 300;
const ND_IW_BROWSERS    = 3;

/** Stands where the address would be on the link in the monthly email. */
const ND_IW_MONTHLY = 'monthly email';

const ND_IW_AREAS  = array( 'Inclusion', 'Curriculum and teaching', 'Achievement', 'Behaviour, attitudes and establishing routines', 'Children’s welfare and wellbeing', 'Leadership and governance' );
const ND_IW_GRADES = array(
	'Exceptional'        => 'ex',
	'Strong standard'    => 'st',
	'Expected standard'  => 'ok',
	'Needs attention'    => 'na',
	'Urgent improvement' => 'ui',
);

add_action( 'init', function () {
	// One post per link sent. The title is the address; the slug is a hash of
	// the key, so a copy of the database does not hand out access.
	register_post_type(
		ND_IW_PASS,
		array(
			'label'        => 'Inspection Watch links',
			'public'       => false,
			'show_ui'      => false,
			'show_in_rest' => false,
			'supports'     => array( 'title' ),
		)
	);
} );

/* ---------- The issue ---------- */

function nd_iw_text( $v, $max = 600 ) {
	return mb_substr( sanitize_text_field( (string) $v ), 0, $max );
}

function nd_iw_url( $v ) {
	$url = esc_url_raw( (string) $v, array( 'https' ) );
	return 0 === strpos( $url, 'https://reports.ofsted.gov.uk/' ) ? $url : '';
}

/** An issue as posted, cleaned, or a WP_Error saying what is wrong. */
function nd_iw_clean( $in ) {
	$in  = is_array( $in ) ? $in : array();
	$num = function ( $v ) {
		return max( 0, (int) $v );
	};
	$err = function ( $why ) {
		return new WP_Error( 'bad_issue', $why, array( 'status' => 400 ) );
	};

	$out = array(
		'issue'     => nd_iw_text( $in['issue'] ?? '', 10 ),
		'period'    => nd_iw_text( $in['period'] ?? '', 80 ),
		'n'         => $num( $in['n'] ?? 0 ),
		'anyBad'    => $num( $in['anyBad'] ?? 0 ),
		'allStrong' => $num( $in['allStrong'] ?? 0 ),
		'notMet'    => $num( $in['notMet'] ?? 0 ),
		'national'  => array(
			'exceptional' => $num( $in['national']['exceptional'] ?? 0 ),
			'of'          => $num( $in['national']['of'] ?? 0 ),
			'span'        => nd_iw_text( $in['national']['span'] ?? '', 80 ),
		),
		'split'     => array(),
		'reasons'   => array(
			'nurseries' => $num( $in['reasons']['nurseries'] ?? 0 ),
			'actions'   => $num( $in['reasons']['actions'] ?? 0 ),
			'list'      => array(),
		),
		'checks'    => array(),
		'practices' => array(
			'reports' => $num( $in['practices']['reports'] ?? 0 ),
			'list'    => array(),
		),
		'exceptional' => array(),
		'method'    => array(),
	);

	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $out['issue'] ) ) {
		return $err( 'issue must be a date, YYYY-MM-DD' );
	}
	if ( $out['n'] < 50 || ! $out['period'] ) {
		return $err( 'n must be at least 50 and period is needed' );
	}

	foreach ( ND_IW_AREAS as $area ) {
		$grades = array();
		foreach ( ND_IW_GRADES as $grade => $class ) {
			$grades[ $grade ] = $num( $in['split'][ $area ][ $grade ] ?? 0 );
		}
		$out['split'][ $area ] = $grades;
	}

	foreach ( (array) ( $in['reasons']['list'] ?? array() ) as $r ) {
		$out['reasons']['list'][] = array(
			'name'   => nd_iw_text( $r['name'] ?? '', 80 ),
			'desc'   => nd_iw_text( $r['desc'] ?? '', 300 ),
			'n'      => $num( $r['n'] ?? 0 ),
			'quotes' => array_slice( array_map( 'nd_iw_text', (array) ( $r['quotes'] ?? array() ) ), 0, 2 ),
		);
	}

	foreach ( (array) ( $in['checks'] ?? array() ) as $c ) {
		$out['checks'][] = array(
			'text' => nd_iw_text( $c['text'] ?? '', 400 ),
			'n'    => $num( $c['n'] ?? 0 ),
		);
	}

	foreach ( (array) ( $in['practices']['list'] ?? array() ) as $p ) {
		$named = array();
		foreach ( array_slice( (array) ( $p['named'] ?? array() ), 0, 3 ) as $g ) {
			$url = nd_iw_url( $g['url'] ?? '' );
			if ( $url ) {
				$named[] = array(
					'name' => nd_iw_text( $g['name'] ?? '', 120 ),
					'url'  => $url,
				);
			}
		}
		$out['practices']['list'][] = array(
			'label' => nd_iw_text( $p['label'] ?? '', 120 ),
			'n'     => $num( $p['n'] ?? 0 ),
			'named' => $named,
		);
	}

	foreach ( (array) ( $in['exceptional'] ?? array() ) as $e ) {
		$url = nd_iw_url( $e['url'] ?? '' );
		if ( ! $url ) {
			continue;
		}
		$out['exceptional'][] = array(
			'name'  => nd_iw_text( $e['name'] ?? '', 120 ),
			'url'   => $url,
			'town'  => nd_iw_text( $e['town'] ?? '', 60 ),
			'areas' => array_values( array_intersect( (array) ( $e['areas'] ?? array() ), ND_IW_AREAS ) ),
			'line'  => nd_iw_text( $e['line'] ?? '', 400 ),
		);
	}

	$out['method'] = array_slice( array_map( 'nd_iw_text', (array) ( $in['method'] ?? array() ) ), 0, 6 );

	foreach ( array( 'reasons', 'practices' ) as $part ) {
		if ( count( $out[ $part ]['list'] ) < ND_IW_FREE[ $part ] + 2 ) {
			return $err( $part . ' has too few entries' );
		}
	}
	if ( count( $out['checks'] ) < ND_IW_FREE['checks'] + 2 ) {
		return $err( 'checks has too few entries' );
	}

	return $out;
}

function nd_iw_issue() {
	$issue = get_option( ND_IW_OPTION );
	return is_array( $issue ) && ! empty( $issue['n'] ) ? $issue : null;
}

function nd_iw_pct( $a, $b ) {
	return $b ? (int) round( 100 * $a / $b ) : 0;
}

/* ---------- Links ---------- */

function nd_iw_find( $key ) {
	if ( ! is_string( $key ) || ! preg_match( '/^[A-Za-z0-9]{40}$/', $key ) ) {
		return null;
	}
	$found = get_posts(
		array(
			'post_type'      => ND_IW_PASS,
			'post_status'    => 'publish',
			'name'           => hash( 'sha256', $key ),
			'posts_per_page' => 1,
		)
	);
	return $found ? $found[0] : null;
}

/** The pass behind an emailed link for this issue, or null. */
function nd_iw_pass( $issue, $key = null ) {
	$key  = null === $key && isset( $_GET['pass'] ) ? wp_unslash( $_GET['pass'] ) : $key; // phpcs:ignore WordPress.Security
	$pass = $issue ? nd_iw_find( $key ) : null;
	return $pass && get_post_meta( $pass->ID, '_issue', true ) === $issue['issue'] ? $pass : null;
}

function nd_iw_make_key( $email, $issue ) {
	$key = wp_generate_password( 40, false );
	$id  = wp_insert_post(
		array(
			'post_type'   => ND_IW_PASS,
			'post_status' => 'publish',
			'post_title'  => $email,
			'post_name'   => hash( 'sha256', $key ),
			'meta_input'  => array( '_issue' => $issue ),
		)
	);
	return $id && ! is_wp_error( $id ) ? $key : '';
}

/** Put a reader who opened their link on the newsletter with the tag, once. */
function nd_iw_join( $pass ) {
	if ( ! is_email( $pass->post_title ) || get_post_meta( $pass->ID, '_joined', true ) ) {
		return;
	}

	$request = new WP_REST_Request( 'POST' );
	$request->set_param( 'email', $pass->post_title );
	$request->set_param( 'source', ND_IW_TAG );
	$result = cogent_handle_subscribe( $request )->get_data();

	if ( empty( $result['ok'] ) ) {
		return;
	}

	update_post_meta( $pass->ID, '_joined', time() );

	// Subscribing only tags an address new to the audience, so an existing
	// reader is tagged here, or they would never get next month's issue.
	$list = cogent_mc_resolve_list();
	if ( $list ) {
		cogent_mc_request(
			'POST',
			"/lists/{$list}/members/" . md5( strtolower( $pass->post_title ) ) . '/tags',
			array(
				'tags' => array(
					array(
						'name'   => ND_IW_TAG,
						'status' => 'active',
					),
				),
			)
		);
	}
}

function nd_iw_handle_remember( WP_REST_Request $request ) {
	$pass = nd_iw_pass( nd_iw_issue(), (string) $request->get_param( 'key' ) );
	$used = $pass ? (int) get_post_meta( $pass->ID, '_browsers', true ) : 0;

	if ( ! $pass || ! is_email( $pass->post_title ) || $used >= ND_IW_BROWSERS ) {
		return array( 'ok' => false );
	}

	update_post_meta( $pass->ID, '_browsers', $used + 1 );
	$key = nd_iw_make_key( $pass->post_title, 'browser' );

	return array(
		'ok'  => '' !== $key,
		'key' => $key,
	);
}

function nd_iw_handle_open( WP_REST_Request $request ) {
	$pass = nd_iw_find( (string) $request->get_param( 'key' ) );

	if ( ! $pass || 'browser' !== get_post_meta( $pass->ID, '_issue', true ) ) {
		return array( 'ok' => false );
	}

	if ( strtotime( $pass->post_date_gmt . ' UTC' ) < time() - WEEK_IN_SECONDS ) {
		wp_update_post(
			array(
				'ID'            => $pass->ID,
				'post_date'     => current_time( 'mysql' ),
				'post_date_gmt' => current_time( 'mysql', true ),
			)
		);
	}

	return array(
		'ok'   => true,
		'html' => nd_iw_issue() ? nd_iw_page( true ) : '',
	);
}

/* ---------- The email ---------- */

function nd_iw_colour( $slug, $else ) {
	foreach ( (array) wp_get_global_settings( array( 'color', 'palette', 'theme' ) ) as $colour ) {
		if ( ( $colour['slug'] ?? '' ) === $slug && preg_match( '/^#[0-9a-f]{6}$/i', $colour['color'] ?? '' ) ) {
			return $colour['color'];
		}
	}
	return $else;
}

function nd_iw_headline( $issue ) {
	return sprintf( 'What Ofsted is praising and marking down in nurseries: %s', $issue['period'] );
}

function nd_iw_email_why( $host, $name ) {
	return sprintf( 'You asked for this at %1$s. Opening it also signs you up to the free weekly email from %2$s, which you can leave at any time. If it was not you, ignore this and you will not be signed up.', $host, $name );
}

/** Tables and bgcolor, because desktop Outlook drops a styled link's padding. */
function nd_iw_email_html( $link, $issue ) {
	$name  = cogent_brand( 'name' );
	$host  = wp_parse_url( home_url(), PHP_URL_HOST );
	$rose  = nd_iw_colour( 'brand', '#D6336C' );
	$ink   = nd_iw_colour( 'contrast', '#1A1712' );
	$muted = nd_iw_colour( 'muted', '#6B6254' );
	$page  = nd_iw_colour( 'surface', '#FAF6EE' );
	$url   = esc_url( $link );
	$font  = 'font-family:Arial,Helvetica,sans-serif;';
	$row   = function ( $size, $colour, $html, $more = '' ) use ( $font ) {
		return '<tr><td style="' . $font . 'font-size:' . $size . 'px;line-height:1.5;color:' . $colour . ';' . $more . '">' . $html . '</td></tr>';
	};
	$gap   = function ( $px ) {
		return '<tr><td height="' . $px . '" style="height:' . $px . 'px;font-size:0;line-height:' . $px . 'px">&nbsp;</td></tr>';
	};

	// The drawn logo, white on ink, as a PNG because mail clients ignore SVG.
	$logo = esc_html( $name );
	$file = get_stylesheet_directory() . '/assets/brand/wordmark-oneline-reversed.png';
	$size = file_exists( $file ) ? getimagesize( $file ) : false;
	if ( $size ) {
		$w    = 200;
		$logo = sprintf( '<img src="%s" width="%d" height="%d" alt="%s" style="display:block;border:0;width:%dpx;height:auto">', esc_url( get_stylesheet_directory_uri() . '/assets/brand/wordmark-oneline-reversed.png' ), $w, round( $w * $size[1] / $size[0] ), esc_attr( $name ), $w );
	}

	$top = '';
	foreach ( array_slice( $issue['reasons']['list'], 0, ND_IW_FREE['reasons'] ) as $r ) {
		$top .= $row( 15, $ink, '<b>' . esc_html( $r['name'] ) . '</b> &middot; ' . (int) $r['n'] . ' of ' . (int) $issue['reasons']['nurseries'], 'padding:8px 0;border-top:1px solid #E9E1D2;' );
	}

	$button = '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td align="center" bgcolor="' . $rose . '" style="background:' . $rose . ';border-radius:10px;padding:16px 30px">'
		. '<a href="' . $url . '" style="' . $font . 'font-size:17px;font-weight:bold;color:#ffffff;text-decoration:none;display:inline-block">Open Inspection Watch</a></td></tr></table>';

	return '<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Inspection Watch</title></head>'
		. '<body style="margin:0;padding:0;background:' . $page . '"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . $page . '"><tr><td align="center" style="padding:24px 12px">'
		. '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff" style="width:100%;max-width:600px;background:#ffffff">'
		. '<tr><td bgcolor="' . $ink . '" style="background:' . $ink . ';padding:22px 32px"><a href="' . $url . '" style="color:#ffffff;text-decoration:none;' . $font . 'font-size:22px;font-weight:bold">' . $logo . '</a></td></tr>'
		. '<tr><td style="padding:32px 32px 8px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">'
		. $row( 14, $rose, 'Inspection Watch', 'font-weight:bold;' )
		. $gap( 6 )
		. $row( 28, $ink, esc_html( nd_iw_headline( $issue ) ), 'font-weight:bold;line-height:1.15;' )
		. $gap( 12 )
		. $row( 16, $muted, esc_html( sprintf( 'We read %d nursery report cards. %d%% were marked down in at least one area. Here is why, what the best did, and a checklist for your next inspection.', $issue['n'], nd_iw_pct( $issue['anyBad'], $issue['n'] ) ) ) )
		. $gap( 22 ) . '<tr><td>' . $button . '</td></tr>' . $gap( 26 )
		. $row( 16, $ink, 'Why nurseries were marked down', 'font-weight:bold;' ) . $gap( 6 ) . $top
		. '</table></td></tr>'
		. '<tr><td bgcolor="' . $page . '" style="background:' . $page . ';padding:22px 32px 10px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">'
		. $row( 14, $muted, esc_html( sprintf( 'Open it once and that browser is remembered, so you can go back to %s/%s whenever you like.', $host, ND_IW_SLUG ) ) )
		. $gap( 10 )
		. $row( 13, $muted, esc_html( nd_iw_email_why( $host, $name ) ) )
		. '</table></td></tr></table></td></tr></table></body></html>';
}

function nd_iw_email_text( $link, $issue ) {
	$host  = wp_parse_url( home_url(), PHP_URL_HOST );
	$lines = array( cogent_brand( 'name' ) . ': Inspection Watch', '', nd_iw_headline( $issue ), '', 'Open it here:', $link, '', 'Why nurseries were marked down:' );
	foreach ( array_slice( $issue['reasons']['list'], 0, ND_IW_FREE['reasons'] ) as $r ) {
		$lines[] = sprintf( '- %s (%d of %d)', $r['name'], $r['n'], $issue['reasons']['nurseries'] );
	}
	$lines[] = '';
	$lines[] = nd_iw_email_why( $host, cogent_brand( 'name' ) );
	return html_entity_decode( implode( "\n", $lines ), ENT_QUOTES, 'UTF-8' );
}

function nd_iw_send_link( $email, $link, $issue ) {
	$name = cogent_brand( 'name' );
	$from = cogent_brand( 'contact_email' );
	$host = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

	// From a mailbox people can answer, on this domain; else the parent's default.
	if ( substr( strtolower( (string) $from ), -strlen( '@' . $host ) ) !== '@' . $host ) {
		$from = cogent_brand( 'from_email' );
	}

	$parts = function ( $mailer ) use ( $link, $issue, $from ) {
		$mailer->AltBody = nd_iw_email_text( $link, $issue ); // phpcs:ignore WordPress.NamingConventions
		$mailer->Sender  = $from; // phpcs:ignore WordPress.NamingConventions
	};
	add_action( 'phpmailer_init', $parts );

	$sent = wp_mail(
		$email,
		'Your Inspection Watch link: ' . $issue['period'],
		nd_iw_email_html( $link, $issue ),
		array(
			sprintf( 'From: %s <%s>', $name, $from ),
			'Reply-To: ' . cogent_brand( 'contact_email' ),
			'Content-Type: text/html; charset=UTF-8',
		)
	);

	remove_action( 'phpmailer_init', $parts );
	return $sent;
}

/* ---------- Endpoints ---------- */

function nd_iw_handle_request( WP_REST_Request $request ) {
	$say  = function ( $ok, $message ) {
		return new WP_REST_Response(
			array(
				'ok'      => $ok,
				'message' => $message,
			),
			200
		);
	};
	$sent = 'Your private link is on its way. It can take a minute, so look in junk if you cannot see it.';

	if ( '' !== trim( (string) $request->get_param( 'website' ) ) ) {
		return $say( true, $sent );
	}

	$email = sanitize_email( (string) $request->get_param( 'email' ) );
	$issue = nd_iw_issue();

	if ( ! $email || ! is_email( $email ) ) {
		return $say( false, 'That email address does not look right. Try again?' );
	}
	if ( ! $issue ) {
		return $say( false, 'This month’s edition is being put together. Please try again soon.' );
	}

	// Mail goes to an address somebody typed, so it is limited per visitor,
	// per address, and for the whole site in a day.
	$limits = array(
		'nd_iw_ip_' . cogent_client_ip()          => array( 8, HOUR_IN_SECONDS ),
		'nd_iw_to_' . md5( strtolower( $email ) ) => array( ND_IW_PER_ADDRESS, HOUR_IN_SECONDS ),
		'nd_iw_day_' . wp_date( 'Y-m-d' )         => array( ND_IW_PER_DAY, DAY_IN_SECONDS ),
	);
	foreach ( $limits as $key => $limit ) {
		if ( (int) get_transient( $key ) >= $limit[0] ) {
			return $say( false, 'Too many requests just now. Check your inbox for a link we have already sent, or try again in an hour.' );
		}
	}
	foreach ( $limits as $key => $limit ) {
		set_transient( $key, (int) get_transient( $key ) + 1, $limit[1] );
	}

	$key  = nd_iw_make_key( $email, $issue['issue'] );
	$link = add_query_arg( 'pass', $key, home_url( '/' . ND_IW_SLUG . '/' ) );

	if ( ! $key || ! nd_iw_send_link( $email, $link, $issue ) ) {
		return $say( false, 'We could not send the email. Please try again, or write to ' . cogent_brand( 'contact_email' ) . '.' );
	}

	return $say( true, $sent );
}

function nd_iw_handle_issue( WP_REST_Request $request ) {
	$issue = nd_iw_clean( $request->get_json_params() );
	if ( is_wp_error( $issue ) ) {
		return $issue;
	}

	update_option( ND_IW_OPTION, $issue, false );

	// Links after three months, browsers after a year without a visit.
	foreach ( array( '!=' => '90 days ago', '=' => '1 year ago' ) as $compare => $before ) {
		$old = get_posts(
			array(
				'post_type'      => ND_IW_PASS,
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'fields'         => 'ids',
				'date_query'     => array( array( 'before' => $before ) ),
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'key'     => '_issue',
						'value'   => 'browser',
						'compare' => $compare,
					),
				),
			)
		);
		foreach ( $old as $id ) {
			wp_delete_post( $id, true );
		}
	}

	$key = nd_iw_make_key( ND_IW_MONTHLY, $issue['issue'] );

	// `link` opens this edition for anyone, for the monthly email to readers
	// who have signed up already. Only whoever loaded the issue is given it.
	return array(
		'ok'    => true,
		'issue' => $issue['issue'],
		'link'  => $key ? add_query_arg( 'pass', $key, home_url( '/' . ND_IW_SLUG . '/' ) ) : '',
	);
}

add_action( 'rest_api_init', function () {
	foreach ( array(
		'link'     => 'nd_iw_handle_request',
		'remember' => 'nd_iw_handle_remember',
		'open'     => 'nd_iw_handle_open',
	) as $path => $callback ) {
		register_rest_route(
			'nursery-daily/v1',
			'/inspection-watch/' . $path,
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => $callback,
			)
		);
	}

	register_rest_route(
		'nursery-daily/v1',
		'/inspection-watch',
		array(
			'methods'             => 'POST',
			'permission_callback' => function () {
				return current_user_can( 'edit_others_posts' );
			},
			'callback'            => 'nd_iw_handle_issue',
		)
	);
} );

/* ---------- The page ---------- */

function nd_iw_is_page() {
	return is_page( ND_IW_SLUG );
}

// An opened edition is never cached or indexed, and its address (the key) is
// not passed on to the Ofsted reports it links to.
add_action( 'template_redirect', function () {
	if ( ! nd_iw_is_page() || ! isset( $_GET['pass'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	nocache_headers();
	header( 'Cache-Control: no-store, private', true );
	header( 'Referrer-Policy: no-referrer' );
	header( 'X-Robots-Tag: noindex, nofollow' );

	$pass = nd_iw_pass( nd_iw_issue() );
	if ( $pass ) {
		add_action( 'shutdown', function () use ( $pass ) {
			if ( function_exists( 'fastcgi_finish_request' ) ) {
				fastcgi_finish_request();
			}
			nd_iw_join( $pass );
		} );
	}
} );

add_filter( 'cogent_takeover_should_render', function ( $show ) {
	return $show && ! nd_iw_is_page();
} );

/** Same shape, nothing to read: the blurred rows behind the box. */
function nd_iw_scramble( $text ) {
	return preg_replace_callback(
		'/[A-Za-z0-9]/',
		function ( $m ) {
			$c = $m[0];
			if ( ctype_digit( $c ) ) {
				return (string) wp_rand( 1, 9 );
			}
			$pool = false !== stripos( 'aeiou', $c ) ? 'aeou' : 'cdhkmnprstv';
			$new  = $pool[ wp_rand( 0, strlen( $pool ) - 1 ) ];
			return ctype_upper( $c ) ? strtoupper( $new ) : $new;
		},
		wp_strip_all_tags( (string) $text )
	);
}

function nd_iw_bar( $n, $of, $class = '' ) {
	return '<div class="iw-bar1' . ( $class ? ' ' . $class : '' ) . '"><i style="width:' . esc_attr( $of ? round( 100 * $n / $of, 1 ) : 0 ) . '%"></i></div>';
}

function nd_iw_reason( $r, $of, $full, $locked = false ) {
	$s = function ( $t ) use ( $locked ) {
		return esc_html( $locked ? nd_iw_scramble( $t ) : $t );
	};
	$q = '';
	if ( $full && ! $locked ) {
		foreach ( $r['quotes'] as $quote ) {
			$q .= '<q>' . esc_html( $quote ) . '</q>';
		}
	}
	return '<li><div class="iw-h"><b>' . $s( $r['name'] ) . '</b><span>' . $s( $r['n'] . ' of ' . $of ) . '</span></div>' . nd_iw_bar( $r['n'], $of ) . '<p>' . $s( $r['desc'] ) . '</p>' . ( $q ? '<div class="iw-qs">' . $q . '</div>' : '' ) . '</li>';
}

function nd_iw_check( $c, $of, $locked = false ) {
	$s = function ( $t ) use ( $locked ) {
		return esc_html( $locked ? nd_iw_scramble( $t ) : $t );
	};
	return '<li><span class="iw-box" aria-hidden="true"></span><p>' . $s( $c['text'] ) . ' <small>' . $s( 'Behind ' . $c['n'] . ' of ' . $of . ' markdowns' ) . '</small></p></li>';
}

function nd_iw_practice( $p, $of, $locked = false ) {
	$s     = function ( $t ) use ( $locked ) {
		return esc_html( $locked ? nd_iw_scramble( $t ) : $t );
	};
	$named = array();
	foreach ( $p['named'] as $g ) {
		$named[] = $locked ? '<span>' . $s( $g['name'] ) . '</span>' : '<a href="' . esc_url( $g['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $g['name'] ) . '</a>';
	}
	return '<li><div class="iw-h"><b>' . $s( $p['label'] ) . '</b><span>' . $s( $p['n'] . ' of ' . $of ) . '</span></div>' . nd_iw_bar( $p['n'], $of, 'is-good' ) . ( $named ? '<p class="iw-who">Seen at ' . implode( ', ', $named ) . '</p>' : '' ) . '</li>';
}

function nd_iw_exceptional( $e, $locked = false ) {
	$s    = function ( $t ) use ( $locked ) {
		return esc_html( $locked ? nd_iw_scramble( $t ) : $t );
	};
	$tags = '';
	foreach ( $e['areas'] as $a ) {
		$tags .= '<em>' . esc_html( $a ) . '</em>';
	}
	$name = $locked ? '<span>' . $s( $e['name'] ) . '</span>' : '<a href="' . esc_url( $e['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $e['name'] ) . '</a>';
	return '<li><div class="iw-h"><b>' . $name . '</b><span>' . $s( $e['town'] ) . '</span></div><p class="iw-tags">' . $tags . '</p><p>' . $s( $e['line'] ) . '</p></li>';
}

/** The box readers sign up through, over scrambled rows of what they get. */
function nd_iw_gate( $issue, $behind ) {
	$privacy = get_page_by_path( 'privacy-policy' );
	$privacy = ( $privacy && 'publish' === $privacy->post_status ) ? get_permalink( $privacy ) : '';
	$more    = count( $issue['reasons']['list'] ) + count( $issue['checks'] ) + count( $issue['practices']['list'] ) + count( $issue['exceptional'] )
		- array_sum( ND_IW_FREE );

	ob_start();
	?>
	<section class="iw-lock" id="get-it" aria-labelledby="iw-lock-title">
		<div class="iw-lock__behind" aria-hidden="true"><ol class="iw-list"><?php echo $behind; // phpcs:ignore WordPress.Security.EscapeOutput ?></ol></div>
		<div class="iw-lock__card">
			<svg class="iw-lock__icon" viewBox="0 0 48 48" width="44" height="44" fill="none" aria-hidden="true"><path d="M15 22v-7a9 9 0 0 1 18 0v7" stroke="currentColor" stroke-width="4" stroke-linecap="round"/><rect x="9" y="21" width="30" height="21" rx="5" fill="currentColor"/></svg>
			<h2 id="iw-lock-title">Get the full edition free</h2>
			<p class="iw-lock__lead"><?php echo esc_html( sprintf( '%d more findings: every reason with Ofsted’s own wording, the full pre-inspection checklist, every practice and who does it, and all %d Exceptional nurseries. A new edition every month.', $more, count( $issue['exceptional'] ) ) ); ?></p>
			<form class="iw-form" novalidate>
				<label class="screen-reader-text" for="iw-email">Your work email</label>
				<div class="iw-form__row">
					<input id="iw-email" type="email" name="email" placeholder="Your work email" required autocomplete="email" spellcheck="false" aria-describedby="iw-msg iw-note">
					<button type="submit">Send me the link</button>
				</div>
				<div class="nl-form__hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
				<p class="iw-form__msg" id="iw-msg" role="status" aria-live="polite"></p>
				<p class="iw-form__note" id="iw-note">We email you a private link. Opening it also signs you up to the free weekly email from <?php echo esc_html( cogent_brand( 'name' ) ); ?>. Unsubscribe in one click.<?php if ( $privacy ) : ?> <a href="<?php echo esc_url( $privacy ); ?>">Privacy policy</a><?php endif; ?></p>
			</form>
		</div>
	</section>
	<?php
	return trim( ob_get_clean() );
}

/** A section: its free items, then either the rest or a marker that more is locked. */
function nd_iw_section( $items, $free, $open, $render, $class = '' ) {
	$shown = $open ? $items : array_slice( $items, 0, $free );
	$html  = '<ol class="iw-list' . ( $class ? ' ' . $class : '' ) . '">' . implode( '', array_map( $render, $shown ) ) . '</ol>';
	if ( ! $open && count( $items ) > $free ) {
		$html .= '<p class="iw-more"><a href="#get-it">' . esc_html( sprintf( '%d more in the full edition', count( $items ) - $free ) ) . '</a></p>';
	}
	return $html;
}

function nd_iw_page( $open = false ) {
	$issue = nd_iw_issue();

	if ( ! $issue ) {
		return '<main id="wp--skip-link--target" class="iw"><div class="iw-hero"><div class="iw-in"><h1>Inspection Watch</h1><p>The first edition is being put together.</p></div></div></main>';
	}

	$pass  = $open || nd_iw_pass( $issue );
	$n     = (int) $issue['n'];
	$split = $issue['split'];
	$rn    = (int) $issue['reasons']['nurseries'];
	$pn    = (int) $issue['practices']['reports'];
	$lead  = $split['Leadership and governance']['Urgent improvement'];

	$html = $pass ? '' : '<script>try{if(localStorage.getItem("ndInspectionWatch"))document.documentElement.classList.add("iw-returning")}catch(e){}</script>';

	$html .= '<main id="wp--skip-link--target" class="iw"><div class="iw-hero"><div class="iw-in">'
		. '<p class="iw-kick">' . esc_html( 'Inspection Watch · ' . wp_date( 'F Y', strtotime( $issue['issue'] . ' 12:00 UTC' ) ) ) . '</p>'
		. '<h1>' . ( $issue['national']['of'] ? 'Only <b>' . esc_html( $issue['national']['exceptional'] . ' of ' . number_format( $issue['national']['of'] ) ) . '</b> nurseries got an Exceptional grade. ' : '' ) . 'Here is what inspectors praise, and what they mark down.</h1>'
		. '<p class="iw-lede">' . esc_html( sprintf( 'Every month we read the latest Ofsted report cards for nurseries and count what comes up. This edition: %d inspections published %s.', $n, $issue['period'] ) ) . '</p>'
		. '<div class="iw-stats">'
		. '<div><b>' . nd_iw_pct( $issue['anyBad'], $n ) . '%</b><span>' . esc_html( sprintf( 'marked down in at least one area (%d of %d)', $issue['anyBad'], $n ) ) . '</span></div>'
		. '<div><b>' . nd_iw_pct( $issue['allStrong'], $n ) . '%</b><span>' . esc_html( sprintf( 'Strong or better in all six areas (%d)', $issue['allStrong'] ) ) . '</span></div>'
		. '<div><b>' . (int) $issue['notMet'] . '</b><span>did not meet safeguarding standards</span></div>'
		. '<div><b>' . (int) $lead . '</b><span>Urgent improvement in leadership and governance</span></div>'
		. '</div>' . ( $pass ? '' : '<a class="iw-go" href="#get-it">Get the full edition free</a>' ) . '</div></div>';

	if ( ! $pass && isset( $_GET['pass'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$html .= '<div class="iw-in"><p class="iw-old">That link was for an earlier edition. Enter your email below and we will send you this month’s.</p></div>';
	}

	// Grades by area: public, it is the hook.
	$bars = '';
	foreach ( ND_IW_AREAS as $area ) {
		$cells = '';
		foreach ( ND_IW_GRADES as $grade => $class ) {
			$c = (int) $split[ $area ][ $grade ];
			if ( $c ) {
				$cells .= '<i class="iw-' . $class . '" style="width:' . esc_attr( round( 100 * $c / $n, 2 ) ) . '%" title="' . esc_attr( $grade . ': ' . $c ) . '">' . ( $c >= 12 ? $c : '' ) . '</i>';
			}
		}
		$bars .= '<div class="iw-row"><p>' . esc_html( $area ) . '</p><div class="iw-bar">' . $cells . '</div></div>';
	}
	$key = '';
	foreach ( ND_IW_GRADES as $grade => $class ) {
		$key .= '<li><i class="iw-' . $class . '"></i>' . esc_html( $grade ) . '</li>';
	}

	$html .= '<div class="iw-body">'
		. '<section class="iw-part"><div class="iw-in"><h2>Grades in each area</h2><p class="iw-sub">' . esc_html( sprintf( '%d nursery inspections (full day care) published %s.', $n, $issue['period'] ) ) . '</p>' . $bars . '<ul class="iw-key">' . $key . '</ul>'
		. '<p class="iw-find">' . esc_html( sprintf( 'Only %d nurseries reached Strong in curriculum and teaching, against %d in inclusion.', $split['Curriculum and teaching']['Strong standard'], $split['Inclusion']['Strong standard'] ) )
		. ( $issue['national']['of'] ? ' ' . esc_html( sprintf( 'Across %s, Ofsted’s own figures show %d of %s nurseries with any Exceptional grade.', $issue['national']['span'], $issue['national']['exceptional'], number_format( $issue['national']['of'] ) ) ) : '' ) . '</p></div></section>';

	$html .= '<section class="iw-part"><div class="iw-in"><h2>Why nurseries were marked down</h2><p class="iw-sub">' . esc_html( sprintf( 'Every required action in the %d most recent reports with a Needs attention or Urgent improvement grade, %d actions in all, counted by how many nurseries were told to fix each thing. Quotes are Ofsted’s wording. No nursery is named.', $rn, $issue['reasons']['actions'] ) ) . '</p>'
		. nd_iw_section( $issue['reasons']['list'], ND_IW_FREE['reasons'], $pass, function ( $r ) use ( $rn, $pass ) {
			return nd_iw_reason( $r, $rn, $pass );
		} ) . '</div></section>';

	$html .= '<section class="iw-part"><div class="iw-in"><h2>Check this before your inspection</h2><p class="iw-sub">Drawn from those markdowns, most serious first. Print it and walk the building.</p>'
		. nd_iw_section( $issue['checks'], ND_IW_FREE['checks'], $pass, function ( $c ) use ( $rn ) {
			return nd_iw_check( $c, $rn );
		}, 'iw-check' ) . '</div></section>';

	$html .= '<section class="iw-part"><div class="iw-in"><h2>What the Strong and Exceptional nurseries did</h2><p class="iw-sub">' . esc_html( sprintf( 'Concrete practice inspectors credited in %d reports: the latest nurseries graded Strong in every area, and those with an Exceptional grade.', $pn ) ) . '</p>'
		. nd_iw_section( $issue['practices']['list'], ND_IW_FREE['practices'], $pass, function ( $p ) use ( $pn ) {
			return nd_iw_practice( $p, $pn );
		} ) . '</div></section>';

	$html .= '<section class="iw-part"><div class="iw-in"><h2>The nurseries graded Exceptional</h2><p class="iw-sub">Every nursery (full day care) with an Exceptional grade in any area since report cards began, newest first, with the report linked.</p>'
		. nd_iw_section( $issue['exceptional'], ND_IW_FREE['exceptional'], $pass, 'nd_iw_exceptional', 'iw-cols' ) . '</div></section>';

	if ( ! $pass ) {
		$behind = '';
		foreach ( array_slice( $issue['reasons']['list'], ND_IW_FREE['reasons'], 3 ) as $r ) {
			$behind .= nd_iw_reason( $r, $rn, true, true );
		}
		foreach ( array_slice( $issue['practices']['list'], ND_IW_FREE['practices'], 3 ) as $p ) {
			$behind .= nd_iw_practice( $p, $pn, true );
		}
		$html .= '<div class="iw-in">' . nd_iw_gate( $issue, $behind ) . '</div>';
	}

	$method = '';
	foreach ( $issue['method'] as $m ) {
		$method .= '<li>' . esc_html( $m ) . '</li>';
	}

	return $html . '<section class="iw-how"><div class="iw-in"><h2>How this is made</h2><ul>' . $method
		. '<li>Contains public sector information licensed under the <a href="https://www.nationalarchives.gov.uk/doc/open-government-licence/version/3/">Open Government Licence v3.0</a>. Grades are Ofsted’s; counts and summaries are ours. Not endorsed by Ofsted.</li></ul></div></section></div></main>';
}

// Drawn at render time, so the host's page cache never holds an opened edition.
add_filter( 'render_block_core/html', function ( $html ) {
	return false !== strpos( $html, 'nd-inspection-watch' ) && nd_iw_is_page() ? nd_iw_page() : $html;
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! nd_iw_is_page() ) {
		return;
	}
	$dir = get_stylesheet_directory();
	$uri = get_stylesheet_directory_uri();
	wp_enqueue_style( 'nd-inspection-watch', $uri . '/assets/css/inspection-watch.css', array(), (string) filemtime( $dir . '/assets/css/inspection-watch.css' ) );
	wp_enqueue_script( 'nd-inspection-watch', $uri . '/assets/js/inspection-watch.js', array(), (string) filemtime( $dir . '/assets/js/inspection-watch.js' ), true );
	wp_localize_script(
		'nd-inspection-watch',
		'ndInspectionWatch',
		array(
			'url'   => rest_url( 'nursery-daily/v1/inspection-watch/' ),
			'email' => cogent_brand( 'contact_email' ),
		)
	);
}, 20 );
