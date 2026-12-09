<?php
/**
 * Content migrations: one-off database fixes that ship with the theme and run once per site.
 * Each step is keyed in the pt_migrations option so a redeploy never repeats it.
 * Source: claude/261020-Blog-Migration-and-Redirects.md (blog migration check against the live site).
 */

function pt_migration_done( $key ) {
	return in_array( $key, (array) get_option( 'pt_migrations', [] ), true );
}
function pt_migration_mark( $key ) {
	$done   = (array) get_option( 'pt_migrations', [] );
	$done[] = $key;
	update_option( 'pt_migrations', array_values( array_unique( $done ) ), false );
}

/** 2026-10-20: blog slugs matched to the live site, titles fixed, Hello world removed, Cold Weather post added. */
function pt_migration_blog_2026_10_20() {
	if ( pt_migration_done( 'blog-2026-10-20' ) ) {
		return;
	}

	// 1. Delete the WordPress sample content.
	foreach ( [ [ 'hello-world', 'post' ], [ 'sample-page', 'page' ] ] as $s ) {
		$p = get_page_by_path( $s[0], OBJECT, $s[1] );
		if ( $p ) {
			wp_delete_post( $p->ID, true );
		}
	}

	// 2. Slugs that differed from the live site (only the /portfolio/ prefix changes at cutover).
	$slugs = [
		'hook-load-torque-verification-keep-your-top-drive-and-iron-roughneck-honest'           => 'hook-load-torque-verification',
		're-thinking-rig-hydraulics-for-trs-why-electric-hpus-are-replacing-diesel-units'       => 'rethinking-rig-hydraulics-for-trs-why-electric-hpus-are-replacing-diesel-units',
		'clearing-the-way-protorques-pipeline-maintenance-and-mowing-crews'                     => 'protorques-pipeline-maintenance-and-mowing-crews',
		'powering-reliability-protorques-electrical-capabilities-in-midstream-operations'       => 'electrical-capabilities-in-midstream-operations',
		'protorques-fleet-camera-systems-driving-safety-and-accountability'                     => 'protorque-fleet-camera-systems-driving-safety-and-accountability',
		'precision-through-training-catm-and-power-tong-competency'                             => 'precision-through-training',
		'enhancing-midstream-maintenance-through-digitalization-and-safety'                     => 'ptem-enhancing-midstream-maintenance-through-digitalization-and-safety',
		'why-competency-and-compliance-matter'                                                  => 'why-competency-and-compliance-matter-protorques-investment-in-workhub',
		'maximizing-efficiency-in-casing-runs-time-saving-thread-protector-solution'            => 'time-saving-thread-protector-solution',
		'drilling-down-to-excellence-protorques-competency-program'                             => 'drilling-down-to-excellence-protorque-competency-program',
		'protorque-celebrates-20-years-of-innovation-and-leadership-in-total-rig-solutions-trs' => 'protorque-celebrates-20-years',
	];
	foreach ( $slugs as $old => $new ) {
		$p = get_page_by_path( $old, OBJECT, 'post' );
		if ( $p ) {
			wp_update_post( [ 'ID' => $p->ID, 'post_name' => $new ] );
		}
	}

	// 3. Titles: restore the live title on Workhub; drop the spaced hyphen on the thread protector post.
	$titles = [
		'why-competency-and-compliance-matter-protorques-investment-in-workhub' => 'Why Competency and Compliance Matter: ProTorque’s Investment in Workhub',
		'time-saving-thread-protector-solution'                                 => 'Maximizing Efficiency in Casing Runs: Time-Saving Thread Protector Solution',
	];
	foreach ( $titles as $slug => $title ) {
		$p = get_page_by_path( $slug, OBJECT, 'post' );
		if ( $p ) {
			wp_update_post( [ 'ID' => $p->ID, 'post_title' => $title ] );
		}
	}

	// 4. Cold Weather post (live Oct 14, 2026; missing from the export). Copy: 261007-ProTorque_Cold_Weather_Blog_Final.
	if ( ! get_page_by_path( 'cold-weather-casing-running', OBJECT, 'post' ) ) {
		$author = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] );
		$news   = get_term_by( 'slug', 'news', 'category' );
		$id     = wp_insert_post( [
			'post_type'     => 'post',
			'post_status'   => 'publish',
			'post_name'     => 'cold-weather-casing-running',
			'post_title'    => 'Cold Weather Casing Running: Compound, Hydraulics, and the Crew',
			'post_date'     => '2026-10-14 09:00:00',
			'post_author'   => $author ? (int) $author[0] : 1,
			'post_excerpt'  => 'How cold weather affects casing running: thread compound, tong and CRT hydraulics, and the crew practices that keep make-up on target below freezing.',
			'post_content'  => pt_cold_weather_post_content(),
			'post_category' => $news ? [ (int) $news->term_id ] : [],
			'meta_input'    => [
				'_pt_seo_title'        => 'Cold Weather Casing Running: Compound and Hydraulics',
				'_pt_meta_description' => 'How cold weather affects casing running: thread compound, tong and CRT hydraulics, and the crew practices that keep make-up on target below freezing.',
			],
		] );
		if ( $id && ! is_wp_error( $id ) && function_exists( 'pt_seed_news_media' ) ) {
			delete_option( 'pt_news_media_complete' );
			pt_seed_news_media();
		}
	}

	flush_rewrite_rules();
	pt_migration_mark( 'blog-2026-10-20' );
}

