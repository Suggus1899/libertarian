<?php
/**
 * Administración, esquema unificado, entrega y gestión privada de formularios.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LF_FORM_SETTINGS_OPTION           = 'lf_form_settings';
const LF_FORM_SETTINGS_PREVIEW_OPTION   = 'lf_form_settings_preview';
const LF_FORM_SETTINGS_REVISIONS_OPTION = 'lf_form_settings_revisions';

function lf_forms_default_settings(): array {
	return array(
		'version'   => 1,
		'contact'   => array(
			'locales'  => array(
				'es' => array(
					'formTitle'      => 'Envíanos un mensaje',
					'submitLabel'    => 'Enviar mensaje →',
					'sendingLabel'   => 'Enviando...',
					'successMessage' => '✓ Mensaje recibido. Te responderemos a la brevedad.',
					'errors'         => array(
						'nameRequired'    => 'El nombre es obligatorio.',
						'invalidEmail'    => 'El correo electrónico no es válido.',
						'messageTooShort' => 'El mensaje debe tener al menos 10 caracteres.',
						'invalidInput'    => 'Revisa los datos del formulario.',
						'sendFailed'      => 'No se pudo enviar el mensaje. Intenta de nuevo más tarde.',
						'rateLimited'     => 'Demasiados intentos. Esperá una hora y volvé a probar.',
						'consentRequired' => 'Debes aceptar el consentimiento antes de enviar.',
						'requiredField'   => 'Este campo es obligatorio.',
						'invalidOption'   => 'Selecciona una opción válida.',
						'unknownField'    => 'Se recibió un campo no permitido.',
					),
				),
				'en' => array(
					'formTitle'      => 'Send us a message',
					'submitLabel'    => 'Send message →',
					'sendingLabel'   => 'Sending...',
					'successMessage' => '✓ Message received. We will reply shortly.',
					'errors'         => array(
						'nameRequired'    => 'Name is required.',
						'invalidEmail'    => 'Invalid email address.',
						'messageTooShort' => 'Message must be at least 10 characters.',
						'invalidInput'    => 'Please check the form fields.',
						'sendFailed'      => 'Could not send the message. Please try again later.',
						'rateLimited'     => 'Too many attempts. Please wait an hour and try again.',
						'consentRequired' => 'You must accept the consent notice before sending.',
						'requiredField'   => 'This field is required.',
						'invalidOption'   => 'Please select a valid option.',
						'unknownField'    => 'An unsupported field was submitted.',
					),
				),
			),
			'fields'   => array(
				'name'    => array(
					'enabled'   => true,
					'required'  => true,
					'essential' => true,
					'type'      => 'text',
					'order'     => 1,
					'es'        => array( 'label' => 'Nombre completo *', 'placeholder' => 'Tu nombre', 'helpText' => '' ),
					'en'        => array( 'label' => 'Full name *', 'placeholder' => 'Your name', 'helpText' => '' ),
				),
				'org'     => array(
					'enabled'   => true,
					'required'  => false,
					'essential' => false,
					'type'      => 'text',
					'order'     => 2,
					'es'        => array( 'label' => 'Organización', 'placeholder' => 'Partido, movimiento u org.', 'helpText' => '' ),
					'en'        => array( 'label' => 'Organization', 'placeholder' => 'Party, movement or org', 'helpText' => '' ),
				),
				'email'   => array(
					'enabled'   => true,
					'required'  => true,
					'essential' => true,
					'type'      => 'email',
					'order'     => 3,
					'es'        => array( 'label' => 'Correo electrónico *', 'placeholder' => 'correo@ejemplo.com', 'helpText' => '' ),
					'en'        => array( 'label' => 'Email *', 'placeholder' => 'you@example.com', 'helpText' => '' ),
				),
				'country' => array(
					'enabled'   => true,
					'required'  => false,
					'essential' => false,
					'type'      => 'text',
					'order'     => 4,
					'es'        => array( 'label' => 'País', 'placeholder' => 'Tu país', 'helpText' => '' ),
					'en'        => array( 'label' => 'Country', 'placeholder' => 'Your country', 'helpText' => '' ),
				),
				'service' => array(
					'enabled'   => true,
					'required'  => false,
					'essential' => false,
					'type'      => 'select',
					'order'     => 5,
					'es'        => array( 'label' => 'Servicio de interés', 'placeholder' => 'Selecciona una opción', 'helpText' => '' ),
					'en'        => array( 'label' => 'Service of interest', 'placeholder' => 'Select an option', 'helpText' => '' ),
					'options'   => array(
						'es' => array(
							'Tesis Programática',
							'Marketing Político',
							'Consultoría Estratégica',
							'Investigación & Análisis',
							'Formación & Capacitación',
							'Otro',
						),
						'en' => array(
							'Policy Platform',
							'Political Marketing',
							'Strategic Consulting',
							'Research & Analysis',
							'Training & Development',
							'Other',
						),
					),
				),
				'message' => array(
					'enabled'   => true,
					'required'  => true,
					'essential' => true,
					'type'      => 'textarea',
					'order'     => 6,
					'es'        => array( 'label' => 'Mensaje *', 'placeholder' => 'Cuéntanos sobre tu proyecto o consulta...', 'helpText' => '' ),
					'en'        => array( 'label' => 'Message *', 'placeholder' => 'Tell us about your project or inquiry...', 'helpText' => '' ),
				),
				'consent' => array(
					'enabled'   => false,
					'required'  => false,
					'essential' => false,
					'type'      => 'checkbox',
					'order'     => 7,
					'es'        => array(
						'label'       => 'Acepto que Libertarian Forum procese mis datos para responder esta consulta.',
						'placeholder' => '',
						'helpText'    => 'Consulta nuestra política de privacidad antes de enviar.',
					),
					'en'        => array(
						'label'       => 'I agree that Libertarian Forum may process my data to reply to this inquiry.',
						'placeholder' => '',
						'helpText'    => 'Review our privacy policy before submitting.',
					),
				),
			),
			'delivery' => array(
				'recipients'       => array( lf_forms_default_contact_email() ),
				'testRecipients'   => array(),
				'allowedTemplates' => array( 'default', 'brief' ),
				'template'         => 'default',
				'retentionDays'    => 365,
			),
		),
		'subscribe' => array(
			'locales'  => array(
				'es' => array(
					'label'          => 'Correo electrónico',
					'placeholder'    => 'tu@correo.com',
					'submitLabel'    => 'Suscribirme →',
					'sendingLabel'   => '...',
					'successMessage' => '✓ Suscripción confirmada. Gracias por sumarte.',
					'errors'         => array(
						'invalidEmail'    => 'Ingresa un correo electrónico válido.',
						'rateLimited'     => 'Demasiados intentos. Intenta más tarde.',
						'consentRequired' => 'Debes confirmar tu consentimiento para suscribirte.',
						'sendFailed'      => 'No se pudo completar la suscripción. Intenta más tarde.',
						'invalidInput'    => 'Revisa el correo ingresado.',
						'unknownField'    => 'Se recibió un campo no permitido.',
					),
				),
				'en' => array(
					'label'          => 'Email address',
					'placeholder'    => 'you@example.com',
					'submitLabel'    => 'Subscribe →',
					'sendingLabel'   => '...',
					'successMessage' => '✓ Subscription confirmed. Thank you for joining.',
					'errors'         => array(
						'invalidEmail'    => 'Please enter a valid email address.',
						'rateLimited'     => 'Too many attempts. Please try again later.',
						'consentRequired' => 'You must confirm consent to subscribe.',
						'sendFailed'      => 'Could not complete your subscription. Please try again later.',
						'invalidInput'    => 'Please review your email address.',
						'unknownField'    => 'An unsupported field was submitted.',
					),
				),
			),
			'fields'   => array(
				'email'   => array(
					'enabled'   => true,
					'required'  => true,
					'essential' => true,
					'type'      => 'email',
					'order'     => 1,
					'es'        => array( 'label' => 'Correo electrónico', 'placeholder' => 'tu@correo.com', 'helpText' => '' ),
					'en'        => array( 'label' => 'Email address', 'placeholder' => 'you@example.com', 'helpText' => '' ),
				),
				'consent' => array(
					'enabled'   => false,
					'required'  => false,
					'essential' => false,
					'type'      => 'checkbox',
					'order'     => 2,
					'es'        => array(
						'label'       => 'Deseo recibir ensayos y novedades por correo.',
						'placeholder' => '',
						'helpText'    => 'Puedes solicitar la baja en cualquier momento.',
					),
					'en'        => array(
						'label'       => 'I agree to receive essays and updates by email.',
						'placeholder' => '',
						'helpText'    => 'You can unsubscribe at any time.',
					),
				),
			),
			'delivery' => array(
				'brevoListId'      => 1,
				'allowedTemplates' => array( 'welcome', 'none' ),
				'template'         => 'welcome',
				'retentionDays'    => 730,
			),
		),
	);
}

function lf_forms_default_contact_email(): string {
	if ( function_exists( 'lf_site_settings_get' ) ) {
		$site_settings = lf_site_settings_get();
		$email         = sanitize_email( (string) ( $site_settings['identity']['contact_email'] ?? '' ) );
		if ( is_email( $email ) ) {
			return $email;
		}
	}
	$admin = sanitize_email( (string) get_option( 'admin_email', 'info@libertarianforum.org' ) );
	return is_email( $admin ) ? $admin : 'info@libertarianforum.org';
}

function lf_forms_sanitize_short_text( $value, string $fallback, int $max_len = 240 ): string {
	if ( ! is_scalar( $value ) ) {
		return $fallback;
	}
	$clean = trim( sanitize_text_field( (string) $value ) );
	return function_exists( 'mb_substr' ) ? mb_substr( $clean, 0, $max_len ) : substr( $clean, 0, $max_len );
}

function lf_forms_sanitize_email_list( $raw, array $fallback ): array {
	if ( is_string( $raw ) ) {
		$raw = preg_split( '/[\r\n,;]+/', $raw ) ?: array();
	}
	if ( ! is_array( $raw ) ) {
		return $fallback;
	}
	$emails = array();
	foreach ( $raw as $item ) {
		$email = sanitize_email( trim( (string) $item ) );
		if ( '' !== $email && is_email( $email ) && ! in_array( $email, $emails, true ) ) {
			$emails[] = $email;
		}
	}
	return $emails;
}

function lf_forms_sanitize_options_list( $raw, array $fallback ): array {
	if ( is_string( $raw ) ) {
		$raw = preg_split( '/\r?\n/', $raw ) ?: array();
	}
	if ( ! is_array( $raw ) ) {
		return $fallback;
	}
	$out = array();
	foreach ( $raw as $item ) {
		$clean = lf_forms_sanitize_short_text( $item, '', 120 );
		if ( '' !== $clean && ! in_array( $clean, $out, true ) ) {
			$out[] = $clean;
		}
	}
	return ! empty( $out ) ? $out : $fallback;
}

function lf_forms_merge_defaults( array $saved, array $defaults ): array {
	$out = $defaults;
	foreach ( $saved as $k => $v ) {
		if ( array_key_exists( $k, $defaults ) ) {
			if ( is_array( $defaults[ $k ] ) && is_array( $v ) && ! array_is_list( $defaults[ $k ] ) ) {
				$out[ $k ] = lf_forms_merge_defaults( $v, $defaults[ $k ] );
			} elseif ( is_array( $defaults[ $k ] ) && is_array( $v ) ) {
				$out[ $k ] = $v;
			} elseif ( ! is_array( $defaults[ $k ] ) && is_scalar( $v ) ) {
				$out[ $k ] = $v;
			}
		}
	}
	return $out;
}

function lf_forms_settings_get( bool $preview = false ): array {
	$defaults  = lf_forms_default_settings();
	$published = get_option( LF_FORM_SETTINGS_OPTION, array() );
	$base      = is_array( $published ) ? lf_forms_merge_defaults( $published, $defaults ) : $defaults;
	if ( $preview ) {
		$draft = get_option( LF_FORM_SETTINGS_PREVIEW_OPTION, array() );
		if ( is_array( $draft ) && ! empty( $draft ) ) {
			return lf_forms_merge_defaults( $draft, $base );
		}
	}
	return $base;
}

function lf_forms_sanitize_settings( array $candidate, array $previous ): array {
	$defaults = lf_forms_default_settings();
	$prev     = lf_forms_merge_defaults( $previous, $defaults );
	$clean    = $prev;
	$errors   = array();

	foreach ( array( 'contact', 'subscribe' ) as $form_key ) {
		$c_form = is_array( $candidate[ $form_key ] ?? null ) ? $candidate[ $form_key ] : array();
		foreach ( array( 'es', 'en' ) as $locale ) {
			$c_loc = is_array( $c_form['locales'][ $locale ] ?? null ) ? $c_form['locales'][ $locale ] : array();
			foreach ( $defaults[ $form_key ]['locales'][ $locale ] as $lkey => $ldefault ) {
				if ( 'errors' === $lkey && is_array( $ldefault ) ) {
					$c_errs = is_array( $c_loc['errors'] ?? null ) ? $c_loc['errors'] : array();
					foreach ( $ldefault as $ekey => $edefault ) {
						$val = array_key_exists( $ekey, $c_errs )
							? lf_forms_sanitize_short_text( $c_errs[ $ekey ], $prev[ $form_key ]['locales'][ $locale ]['errors'][ $ekey ], 300 )
							: $prev[ $form_key ]['locales'][ $locale ]['errors'][ $ekey ];
						if ( '' === $val ) {
							$errors[] = lf_admin_text( 'Los mensajes de error no pueden quedar vacíos.', 'Error messages cannot be empty.' );
							$val      = $prev[ $form_key ]['locales'][ $locale ]['errors'][ $ekey ];
						}
						$clean[ $form_key ]['locales'][ $locale ]['errors'][ $ekey ] = $val;
					}
					continue;
				}
				if ( array_key_exists( $lkey, $c_loc ) ) {
					$val = lf_forms_sanitize_short_text( $c_loc[ $lkey ], (string) $prev[ $form_key ]['locales'][ $locale ][ $lkey ], 300 );
					if ( '' === $val ) {
						$errors[] = lf_admin_text( 'Los textos principales del formulario no pueden quedar vacíos.', 'Primary form copy cannot be empty.' );
						$val      = (string) $prev[ $form_key ]['locales'][ $locale ][ $lkey ];
					}
					$clean[ $form_key ]['locales'][ $locale ][ $lkey ] = $val;
				}
			}
		}

		$c_fields = is_array( $c_form['fields'] ?? null ) ? $c_form['fields'] : array();
		foreach ( $defaults[ $form_key ]['fields'] as $fkey => $fdefault ) {
			$c_field   = is_array( $c_fields[ $fkey ] ?? null ) ? $c_fields[ $fkey ] : array();
			$essential = ! empty( $fdefault['essential'] );
			$clean[ $form_key ]['fields'][ $fkey ]['enabled']  = $essential ? true : ! empty( $c_field['enabled'] );
			$clean[ $form_key ]['fields'][ $fkey ]['required'] = $essential ? true : ( $clean[ $form_key ]['fields'][ $fkey ]['enabled'] && ! empty( $c_field['required'] ) );
			if ( isset( $c_field['order'] ) && is_numeric( $c_field['order'] ) ) {
				$clean[ $form_key ]['fields'][ $fkey ]['order'] = max( 1, min( 50, (int) $c_field['order'] ) );
			}
			foreach ( array( 'es', 'en' ) as $locale ) {
				$c_fl = is_array( $c_field[ $locale ] ?? null ) ? $c_field[ $locale ] : array();
				foreach ( array( 'label', 'placeholder', 'helpText' ) as $prop ) {
					if ( array_key_exists( $prop, $c_fl ) ) {
						$val = lf_forms_sanitize_short_text( $c_fl[ $prop ], (string) $prev[ $form_key ]['fields'][ $fkey ][ $locale ][ $prop ], 300 );
						if ( 'label' === $prop && '' === $val ) {
							$errors[] = lf_admin_text( 'La etiqueta del campo es obligatoria.', 'Field label cannot be empty.' );
							$val      = (string) $prev[ $form_key ]['fields'][ $fkey ][ $locale ][ $prop ];
						}
						$clean[ $form_key ]['fields'][ $fkey ][ $locale ][ $prop ] = $val;
					}
				}
			}
			if ( 'contact' === $form_key && 'service' === $fkey ) {
				$c_opts = is_array( $c_field['options'] ?? null ) ? $c_field['options'] : array();
				foreach ( array( 'es', 'en' ) as $locale ) {
					if ( array_key_exists( $locale, $c_opts ) ) {
						$prev_opts = $prev['contact']['fields']['service']['options'][ $locale ];
						$parsed    = lf_forms_sanitize_options_list( $c_opts[ $locale ], array() );
						if ( empty( $parsed ) && $clean['contact']['fields']['service']['enabled'] ) {
							$errors[] = lf_admin_text( 'El selector de servicios requiere al menos una opción válida.', 'Service selector requires at least one valid option.' );
							$parsed   = $prev_opts;
						}
						$clean['contact']['fields']['service']['options'][ $locale ] = ! empty( $parsed ) ? $parsed : $prev_opts;
					}
				}
			}
		}

		$c_del = is_array( $c_form['delivery'] ?? null ) ? $c_form['delivery'] : array();
		if ( 'contact' === $form_key ) {
			if ( array_key_exists( 'recipients', $c_del ) ) {
				$recips = lf_forms_sanitize_email_list( $c_del['recipients'], array() );
				if ( empty( $recips ) ) {
					$errors[] = lf_admin_text( 'Debe haber al menos un correo destinatario válido y verificado.', 'At least one valid verified recipient email is required.' );
					$recips   = $prev['contact']['delivery']['recipients'];
				}
				$clean['contact']['delivery']['recipients'] = $recips;
			}
			if ( array_key_exists( 'testRecipients', $c_del ) ) {
				$clean['contact']['delivery']['testRecipients'] = lf_forms_sanitize_email_list( $c_del['testRecipients'], array() );
			}
			if ( isset( $c_del['template'] ) ) {
				$tpl     = sanitize_key( (string) $c_del['template'] );
				$allowed = $defaults['contact']['delivery']['allowedTemplates'];
				if ( ! in_array( $tpl, $allowed, true ) ) {
					$errors[] = lf_admin_text( 'Plantilla de contacto no permitida.', 'Unsupported contact notification template.' );
					$tpl      = $prev['contact']['delivery']['template'];
				}
				$clean['contact']['delivery']['template'] = $tpl;
			}
		} else {
			if ( isset( $c_del['brevoListId'] ) && is_numeric( $c_del['brevoListId'] ) ) {
				$clean['subscribe']['delivery']['brevoListId'] = max( 1, min( 999999, (int) $c_del['brevoListId'] ) );
			}
			if ( isset( $c_del['template'] ) ) {
				$tpl     = sanitize_key( (string) $c_del['template'] );
				$allowed = $defaults['subscribe']['delivery']['allowedTemplates'];
				if ( ! in_array( $tpl, $allowed, true ) ) {
					$errors[] = lf_admin_text( 'Plantilla de suscripción no permitida.', 'Unsupported subscriber template.' );
					$tpl      = $prev['subscribe']['delivery']['template'];
				}
				$clean['subscribe']['delivery']['template'] = $tpl;
			}
		}
		if ( isset( $c_del['retentionDays'] ) && is_numeric( $c_del['retentionDays'] ) ) {
			$clean[ $form_key ]['delivery']['retentionDays'] = max( 0, min( 3650, (int) $c_del['retentionDays'] ) );
		}
	}

	$clean['version'] = max( 1, (int) ( $prev['version'] ?? 1 ) );
	return array(
		'settings' => $clean,
		'errors'   => array_values( array_unique( $errors ) ),
	);
}

function lf_forms_save_settings( array $candidate, bool $preview = false ): array {
	$previous = lf_forms_settings_get( $preview );
	$result   = lf_forms_sanitize_settings( $candidate, $previous );
	$next     = $result['settings'];
	$option   = $preview ? LF_FORM_SETTINGS_PREVIEW_OPTION : LF_FORM_SETTINGS_OPTION;

	if ( ! $preview && empty( $result['errors'] ) ) {
		$revisions = get_option( LF_FORM_SETTINGS_REVISIONS_OPTION, array() );
		if ( ! is_array( $revisions ) ) {
			$revisions = array();
		}
		array_unshift(
			$revisions,
			array(
				'id'         => wp_generate_uuid4(),
				'created_at' => current_time( 'mysql' ),
				'user_id'    => get_current_user_id(),
				'settings'   => $previous,
			)
		);
		update_option( LF_FORM_SETTINGS_REVISIONS_OPTION, array_slice( $revisions, 0, 15 ), false );
		$next['version'] = (int) ( $previous['version'] ?? 1 ) + 1;
	}

	update_option( $option, $next, false );
	if ( ! $preview && function_exists( 'lf_trigger_revalidate_payload' ) ) {
		lf_trigger_revalidate_payload( array( 'siteSettings' => true ) );
	}
	return array(
		'settings' => $next,
		'errors'   => $result['errors'],
	);
}

function lf_forms_restore_revision( string $revision_id ): bool {
	$revisions = get_option( LF_FORM_SETTINGS_REVISIONS_OPTION, array() );
	if ( ! is_array( $revisions ) ) {
		return false;
	}
	foreach ( $revisions as $rev ) {
		if ( ( $rev['id'] ?? '' ) === $revision_id && is_array( $rev['settings'] ?? null ) ) {
			$current      = lf_forms_settings_get( false );
			$restored     = lf_forms_merge_defaults( $rev['settings'], lf_forms_default_settings() );
			$restored['version'] = (int) ( $current['version'] ?? 1 ) + 1;
			update_option( LF_FORM_SETTINGS_OPTION, $restored, false );
			return true;
		}
	}
	return false;
}

function lf_forms_sort_public_fields( array $fields, string $locale ): array {
	$list = array();
	foreach ( $fields as $name => $cfg ) {
		if ( empty( $cfg['enabled'] ) ) {
			continue;
		}
		$loc = $cfg[ $locale ] ?? array();
		$item = array(
			'name'        => $name,
			'type'        => (string) ( $cfg['type'] ?? 'text' ),
			'enabled'     => true,
			'required'    => ! empty( $cfg['required'] ),
			'order'       => (int) ( $cfg['order'] ?? 10 ),
			'label'       => (string) ( $loc['label'] ?? '' ),
			'placeholder' => (string) ( $loc['placeholder'] ?? '' ),
			'helpText'    => (string) ( $loc['helpText'] ?? '' ),
		);
		if ( 'service' === $name && ! empty( $cfg['options'][ $locale ] ) && is_array( $cfg['options'][ $locale ] ) ) {
			$item['options'] = array_values( $cfg['options'][ $locale ] );
		}
		$list[] = $item;
	}
	usort(
		$list,
		static function ( array $a, array $b ): int {
			return $a['order'] <=> $b['order'];
		}
	);
	return $list;
}

function lf_forms_public_payload( string $locale, bool $preview = false ): array {
	$locale   = 'en' === $locale ? 'en' : 'es';
	$settings = lf_forms_settings_get( $preview );

	$contact_loc    = $settings['contact']['locales'][ $locale ];
	$subscribe_loc  = $settings['subscribe']['locales'][ $locale ];
	$contact_fields = lf_forms_sort_public_fields( $settings['contact']['fields'], $locale );
	$sub_fields     = lf_forms_sort_public_fields( $settings['subscribe']['fields'], $locale );

	return array(
		'version'   => (int) $settings['version'],
		'locale'    => $locale,
		'contact'   => array(
			'formTitle'      => (string) $contact_loc['formTitle'],
			'submitLabel'    => (string) $contact_loc['submitLabel'],
			'sendingLabel'   => (string) $contact_loc['sendingLabel'],
			'successMessage' => (string) $contact_loc['successMessage'],
			'errors'         => $contact_loc['errors'],
			'fields'         => $contact_fields,
			'serviceOptions' => array_values( $settings['contact']['fields']['service']['options'][ $locale ] ?? array() ),
		),
		'subscribe' => array(
			'label'          => (string) $subscribe_loc['label'],
			'placeholder'    => (string) $subscribe_loc['placeholder'],
			'submitLabel'    => (string) $subscribe_loc['submitLabel'],
			'sendingLabel'   => (string) $subscribe_loc['sendingLabel'],
			'successMessage' => (string) $subscribe_loc['successMessage'],
			'errors'         => $subscribe_loc['errors'],
			'fields'         => $sub_fields,
		),
	);
}

function lf_forms_delivery_policy( string $form_type ): array {
	$settings = lf_forms_settings_get( false );
	if ( 'subscribe' === $form_type ) {
		return array(
			'brevoListId' => (int) ( $settings['subscribe']['delivery']['brevoListId'] ?? 1 ),
			'template'    => (string) ( $settings['subscribe']['delivery']['template'] ?? 'welcome' ),
		);
	}
	return array(
		'recipients' => array_values( $settings['contact']['delivery']['recipients'] ?? array( lf_forms_default_contact_email() ) ),
		'template'   => (string) ( $settings['contact']['delivery']['template'] ?? 'default' ),
	);
}

function lf_forms_find_by_idempotency( string $post_type, string $idempotency_key ): int {
	if ( '' === $idempotency_key ) {
		return 0;
	}
	$found = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_lf_idempotency_key',
			'meta_value'     => $idempotency_key,
		)
	);
	return ! empty( $found ) ? (int) $found[0] : 0;
}

function lf_forms_sanitize_idempotency_key( $raw ): string {
	$key = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $raw );
	return ( is_string( $key ) && strlen( $key ) >= 8 ) ? substr( $key, 0, 80 ) : '';
}

function lf_forms_validate_contact_payload( array $params ) {
	$allowed = array( 'name', 'email', 'org', 'country', 'service', 'message', 'consent', 'locale', 'formVersion', 'idempotencyKey' );
	$unknown = array_diff( array_keys( $params ), $allowed );
	if ( ! empty( $unknown ) ) {
		return new WP_Error( 'unknown_field', 'Se recibió un campo no permitido.', array( 'status' => 400, 'field' => (string) reset( $unknown ) ) );
	}

	$locale = sanitize_key( (string) ( $params['locale'] ?? 'es' ) );
	if ( ! in_array( $locale, array( 'es', 'en' ), true ) ) {
		return new WP_Error( 'invalid_payload', 'Idioma no permitido.', array( 'status' => 400, 'field' => 'locale' ) );
	}

	$settings = lf_forms_settings_get( false );
	$fields   = $settings['contact']['fields'];

	$name    = sanitize_text_field( (string) ( $params['name'] ?? '' ) );
	$email   = sanitize_email( (string) ( $params['email'] ?? '' ) );
	$org     = sanitize_text_field( (string) ( $params['org'] ?? '' ) );
	$country = sanitize_text_field( (string) ( $params['country'] ?? '' ) );
	$service = sanitize_text_field( (string) ( $params['service'] ?? '' ) );
	$message = sanitize_textarea_field( (string) ( $params['message'] ?? '' ) );
	$consent = ! empty( $params['consent'] ) && 'false' !== (string) $params['consent'];

	$raw_values = compact( 'org', 'country', 'service' );
	foreach ( array( 'org', 'country', 'service' ) as $opt_key ) {
		if ( empty( $fields[ $opt_key ]['enabled'] ) && '' !== trim( $raw_values[ $opt_key ] ) ) {
			return new WP_Error( 'unknown_field', 'Campo deshabilitado.', array( 'status' => 400, 'field' => $opt_key ) );
		}
		if ( ! empty( $fields[ $opt_key ]['enabled'] ) && ! empty( $fields[ $opt_key ]['required'] ) && '' === trim( $raw_values[ $opt_key ] ) ) {
			return new WP_Error( 'invalid_payload', 'Falta un campo obligatorio.', array( 'status' => 400, 'field' => $opt_key ) );
		}
	}

	if ( empty( $fields['consent']['enabled'] ) && array_key_exists( 'consent', $params ) && $consent ) {
		return new WP_Error( 'unknown_field', 'Campo de consentimiento deshabilitado.', array( 'status' => 400, 'field' => 'consent' ) );
	}
	if ( ! empty( $fields['consent']['enabled'] ) && ! empty( $fields['consent']['required'] ) && ! $consent ) {
		return new WP_Error( 'consent_required', 'Falta aceptar el consentimiento.', array( 'status' => 400, 'field' => 'consent' ) );
	}

	$name_len    = function_exists( 'mb_strlen' ) ? mb_strlen( trim( $name ) ) : strlen( trim( $name ) );
	$message_len = function_exists( 'mb_strlen' ) ? mb_strlen( trim( $message ) ) : strlen( trim( $message ) );
	if ( $name_len < 2 || ! is_email( $email ) || $message_len < 10 ) {
		return new WP_Error( 'invalid_payload', 'Faltan campos obligatorios o son inválidos.', array( 'status' => 400 ) );
	}

	if ( '' !== trim( $service ) ) {
		$valid_options = $fields['service']['options'][ $locale ] ?? array();
		if ( ! in_array( trim( $service ), $valid_options, true ) ) {
			return new WP_Error( 'invalid_option', 'La opción de servicio seleccionada ya no está disponible.', array( 'status' => 400, 'field' => 'service' ) );
		}
	}

	return array(
		'name'           => trim( $name ),
		'email'          => $email,
		'org'            => trim( $org ),
		'country'        => trim( $country ),
		'service'        => trim( $service ),
		'message'        => trim( $message ),
		'consent'        => $consent,
		'locale'         => $locale,
		'formVersion'    => isset( $params['formVersion'] ) ? max( 1, (int) $params['formVersion'] ) : (int) $settings['version'],
		'idempotencyKey' => lf_forms_sanitize_idempotency_key( $params['idempotencyKey'] ?? '' ),
	);
}

function lf_forms_validate_subscribe_payload( array $params ) {
	$allowed = array( 'email', 'consent', 'locale', 'formVersion', 'idempotencyKey', 'sync', 'submittedAt' );
	$unknown = array_diff( array_keys( $params ), $allowed );
	if ( ! empty( $unknown ) ) {
		return new WP_Error( 'unknown_field', 'Se recibió un campo no permitido.', array( 'status' => 400, 'field' => (string) reset( $unknown ) ) );
	}

	$locale = sanitize_key( (string) ( $params['locale'] ?? 'es' ) );
	if ( ! in_array( $locale, array( 'es', 'en' ), true ) ) {
		return new WP_Error( 'invalid_email', 'Idioma no permitido.', array( 'status' => 400, 'field' => 'locale' ) );
	}

	$settings = lf_forms_settings_get( false );
	$fields   = $settings['subscribe']['fields'];
	$email    = sanitize_email( (string) ( $params['email'] ?? '' ) );
	$consent  = ! empty( $params['consent'] ) && 'false' !== (string) $params['consent'];

	if ( empty( $fields['consent']['enabled'] ) && array_key_exists( 'consent', $params ) && $consent ) {
		return new WP_Error( 'unknown_field', 'Campo de consentimiento deshabilitado.', array( 'status' => 400, 'field' => 'consent' ) );
	}
	if ( ! empty( $fields['consent']['enabled'] ) && ! empty( $fields['consent']['required'] ) && ! $consent ) {
		return new WP_Error( 'consent_required', 'Falta aceptar el consentimiento.', array( 'status' => 400, 'field' => 'consent' ) );
	}
	if ( ! is_email( $email ) ) {
		return new WP_Error( 'invalid_email', 'Correo electrónico inválido.', array( 'status' => 400, 'field' => 'email' ) );
	}

	return array(
		'email'          => strtolower( trim( $email ) ),
		'consent'        => $consent,
		'locale'         => $locale,
		'formVersion'    => isset( $params['formVersion'] ) ? max( 1, (int) $params['formVersion'] ) : (int) $settings['version'],
		'idempotencyKey' => lf_forms_sanitize_idempotency_key( $params['idempotencyKey'] ?? '' ),
		'sync'           => ! empty( $params['sync'] ),
		'submittedAt'    => isset( $params['submittedAt'] ) && is_numeric( $params['submittedAt'] ) ? (int) $params['submittedAt'] : time(),
	);
}

function lf_forms_update_delivery_state( int $post_id, string $status, string $error_code = '' ): array {
	$allowed = array( 'pending', 'sent', 'failed', 'blocked_unsubscribed' );
	$status  = in_array( $status, $allowed, true ) ? $status : 'failed';
	$attempts = (int) get_post_meta( $post_id, '_lf_delivery_attempts', true );
	$attempts++;
	$clean_code = preg_replace( '/[^a-zA-Z0-9_:-]/', '', $error_code );
	$clean_code = is_string( $clean_code ) ? substr( $clean_code, 0, 64 ) : '';

	update_post_meta( $post_id, '_lf_delivery_status', $status );
	update_post_meta( $post_id, '_lf_delivery_attempts', $attempts );
	update_post_meta( $post_id, '_lf_delivery_last_attempt_at', gmdate( 'c' ) );
	update_post_meta( $post_id, '_lf_delivery_error_code', $clean_code );

	return array(
		'id'       => $post_id,
		'status'   => $status,
		'attempts' => $attempts,
		'error'    => $clean_code,
	);
}

function lf_forms_dispatch_notification( int $post_id ): array {
	$post = get_post( $post_id );
	if ( ! $post || ! in_array( $post->post_type, array( 'lf_contact', 'lf_subscriber' ), true ) ) {
		return array( 'ok' => false, 'status' => 'failed', 'error' => 'invalid_record' );
	}

	if ( 'lf_subscriber' === $post->post_type && '1' === (string) get_post_meta( $post_id, '_lf_unsubscribed', true ) ) {
		$updated = lf_forms_update_delivery_state( $post_id, 'blocked_unsubscribed', 'unsubscribed' );
		return array( 'ok' => false, 'status' => $updated['status'], 'error' => 'unsubscribed' );
	}

	$policy   = lf_forms_delivery_policy( 'lf_subscriber' === $post->post_type ? 'subscribe' : 'contact' );
	$override = apply_filters( 'lf_dispatch_form_notification', null, $post_id, $policy );
	if ( is_array( $override ) ) {
		$ok      = ! empty( $override['ok'] );
		$code    = (string) ( $override['error'] ?? ( $ok ? '' : 'dispatch_failed' ) );
		$updated = lf_forms_update_delivery_state( $post_id, $ok ? 'sent' : 'failed', $code );
		return array( 'ok' => $ok, 'status' => $updated['status'], 'error' => $updated['error'] );
	}

	if ( 'lf_contact' === $post->post_type ) {
		$recipients = $policy['recipients'];
		$name       = (string) get_post_meta( $post_id, '_lf_name', true );
		$email      = (string) get_post_meta( $post_id, '_lf_email', true );
		$org        = (string) get_post_meta( $post_id, '_lf_org', true );
		$country    = (string) get_post_meta( $post_id, '_lf_country', true );
		$service    = (string) get_post_meta( $post_id, '_lf_service', true );
		$message    = (string) get_post_meta( $post_id, '_lf_message', true );
		$subject    = 'brief' === $policy['template']
			? '[LF] Consulta #' . $post_id
			: 'Nuevo contacto desde Libertarian Forum: ' . $name;
		$body       = implode( "\n", array( "Nombre: $name", "Email: $email", "Organización: $org", "País: $country", "Servicio: $service", '', $message ) );
		$sent       = wp_mail( $recipients, $subject, $body );
		$updated    = lf_forms_update_delivery_state( $post_id, $sent ? 'sent' : 'failed', $sent ? '' : 'wp_mail_failed' );
		return array( 'ok' => (bool) $sent, 'status' => $updated['status'], 'error' => $updated['error'] );
	}

	$updated = lf_forms_update_delivery_state( $post_id, 'failed', 'retry_requires_webhook_or_filter' );
	return array( 'ok' => false, 'status' => $updated['status'], 'error' => $updated['error'] );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'lf/v1',
			'/form-schema',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => function ( WP_REST_Request $request ) {
					return '1' !== (string) $request->get_param( 'preview' ) || lf_verify_secret_header( $request );
				},
				'callback'            => function ( WP_REST_Request $request ) {
					$locale   = sanitize_key( (string) $request->get_param( 'locale' ) );
					$preview  = '1' === (string) $request->get_param( 'preview' );
					$response = rest_ensure_response( lf_forms_public_payload( $locale, $preview ) );
					$response->header( 'Cache-Control', $preview ? 'private, no-store, max-age=0' : 'public, max-age=120' );
					return $response;
				},
			)
		);

		register_rest_route(
			'lf/v1',
			'/forms/delivery',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => 'lf_verify_secret_header',
				'callback'            => function ( WP_REST_Request $request ) {
					$params  = $request->get_json_params();
					$post_id = (int) ( $params['id'] ?? 0 );
					$post    = get_post( $post_id );
					if ( ! $post || ! in_array( $post->post_type, array( 'lf_contact', 'lf_subscriber' ), true ) ) {
						return new WP_Error( 'not_found', 'Registro no encontrado.', array( 'status' => 404 ) );
					}
					if ( 'lf_subscriber' === $post->post_type && '1' === (string) get_post_meta( $post_id, '_lf_unsubscribed', true ) ) {
						return rest_ensure_response( lf_forms_update_delivery_state( $post_id, 'blocked_unsubscribed', 'unsubscribed' ) );
					}
					$status     = sanitize_key( (string) ( $params['status'] ?? 'failed' ) );
					$error_code = sanitize_text_field( (string) ( $params['errorCode'] ?? '' ) );
					return rest_ensure_response( lf_forms_update_delivery_state( $post_id, $status, $error_code ) );
				},
			)
		);
	}
);

function lf_forms_sanitize_csv_cell( string $value ): string {
	$trimmed = ltrim( $value );
	if ( '' !== $trimmed && in_array( $trimmed[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
		return "'" . $value;
	}
	return $value;
}

function lf_forms_purge_expired( string $post_type ): int {
	if ( ! in_array( $post_type, array( 'lf_contact', 'lf_subscriber' ), true ) ) {
		return 0;
	}
	$settings = lf_forms_settings_get( false );
	$days     = 'lf_subscriber' === $post_type
		? (int) $settings['subscribe']['delivery']['retentionDays']
		: (int) $settings['contact']['delivery']['retentionDays'];
	if ( $days <= 0 ) {
		return 0;
	}
	$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
	$ids    = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'fields'         => 'ids',
			'date_query'     => array( array( 'before' => $cutoff, 'inclusive' => false ) ),
		)
	);
	$deleted = 0;
	foreach ( $ids as $id ) {
		if ( wp_delete_post( (int) $id, true ) ) {
			$deleted++;
		}
	}
	return $deleted;
}

/**
 * Menú de configuración de formularios en WP Admin (solo manage_options).
 */
