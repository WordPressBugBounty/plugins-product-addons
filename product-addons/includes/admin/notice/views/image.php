<?php
/**
 * Image banner notice.
 *
 * @package PRAD\Notice
 *
 * @var \PRAD\Includes\Admin\Notice\Image_Notice $notice
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="prad-notice-wrapper prad-image-notice-wrapper notice wc-install prad-free-notice">
	<div class="wc-install-body prad-image-banner">
		<a class="wc-dismiss-notice prad-content-notice-close" href="<?php echo esc_url( $notice->get_dismiss_url() ); ?>"><span class="prad-content-notice-close-icon dashicons dashicons-dismiss" style="color: <?php echo esc_attr( $notice->get( 'close_color' ) ); ?>;"> </span></a>
		<a class="prad-btn-image" target="_blank" href="<?php echo esc_url( $notice->get_url() ); ?>">
			<img loading="lazy" src="<?php echo esc_url( $notice->get( 'banner_src' ) ); ?>" alt="Discount Banner"/>
		</a>
	</div>
</div>

