<?php
/**
 * Nursery Daily, child of cogent-base.
 *
 * Almost nothing belongs in here. The parent owns the layout, the templates,
 * the patterns and every calculator's arithmetic; this file exists to make the
 * editorial choices that are genuinely this title's.
 *
 * @package nursery-daily
 */

defined( 'ABSPATH' ) || exit;

/*
 * No cogent_tools filter at launch, deliberately. The parent's default is no
 * calculators and none of the existing ones is a nursery owner's question. The
 * brief's candidates (a cost-per-funded-hour calculator and a valuation range
 * calculator, docs/vertical-brief-nurseries.md section 8) are real builds: the
 * cost one needs ratio and wage inputs held as fields, not constants, per the
 * tools framework's rule on hardcoded numbers. Tools are shortcodes on pages,
 * so when they exist /tools/ and a page per calculator must be created too.
 */

/**
 * Who this title is, in its own words.
 *
 * newsletter_kicker is absent because the parent already builds
 * "Nursery Daily Weekly" from the site name, and from_email because it already
 * builds noreply@nurserydaily.com from the site's own domain.
 */
add_filter( 'cogent_brand', function ( $brand ) {
	$brand['audience'] = 'the owners, managers and investors who run early years settings as a business';

	$brand['newsletter_promise'] = 'Funding rates, deals and the numbers behind running a nursery, for the people who sign the lease and the payroll.';
	$brand['newsletter_band']    = 'The best of Nursery Daily in your inbox: funding rates, fees and occupancy, deals and valuations, and what the latest rules cost your setting. Free, weekly, no fluff.';

	// The homepage signup bar, between the ticker and the hero. Two short
	// strings rather than newsletter_band above: that one is a paragraph and
	// this bar is one line. The frequency stands in for a subscriber count,
	// so it has to match when this title actually sends.
	$brand['signup_band_title']   = 'Nursery news, straight to your inbox';
	$brand['signup_band_promise'] = 'Funding rates, fees and occupancy, deals and valuations. Free, every Thursday.';
	$brand['article_signup']     = 'One email a week: the business intelligence UK nursery owners and managers actually use.';

	$brand['contact_email'] = 'jb@nurserydaily.com';

	/*
	 * Set explicitly rather than left to the derived default, which would give
	 * the same string: an audience with EXACTLY this name must exist in
	 * Mailchimp before launch (docs/nursery-daily-launch.md, JB step 5), or
	 * signups queue locally with _sync = pending and fail visibly on
	 * Settings, Nursery Daily in wp-admin.
	 */
	$brand['mailchimp_audience'] = 'Nursery Daily';

	/*
	 * LinkedIn company page. Confirmed 23 Oct 2026 through LinkedIn's own
	 * organizations?q=vanityName lookup: organisation 146625204, whose listed website
	 * is this site. Never guess a handle; check it the same way.
	 */
	$brand['linkedin_url'] = 'https://www.linkedin.com/company/nursery-daily';

	$brand['sponsor_promise'] = 'Category sponsorships, newsletter slots and display packages. Talk to us about reaching the people who own and run UK nurseries, and the suppliers, lenders and advisers who serve them.';

	return $brand;
} );

/**
 * The byline for this title.
 *
 * The parent forces every post onto one identity so the content engine's own
 * account cannot reach the byline, the author archive or the schema. That
 * identity is named here, per title.
 *
 * PLACEHOLDER UNTIL JB NAMES THIS TITLE'S PERSON. The brief makes a named human
 * editor a launch requirement for this title (child-welfare adjacency means
 * search engines judge it on trust signals), and the seed leaves the Site
 * row's authorName null for the same reason. james-burke is the fleet's
 * existing real person, so it resolves rather than silently falling back to
 * the administrator. When a different person is named: create that WordPress
 * user first (author role, nicename checked with wp user list), change this
 * slug, deploy, then reassign posts. Playbook section 3 explains the order.
 *
 * The portrait is found by attachment slug, so the media library needs one
 * image whose slug matches. Without it the card falls back to initials.
 */
add_filter( 'cogent_author_slug', function () {
	return 'james-burke';
} );

/**
 * The homepage sections for this title, in home.html render order.
 *
 * The parent's plan only allocates articles to slugs on this list, and a
 * section the plan gave nothing to hides itself, so a missing or wrong list
 * renders the homepage with an empty middle while looking deliberate. Keep it
 * exactly in step with the section patterns home.html renders.
 */
add_filter( 'cogent_home_sections', function () {
	return array( 'news', 'funding-fees', 'deals-valuations', 'staffing-pay', 'compliance-ofsted', 'property-premises', 'operations-tech' );
} );

/**
 * GA4 measurement ID for the "Nursery Daily" property (554922517), in the
 * Cogent Titles account owned by cimeshot@gmail.com, created 18 Sep 2026.
 * Site Kit is installed but not connected, so this is the only tag on the
 * page; the parent stands aside automatically if Site Kit ever starts tagging.
 */
add_filter( 'cogent_ga4_id', function () {
	return 'G-DSE0ZK6F3X';
} );

/**
 * The structured collections this title publishes.
 *
 * FUNDING RATE TRACKER, the flagship (brief section 8). All 151 English local
 * authorities by the three entitlement rates, grouped by region, so an owner
 * can find their own council and sort the country. The directory type already
 * does everything the page needs: a real sortable table, one crawlable page
 * per council, money columns that sort as numbers, and a checked date per row
 * with the oldest shown on the index.
 *
 * Declaring it costs nothing and renders nothing until entries exist and a
 * page carries its shortcode. Loading the rows is the open item, and it needs
 * a decision before it runs: scripts/seed-directory.mjs states a data rule
 * that every value came out of an article this title published. These rows
 * would come from the DfE's published rate tables instead, with the gov.uk
 * source on every row. That is a better source, not a worse one, but it is a
 * change to a stated rule, so it is JB's call (docs/nursery-daily-launch.md).
 *
 * Rates are published exactly as the DfE publishes them, never averaged or
 * rounded, and a council with no published rate stays blank.
 */
