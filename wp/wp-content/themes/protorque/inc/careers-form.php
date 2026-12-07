<?php
/**
 * Careers application forms: Canada, USA (English), USA (Español).
 * Dec 7, 2026: replaced the long PDF-style form with contact details, resume and cover letter, and five questions
 * (careers briefing, Kim Dec 1 and 2). Email routing unchanged. Rendered and handled by the theme, no form plugin. Submissions are emailed and also stored as a
 * private "Application" post so nothing is lost if mail fails. Spam control: honeypot, a minimum fill time, and the
 * required-field count the live form already relies on.
 */

/** Recipients. Filter 'pt_careers_recipients' to change without editing the theme. */
function pt_careers_recipients( $region, $midstream ) {
	$r = [
		'ca'      => [ 'to' => [ 'PTCT.Careers@ptenergy.com' ], 'cc' => [] ],  // Shane, Nov 27: the address originally requested for Canada; the old site's form had none and fell back to the admin address. Kim to confirm.
		'us'      => [ 'to' => [ 'PTE.Careers@ptenergy.com' ], 'cc' => [ 'ptenergycompanies@gmail.com' ] ],
		'us-mid'  => [ 'to' => [ 'PTEM.Careers@ptenergy.com' ], 'cc' => [ 'ptenergycompanies@gmail.com' ] ],
	];
	$key = $region === 'ca' ? 'ca' : ( $midstream ? 'us-mid' : 'us' );
	return apply_filters( 'pt_careers_recipients', $r[ $key ], $region, $midstream );
}

/**
 * Field spec (Dec 7, 2026 careers briefing): contact details, resume and cover letter, five questions.
 * Each row: [ type, label, required, options, width, key ] or [ 'h', heading ]. Types: text, tel, email, radio, checkbox, select, file.
 * The key names the answer for the submission email.
 */
function pt_careers_spec( $lang = 'en' ) {
	$es = $lang === 'es';
	$us = $lang !== 'en';
	$t  = function ( $en, $sp ) use ( $es ) { return $es ? $sp : $en; };
	$locs = $us
		? [ 'Midland, TX', $t( 'Midstream division (Permian Basin and New Mexico)', 'División Midstream (Cuenca Pérmica y Nuevo México)' ), $t( 'Either', 'Cualquiera' ) ]
		: [ 'Red Deer', 'Grande Prairie', 'Either' ];
	$exp = [ $t( 'None', 'Ninguna' ), $t( 'Less than 1 year', 'Menos de 1 año' ), $t( '1 to 3 years', '1 a 3 años' ), $t( '3 to 5 years', '3 a 5 años' ), $t( 'More than 5 years', 'Más de 5 años' ) ];
	$yn  = [ $t( 'Yes', 'Sí' ), 'No' ];
	$rows = [
		[ 'h', $t( 'Contact Details', 'Datos de Contacto' ) ],
		[ 'text', $t( 'First Name', 'Nombre' ), 1, null, 'half', 'first' ],
		[ 'text', $t( 'Last Name', 'Apellido' ), 1, null, 'half', 'last' ],
		[ 'email', $t( 'Email', 'Correo electrónico' ), 1, null, 'half', 'email' ],
		[ 'tel', $t( 'Phone', 'Teléfono' ), 1, null, 'half', 'phone' ],
		[ 'h', $t( 'Resume and Cover Letter', 'Currículum y Carta de Presentación' ) ],
		[ 'file', $t( 'Resume (PDF or Word)', 'Currículum (PDF o Word)' ), 1, null, 'half', 'resume' ],
		[ 'file', $t( 'Cover letter (optional, PDF or Word)', 'Carta de presentación (opcional, PDF o Word)' ), 0, null, 'half', 'cover' ],
		[ 'h', $t( 'About You', 'Sobre Usted' ) ],
		[ 'select', $t( 'Which position are you applying for?', '¿A qué puesto se postula?' ), 1, 'positions', 'half', 'position' ],
		[ 'radio', $t( 'Preferred location', 'Ubicación preferida' ), 1, $locs, 'half', 'location' ],
		[ 'radio', $t( 'Oil and gas experience', 'Experiencia en petróleo y gas' ), 1, $exp, 'wide', 'experience' ],
	];
	if ( $us ) {
		$rows[] = [ 'text', $t( 'Which safety certifications do you hold?', '¿Qué certificaciones de seguridad tiene?' ), 0, null, 'wide', 'certs' ];
	} else {
		$rows[] = [ 'checkbox', 'Which safety certifications do you hold?', 0, [ 'H2S Alive', 'Standard First Aid', 'CSO', 'WHMIS', 'TDG', 'Other' ], 'wide', 'certs' ];
	}
	$rows[] = [ 'radio', $t( 'If you do not hold them, are you willing to obtain them?', 'Si no las tiene, ¿está dispuesto a obtenerlas?' ), 1, $yn, 'half', 'willing' ];
	$rows[] = [ 'text', $t( 'Do you know anyone at ProTorque? If yes, who?', '¿Conoce a alguien en ProTorque? Si es así, ¿a quién?' ), 0, null, 'half', 'referral' ];
	return $rows;
}