function pt_cold_weather_post_content() {
	$h = function ( $t ) { return "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">$t</h3>\n<!-- /wp:heading -->\n\n"; };
	$p = function ( $t ) { return "<!-- wp:paragraph -->\n<p>$t</p>\n<!-- /wp:paragraph -->\n\n"; };
	return
		$p( 'Cold changes the physics on a casing job before it changes anything else. Hydraulic fluid thickens, thread compound stiffens, and a crew&rsquo;s working window shortens. None of that changes what a good connection looks like on the torque-turn graph. It changes what it takes to get there.' ) .
		$h( 'Thread compound behaves differently' ) .
		$p( 'Compound rated for warm conditions goes stiff in the cold and stops spreading evenly across the threads. API 5A3 requires thread compound to stay brushable in cold weather, and not every compound on the truck meets it. Uneven compound shows up as make-up torque out of window and, on shouldered connections, shoulders landing off target. The fix is a compound rated for the temperature on location, stored warm until it is applied, and applied the same way on every joint. Consistency matters more in January than in July because the margin for error is smaller.' ) .
		$h( 'Hydraulics and seals need a warm-up plan' ) .
		$p( 'Tongs, power units, and bucking equipment run on hydraulic fluid that thickens as the temperature falls. Cold fluid means slow response, higher pressure spikes, and seals under stress. Elastomer seals stiffen in the cold too, on the tongs, on the power unit, and on every tool that depends on them, which is one more reason the warm-up happens before the first connection. Equipment gets warmed before the first make-up, not during it, and the warm-up is part of the job plan rather than something the crew improvises when the first connection feels wrong.' ) .
		$h( 'The torque reading does not move with the cold' ) .
		$p( 'Hydraulic load cells lose accuracy as the temperature changes. ProTorque runs electronic load cells on its torque systems, which do not carry that error, and verifies them on a set schedule in its facilities rather than waiting for a cold job to show a problem. The graph reflects what happened to the threads, not what the weather did to the sensor.' ) .
		$h( 'Ice and snow on threads are an inspection problem' ) .
		$p( 'Moisture that freezes on a pin or box before make-up becomes debris under compound. Thread protectors stay on until the joint is picked up, threads are inspected and cleaned at the point of make-up, and anything that came off the truck with ice in the threads gets cleaned before it goes in the string. This is where <a href="/tubular-running-services/tubular-thread-cleaning-and-inspection/">tubular thread cleaning and inspection</a> earns its place on a winter program.' ) .
		$h( 'The crew is the first system that degrades' ) .
		$p( 'Cold shortens attention spans and fine motor control long before it stops work. Warm-up rotations, daylight planning, and a pre-job meeting that names who is watching for what keep the crew ahead of the conditions instead of reacting to them. A rushed connection in the cold is the one that gets pulled.' ) .
		$h( 'What doesn&rsquo;t change' ) .
		$p( 'Every connection still gets a torque-turn graph. Every graph still goes in the well file. The standard for a good make-up is the same at any temperature. Cold weather readiness is about protecting that standard when the conditions are working against it.' ) .
		$p( 'Planning a winter casing program? ProTorque crews run cold weather programs every season with the same documentation on every connection. <a href="/contact-us/">Contact us</a> at the planning stage.' );
}

/* Run once on the next request that has the database available; admin or front end. */
add_action( 'init', function () {
	if ( wp_installing() || pt_migration_done( 'blog-2026-10-20' ) ) {
		return;
	}
	pt_migration_blog_2026_10_20();
}, 20 );

/**
 * 2026-12-01: two posts published on the live site after the export, copied as published there (Shane).
 * Workovers (live Dec 1) and Planning a Midstream Turnaround (live Nov 10). Featured images in assets/media/news.
 */
function pt_migration_blog_2026_12_01() {
	if ( pt_migration_done( 'blog-2026-12-01' ) ) {
		return;
	}
	$h = function ( $t ) { return "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">$t</h3>\n<!-- /wp:heading -->\n\n"; };
	$p = function ( $t ) { return "<!-- wp:paragraph -->\n<p>$t</p>\n<!-- /wp:paragraph -->\n\n"; };

	$posts = [
		[
			'slug'  => 'workovers-verifying-tubing-make-up',
			'title' => 'Workovers: Verifying Tubing Make-Up When the String Goes Back In',
			'date'  => '2026-12-01 15:08:40',
			'seo'   => 'Workover Tubing Make-Up: Why Verification Matters',
			'desc'  => 'Used tubing, mixed connections and pressure to get back on production. Why tubing make-up on a workover needs inspection, the right torque, and a record of every connection.',
			'body'  =>
				$p( 'A workover puts used pipe back to work. The tubing string that comes out of the well rarely goes back in the same way: some joints are replaced, couplings are changed, and completion equipment is added or swapped. Every one of those changes is a connection that has to hold pressure for years, made up on a service rig with the well waiting to come back on.' ) .
				$h( 'Pulled tubing has a history' ) .
				$p( 'Tubing that has been in a well has been made up and broken out before, sometimes several times. It has seen corrosion, pressure cycles, and in rod-pumped wells, wear on the inside wall. Some of it is fit to run again and some is not.' ) .
				$p( 'Sorting that out happens before the run. Threads are cleaned and inspected, so damage is found on the rack. Each joint is <a href="/vacuum-drifting-a-safer-quieter-way-to-confirm-casing-id-before-running/">drifted</a> to confirm the inside diameter is clear. Some operators add a full-body inspection, and sometimes ultrasonic testing, before a re-run. A joint that fails is laid out before it reaches the floor. In many cases cost decides it, and the entire string is replaced.' ) .
				$h( 'One string, more than one specification' ) .
				$p( 'A workover string is often mixed. Used joints sit beside new ones, and packers, nipples and crossovers bring their own connections. Standard API tubing is made up to a torque and position. Premium connections are made up to a shoulder or, for wedge-style connections, to a specific final torque with a clean make-up graph and no anomalies along the way. The same crew can see more than one type on the same run, each with its own torque values and acceptance parameters.' ) .
				$p( 'Getting that right depends on knowing which specification applies to the connection in the tongs, and confirming that the make-up parameters are met.' ) .
				$h( 'A record for every connection' ) .
				$p( '<a href="/catm-why-every-connection-should-be-made-up-under-analysis/">Computer analyzed torque monitoring</a> graphs each make-up against its specification. A cross-thread, a galled thread or a low-torque connection shows on the graph as it happens, while the joint can still be backed out and replaced. When the run is complete, there is a record of what went in the well and how each connection was made up.' ) .
				$p( 'That record matters if the well later leaks. Downhole logs are compared with the graph for each connection to determine whether a connection failed, and why.' ) .
				$h( 'What a second trip costs' ) .
				$p( 'A tubing leak after a workover means the service rig comes back, the string is pulled again, and the well is down for a second time. Inspection and verified make-up are a small part of the workover cost. A repeat job is not.' ) .
				$p( 'ProTorque provides thread cleaning, inspection, vacuum drifting, and computer analyzed torque monitoring for tubing runs. If you have workovers planned, <a href="/contact-us/">get in touch</a> and we will walk through the string with you.' ),
		],
		[
			'slug'  => 'planning-a-midstream-turnaround',
			'title' => 'Planning a Midstream Turnaround: How Scope Discipline Protects Your Schedule',
			'date'  => '2026-11-10 15:20:58',
			'seo'   => 'Planning a Midstream Turnaround: Scope and Schedule',
			'desc'  => 'How scope discipline, sequencing and planning keep a midstream turnaround on schedule and bring the facility back online on time.',
			'body'  =>
				$p( 'A turnaround is the most schedule-sensitive work a midstream facility does. The facility comes offline, a compressed window opens, and a year of deferred maintenance and capital work has to be executed before it comes back. Every hour counts, and the schedule is set long before the first crew arrives.' ) .
				$h( 'Overruns come from scope, not effort' ) .
				$p( 'When a turnaround runs long, the cause is rarely that the crews worked too slowly. It is that the scope was not locked, the sequencing was not planned, or work was discovered mid-outage that should have been identified ahead of time. Scope creep is the enemy of the schedule, and it is defeated before the facility goes down, not during.' ) .
				$h( 'Planning is the work' ) .
				$p( 'The planning phase decides the outcome. What is in scope, what is explicitly out, the order operations run in, where crews hand off, what materials and equipment stage in advance, and what contingency exists if something is found behind a flange. A turnaround that is well planned executes almost quietly. A poorly planned one improvises, and improvisation costs days.' ) .
				$h( 'Sequencing and disruption' ) .
				$p( 'Minimal operational disruption is a function of sequencing. The right order of work keeps crews from waiting on each other, keeps the critical path clear, and keeps the facility&rsquo;s return-to-service date intact. When multiple disciplines are working in a compressed window, sequencing is what separates coordinated execution from a traffic jam.' ) .
				$h( 'Execution that brings it back on time' ) .
				$p( 'ProTorque Midstream supports turnarounds and outages from planning through execution. Our crews plan the scope, sequence the work, and execute to bring the facility back online on schedule. The objective is the one every operator shares: the facility comes back when it was supposed to, with the work done right, and the next run is cleaner because this one was planned.' ),
		],
	];

	$author = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] );
	$news   = get_term_by( 'slug', 'news', 'category' );
	$added  = false;
	foreach ( $posts as $post ) {
		if ( get_page_by_path( $post['slug'], OBJECT, 'post' ) ) {
			continue;
		}
		$id = wp_insert_post( [
			'post_type'     => 'post',
			'post_status'   => 'publish',
			'post_name'     => $post['slug'],
			'post_title'    => $post['title'],
			'post_date'     => $post['date'],
			'post_author'   => $author ? (int) $author[0] : 1,
			'post_excerpt'  => $post['desc'],
			'post_content'  => $post['body'],
			'post_category' => $news ? [ (int) $news->term_id ] : [],
			'meta_input'    => [
				'_pt_seo_title'        => $post['seo'],
				'_pt_meta_description' => $post['desc'],
			],
		] );
		$added = $added || ( $id && ! is_wp_error( $id ) );
	}
	if ( $added && function_exists( 'pt_seed_news_media' ) ) {
		delete_option( 'pt_news_media_complete' );
		pt_seed_news_media();
	}
	pt_migration_mark( 'blog-2026-12-01' );
}
add_action( 'init', 'pt_migration_blog_2026_12_01', 24 );

