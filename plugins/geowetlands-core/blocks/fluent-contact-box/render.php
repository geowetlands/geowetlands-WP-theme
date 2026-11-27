<?php
/**
 * Server-side render for `geowetlands/fluent-contact-box`.
 *
 * Renders Fluent Forms shortcode `[fluentform id="..."]` when active, or a clean
 * fallback notice when Fluent Forms is not yet installed/configured.
 *
 * @var array<string, mixed> $attributes Block attributes.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$form_id        = isset( $attributes['formId'] ) ? max( 1, absint( $attributes['formId'] ) ) : 1;
$fallback_email = isset( $attributes['fallbackEmail'] ) ? sanitize_email( (string) $attributes['fallbackEmail'] ) : 'secretariat@geowetlands.org';
if ( '' === $fallback_email ) {
	$fallback_email = 'secretariat@geowetlands.org';
}

$fluent_active = shortcode_exists( 'fluentform' ) || defined( 'FLUENTFORM' );
$rendered_form = '';

if ( $fluent_active ) {
	$rendered_form = trim( do_shortcode( sprintf( '[fluentform id="%d"]', $form_id ) ) );
}

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'gw-fluent-contact-box' ) );
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( $fluent_active && '' !== $rendered_form && false === strpos( $rendered_form, '[fluentform' ) ) : ?>
		<div class="gw-fluent-form-surface">
			<?php
			// Fluent Forms outputs safe form markup via its registered shortcode handler.
			echo $rendered_form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
		</div>
	<?php else : ?>
		<div class="gw-fluent-fallback">
			<h3 class="gw-fluent-fallback__title"><?php esc_html_e( 'Send a Message to the GEO Wetlands Secretariat', 'geowetlands-core' ); ?></h3>
			<p class="gw-fluent-fallback__text">
				<?php esc_html_e( 'Our interactive inquiry form is being configured. In the meantime, you can reach the GEO Wetlands Coordination Secretariat directly by email for partnership inquiries, dataset submissions, or working task collaboration.', 'geowetlands-core' ); ?>
			</p>
			<p class="gw-fluent-fallback__cta">
				<a class="gw-btn gw-btn--primary" href="<?php echo esc_url( 'mailto:' . antispambot( $fallback_email ) ); ?>">
					<?php echo esc_html( antispambot( $fallback_email ) ); ?>
				</a>
			</p>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<p class="gw-fluent-fallback__admin-note">
					<?php
					printf(
						/* translators: %d: configured Fluent Forms ID */
						esc_html__( 'Administrator note: Install and activate the free Fluent Forms plugin and create Form #%d (or update the Form ID in this block’s settings) to display the live contact form here automatically.', 'geowetlands-core' ),
						(int) $form_id
					);
					?>
				</p>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