/** Labels for the submission email, by answer key. */
function pt_careers_email_labels( $lang ) {
	if ( $lang === 'es' ) {
		return [ 'position' => 'Puesto', 'location' => 'Ubicación preferida', 'experience' => 'Experiencia en petróleo y gas', 'certs' => 'Certificaciones de seguridad', 'willing' => 'Dispuesto a obtenerlas', 'referral' => 'Conoce a alguien en ProTorque' ];
	}
	return [ 'position' => 'Position', 'location' => 'Preferred location', 'experience' => 'Oil and gas experience', 'certs' => 'Safety certifications', 'willing' => 'Willing to obtain certifications', 'referral' => 'Knows someone at ProTorque' ];
}

function pt_careers_forms() {
	return [
		'ca' => [ 'lang' => 'en', 'tab' => 'Canada', 'title' => 'Application for Employment: Canada', 'note' => 'Fields marked * are required. It takes about two minutes.', 'submit' => 'Submit Application', 'success' => 'Your application was received. Thank you.', 'general' => 'General application' ],
		'us' => [ 'lang' => 'us', 'tab' => 'USA', 'title' => 'Application for Employment: USA', 'note' => 'Fields marked * are required. It takes about two minutes.', 'submit' => 'Submit Application', 'success' => 'Your application was received. Thank you.', 'general' => 'General application' ],
		'es' => [ 'lang' => 'es', 'tab' => 'USA (Español)', 'title' => 'Solicitud de Empleo: USA', 'note' => 'Los campos marcados con * son obligatorios. Toma unos dos minutos.', 'submit' => 'Mande su solicitud', 'success' => 'Su solicitud fue recibida. Gracias.', 'general' => 'Solicitud general' ],
	];
}

/** Open positions for the dropdown. */
function pt_careers_positions() {
	$jobs = get_posts( [ 'post_type' => 'pt_job', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ] );
	return array_map( function ( $j ) { return get_the_title( $j ); }, $jobs );
}

function pt_careers_field_name( $i ) {
	return 'f' . $i;
}