/** 2026-12-01: Field Fabrication Done to Standard (live Oct 27), also missing from the export. Copied as published on the live site. */
function pt_migration_blog_field_fabrication() {
	if ( pt_migration_done( 'blog-field-fabrication' ) ) {
		return;
	}
	$h = function ( $t ) { return "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">$t</h3>\n<!-- /wp:heading -->\n\n"; };
	$p = function ( $t ) { return "<!-- wp:paragraph -->\n<p>$t</p>\n<!-- /wp:paragraph -->\n\n"; };
	$slug = 'field-fabrication-done-to-standard';
	$desc = 'Field fabrication done to a certified welding standard, on site, with documentation operators can audit. How ProTorque Midstream reduces rework in midstream construction.';
	if ( ! get_page_by_path( $slug, OBJECT, 'post' ) ) {
		$author = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] );
		$news   = get_term_by( 'slug', 'news', 'category' );
		$id     = wp_insert_post( [
			'post_type'     => 'post',
			'post_status'   => 'publish',
			'post_name'     => $slug,
			'post_title'    => 'Field Fabrication Done to Standard: Reducing Rework in Midstream Construction',
			'post_date'     => '2026-10-27 15:28:17',
			'post_author'   => $author ? (int) $author[0] : 1,
			'post_excerpt'  => $desc,
			'post_content'  =>
				$p( 'On a midstream construction site, fabrication is where quality and schedule meet. Structural steel, pipe supports, skids, and equipment mounts all have to be built and set in place, and how that fabrication is done decides whether the project moves forward cleanly or stops to redo work that did not hold up.' ) .
				$h( 'The shop comes to the site' ) .
				$p( 'Field fabrication brings shop capability to the job site. Instead of fabricating components elsewhere and shipping them in, crews build and install on location. That removes a common failure point in construction: components fabricated off-site that arrive and do not fit the as-built conditions, sending the project back to the shop and the schedule into delay.' ) .
				$p( 'Fabricating in the field means the work is built to the conditions that actually exist, not to a drawing that may have drifted from reality. It keeps the project moving and keeps fit-up problems from becoming schedule problems.' ) .
				$h( 'Done to a certified standard' ) .
				$p( 'The risk people associate with field fabrication is quality, and that risk is real when the work is not held to standard. ProTorque Midstream crews fabricate and weld in the field to a certified welding standard, documented to a level operators can audit. The standard does not drop because the work moved out of the shop.' ) .
				$p( 'Documentation matters as much as the weld. Operators need records they can verify, now and years later when integrity is reassessed. Fabrication done to standard and documented properly is fabrication that does not come back as a question.' ) .
				$h( 'Quality you can verify, rework you avoid' ) .
				$p( 'Rework is one of the quietest cost drivers in construction. A weld that fails inspection, a support that does not hold, a skid that has to be re-set all cost time and money that never appeared in the plan. Fabrication done right the first time, to a certified standard, in the field where it fits, is how that cost stays out of the project. Quality you can verify, rework you avoid.' ),
			'post_category' => $news ? [ (int) $news->term_id ] : [],
			'meta_input'    => [
				'_pt_seo_title'        => 'Field Fabrication to Standard in Midstream Construction',
				'_pt_meta_description' => $desc,
			],
		] );
		if ( $id && ! is_wp_error( $id ) && function_exists( 'pt_seed_news_media' ) ) {
			delete_option( 'pt_news_media_complete' );
			pt_seed_news_media();
		}
	}
	pt_migration_mark( 'blog-field-fabrication' );
}
add_action( 'init', 'pt_migration_blog_field_fabrication', 25 );

