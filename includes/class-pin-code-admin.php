<?php
/**
 * PIN code administration.
 *
 * @package PinCodeCheckout
 */

namespace PinCodeCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Adds a simple CSV importer for the PIN code directory.
 */
final class Pin_Code_Admin {
	/**
	 * Repository.
	 *
	 * @var Pin_Code_Repository
	 */
	private Pin_Code_Repository $repository;

	/**
	 * Constructor.
	 *
	 * @param Pin_Code_Repository $repository Repository implementation.
	 */
	public function __construct( Pin_Code_Repository $repository ) {
		$this->repository = $repository;
	}

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_management_page(
			__( 'PIN codes', 'pin-code-checkout' ),
			__( 'PIN codes', 'pin-code-checkout' ),
			'manage_woocommerce',
			'pcc-pin-codes',
			array( $this, 'render_page' )
		);
		add_action( 'admin_post_pcc_import_csv', array( $this, 'import_csv' ) );
	}

	/**
	 * Render the importer page.
	 *
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'PIN codes', 'pin-code-checkout' ); ?></h1>
			<p><?php esc_html_e( 'Upload a CSV with the columns pin_code, city, and state. Existing PIN codes are updated.', 'pin-code-checkout' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<input type="hidden" name="action" value="pcc_import_csv">
				<?php wp_nonce_field( 'pcc_import_csv', 'pcc_import_nonce' ); ?>
				<input type="file" name="pcc_csv" accept=".csv,text/csv" required>
				<?php submit_button( __( 'Import PIN codes', 'pin-code-checkout' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Import uploaded CSV rows.
	 *
	 * @return void
	 */
	public function import_csv(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to import PIN codes.', 'pin-code-checkout' ) );
		}

		check_admin_referer( 'pcc_import_csv', 'pcc_import_nonce' );
		$file = $_FILES['pcc_csv'] ?? null;
		$count = 0;

		if ( is_array( $file ) && UPLOAD_ERR_OK === (int) $file['error'] && is_uploaded_file( $file['tmp_name'] ) ) {
			$handle = fopen( $file['tmp_name'], 'rb' );
			if ( false !== $handle ) {
				fgetcsv( $handle );
				while ( false !== ( $row = fgetcsv( $handle ) ) ) {
					if ( 3 !== count( $row ) ) {
						continue;
					}
					$pin_code = preg_replace( '/\D+/', '', sanitize_text_field( $row[0] ) );
					$city     = sanitize_text_field( $row[1] );
					$state    = sanitize_text_field( $row[2] );
					if ( 6 === strlen( $pin_code ) && $city && $state && $this->repository->upsert( $pin_code, $city, $state ) ) {
						$count++;
					}
				}
				fclose( $handle );
			}
		}

		$url = add_query_arg( array( 'page' => 'pcc-pin-codes', 'pcc_imported' => $count ), admin_url( 'tools.php' ) );
		wp_safe_redirect( $url );
		exit;
	}
}