add_action(
	'admin_menu',
	function () {
		add_submenu_page(
			'edit.php?post_type=lf_contact',
			lf_admin_text( 'Configurar formularios', 'Form settings' ),
			lf_admin_text( 'Configurar formularios', 'Form settings' ),
			'manage_options',
			'lf-form-settings',
			'lf_forms_render_settings_page'
		);
	}
);

function lf_forms_render_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html( lf_admin_text( 'No tienes permiso para configurar formularios.', 'You do not have permission to configure forms.' ) ), 403 );
	}

	$errors = array();
	$notice = '';

	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['lf_form_settings_nonce'] ) ) {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lf_form_settings_nonce'] ) ), 'lf_save_form_settings' ) ) {
			wp_die( esc_html( lf_admin_text( 'Nonce inválido.', 'Invalid nonce.' ) ), 403 );
		}
		if ( isset( $_POST['lf_restore_revision'] ) ) {
			$rev_id = sanitize_text_field( wp_unslash( $_POST['lf_restore_revision'] ) );
			$notice = lf_forms_restore_revision( $rev_id )
				? lf_admin_text( 'Se restauró la definición anterior de formularios.', 'Previous form definition restored.' )
				: lf_admin_text( 'No se encontró la revisión solicitada.', 'Requested revision was not found.' );
		} elseif ( isset( $_POST['lf_purge_type'] ) ) {
			$ptype  = sanitize_key( wp_unslash( $_POST['lf_purge_type'] ) );
			$count  = lf_forms_purge_expired( $ptype );
			$notice = sprintf( lf_admin_text( 'Registros vencidos eliminados: %d.', 'Expired records deleted: %d.' ), $count );
		} elseif ( isset( $_POST['lf_form_settings'] ) && is_array( $_POST['lf_form_settings'] ) ) {
			$raw     = wp_unslash( $_POST['lf_form_settings'] );
			$preview = 'draft' === sanitize_key( (string) ( $_POST['lf_save_mode'] ?? 'publish' ) );
			$res     = lf_forms_save_settings( $raw, $preview );
			$errors  = $res['errors'];
			if ( empty( $errors ) ) {
				$notice = $preview
					? lf_admin_text( 'Borrador de formularios guardado.', 'Form draft saved.' )
					: sprintf( lf_admin_text( 'Formularios publicados (versión %d).', 'Forms published (version %d).' ), (int) $res['settings']['version'] );
			}
		}
	}

	$settings  = lf_forms_settings_get( false );
	$revisions = get_option( LF_FORM_SETTINGS_REVISIONS_OPTION, array() );
	if ( ! is_array( $revisions ) ) {
		$revisions = array();
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html( lf_admin_text( 'Configuración de formularios', 'Form Settings' ) ); ?></h1>
		<p class="description">
			<?php echo esc_html( sprintf( lf_admin_text( 'Versión activa: %d. Los campos esenciales permanecen protegidos.', 'Active version: %d. Essential fields remain locked.', ), (int) $settings['version'] ) ); ?>
		</p>
		<?php if ( '' !== $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
		<?php endif; ?>
		<?php foreach ( $errors as $err ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $err ); ?></p></div>
		<?php endforeach; ?>

		<form method="post">
			<?php wp_nonce_field( 'lf_save_form_settings', 'lf_form_settings_nonce' ); ?>
			<h2><?php echo esc_html( lf_admin_text( 'Formulario de Contacto', 'Contact Form' ) ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php echo esc_html( lf_admin_text( 'Título (ES / EN)', 'Title (ES / EN)' ) ); ?></th>
					<td>
						<input type="text" class="regular-text" name="lf_form_settings[contact][locales][es][formTitle]" value="<?php echo esc_attr( $settings['contact']['locales']['es']['formTitle'] ); ?>" />
						<input type="text" class="regular-text" name="lf_form_settings[contact][locales][en][formTitle]" value="<?php echo esc_attr( $settings['contact']['locales']['en']['formTitle'] ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html( lf_admin_text( 'Mensaje de éxito (ES / EN)', 'Success message (ES / EN)' ) ); ?></th>
					<td>
						<input type="text" class="regular-text" name="lf_form_settings[contact][locales][es][successMessage]" value="<?php echo esc_attr( $settings['contact']['locales']['es']['successMessage'] ); ?>" />
						<input type="text" class="regular-text" name="lf_form_settings[contact][locales][en][successMessage]" value="<?php echo esc_attr( $settings['contact']['locales']['en']['successMessage'] ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html( lf_admin_text( 'Opciones de servicio (1 por línea)', 'Service options (1 per line)' ) ); ?></th>
					<td>
						<label>ES<br /><textarea rows="6" cols="40" name="lf_form_settings[contact][fields][service][options][es]"><?php echo esc_textarea( implode( "\n", $settings['contact']['fields']['service']['options']['es'] ) ); ?></textarea></label>
						<label>EN<br /><textarea rows="6" cols="40" name="lf_form_settings[contact][fields][service][options][en]"><?php echo esc_textarea( implode( "\n", $settings['contact']['fields']['service']['options']['en'] ) ); ?></textarea></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html( lf_admin_text( 'Destinatarios verificados y plantilla', 'Verified recipients & template' ) ); ?></th>
					<td>
						<input type="text" class="large-text" name="lf_form_settings[contact][delivery][recipients]" value="<?php echo esc_attr( implode( ', ', $settings['contact']['delivery']['recipients'] ) ); ?>" />
						<p class="description"><?php echo esc_html( lf_admin_text( 'Correos separados por coma. Destinatarios de prueba aparte:', 'Comma-separated emails. Separate test recipients:' ) ); ?></p>
						<input type="text" class="large-text" name="lf_form_settings[contact][delivery][testRecipients]" value="<?php echo esc_attr( implode( ', ', $settings['contact']['delivery']['testRecipients'] ) ); ?>" placeholder="qa@libertarianforum.org" />
						<select name="lf_form_settings[contact][delivery][template]">
							<option value="default" <?php selected( $settings['contact']['delivery']['template'], 'default' ); ?>>default</option>
							<option value="brief" <?php selected( $settings['contact']['delivery']['template'], 'brief' ); ?>>brief</option>
						</select>
						<label><?php echo esc_html( lf_admin_text( 'Retención (días):', 'Retention (days):' ) ); ?>
							<input type="number" min="0" max="3650" name="lf_form_settings[contact][delivery][retentionDays]" value="<?php echo esc_attr( (string) $settings['contact']['delivery']['retentionDays'] ); ?>" />
						</label>
					</td>
				</tr>
			</table>

			<h3><?php echo esc_html( lf_admin_text( 'Campos del formulario de contacto', 'Contact form fields' ) ); ?></h3>
			<table class="widefat striped">
				<thead><tr><th>Campo</th><th>Orden</th><th>Activo</th><th>Obligatorio</th><th>Etiqueta ES</th><th>Etiqueta EN</th></tr></thead>
				<tbody>
				<?php foreach ( $settings['contact']['fields'] as $fkey => $fcfg ) : ?>
					<?php $essential = ! empty( $fcfg['essential'] ); ?>
					<tr>
						<td><strong><?php echo esc_html( $fkey ); ?></strong><?php echo $essential ? ' (esencial)' : ''; ?></td>
						<td><input type="number" min="1" max="50" style="width:65px" name="lf_form_settings[contact][fields][<?php echo esc_attr( $fkey ); ?>][order]" value="<?php echo esc_attr( (string) $fcfg['order'] ); ?>" /></td>
						<td><input type="checkbox" name="lf_form_settings[contact][fields][<?php echo esc_attr( $fkey ); ?>][enabled]" value="1" <?php checked( ! empty( $fcfg['enabled'] ) ); ?> <?php disabled( $essential ); ?> /></td>
						<td><input type="checkbox" name="lf_form_settings[contact][fields][<?php echo esc_attr( $fkey ); ?>][required]" value="1" <?php checked( ! empty( $fcfg['required'] ) ); ?> <?php disabled( $essential ); ?> /></td>
						<td><input type="text" name="lf_form_settings[contact][fields][<?php echo esc_attr( $fkey ); ?>][es][label]" value="<?php echo esc_attr( $fcfg['es']['label'] ); ?>" /></td>
						<td><input type="text" name="lf_form_settings[contact][fields][<?php echo esc_attr( $fkey ); ?>][en][label]" value="<?php echo esc_attr( $fcfg['en']['label'] ); ?>" /></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<h2 style="margin-top:24px;"><?php echo esc_html( lf_admin_text( 'Formulario de Suscripción', 'Subscribe Form' ) ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php echo esc_html( lf_admin_text( 'Éxito y Lista Brevo', 'Success & Brevo List ID' ) ); ?></th>
					<td>
						<input type="text" class="regular-text" name="lf_form_settings[subscribe][locales][es][successMessage]" value="<?php echo esc_attr( $settings['subscribe']['locales']['es']['successMessage'] ); ?>" />
						<input type="text" class="regular-text" name="lf_form_settings[subscribe][locales][en][successMessage]" value="<?php echo esc_attr( $settings['subscribe']['locales']['en']['successMessage'] ); ?>" />
						<label>Brevo List ID <input type="number" min="1" name="lf_form_settings[subscribe][delivery][brevoListId]" value="<?php echo esc_attr( (string) $settings['subscribe']['delivery']['brevoListId'] ); ?>" /></label>
						<label><?php echo esc_html( lf_admin_text( 'Retención (días):', 'Retention (days):' ) ); ?>
							<input type="number" min="0" max="3650" name="lf_form_settings[subscribe][delivery][retentionDays]" value="<?php echo esc_attr( (string) $settings['subscribe']['delivery']['retentionDays'] ); ?>" />
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html( lf_admin_text( 'Consentimiento suscripción', 'Subscribe consent checkbox' ) ); ?></th>
					<td>
						<label><input type="checkbox" name="lf_form_settings[subscribe][fields][consent][enabled]" value="1" <?php checked( ! empty( $settings['subscribe']['fields']['consent']['enabled'] ) ); ?> /> <?php echo esc_html( lf_admin_text( 'Mostrar casilla', 'Show checkbox' ) ); ?></label>
						<label style="margin-left:12px;"><input type="checkbox" name="lf_form_settings[subscribe][fields][consent][required]" value="1" <?php checked( ! empty( $settings['subscribe']['fields']['consent']['required'] ) ); ?> /> <?php echo esc_html( lf_admin_text( 'Obligatorio', 'Required' ) ); ?></label>
						<br /><br />
						<input type="text" class="regular-text" name="lf_form_settings[subscribe][fields][consent][es][label]" value="<?php echo esc_attr( $settings['subscribe']['fields']['consent']['es']['label'] ); ?>" />
						<input type="text" class="regular-text" name="lf_form_settings[subscribe][fields][consent][en][label]" value="<?php echo esc_attr( $settings['subscribe']['fields']['consent']['en']['label'] ); ?>" />
					</td>
				</tr>
			</table>

			<p class="submit">
				<button type="submit" name="lf_save_mode" value="publish" class="button button-primary"><?php echo esc_html( lf_admin_text( 'Publicar configuración', 'Publish settings' ) ); ?></button>
				<button type="submit" name="lf_save_mode" value="draft" class="button"><?php echo esc_html( lf_admin_text( 'Guardar borrador', 'Save draft' ) ); ?></button>
			</p>
		</form>

		<?php if ( ! empty( $revisions ) ) : ?>
			<h2><?php echo esc_html( lf_admin_text( 'Historial y reversión', 'Revision history' ) ); ?></h2>
			<form method="post" style="display:flex;gap:8px;align-items:center;">
				<?php wp_nonce_field( 'lf_save_form_settings', 'lf_form_settings_nonce' ); ?>
				<select name="lf_restore_revision">
					<?php foreach ( $revisions as $rev ) : ?>
						<option value="<?php echo esc_attr( (string) ( $rev['id'] ?? '' ) ); ?>">
							<?php echo esc_html( (string) ( $rev['created_at'] ?? '' ) . ' (v' . (int) ( $rev['settings']['version'] ?? 1 ) . ')' ); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="button"><?php echo esc_html( lf_admin_text( 'Restaurar revisión', 'Restore revision' ) ); ?></button>
			</form>
		<?php endif; ?>

		<h2 style="margin-top:24px;"><?php echo esc_html( lf_admin_text( 'Depuración por retención', 'Retention cleanup' ) ); ?></h2>
		<form method="post" style="display:flex;gap:8px;">
			<?php wp_nonce_field( 'lf_save_form_settings', 'lf_form_settings_nonce' ); ?>
			<button type="submit" name="lf_purge_type" value="lf_contact" class="button"><?php echo esc_html( lf_admin_text( 'Purgar contactos vencidos', 'Purge expired contacts' ) ); ?></button>
			<button type="submit" name="lf_purge_type" value="lf_subscriber" class="button"><?php echo esc_html( lf_admin_text( 'Purgar suscriptores vencidos', 'Purge expired subscribers' ) ); ?></button>
		</form>
	</div>
	<?php
}

/**
 * Metabox de gestión privada para lf_contact y lf_subscriber + acciones seguras.
 */
add_action(
	'add_meta_boxes',
	function () {
		add_meta_box(
			'lf_private_record_box',
			lf_admin_text( 'Gestión del registro y entrega', 'Record & delivery management' ),
			'lf_forms_render_record_metabox',
			array( 'lf_contact', 'lf_subscriber' ),
			'normal',
			'high'
		);
	}
);

function lf_forms_render_record_metabox( WP_Post $post ): void {
	$status       = (string) get_post_meta( $post->ID, '_lf_delivery_status', true ) ?: 'pending';
	$attempts     = (int) get_post_meta( $post->ID, '_lf_delivery_attempts', true );
	$error_code   = (string) get_post_meta( $post->ID, '_lf_delivery_error_code', true );
	$form_version = (int) get_post_meta( $post->ID, '_lf_form_version', true ) ?: 1;
	$locale       = strtoupper( (string) get_post_meta( $post->ID, '_lf_locale', true ) ?: 'ES' );
	$consent_at   = (string) get_post_meta( $post->ID, '_lf_consent_at', true );
	$nonce        = wp_create_nonce( 'lf_record_action_' . $post->ID );
	?>
	<table class="widefat striped" style="margin-bottom:12px;">
		<tbody>
			<tr><th><?php echo esc_html( lf_admin_text( 'Email', 'Email' ) ); ?></th><td><?php echo esc_html( (string) get_post_meta( $post->ID, '_lf_email', true ) ); ?></td></tr>
			<tr><th><?php echo esc_html( lf_admin_text( 'Idioma / Versión', 'Locale / Version' ) ); ?></th><td><?php echo esc_html( $locale . ' · v' . $form_version ); ?></td></tr>
			<tr><th><?php echo esc_html( lf_admin_text( 'Estado de entrega', 'Delivery status' ) ); ?></th><td><strong><?php echo esc_html( $status ); ?></strong> (<?php echo esc_html( sprintf( '%d intentos', $attempts ) ); ?>) <?php echo '' !== $error_code ? '· <code>' . esc_html( $error_code ) . '</code>' : ''; ?></td></tr>
			<?php if ( '' !== $consent_at ) : ?>
				<tr><th><?php echo esc_html( lf_admin_text( 'Consentimiento registrado', 'Recorded consent' ) ); ?></th><td><?php echo esc_html( $consent_at ); ?></td></tr>
			<?php endif; ?>
			<?php if ( 'lf_contact' === $post->post_type ) : ?>
				<?php $attention = (string) get_post_meta( $post->ID, '_lf_contact_status', true ) ?: 'new'; ?>
				<tr><th><?php echo esc_html( lf_admin_text( 'Atención', 'Attention state' ) ); ?></th><td><strong><?php echo esc_html( $attention ); ?></strong></td></tr>
				<tr><th><?php echo esc_html( lf_admin_text( 'Organización / País / Servicio', 'Org / Country / Service' ) ); ?></th><td><?php echo esc_html( trim( (string) get_post_meta( $post->ID, '_lf_org', true ) . ' · ' . (string) get_post_meta( $post->ID, '_lf_country', true ) . ' · ' . (string) get_post_meta( $post->ID, '_lf_service', true ), ' ·' ) ); ?></td></tr>
				<tr><th><?php echo esc_html( lf_admin_text( 'Mensaje', 'Message' ) ); ?></th><td><pre style="white-space:pre-wrap;margin:0;"><?php echo esc_html( (string) get_post_meta( $post->ID, '_lf_message', true ) ); ?></pre></td></tr>
			<?php else : ?>
				<?php $unsub = '1' === (string) get_post_meta( $post->ID, '_lf_unsubscribed', true ); ?>
				<tr><th><?php echo esc_html( lf_admin_text( 'Estado de suscripción', 'Subscription status' ) ); ?></th><td><strong><?php echo esc_html( $unsub ? 'unsubscribed' : 'active' ); ?></strong></td></tr>
			<?php endif; ?>
		</tbody>
	</table>
	<p style="display:flex;gap:8px;flex-wrap:wrap;">
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=lf_record_manage&op=retry&post_id=' . $post->ID ), 'lf_record_action_' . $post->ID ) ); ?>"><?php echo esc_html( lf_admin_text( 'Reintentar notificación', 'Retry notification' ) ); ?></a>
			<?php if ( 'lf_contact' === $post->post_type ) : ?>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=lf_record_manage&op=attended&post_id=' . $post->ID ), 'lf_record_action_' . $post->ID ) ); ?>"><?php echo esc_html( lf_admin_text( 'Marcar atendido', 'Mark attended' ) ); ?></a>
			<?php else : ?>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=lf_record_manage&op=unsubscribe&post_id=' . $post->ID ), 'lf_record_action_' . $post->ID ) ); ?>"><?php echo esc_html( lf_admin_text( 'Dar de baja', 'Unsubscribe' ) ); ?></a>
			<?php endif; ?>
		<?php endif; ?>
	</p>
	<?php
}

function lf_forms_handle_record_manage( int $post_id, string $op ): array {
	$post = get_post( $post_id );
	if ( ! $post || ! in_array( $post->post_type, array( 'lf_contact', 'lf_subscriber' ), true ) ) {
		return array( 'ok' => false, 'code' => 'not_found' );
	}
	if ( 'retry' === $op ) {
		return lf_forms_dispatch_notification( $post_id );
	}
	if ( 'attended' === $op && 'lf_contact' === $post->post_type ) {
		update_post_meta( $post_id, '_lf_contact_status', 'attended' );
		update_post_meta( $post_id, '_lf_attended_at', gmdate( 'c' ) );
		return array( 'ok' => true, 'code' => 'attended' );
	}
	if ( 'unsubscribe' === $op && 'lf_subscriber' === $post->post_type ) {
		update_post_meta( $post_id, '_lf_unsubscribed', '1' );
		update_post_meta( $post_id, '_lf_unsubscribed_at', (string) time() );
		update_post_meta( $post_id, '_lf_delivery_status', 'blocked_unsubscribed' );
		return array( 'ok' => true, 'code' => 'unsubscribed' );
	}
	return array( 'ok' => false, 'code' => 'invalid_op' );
}

add_action(
	'admin_post_lf_record_manage',
	function () {
		$post_id = isset( $_GET['post_id'] ) ? (int) $_GET['post_id'] : 0;
		$op      = isset( $_GET['op'] ) ? sanitize_key( wp_unslash( $_GET['op'] ) ) : '';
		$nonce   = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( $nonce, 'lf_record_action_' . $post_id ) ) {
			wp_die( esc_html( lf_admin_text( 'No autorizado.', 'Unauthorized.' ) ), 403 );
		}

		lf_forms_handle_record_manage( $post_id, $op );
		wp_safe_redirect( get_edit_post_link( $post_id, 'raw' ) ?: admin_url() );
		exit;
	}
);

/**
 * Filtros, búsqueda por meta y exportación CSV protegida por permisos.
 */
add_action(
	'restrict_manage_posts',
	function ( string $post_type ) {
		if ( ! in_array( $post_type, array( 'lf_contact', 'lf_subscriber' ), true ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$status_f = isset( $_GET['lf_status_filter'] ) ? sanitize_key( wp_unslash( $_GET['lf_status_filter'] ) ) : '';
		$delivery = isset( $_GET['lf_delivery'] ) ? sanitize_key( wp_unslash( $_GET['lf_delivery'] ) ) : '';
		$locale   = isset( $_GET['lf_locale_filter'] ) ? sanitize_key( wp_unslash( $_GET['lf_locale_filter'] ) ) : '';
		?>
		<select name="lf_status_filter">
			<option value=""><?php echo esc_html( lf_admin_text( 'Todos los estados', 'All statuses' ) ); ?></option>
			<?php if ( 'lf_contact' === $post_type ) : ?>
				<option value="new" <?php selected( $status_f, 'new' ); ?>>new</option>
				<option value="attended" <?php selected( $status_f, 'attended' ); ?>>attended</option>
			<?php else : ?>
				<option value="active" <?php selected( $status_f, 'active' ); ?>>active</option>
				<option value="unsubscribed" <?php selected( $status_f, 'unsubscribed' ); ?>>unsubscribed</option>
			<?php endif; ?>
		</select>
		<select name="lf_delivery">
			<option value=""><?php echo esc_html( lf_admin_text( 'Todas las entregas', 'All deliveries' ) ); ?></option>
			<option value="pending" <?php selected( $delivery, 'pending' ); ?>>pending</option>
			<option value="sent" <?php selected( $delivery, 'sent' ); ?>>sent</option>
			<option value="failed" <?php selected( $delivery, 'failed' ); ?>>failed</option>
			<?php if ( 'lf_subscriber' === $post_type ) : ?>
				<option value="blocked_unsubscribed" <?php selected( $delivery, 'blocked_unsubscribed' ); ?>>blocked_unsubscribed</option>
			<?php endif; ?>
		</select>
		<select name="lf_locale_filter">
			<option value=""><?php echo esc_html( lf_admin_text( 'Todos los idiomas', 'All locales' ) ); ?></option>
			<option value="es" <?php selected( $locale, 'es' ); ?>>ES</option>
			<option value="en" <?php selected( $locale, 'en' ); ?>>EN</option>
		</select>
		<?php
		$export_url = wp_nonce_url( admin_url( 'admin-post.php?action=lf_export_form_records&type=' . $post_type ), 'lf_export_' . $post_type );
		echo '<a class="button" style="margin-left:4px;" href="' . esc_url( $export_url ) . '">' . esc_html( lf_admin_text( 'Exportar CSV', 'Export CSV' ) ) . '</a>';
	}
);

add_action(
	'pre_get_posts',
	function ( WP_Query $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}
		$post_type = $query->get( 'post_type' );
		if ( ! in_array( $post_type, array( 'lf_contact', 'lf_subscriber' ), true ) ) {
			return;
		}
		$meta_query = (array) $query->get( 'meta_query', array() );
		if ( ! empty( $_GET['lf_status_filter'] ) ) {
			$st = sanitize_key( wp_unslash( $_GET['lf_status_filter'] ) );
			if ( 'lf_contact' === $post_type ) {
				$meta_query[] = array( 'key' => '_lf_contact_status', 'value' => $st );
			} elseif ( 'unsubscribed' === $st ) {
				$meta_query[] = array( 'key' => '_lf_unsubscribed', 'value' => '1' );
			} elseif ( 'active' === $st ) {
				$meta_query[] = array(
					'relation' => 'OR',
					array( 'key' => '_lf_unsubscribed', 'value' => '0' ),
					array( 'key' => '_lf_unsubscribed', 'compare' => 'NOT EXISTS' ),
				);
			}
		}
		if ( ! empty( $_GET['lf_delivery'] ) ) {
			$meta_query[] = array( 'key' => '_lf_delivery_status', 'value' => sanitize_key( wp_unslash( $_GET['lf_delivery'] ) ) );
		}
		if ( ! empty( $_GET['lf_locale_filter'] ) ) {
			$meta_query[] = array( 'key' => '_lf_locale', 'value' => sanitize_key( wp_unslash( $_GET['lf_locale_filter'] ) ) );
		}
		if ( ! empty( $meta_query ) ) {
			$query->set( 'meta_query', $meta_query );
		}
	}
);

add_filter(
	'posts_where',
	function ( string $where, WP_Query $query ) {
		global $wpdb;
		if ( ! is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
			return $where;
		}
		$post_type = $query->get( 'post_type' );
		$term      = (string) $query->get( 's' );
		if ( '' === $term || ! in_array( $post_type, array( 'lf_contact', 'lf_subscriber' ), true ) ) {
			return $where;
		}
		$like = '%' . $wpdb->esc_like( $term ) . '%';
		$sub  = $wpdb->prepare(
			"EXISTS (SELECT 1 FROM {$wpdb->postmeta} lf_pm WHERE lf_pm.post_id = {$wpdb->posts}.ID AND lf_pm.meta_key IN ('_lf_email','_lf_name','_lf_org','_lf_service') AND lf_pm.meta_value LIKE %s)",
			$like
		);
		return preg_replace( '/\(\s*' . preg_quote( $wpdb->posts, '/' ) . '\.post_title\s+LIKE/', "($sub OR {$wpdb->posts}.post_title LIKE", $where, 1 ) ?: $where;
	},
	10,
	2
);

function lf_forms_build_csv_rows( string $post_type ): array {
	if ( ! in_array( $post_type, array( 'lf_contact', 'lf_subscriber' ), true ) ) {
		return array();
	}
	$posts = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => 1000,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	$rows = array();
	if ( 'lf_contact' === $post_type ) {
		$rows[] = array( 'ID', 'Date', 'Locale', 'Status', 'Delivery', 'FormVersion', 'Name', 'Email', 'Org', 'Country', 'Service', 'Message' );
		foreach ( $posts as $p ) {
			$rows[] = array_map(
				'lf_forms_sanitize_csv_cell',
				array(
					(string) $p->ID,
					$p->post_date,
					(string) get_post_meta( $p->ID, '_lf_locale', true ),
					(string) get_post_meta( $p->ID, '_lf_contact_status', true ) ?: 'new',
					(string) get_post_meta( $p->ID, '_lf_delivery_status', true ) ?: 'pending',
					(string) get_post_meta( $p->ID, '_lf_form_version', true ) ?: '1',
					(string) get_post_meta( $p->ID, '_lf_name', true ),
					(string) get_post_meta( $p->ID, '_lf_email', true ),
					(string) get_post_meta( $p->ID, '_lf_org', true ),
					(string) get_post_meta( $p->ID, '_lf_country', true ),
					(string) get_post_meta( $p->ID, '_lf_service', true ),
					(string) get_post_meta( $p->ID, '_lf_message', true ),
				)
			);
		}
		return $rows;
	}

	$rows[] = array( 'ID', 'Date', 'Locale', 'Subscription', 'Delivery', 'FormVersion', 'Email' );
	foreach ( $posts as $p ) {
		$rows[] = array_map(
			'lf_forms_sanitize_csv_cell',
			array(
				(string) $p->ID,
				$p->post_date,
				(string) get_post_meta( $p->ID, '_lf_locale', true ),
				'1' === (string) get_post_meta( $p->ID, '_lf_unsubscribed', true ) ? 'unsubscribed' : 'active',
				(string) get_post_meta( $p->ID, '_lf_delivery_status', true ) ?: 'pending',
				(string) get_post_meta( $p->ID, '_lf_form_version', true ) ?: '1',
				(string) get_post_meta( $p->ID, '_lf_email', true ),
			)
		);
	}
	return $rows;
}

function lf_forms_can_export( string $post_type, string $nonce ): bool {
	if ( ! in_array( $post_type, array( 'lf_contact', 'lf_subscriber' ), true ) ) {
		return false;
	}
	return current_user_can( 'manage_options' ) && (bool) wp_verify_nonce( $nonce, 'lf_export_' . $post_type );
}

add_action(
	'admin_post_lf_export_form_records',
	function () {
		$type  = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( ! lf_forms_can_export( $type, $nonce ) ) {
			wp_die( esc_html( lf_admin_text( 'Acceso rechazado para exportar registros privados.', 'Access denied for exporting private records.' ) ), 403 );
		}

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $type . '-' . gmdate( 'Ymd-His' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		if ( $out ) {
			foreach ( lf_forms_build_csv_rows( $type ) as $row ) {
				fputcsv( $out, $row );
			}
			fclose( $out );
		}
		exit;
	}
);