/** Render the three forms with tabs. */
function pt_careers_render() {
	$forms = pt_careers_forms();
	$positions = pt_careers_positions();
	$status = isset( $_GET['applied'] ) ? sanitize_key( $_GET['applied'] ) : '';
	$error  = get_transient( 'pt_careers_err_' . pt_careers_client_key() );
	if ( $error ) {
		delete_transient( 'pt_careers_err_' . pt_careers_client_key() );
	}
	$active = isset( $_GET['region'] ) && isset( $forms[ $_GET['region'] ] ) ? sanitize_key( $_GET['region'] ) : 'ca';
	?>
	<section class="pt-apply pt-section--charcoal" id="apply">
		<div class="pt-container">
			<div class="pt-center">
				<p class="pt-eyebrow pt-eyebrow--yellow">Join the ProTorque Team</p>
				<h2 class="pt-h2">Apply to ProTorque</h2>
				<p class="pt-lede">Progressive? Eager? Driven? We want to hear from you. Choose your region to open the application.</p>
			</div>
			<div class="pt-apply__tabs" role="tablist" aria-label="Application region">
				<?php foreach ( $forms as $key => $f ) : ?>
				<button class="pt-apply__tab<?php echo $key === $active ? ' is-active' : ''; ?>" type="button" role="tab" aria-selected="<?php echo $key === $active ? 'true' : 'false'; ?>" aria-controls="apply-<?php echo esc_attr( $key ); ?>" id="tab-<?php echo esc_attr( $key ); ?>" data-region="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $f['tab'] ); ?></button>
				<?php endforeach; ?>
			</div>
			<?php if ( $status === 'ok' ) : ?>
			<div class="pt-apply__msg pt-apply__msg--ok" role="status"><?php echo esc_html( $forms[ $active ]['success'] ); ?></div>
			<?php elseif ( $error ) : ?>
			<div class="pt-apply__msg pt-apply__msg--err" role="alert"><?php echo esc_html( $error ); ?></div>
			<?php endif; ?>
			<?php foreach ( $forms as $key => $f ) :
				$spec = pt_careers_spec( $f['lang'] );
				?>
			<form class="pt-apply__form<?php echo $key === $active ? ' is-active' : ''; ?>" id="apply-<?php echo esc_attr( $key ); ?>" role="tabpanel" aria-labelledby="tab-<?php echo esc_attr( $key ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" novalidate<?php echo $key === $active ? '' : ' hidden'; ?>>
				<input type="hidden" name="action" value="pt_careers_apply">
				<input type="hidden" name="region" value="<?php echo esc_attr( $key ); ?>">
				<input type="hidden" name="ts" value="<?php echo esc_attr( time() ); ?>">
				<?php wp_nonce_field( 'pt_careers_' . $key, 'pt_nonce' ); ?>
				<p class="pt-apply__hp" aria-hidden="true"><label>Leave this field empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
				<h3 class="pt-apply__title"><?php echo esc_html( $f['title'] ); ?></h3>
				<p class="pt-apply__note"><?php echo esc_html( $f['note'] ); ?></p>
				<div class="pt-apply__grid">
				<?php foreach ( $spec as $i => $row ) :
					$type = $row[0];
					if ( $type === 'h' ) { echo '<h4 class="pt-apply__h wide">' . esc_html( $row[1] ) . '</h4>'; continue; }
					if ( $type === 'p' ) { echo '<p class="pt-apply__p wide">' . esc_html( $row[1] ) . '</p>'; continue; }
					$name = pt_careers_field_name( $i );
					$id   = 'ap-' . $key . '-' . $i;
					$req  = ! empty( $row[2] );
					$w    = $row[4] ?? 'half';
					$label = esc_html( $row[1] ) . ( $req ? ' <span class="pt-apply__req">*</span>' : '' );
					echo '<div class="pt-apply__field ' . esc_attr( $w ) . ( $type === 'radio' || $type === 'checkbox' ? ' pt-apply__field--choice' : '' ) . '">';
					if ( $type === 'radio' || $type === 'checkbox' ) {
						echo '<fieldset><legend>' . $label . '</legend><div class="pt-apply__opts">';
						foreach ( $row[3] as $opt ) {
							$oid = $id . '-' . sanitize_title( $opt );
							echo '<label for="' . esc_attr( $oid ) . '"><input type="' . $type . '" id="' . esc_attr( $oid ) . '" name="' . esc_attr( $name ) . ( $type === 'checkbox' ? '[]' : '' ) . '" value="' . esc_attr( $opt ) . '"' . ( $req && $type === 'radio' ? ' required' : '' ) . '> ' . esc_html( $opt ) . '</label>';
						}
						echo '</div></fieldset>';
					} elseif ( $type === 'select' ) {
						echo '<label for="' . esc_attr( $id ) . '">' . $label . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . ( $req ? ' required' : '' ) . ' data-positions>';
						echo '<option value="">' . esc_html( $f['lang'] === 'es' ? 'Seleccione' : 'Select' ) . '</option>';
						foreach ( $positions as $p ) { echo '<option value="' . esc_attr( $p ) . '">' . esc_html( $p ) . '</option>'; }
						echo '<option value="' . esc_attr( $f['general'] ) . '">' . esc_html( $f['general'] ) . '</option></select>';
					} elseif ( $type === 'textarea' ) {
						echo '<label for="' . esc_attr( $id ) . '">' . $label . '</label><textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4"' . ( $req ? ' required' : '' ) . '></textarea>';
					} elseif ( $type === 'file' ) {
						echo '<label for="' . esc_attr( $id ) . '">' . $label . '</label><input type="file" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" accept=".pdf,.doc,.docx"' . ( $req ? ' required' : '' ) . '>';
					} else {
						echo '<label for="' . esc_attr( $id ) . '">' . $label . '</label><input type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . ( $req ? ' required' : '' ) . ( $type === 'number' ? ' min="0"' : '' ) . '>';
					}
					echo '</div>';
				endforeach; ?>
				</div>
				<p class="pt-apply__submit"><button class="pt-btn" type="submit"><?php echo esc_html( $f['submit'] ); ?></button></p>
			</form>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}