/** 2026-12-07 (launch): Privacy Policy page, copied as published on the live site (footer links to it). */
function pt_migration_privacy_policy() {
	if ( pt_migration_done( 'privacy-policy' ) ) {
		return;
	}
	$h = function ( $t ) { return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$t</h2>\n<!-- /wp:heading -->\n\n"; };
	$p = function ( $t ) { return "<!-- wp:paragraph -->\n<p>$t</p>\n<!-- /wp:paragraph -->\n\n"; };
	$page = get_page_by_path( 'privacy-policy', OBJECT, 'page' );
	$content =
				$h( 'Section 1: What Do We Do With Your Information?' ) .
				$p( 'When you purchase something from our store, as part of the buying and selling process, we collect the personal information you give us such as your name, address and email address.' ) .
				$p( 'When you browse our store and website, we also automatically receive your computer’s internet protocol (IP) address in order to provide us with information that helps us learn about your browser and operating system.' ) .
				$p( 'Email marketing (if applicable): With your permission, we may send you emails about our store, new products and other updates through MailChimp.' ) .
				$h( 'Section 2: Consent' ) .
				$p( 'How do you get my consent?' ) .
				$p( 'When you provide us with personal information to complete a transaction, verify your credit card, place an order, arrange for a delivery or return a purchase, we imply that you consent to our collecting it and using it for that specific reason only.' ) .
				$p( 'If we ask for your personal information for a secondary reason, like marketing, we will either ask you directly for your expressed consent, or provide you with an opportunity to say no.' ) .
				$p( 'How do I withdraw my consent?' ) .
				$p( 'If after you opt-in, you change your mind, you may withdraw your consent for us to contact you, for the continued collection, use or disclosure of your information, at anytime, by contacting us at hello@wearetribu.com.' ) .
				$h( 'Section 3: Disclosure' ) .
				$p( 'We may disclose your personal information if we are required by law to do so or if you violate our Terms of Service.' ) .
				$h( 'Section 5: Third-Party Services' ) .
				$p( 'In general, the third-party providers used by us will only collect, use and disclose your information to the extent necessary to allow them to perform the services they provide to us.' ) .
				$p( 'However, certain third-party service providers, such as payment gateways and other payment transaction processors, have their own privacy policies in respect to the information we are required to provide to them for your purchase-related transactions.' ) .
				$p( 'For these providers, we recommend that you read their privacy policies so you can understand the manner in which your personal information will be handled by these providers.' ) .
				$p( 'In particular, remember that certain providers may be located in or have facilities that are located in a different jurisdiction than either you or us. So if you elect to proceed with a transaction that involves the services of a third-party service provider, then your information may become subject to the laws of the jurisdiction(s) in which that service provider or its facilities are located.' ) .
				$p( 'As an example, if you are located in Canada and your transaction is processed by a payment gateway located in the United States, then your personal information used in completing that transaction may be subject to disclosure under United States legislation, including the Patriot Act.' ) .
				$p( 'Once you leave our store’s website or are redirected to a third-party website or application, you are no longer governed by this Privacy Policy or our website’s Terms of Service.' ) .
				$p( 'Links' ) .
				$p( 'When you click on links on our store, they may direct you away from our site. We are not responsible for the privacy practices of other sites and encourage you to read their privacy statements.' ) .
				$h( 'Section 6: Security' ) .
				$p( 'To protect your personal information, we take reasonable precautions and follow industry best practices to make sure it is not inappropriately lost, misused, accessed, disclosed, altered or destroyed.' ) .
				$p( 'If you provide us with your credit card information, the information is encrypted using secure socket layer technology (SSL) and stored with a AES-256 encryption. Although no method of transmission over the Internet or electronic storage is 100% secure, we follow requirements and implement additional generally accepted industry standards.' ) .
				$h( 'Section 7: Age of Consent' ) .
				$p( 'By using this site, you represent that you are at least the age of majority in your state or province of residence, or that you are the age of majority in your state or province of residence and you have given us your consent to allow any of your minor dependents to use this site.' ) .
				$h( 'Section 8: Changes to This Privacy Policy' ) .
				$p( 'We reserve the right to modify this privacy policy at any time, so please review it frequently. Changes and clarifications will take effect immediately upon their posting on the website. If we make material changes to this policy, we will notify you here that it has been updated, so that you are aware of what information we collect, how we use it, and under what circumstances, if any, we use and/or disclose it.' ) .
				$p( 'If our store is acquired or merged with another company, your information may be transferred to the new owners so that we may continue to sell products to you.' ) .
				$h( 'Questions and Contact Information' ) .
				$p( 'If you would like to: access, correct, amend or delete any personal information we have about you, register a complaint, or simply want more information contact our Privacy Compliance Officer at hello@wearetribu.com' );
	$args = [
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_name'    => 'privacy-policy',
		'post_title'   => 'Privacy Policy',
		'post_content' => $content,
		'meta_input'   => [
			'_pt_seo_title'        => 'Privacy Policy | ProTorque',
			'_pt_meta_description' => 'How ProTorque collects, uses and protects the personal information you share through this website.',
		],
	];
	if ( $page ) {
		$args['ID'] = $page->ID;
		$id         = wp_update_post( $args );
	} else {
		$id = wp_insert_post( $args );
	}
	if ( $id && ! is_wp_error( $id ) ) {
		update_option( 'wp_page_for_privacy_policy', (int) $id );
	}
	pt_migration_mark( 'privacy-policy' );
}
add_action( 'init', 'pt_migration_privacy_policy', 26 );

/**
 * 2026-12-07 (launch, careers briefing): the four open postings, all under ProTorque Energy Canada.
 * Power Tong Tech and CATM Tech are Kim's year-round postings; Thread Cop and Oilfield Services Dispatcher mirror Indeed
 * and link to it as a second way to apply. Floorhand/Roughneck and Swamper are removed if present.
 */
function pt_migration_jobs_launch() {
	if ( pt_migration_done( 'jobs-launch-2026-12-07' ) ) {
		return;
	}
	foreach ( [ 'Floorhand/Roughneck', 'Floorhand', 'Roughneck', 'Swamper' ] as $gone ) {
		foreach ( get_posts( [ 'post_type' => 'pt_job', 'post_status' => 'any', 'title' => $gone, 'numberposts' => -1, 'fields' => 'ids' ] ) as $id ) {
			wp_delete_post( $id, true );
		}
	}
	$h  = function ( $t ) { return "<h4>$t</h4>\n"; };
	$p  = function ( $t ) { return "<p>$t</p>\n"; };
	$ul = function ( array $items ) { return '<ul><li>' . implode( "</li>\n<li>", $items ) . "</li></ul>\n"; };
	$jobs = [
		[
			'title' => 'Power Tong Tech', 'slug' => 'power-tong-tech', 'city' => 'Red Deer or Grande Prairie', 'pay' => 'CA$120,000 to CA$150,000 a year', 'discipline' => 'Tubular Running Services', 'indeed' => '', 'order' => 4,
			'content' =>
				$p( 'The Power Tong Tech is responsible for operating and maintaining power tongs used in drilling and completion operations. This role involves ensuring the safe and efficient handling of tubular goods, making connections, and performing various tasks related to well servicing.' ) .
				$h( 'Key Responsibilities' ) . $ul( [
					'Operate power tongs to make and break connections.',
					'Ensure all equipment is properly maintained and in safe working order.',
					'Collaborate with the drilling crew to plan and execute operations.',
					'Conduct pre-operation inspections and report any issues or maintenance needs.',
					'Adhere to safety protocols and industry regulations to minimize risks.',
					'Assist in training and mentoring junior operators and crew members.',
					'Maintain accurate records of operations and equipment usage.',
					'Respond promptly to emergencies or equipment malfunctions.',
				] ) .
				$h( 'Qualifications' ) . $ul( [
					'Previous experience as a Power Tong Operator or in a related field.',
					'Strong mechanical aptitude and troubleshooting skills.',
					'Knowledge of drilling and completion processes.',
					'Ability to work in a physically demanding environment and on a flexible schedule.',
					'Excellent communication and teamwork skills.',
				] ) .
				$h( 'Working Conditions' ) . $ul( [
					'Work is typically performed in outdoor environments, often in remote locations.',
					'May require extended hours, including nights and weekends, depending on project needs.',
					'Must be able to lift heavy objects and work at heights.',
				] ) .
				$h( 'Pay and Benefits' ) . $p( 'CA$120,000 to CA$150,000 a year. Full-time, in person. Dental care, extended health care and vision care.' ),
		],
		[
			'title' => 'CATM Tech', 'slug' => 'catm-tech', 'city' => 'Red Deer or Grande Prairie', 'pay' => 'CA$100,000 to CA$150,000 a year', 'discipline' => 'Tubular Running Services', 'indeed' => '', 'order' => 3,
			'content' =>
				$p( 'As a Computer Analyzed Torque Monitoring (CATM) Technician for ProTorque Energy Canada, you reliably and accurately monitor and control tubular connection make-up using the WinCatt, MTT or WeCatt torque turn management system.' ) .
				$h( 'Essential Duties and Responsibilities' ) . $ul( [
					'Adhere to all company policies and safety practices.',
					'Abide by all site-specific safety practices, rules and orientations.',
					'Be ready to produce all valid and mandatory safety certificates upon request.',
					'Practise good housekeeping in all work and shop locations.',
					'Properly maintain and keep clean all equipment, property and vehicles.',
					'Obey all traffic laws and always drive responsibly.',
					'Demonstrate punctuality by arriving on time and fit for duty.',
					'Perform monthly load cell calibrations.',
					'Ensure all equipment is in good working order and that consumables are fully stocked.',
					'Know how your equipment works and how to maintain it properly.',
					'Strong knowledge of all connection running procedures, torque tables and API standards.',
					'Know how to use the WinCatt torque turn management system and be able to correctly complete a job from start to finish.',
					'Work together with tong hands and other service companies to provide the best service possible.',
					'Communicate with consultants to gather information so the job runs as smoothly and efficiently as possible.',
					'Provide expert knowledge of tubular running services to all ProTorque customers.',
					'Build and maintain good customer relations.',
				] ) .
				$h( 'Required Qualifications' ) . $ul( [
					'Valid Alberta driver’s licence with a ProTorque approved driver abstract.',
					'High school diploma or equivalent.',
					'Must possess and maintain valid H2S, First Aid, CSO, WHMIS and TDG safety certificates.',
					'Previous work experience in the oil and gas industry is an asset.',
					'Basic computer skills are an asset.',
					'Excellent organizational and time management skills.',
					'Exceptional written, verbal and interpersonal communication skills.',
					'Ability to handle multiple priorities in a fast-paced environment.',
					'Ability to handle monotonous work for long periods of time.',
					'Superior work ethic and an ability to perform in a leadership role.',
				] ) .
				$h( 'Pay and Benefits' ) . $p( 'CA$100,000 to CA$150,000 a year. Full-time, in person. Dental care, extended health care and vision care.' ),
		],
		[
			'title' => 'Thread Cop', 'slug' => 'thread-cop', 'city' => 'Grande Prairie', 'pay' => '$70,000 to $100,000 a year', 'discipline' => 'Tubular Running Services', 'indeed' => 'https://ca.indeed.com/viewjob?jk=cfa8f7d43bd215b2', 'order' => 2,
			'content' =>
				$p( 'The Thread Cop is responsible for inspecting, cleaning, protecting, and managing the integrity of threaded pipe connections used in oilfield operations. This role plays a key part in maintaining safety, quality, and efficiency by ensuring all tubular components meet company and client specifications before use or transport. The ideal candidate is detail-oriented, safety-conscious, and familiar with oilfield service environments.' ) .
				$h( 'Key Responsibilities' ) . $ul( [
					'Inspect and verify the condition of pipe threads (both internal and external) for damage, corrosion, or debris.',
					'Clean, re-dope, and cap or plug threads using approved materials and procedures.',
					'Apply and remove thread protectors as required for storage, handling, or transport.',
					'Identify and tag defective pipe or equipment, reporting non-conformities to the Shop Foreman or Quality Control.',
					'Maintain accurate records of inspection and cleaning activities.',
					'Operate tools and equipment safely, including thread cleaners, pressure washers, and material-handling devices.',
					'Follow all company safety policies, procedures, and hazard identification processes.',
					'Assist with yard organization, loadouts, and general maintenance of work areas.',
					'Communicate effectively with the operations and logistics teams to ensure workflow efficiency.',
				] ) .
				$h( 'Qualifications and Skills' ) . $ul( [
					'Previous experience in a thread cleaning or pipe inspection role is an asset.',
					'Knowledge of API thread types and oilfield tubulars preferred.',
					'Ability to safely handle heavy materials and operate in industrial environments.',
					'Strong attention to detail and quality assurance mindset.',
					'Good communication and teamwork skills.',
					'Physically fit and able to work outdoors in various weather conditions.',
					'Valid Class 5 driver’s licence with clean abstract (Class 1 or 3 an asset).',
					'Must be willing to comply with company drug and alcohol policy and pre-employment testing.',
				] ) .
				$h( 'Pay and Benefits' ) . $p( '$70,000 to $100,000 a year. Full-time, in person. Dental care, extended health care and vision care.' ),
		],
		[
			'title' => 'Oilfield Services Dispatcher', 'slug' => 'oilfield-services-dispatcher', 'city' => 'Bonnyville', 'pay' => '$70,000 to $100,000 a year', 'discipline' => 'Operations', 'indeed' => 'https://ca.indeed.com/viewjob?jk=ffe63b95fc56f11b', 'order' => 1,
			'content' =>
				$p( 'ProTorque Energy Canada is seeking an experienced Dispatcher to coordinate field operations and ensure timely delivery of services in a fast-paced oilfield environment.' ) .
				$h( 'Key Responsibilities' ) . $ul( [
					'Schedule and dispatch crews, equipment, and trucks for field operations.',
					'Monitor job progress and adjust dispatch as needed to meet operational demands.',
					'Maintain accurate records of job assignments, crew hours, and equipment movement.',
					'Communicate effectively with clients, supervisors, and field personnel.',
					'Respond promptly to changes, delays, or emergencies in the field.',
					'Ensure compliance with safety protocols and company policies.',
					'Update and track jobs in dispatching and reporting software (for example, Computer Hands and Workhub).',
					'Support logistics, inventory tracking, and coordination of third-party services when necessary.',
				] ) .
				$h( 'Qualifications' ) . $ul( [
					'Minimum 2 years of dispatching experience in oilfield or industrial services.',
					'Strong knowledge of oilfield equipment, terminology, and field operations.',
					'Excellent communication, organizational, and multitasking skills.',
					'Ability to work under pressure and adapt to rapidly changing priorities.',
					'Proficient with dispatch software, Microsoft Office Suite, and digital reporting tools.',
					'Strong problem-solving skills and attention to detail.',
					'Availability for on-call rotations, evenings, or weekends as required.',
				] ) .
				$h( 'What We Offer' ) . $ul( [
					'Competitive wage and benefits package.',
					'Opportunities for career advancement.',
					'A supportive and safety-focused work environment.',
					'Training and ongoing development.',
				] ) .
				$h( 'Pay and Benefits' ) . $p( '$70,000 to $100,000 a year. Full-time, in person, with evenings, weekends and on-call as needed. Dental care, extended health care, vision care and paid time off.' ),
		],
	];
	foreach ( $jobs as $j ) {
		$existing = get_page_by_path( $j['slug'], OBJECT, 'pt_job' );
		$args = [
			'post_type'    => 'pt_job',
			'post_status'  => 'publish',
			'post_title'   => $j['title'],
			'post_name'    => $j['slug'],
			'post_content' => $j['content'],
			'menu_order'   => $j['order'],
			'post_date'    => gmdate( 'Y-m-d H:i:s', strtotime( '2026-12-07 08:00:00' ) + $j['order'] * 60 ),
		];
		if ( $existing ) { $args['ID'] = $existing->ID; }
		$id = $existing ? wp_update_post( $args ) : wp_insert_post( $args );
		if ( ! $id || is_wp_error( $id ) ) { continue; }
		foreach ( [ 'country' => 'Canada', 'region' => 'AB', 'city' => $j['city'], 'discipline' => $j['discipline'], 'employment_type' => 'Full-time', 'pay' => $j['pay'], 'indeed_url' => $j['indeed'] ] as $k => $v ) {
			update_post_meta( $id, '_pt_job_' . $k, $v );
		}
	}
	pt_migration_mark( 'jobs-launch-2026-12-07' );
}
add_action( 'init', 'pt_migration_jobs_launch', 28 );

/** 2026-12-07 (launch): the Privacy Policy page took /privacy-policy-2/ because WordPress's default draft held the slug. Free it and move the page. */
add_action( 'init', function () {
	if ( wp_installing() || pt_migration_done( 'privacy-slug' ) ) {
		return;
	}
	$live = get_option( 'wp_page_for_privacy_policy' ) ? get_post( (int) get_option( 'wp_page_for_privacy_policy' ) ) : null;
	if ( $live && $live->post_name !== 'privacy-policy' ) {
		foreach ( get_posts( [ 'post_type' => 'page', 'name' => 'privacy-policy', 'post_status' => [ 'draft', 'pending', 'private', 'trash', 'auto-draft', 'publish' ], 'numberposts' => -1 ] ) as $other ) {
			if ( (int) $other->ID !== (int) $live->ID ) {
				wp_update_post( [ 'ID' => $other->ID, 'post_name' => 'privacy-policy-old-draft' ] );
			}
		}
		wp_update_post( [ 'ID' => $live->ID, 'post_name' => 'privacy-policy' ] );
	}
	pt_migration_mark( 'privacy-slug' );
}, 29 );

/** 2026-12-07 (Shane): contact form routes by country. Canada PTCT.Sales, USA PTE.Sales, Colombia PTESAS.Sales. */
add_action( 'init', function () {
	if ( wp_installing() || pt_migration_done( 'contact-country-routing' ) || ! class_exists( 'WPCF7_ContactForm' ) ) {
		return;
	}
	$ids = get_posts( [ 'post_type' => 'wpcf7_contact_form', 'title' => 'Main Contact Form', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ] );
	$cf  = $ids ? WPCF7_ContactForm::get_instance( $ids[0] ) : null;
	if ( ! $cf ) {
		return;
	}
	$props = $cf->get_properties();
	if ( strpos( $props['form'], 'your-country' ) === false ) {
		$field = '<label class="wide">Country* [select* your-country first_as_label "Select" "Canada|PTCT.Sales@ptenergy.com" "USA|PTE.Sales@ptenergy.com" "Colombia|PTESAS.Sales@ptenergy.com"]</label>';
		$props['form'] = preg_replace( '#(<label[^>]*>Phone[^<]*</label>)#', "$1\n" . $field, $props['form'], 1, $n );
		if ( ! $n ) {
			$props['form'] = preg_replace( '#(<label class="wide">Email)#', $field . "\n$1", $props['form'], 1 );
		}
	}
	$props['mail']['recipient'] = '[your-country]';
	if ( strpos( $props['mail']['body'], 'your-country' ) === false ) {
		$props['mail']['body'] = preg_replace( '#(Company: \[your-company\])#', "$1\nCountry: [_raw_your-country]", $props['mail']['body'], 1 );
	}
	$cf->set_properties( $props );
	$cf->save();
	pt_migration_mark( 'contact-country-routing' );
}, 30 );

/** 2026-12-07 (Kim, for Landon): no pay amounts on job postings. Removes the pay field and the amounts from the posting text. */
add_action( 'init', function () {
	if ( wp_installing() || pt_migration_done( 'jobs-no-pay' ) ) {
		return;
	}
	foreach ( get_posts( [ 'post_type' => 'pt_job', 'post_status' => 'any', 'numberposts' => -1 ] ) as $job ) {
		delete_post_meta( $job->ID, '_pt_job_pay' );
		$c = preg_replace( '#<h4>Pay and Benefits</h4>\s*<p>[^<]*?a year\.\s*#', "<h4>Benefits</h4>\n<p>", $job->post_content );
		if ( $c !== $job->post_content ) {
			wp_update_post( [ 'ID' => $job->ID, 'post_content' => $c ] );
		}
	}
	pt_migration_mark( 'jobs-no-pay' );
}, 31 );

/** 2026-12-07 (Kim): Thread Cop is a Hybrid Energy Services posting, so it comes off the ProTorque site (moved to trash). */
add_action( 'init', function () {
	if ( wp_installing() || pt_migration_done( 'jobs-remove-thread-cop' ) ) {
		return;
	}
	$job = get_page_by_path( 'thread-cop', OBJECT, 'pt_job' );
	if ( $job ) {
		wp_trash_post( $job->ID );
	}
	pt_migration_mark( 'jobs-remove-thread-cop' );
}, 32 );

/**
 * 2026-12-09 (Shane): replace the placeholder Privacy Policy (a store template naming another agency's address)
 * with one written for what ptenergy.com actually collects.
 */
add_action( 'init', function () {
	if ( wp_installing() || pt_migration_done( 'privacy-policy-v2' ) ) {
		return;
	}
	$id = (int) get_option( 'wp_page_for_privacy_policy' );
	$page = $id ? get_post( $id ) : get_page_by_path( 'privacy-policy', OBJECT, 'page' );
	if ( ! $page ) {
		return;
	}
	$h  = function ( $t ) { return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$t</h2>\n<!-- /wp:heading -->\n\n"; };
	$p  = function ( $t ) { return "<!-- wp:paragraph -->\n<p>$t</p>\n<!-- /wp:paragraph -->\n\n"; };
	$ul = function ( array $items ) { return "<!-- wp:list -->\n<ul class=\"wp-block-list\"><li>" . implode( '</li><li>', $items ) . "</li></ul>\n<!-- /wp:list -->\n\n"; };
	$mail = '<a href="mailto:PTCT.Sales@ptenergy.com">PTCT.Sales@ptenergy.com</a>';
	$content =
		$p( '<em>Last updated: December 9, 2026</em>' ) .
		$p( 'This policy explains how the ProTorque Energy Companies collect, use and protect personal information through this website, https://ptenergy.com/. The ProTorque Energy Companies are ProTorque Energy Canada Ltd., ProTorque Energy Inc. (USA) and ProTorque Energy SAS (Colombia), referred to here as "ProTorque", "we" or "us".' ) .
		$h( 'Information We Collect' ) .
		$p( '<strong>When you contact us.</strong> The contact form asks for your name, company, phone number, email address, country, project and message. We use the country you choose to send your enquiry to the right team.' ) .
		$p( '<strong>When you apply for a job.</strong> The careers form asks for your name, email address and phone number, your resume and an optional cover letter, the position and location you are interested in, your oil and gas experience, your safety certifications, and whether you know anyone at ProTorque.' ) .
		$p( '<strong>When you visit the site.</strong> Like most websites, we automatically receive technical information such as your IP address, browser and device type, the pages you visit and how you arrived at the site. We use cookies and Google Analytics, through Google Tag Manager, to understand how the site is used.' ) .
		$p( 'We do not ask for payment details, and we do not knowingly collect information from anyone under 18.' ) .
		$h( 'How We Use It' ) .
		$ul( [
			'To respond to your enquiry and provide the services or equipment you ask about.',
			'To review your job application and contact you about it.',
			'To understand how the website is used and improve it.',
			'To keep the website secure and filter out spam.',
			'To meet our legal and regulatory obligations.',
		] ) .
		$p( 'We do not sell your personal information, and we do not use it for marketing email without your permission.' ) .
		$h( 'Who We Share It With' ) .
		$p( 'Your information is seen by the ProTorque team handling your enquiry or application, and by service providers who help us run the website, only for that purpose:' ) .
		$ul( [
			'Kinsta, which hosts the website in Canada.',
			'Postmark, which delivers the website’s form emails to our inboxes.',
			'Google, which provides website analytics.',
		] ) .
		$p( 'Some of these providers process information outside your home country, including in the United States, where it may be subject to the laws of that country. We may also disclose information where the law requires it.' ) .
		$h( 'How Long We Keep It' ) .
		$p( 'We keep enquiries and job applications only as long as we need them for the purpose they were sent, or as long as the law requires. Applications may be kept for a reasonable period so we can consider you for other openings, unless you ask us to delete yours.' ) .
		$h( 'How We Protect It' ) .
		$p( 'The website is served over an encrypted connection (HTTPS), and form submissions and uploaded files are stored on a secured server with access limited to the people who need it. No method of transmission or storage is completely secure, but we take reasonable steps to protect your information.' ) .
		$h( 'Cookies' ) .
		$p( 'Cookies are small files your browser stores to remember settings and measure visits. You can block or delete cookies in your browser settings. The site will still work, although some measurement will not.' ) .
		$h( 'Your Choices and Rights' ) .
		$p( 'You can ask to see the personal information we hold about you, ask us to correct it, or ask us to delete it, subject to any legal requirement to keep it. You can also withdraw your consent to our use of it. Depending on where you live, privacy laws such as Canada’s Personal Information Protection and Electronic Documents Act, Alberta’s Personal Information Protection Act or Colombia’s Law 1581 of 2012 may give you further rights.' ) .
		$h( 'Other Websites' ) .
		$p( 'This site links to other websites, such as ProStar Equipment, Indeed and LinkedIn. Their own privacy policies apply when you visit them.' ) .
		$h( 'Changes to This Policy' ) .
		$p( 'We may update this policy from time to time. The date at the top shows when it last changed.' ) .
		$h( 'Contact Us' ) .
		$p( "For privacy questions or requests, email $mail or write to us at:" ) .
		$p( 'ProTorque Energy Canada Ltd.<br>Attention: Privacy<br>1700, 520-5th Ave SW<br>Calgary, AB T2P 3R7' );
	wp_update_post( [ 'ID' => $page->ID, 'post_content' => $content ] );
	update_post_meta( $page->ID, '_pt_meta_description', 'How ProTorque collects, uses and protects personal information sent through ptenergy.com, including contact enquiries and job applications.' );
	update_post_meta( $page->ID, '_pt_seo_title', 'Privacy Policy | ProTorque' );
	pt_migration_mark( 'privacy-policy-v2' );
}, 33 );

/** 2026-12-07 (launch): once the site answers on ptenergy.com, let search engines index it (the dev address stays noindex). */
add_action( 'init', function () {
	if ( wp_installing() || pt_migration_done( 'launch-indexing' ) ) {
		return;
	}
	if ( 'ptenergy.com' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
		return;
	}
	update_option( 'blog_public', '1' );
	pt_migration_mark( 'launch-indexing' );
}, 27 );

/**
 * 2026-11-17 (Kim, final feedback): I&E naming in stored titles (pages, menu items), and the five seeded
 * test job postings removed until real postings are supplied.
 */
function pt_migration_feedback_2026_11_17() {
	if ( pt_migration_done( 'feedback-2026-11-17' ) ) {
		return;
	}
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type IN ('page','nav_menu_item') AND ( post_title LIKE '%E&I%' OR post_title LIKE '%E&amp;I%' OR post_title LIKE '%I&C%' OR post_title LIKE '%I&amp;C%' )" );
	foreach ( (array) $rows as $r ) {
		$t = str_replace(
			[ 'Facilities Electrical I&amp;C and Mechanical', 'Facilities Electrical I&C and Mechanical', 'E&amp;I', 'E&I', 'I&amp;C', 'I&C' ],
			[ 'Facilities I&amp;E and Mechanical', 'Facilities I&E and Mechanical', 'I&amp;E', 'I&E', 'I&amp;E', 'I&E' ],
			$r->post_title
		);
		if ( $t !== $r->post_title ) {
			$wpdb->update( $wpdb->posts, [ 'post_title' => $t ], [ 'ID' => $r->ID ] );
			clean_post_cache( $r->ID );
		}
	}
	foreach ( [ 1, 2, 3, 4, 5 ] as $n ) {
		$jobs = get_posts( [ 'post_type' => 'pt_job', 'post_status' => 'any', 'title' => "Power Tong Operator $n", 'numberposts' => -1, 'fields' => 'ids' ] );
		foreach ( $jobs as $id ) {
			wp_delete_post( $id, true );
		}
	}
	pt_migration_mark( 'feedback-2026-11-17' );
}
add_action( 'init', 'pt_migration_feedback_2026_11_17', 21 );

/** 2026-11-17: blog posts use I&E as well (Shane). Titles, excerpts and body copy. */
function pt_migration_blog_ie_2026_11_17() {
	if ( pt_migration_done( 'blog-ie-2026-11-17' ) ) {
		return;
	}
	global $wpdb;
	$from = [ 'E&amp;I', 'E&#038;I', 'E&#38;I', 'E&I', 'I&amp;C', 'I&#038;C', 'I&#38;C', 'I&C' ];
	$to   = [ 'I&amp;E', 'I&amp;E', 'I&amp;E', 'I&E', 'I&amp;E', 'I&amp;E', 'I&amp;E', 'I&E' ];
	$rows = $wpdb->get_results( "SELECT ID, post_title, post_excerpt, post_content FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status IN ('publish','draft','future','private')" );
	foreach ( (array) $rows as $r ) {
		$new = [
			'post_title'   => str_replace( $from, $to, $r->post_title ),
			'post_excerpt' => str_replace( $from, $to, $r->post_excerpt ),
			'post_content' => str_replace( $from, $to, $r->post_content ),
		];
		if ( $new['post_title'] !== $r->post_title || $new['post_excerpt'] !== $r->post_excerpt || $new['post_content'] !== $r->post_content ) {
			$wpdb->update( $wpdb->posts, $new, [ 'ID' => $r->ID ] );
			clean_post_cache( $r->ID );
		}
	}
	pt_migration_mark( 'blog-ie-2026-11-17' );
}
add_action( 'init', 'pt_migration_blog_ie_2026_11_17', 22 );

/** 2026-11-17: menu labels and page titles stored with an encoded ampersand (I&#038;C, E&#038;I) missed by the first pass. */
function pt_migration_menu_ie_2026_11_17() {
	if ( pt_migration_done( 'menu-ie-2026-11-17' ) ) {
		return;
	}
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type IN ('page','nav_menu_item') AND post_title <> ''" );
	foreach ( (array) $rows as $r ) {
		$t = preg_replace( '/Facilities Electrical I(&amp;|&#0?38;|&)C and Mechanical/', 'Facilities I$1E and Mechanical', $r->post_title );
		$t = preg_replace( '/\bE(&amp;|&#0?38;|&)I\b/', 'I$1E', $t );
		$t = preg_replace( '/\bI(&amp;|&#0?38;|&)C\b/', 'I$1E', $t );
		if ( $t !== $r->post_title ) {
			$wpdb->update( $wpdb->posts, [ 'post_title' => $t ], [ 'ID' => $r->ID ] );
			clean_post_cache( $r->ID );
		}
	}
	wp_cache_flush();
	pt_migration_mark( 'menu-ie-2026-11-17' );
}
add_action( 'init', 'pt_migration_menu_ie_2026_11_17', 23 );

/**
 * Launch redirects (301) from the old ptenergy.com URLs, crawled Oct 20, 2026 from the live sitemaps and the
 * Services and Products pages. Explicit map first, then the blog rule: /portfolio/<slug>/ to /<slug>/ for any post.
 */
function pt_legacy_redirects(): array {
	$eq  = '/equipment-and-innovation/';
	$trs = '/tubular-running-services/';
	$drl = '/drilling-services/';
	return [
		// Pages
		'/services'                                              => $trs,
		'/products'                                              => $eq,
		'/resources'                                             => '/news/',
		'/contact'                                               => '/contact-us/',
		'/careers-2024'                                          => '/careers/',
		'/careers-application-canada'                            => '/careers/',
		'/careers-application-usa-english'                       => '/careers/',
		'/careers-application-usa-spanish'                       => '/careers/',
		'/privacy'                                               => '/privacy-policy/',
		'/privacy-2'                                             => '/privacy-policy/',
		'/privacy-policy-2'                                      => '/privacy-policy/',
		'/careers/jobs/thread-cop'                               => '/careers/',
		'/portfolio'                                             => '/news/',
		'/portfolio-category/news'                               => '/news/',
		'/portfolio-category/products'                           => $eq,
		'/portfolio-category/services'                           => $trs,
		// Services (old portfolio items)
		'/portfolio/tubular-thread-cleaning-inspection-services' => $trs . 'tubular-thread-cleaning-and-inspection/',
		'/portfolio/casing-cleaning-thread-inspection-services-2' => $trs . 'tubular-thread-cleaning-and-inspection/',
		'/portfolio/volant-casingrunning-tool'                   => $trs . 'casing-running-and-power-tong-services/',
		'/portfolio/conventional-casingrunning-services-and-power-tongs' => $trs . 'casing-running-and-power-tong-services/',
		'/portfolio/power-tong-tubular-running-services'         => $trs . 'casing-running-and-power-tong-services/',
		'/portfolio/computer-analyzed-torque-monitoring-catm-power-tongs' => $trs . 'catm-for-power-tongs/',
		'/portfolio/computer-analyzed-torque-monitoring-catm-top-drive'   => $trs . 'catm-for-top-drive/',
		'/portfolio/iron-roughnecktorque-testing'                => $drl . 'iron-roughneck-torque-testing/',
		'/portfolio/real-time-drilling-data-tts'                 => $drl . 'real-time-drilling-data/',
		'/portfolio/top-drive-hook-load'                         => $drl . 'top-drive-and-hook-load-verification/',
		'/portfolio/midstream-services'                          => '/midstream-services/',
		// Products (old portfolio items)
		'/portfolio/protorquebucking-frame'                      => $eq . 'mobile-bucking-frame/',
		'/portfolio/protorquebucking-frame-2'                    => $eq . 'mobile-bucking-frame/',
		'/portfolio/protorque-rcd-press'                         => $eq . 'rcd-press/',
		'/portfolio/protorque-rcd-press-2'                       => $eq . 'rcd-press/',
		'/portfolio/bha-frame'                                   => $eq . 'mobile-bha-frame/',
		'/portfolio/protorque-tether-bearing-ring-sub'           => $eq . 'crt-tether-ring/',
		'/portfolio/electric-hydraulic-power-unit'               => $eq . 'electric-hydraulic-power-unit/',
		'/portfolios/electric-hydraulic-power-unit'              => $eq . 'electric-hydraulic-power-unit/',
		'/portfolio/flush-mounted-spider'                        => $eq . 'flush-mounted-spider/',
		'/portfolio/break-out-frame'                             => $eq . 'break-out-vise/',
		'/portfolio/break-out-vise'                              => $eq . 'break-out-vise/',
		'/portfolio/crt-nubbin'                                  => $eq . 'crt-nubbin/',
		'/portfolio/pipe-roller'                                 => $eq . 'pipe-roller/',
		'/portfolio/protorque-vacuum-drift'                      => $eq . 'vacuum-drift-system/',
		// Carried over from the old site's Redirection plugin (Dec 7, 2026)
		'/portfolio/drill-pipe-swivel'                           => $drl,
		'/portfolio/td-pilot'                                    => $drl,
		'/portfolio/computer-analyzedtorque-monitoring'          => $trs . 'catm-for-power-tongs/',
		'/portfolio/casing-cleaning-thread-inspection-services'  => $trs . 'tubular-thread-cleaning-and-inspection/',
		'/volant-casing-running-tool'                            => $trs . 'casing-running-and-power-tong-services/',
		'/conventional-casing-running-services'                  => $trs . 'casing-running-and-power-tong-services/',
		'/casing-services'                                       => $trs . 'tubular-thread-cleaning-and-inspection/',
		'/inspection-services'                                   => $trs . 'tubular-thread-cleaning-and-inspection/',
		'/computer-torque-monitoring'                            => $trs . 'catm-for-power-tongs/',
		'/torque-tension-sub'                                    => $drl . 'real-time-drilling-data/',
		'/iron-roughneck-torque-tester-irtt'                     => $drl . 'iron-roughneck-torque-testing/',
		'/wp-content/uploads/2024/03/ProTorque-Midstream.pdf'    => '/midstream-services/',
		'/wp-content/uploads/2023/02/PT-Midstream-Sell-Sheet_V2-1.pdf' => '/midstream-services/',
	];
}
add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$path = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	$key  = '/' . trim( $path, '/' );
	$map  = pt_legacy_redirects();
	if ( isset( $map[ $key ] ) ) {
		wp_redirect( home_url( $map[ $key ] ), 301 );
		exit;
	}
	if ( preg_match( '#^/portfolio/([^/]+)/?$#', $path, $m ) ) {
		$post = get_page_by_path( $m[1], OBJECT, 'post' );
		wp_redirect( $post ? get_permalink( $post ) : home_url( '/news/' ), 301 );
		exit;
	}
}, 1 );

/**
 * Full-page cache: the deploy's WP-CLI purge does not always clear Kinsta's page cache, so the first PHP request
 * after a theme version change purges it here (Kinsta MU plugin when present, object cache always).
 */
add_action( 'init', function () {
	if ( wp_installing() || get_option( 'pt_deployed_version' ) === PT_VERSION ) {
		return;
	}
	update_option( 'pt_deployed_version', PT_VERSION, false );
	foreach ( [ 'kinsta_cache', 'KinstaCache' ] as $g ) {
		$kc = $GLOBALS[ $g ] ?? null;
		if ( is_object( $kc ) && ! empty( $kc->kinsta_cache_purge ) && method_exists( $kc->kinsta_cache_purge, 'purge_complete_caches' ) ) {
			$kc->kinsta_cache_purge->purge_complete_caches();
			break;
		}
	}
	// Kinsta's own purge endpoint, as a fallback when the plugin object is not exposed.
	wp_remote_get( 'https://localhost/kinsta-clear-cache-all', [ 'sslverify' => false, 'timeout' => 5, 'blocking' => false ] );
	wp_cache_flush();
}, 30 );