add_filter( 'cogent_directories', function () {
	return array(
		'funding-rates' => array(
			'label'      => 'Early years funding rate tracker',
			'nav'        => 'Funding rates',
			'blurb'      => 'What every English council pays per funded hour in 2026-27, by age band, from the DfE\'s own tables.',
			'entity'     => 'local authority',
			'schema'     => '',
			'group'      => 'region',
			'columns'    => array(
				'region'        => array( 'label' => 'Region', 'type' => 'text' ),
				'rate_3_4'      => array( 'label' => '3 and 4-year-olds', 'type' => 'money' ),
				'rate_2'        => array( 'label' => '2-year-olds', 'type' => 'money' ),
				'rate_under_2'  => array( 'label' => 'Under 2s', 'type' => 'money' ),
				'year'          => array( 'label' => 'Year', 'type' => 'text', 'secondary' => true ),
			),
			'schema_map' => array(),
		),

		/*
		 * Events. The sector's shows and awards recur every year and are one of
		 * the few reasons a reader bookmarks a trade title. Months rather than
		 * dates, because that is what the sources state.
		 */
		'events' => cogent_events_collection(
			'Early years business events',
			'The shows, conferences and awards worth an owner\'s day out of the setting.'
		),
	);
} );

/* masthead-art */
/**
 * The drawn masthead and tab icon, September 2026. The artwork is built by
 * cogent-base-theme/scripts/brand and copied into assets/brand/ by its
 * install.mjs; edit the spec there and reinstall rather than editing these
 * files. Both values need cogent-base 1.21.0 or later.
 *
 * masthead_art puts the artwork in the mobile menu; parts/header.html and
 * parts/footer.html carry the same files for the page itself.
 */
add_filter(
	'cogent_brand',
	function ( $brand ) {
		$brand['masthead_art'] = get_stylesheet_directory_uri() . '/assets/brand/wordmark-reversed.svg';
		return $brand;
	},
	20
);

/**
 * The tab icon is this title's own artwork. The parent passes its generated
 * split mark as the fallback, which is returned if the file is ever missing so
 * the tab is never left blank.
 */
add_filter(
	'cogent_favicon_svg',
	function ( $fallback ) {
		$file = get_stylesheet_directory() . '/assets/brand/favicon.svg';
		return is_readable( $file ) ? (string) file_get_contents( $file ) : $fallback;
	}
);

/* newsletter-popup */
/**
 * The newsletter popup, switched on 23 September 2026.
 *
 * cogent-base ships it disabled so that deploying the parent for an unrelated
 * reason can never turn a fleet-wide interstitial on by surprise. Enabling it
 * is therefore a per-title decision, and this is where that decision lives.
 *
 * Thresholds are whatever cogent_popup_config() currently defaults to; they are
 * not restated here, because a comment that quotes the parent's numbers goes
 * stale the first time they are tuned and this one already did. Override a key
 * in this filter if THIS title wants something different from the fleet.
 */
add_filter(
	'cogent_popup',
	function ( $config ) {
		$config['enabled'] = true;

		return $config;
	},
	20
);

/* flair-script */
/**
 * The few lines of script behind this title's flair (see Flair in style.css),
 * chosen by JB on 5 Oct 2026. Homepage only: the lead story band it works on
 * exists nowhere else. Inline because it is a dozen lines and runs once.
 */
add_action(
	'wp_footer',
	function () {
		if ( ! is_front_page() && ! is_home() ) {
			return;
		}
		?>
<script>(function () {
	var a = document.querySelector('.hero-feature .wp-block-post-title a');
	if (!a || a.querySelector('.franchise-eyebrow')) return;
	var node = null;
	for (var i = a.childNodes.length - 1; i >= 0; i--) {
		if (a.childNodes[i].nodeType === 3 && a.childNodes[i].nodeValue.trim()) { node = a.childNodes[i]; break; }
	}
	if (!node) return;
	var t = node.nodeValue, start = -1, end = -1;
	var re = /[£$€]\d[\d,.]*(?:bn|m|k)?\b|\d[\d,.]*(?:%| per cent| million| billion)/gi, fig;
	while ((fig = re.exec(t))) {
		if (!/^(19|20)\d\d$/.test(fig[0])) { start = fig.index; end = start + fig[0].length; break; }
	}
	if (start < 0) {
		var c = t.indexOf(':');
		var after = c >= 0 ? t.slice(c + 1).trim() : '';
		if (after && after.split(/\s+/).length <= 6) { start = t.indexOf(after, c); end = start + after.length; }
	}
	if (start < 0) {
		var m = t.match(/(\S+\s+){0,2}\S+\s*$/);
		if (!m) return;
		start = m.index; end = t.trimEnd().length;
	}
	var span = document.createElement('span');
	span.className = 'flair-key';
	span.textContent = t.slice(start, end);
	var rest = document.createTextNode(t.slice(end));
	node.nodeValue = t.slice(0, start);
	node.parentNode.insertBefore(span, node.nextSibling);
	span.parentNode.insertBefore(rest, span.nextSibling);
})();
</script>
		<?php
	},
	30
);

/*
 * Inspection Watch, the monthly Ofsted report-card digest at /inspection-watch/
 * (JB, 18 Dec 2026). This title's own lead magnet, so it lives here rather
 * than in the parent.
 */
require_once __DIR__ . '/inc/inspection-watch.php';