function pt_careers_client_key() {
	return md5( ( $_SERVER['REMOTE_ADDR'] ?? '' ) . ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) );
}

/** Handle the POST. */
function pt_careers_handle() {
	$forms  = pt_careers_forms();
	$region = sanitize_key( $_POST['region'] ?? '' );
	$back   = home_url( '/careers/' );
	if ( ! isset( $forms[ $region ] ) || ! wp_verify_nonce( $_POST['pt_nonce'] ?? '', 'pt_careers_' . $region ) ) {
		wp_safe_redirect( $back . '#apply' );
		exit;
	}
	$fail = function ( $msg ) use ( $back, $region ) {
		set_transient( 'pt_careers_err_' . pt_careers_client_key(), $msg, 300 );
		wp_safe_redirect( add_query_arg( 'region', $region, $back ) . '#apply' );
		exit;
	};
	// Spam: honeypot filled, or submitted in under 8 seconds.
	if ( ! empty( $_POST['website'] ) || ( time() - (int) ( $_POST['ts'] ?? 0 ) ) < 8 ) {
		wp_safe_redirect( add_query_arg( [ 'applied' => 'ok', 'region' => $region ], $back ) . '#apply' );
		exit;
	}
	$f    = $forms[ $region ];
	$spec = pt_careers_spec( $f['lang'] );
	$es   = $f['lang'] === 'es';
	$ans  = [];
	$missing = [];
	$files = [];
	foreach ( $spec as $i => $row ) {
		$type = $row[0];
		if ( $type === 'h' || $type === 'p' ) { continue; }
		$n   = pt_careers_field_name( $i );
		$key = $row[5] ?? $n;
		if ( $type === 'file' ) {
			$files[ $key ] = [ $n, ! empty( $row[2] ), $row[1] ];
			if ( ! empty( $row[2] ) && empty( $_FILES[ $n ]['name'] ) ) { $missing[] = $row[1]; }
			continue;
		}
		$v = $_POST[ $n ] ?? '';
		$v = is_array( $v ) ? implode( ', ', array_map( 'sanitize_text_field', wp_unslash( $v ) ) ) : sanitize_text_field( wp_unslash( $v ) );
		if ( $type === 'email' ) { $v = is_email( $v ) ? $v : ''; }
		if ( ! empty( $row[2] ) && $v === '' ) { $missing[] = $row[1]; }
		$ans[ $key ] = $v;
	}
	if ( $missing ) {
		$fail( ( $es ? 'Faltan campos obligatorios: ' : 'Required fields are missing: ' ) . implode( ', ', array_unique( $missing ) ) );
	}
	// Resume (required) and cover letter (optional).
	$attach = [];
	$ok     = [ 'pdf' => 'application/pdf', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ];
	require_once ABSPATH . 'wp-admin/includes/file.php';
	foreach ( $files as $key => [ $fn, $req, $label ] ) {
		if ( empty( $_FILES[ $fn ]['name'] ) ) { continue; }
		$file = $_FILES[ $fn ];
		$chk  = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], $ok );
		if ( $file['error'] || $file['size'] > 10 * 1024 * 1024 || empty( $chk['ext'] ) || ! isset( $ok[ $chk['ext'] ] ) ) {
			$fail( $es ? $label . ': debe ser PDF o Word y pesar menos de 10 MB.' : $label . ': must be a PDF or Word file under 10 MB.' );
		}
		add_filter( 'upload_dir', 'pt_careers_upload_dir' );
		$moved = wp_handle_upload( $file, [ 'test_form' => false, 'mimes' => $ok, 'unique_filename_callback' => function ( $dir, $name, $ext ) { return wp_generate_password( 20, false ) . '-' . sanitize_file_name( $name ); } ] ); // random prefix: the folder is denied by .htaccess on Apache, and unguessable on Nginx hosts
		remove_filter( 'upload_dir', 'pt_careers_upload_dir' );
		if ( empty( $moved['file'] ) ) { $fail( $es ? 'No se pudo cargar el archivo.' : 'The file could not be uploaded.' ); }
		$attach[ $key ] = $moved['file'];
	}
	$midstream = $region !== 'ca' && stripos( $ans['location'] ?? '', 'Midstream' ) !== false;
	$who   = trim( ( $ans['first'] ?? '' ) . ' ' . ( $ans['last'] ?? '' ) );
	$email = $ans['email'] ?? '';
	$pos   = $ans['position'] ?? '';
	$loc   = $ans['location'] ?? '';
	// Readable email: name and contact first, then the five answers, one per line. Empty answers are left out.
	$lines = [ $who, $email, $ans['phone'] ?? '', '' ];
	foreach ( pt_careers_email_labels( $f['lang'] ) as $k => $label ) {
		if ( ( $ans[ $k ] ?? '' ) !== '' ) { $lines[] = $label . ': ' . $ans[ $k ]; }
	}
	$names = array_map( function ( $p ) { return preg_replace( '/^[A-Za-z0-9]{20}-/', '', basename( $p ) ); }, $attach );
	if ( $names ) { $lines[] = ''; $lines[] = ( $es ? 'Adjuntos: ' : 'Attached: ' ) . implode( ', ', $names ); }
	$body = implode( "\n", $lines ) . "\n";
	$title = sprintf( '%s, %s, %s', $pos ?: 'General application', $loc ?: $f['tab'], $who ?: 'Applicant' );
	wp_insert_post( [
		'post_type'    => 'pt_application',
		'post_status'  => 'private',
		'post_title'   => $title . ' (' . $f['tab'] . ')',
		'post_content' => $body,
		'meta_input'   => [ '_pt_region' => $region, '_pt_email' => $email, '_pt_resume' => $attach['resume'] ?? '', '_pt_cover' => $attach['cover'] ?? '', '_pt_midstream' => $midstream ? 1 : 0 ],
	] );
	$to  = pt_careers_recipients( $region, $midstream );
	$hdr = [ 'Content-Type: text/plain; charset=UTF-8' ];
	foreach ( $to['cc'] as $cc ) { $hdr[] = 'Cc: ' . $cc; }
	if ( $email ) { $hdr[] = 'Reply-To: ' . ( $who ? "$who <$email>" : $email ); }
	wp_mail( $to['to'], 'Job application: ' . $title, $body, $hdr, array_values( $attach ) );
	wp_safe_redirect( add_query_arg( [ 'applied' => 'ok', 'region' => $region ], $back ) . '#apply' );
	exit;
}
add_action( 'admin_post_nopriv_pt_careers_apply', 'pt_careers_handle' );
add_action( 'admin_post_pt_careers_apply', 'pt_careers_handle' );

/** Resumes go in a protected subfolder of uploads. */
function pt_careers_upload_dir( $d ) {
	$d['subdir'] = '/applications' . $d['subdir'];
	$d['path']   = $d['basedir'] . $d['subdir'];
	$d['url']    = $d['baseurl'] . $d['subdir'];
	if ( ! file_exists( $d['basedir'] . '/applications/.htaccess' ) ) {
		wp_mkdir_p( $d['basedir'] . '/applications' );
		@file_put_contents( $d['basedir'] . '/applications/.htaccess', "Require all denied\nDeny from all\n" );
		@file_put_contents( $d['basedir'] . '/applications/index.html', '' );
	}
	return $d;
}

/** Applications post type: private records in wp-admin under Careers > Applications. */
add_action( 'init', function () {
	register_post_type( 'pt_application', [
		'label'               => 'Applications',
		'labels'              => [ 'name' => 'Applications', 'singular_name' => 'Application', 'menu_name' => 'Applications' ],
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => 'edit.php?post_type=pt_job',
		'supports'            => [ 'title', 'editor' ],
		'capability_type'     => 'post',
		'map_meta_cap'        => true,
		'exclude_from_search' => true,
	] );
} );
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'pt_application_meta', 'Applicant', function ( $post ) {
		$r = get_post_meta( $post->ID, '_pt_resume', true );
		echo '<p><strong>Region:</strong> ' . esc_html( strtoupper( get_post_meta( $post->ID, '_pt_region', true ) ) ) . '</p>';
		echo '<p><strong>Email:</strong> ' . esc_html( get_post_meta( $post->ID, '_pt_email', true ) ) . '</p>';
		echo '<p><strong>Midstream:</strong> ' . ( get_post_meta( $post->ID, '_pt_midstream', true ) ? 'Yes' : 'No' ) . '</p>';
		$c = get_post_meta( $post->ID, '_pt_cover', true );
		echo '<p><strong>Resume:</strong> ' . ( $r ? esc_html( basename( $r ) ) . ' (on the server under uploads/applications, attached to the notification email)' : 'None' ) . '</p>';
		echo '<p><strong>Cover letter:</strong> ' . ( $c ? esc_html( basename( $c ) ) : 'None' ) . '</p>';
	}, 'pt_application', 'side' );
} );
