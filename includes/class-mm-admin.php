<?php
/**
 * L'écran de réglages, avec un aperçu et un envoi d'essai.
 *
 * Un gabarit de courriel ne se juge pas sur une liste de champs : il se juge
 * reçu. L'aperçu montre le rendu, l'envoi d'essai le fait arriver dans la
 * boîte où il sera vraiment lu.
 *
 * @package Marlys_Mail
 */

defined( 'ABSPATH' ) || exit;

final class MARLMA_Admin {

	const PAGE = 'marlys-mail';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'scripts' ) );
		add_action( 'admin_post_marlma_enregistrer', array( __CLASS__, 'enregistrer' ) );
		add_action( 'admin_post_marlma_essai', array( __CLASS__, 'essai' ) );
		add_action( 'admin_post_marlma_apercu', array( __CLASS__, 'apercu' ) );
	}

	/**
	 * Le sélecteur de logo de l'écran de réglages : la médiathèque et son
	 * petit script, chargés sur cet écran seulement.
	 */
	public static function scripts( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_register_script( 'marlma-admin', false, array(), MARLMA_VERSION, true );
		wp_enqueue_script( 'marlma-admin' );
		wp_add_inline_script(
			'marlma-admin',
			'(function () {'
			. 'var b = document.getElementById("mm-choisir");'
			. 'if (!b || !window.wp || !wp.media) { if (b) { b.style.display = "none"; } return; }'
			. 'b.addEventListener("click", function () {'
			. 'var c = wp.media({ title: ' . wp_json_encode( __( 'Choisir le logo', 'marlys-mail' ) ) . ', library: { type: "image" }, multiple: false });'
			. 'c.on("select", function () { var a = c.state().get("selection").first().toJSON(); document.getElementById("mm-logo").value = a.url; });'
			. 'c.open();'
			. '});'
			. '})();'
		);
	}

	public static function menu() {
		add_options_page(
			__( "Marly's Mail", 'marlys-mail' ),
			__( "Marly's Mail", 'marlys-mail' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'ecran' )
		);
	}

	private static function champ_couleur( $cle, $libelle, $r ) {
		printf(
			'<tr><th scope="row"><label for="mm-%1$s">%2$s</label></th><td>'
			. '<input type="color" id="mm-%1$s" name="%1$s" value="%3$s" />'
			. ' <code>%3$s</code></td></tr>',
			esc_attr( $cle ),
			esc_html( $libelle ),
			esc_attr( $r[ $cle ] )
		);
	}

	public static function ecran() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$r = MARLMA_Reglages::tout();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Message d'état affiché après une redirection, aucune action.
		$m = isset( $_GET['marlma_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['marlma_msg'] ) ) : '';
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Marlys Mail', 'marlys-mail' ); ?></h1>
			<p class="description" style="max-width:62em">
				<?php esc_html_e( "Tout ce qui part de ce site — mots de passe, commandes, messages des extensions — passe par le même gabarit. Réglez-le une fois ici.", 'marlys-mail' ); ?>
			</p>

			<?php if ( 'enregistre' === $m ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Réglages enregistrés.', 'marlys-mail' ); ?></p></div>
			<?php elseif ( 'essai-ok' === $m ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( "Le message d'essai est parti. S'il n'arrive pas, regardez vos indésirables puis la configuration d'envoi du serveur.", 'marlys-mail' ); ?></p></div>
			<?php elseif ( 'essai-ko' === $m ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( "Le serveur a refusé l'envoi. Le gabarit n'est pas en cause : c'est la configuration d'envoi du site qu'il faut regarder.", 'marlys-mail' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="marlma_enregistrer" />
				<?php wp_nonce_field( 'marlma_enregistrer' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Habillage', 'marlys-mail' ); ?></th>
						<td><label><input type="checkbox" name="actif" value="1" <?php checked( $r['actif'] ); ?> />
							<?php esc_html_e( 'Habiller les courriels de ce site', 'marlys-mail' ); ?></label><br>
							<label><input type="checkbox" name="woocommerce" value="1" <?php checked( $r['woocommerce'] ); ?> />
							<?php esc_html_e( 'Appliquer aussi aux courriels de WooCommerce', 'marlys-mail' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><label for="mm-logo"><?php esc_html_e( 'Logo', 'marlys-mail' ); ?></label></th>
						<td><input type="url" id="mm-logo" name="logo" value="<?php echo esc_attr( $r['logo'] ); ?>"
								class="regular-text" placeholder="https://…/logo.png" />
							<button type="button" class="button" id="mm-choisir"><?php esc_html_e( 'Choisir…', 'marlys-mail' ); ?></button>
							<p class="description"><?php esc_html_e( "Un PNG, pas un WebP : Outlook ne lit pas le WebP et n'affiche qu'une croix. L'adresse est forcée en HTTPS, sans quoi les messageries bloquent l'image.", 'marlys-mail' ); ?></p>
							<label><?php esc_html_e( 'Largeur affichée', 'marlys-mail' ); ?>
								<input type="number" name="logo_largeur" min="60" max="400"
									value="<?php echo esc_attr( (int) $r['logo_largeur'] ); ?>" class="small-text" /> px</label>
						</td>
					</tr>
					<?php
					self::champ_couleur( 'accent', __( 'Couleur des boutons', 'marlys-mail' ), $r );
					self::champ_couleur( 'fond', __( 'Fond du message', 'marlys-mail' ), $r );
					self::champ_couleur( 'carte', __( 'Fond de la carte', 'marlys-mail' ), $r );
					self::champ_couleur( 'texte', __( 'Texte', 'marlys-mail' ), $r );
					self::champ_couleur( 'discret', __( 'Texte discret', 'marlys-mail' ), $r );
					?>
					<tr>
						<th scope="row"><label for="mm-pied"><?php esc_html_e( 'Pied de page', 'marlys-mail' ); ?></label></th>
						<td><textarea id="mm-pied" name="pied" rows="3" class="large-text"><?php echo esc_textarea( $r['pied'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Vide : le nom du site et son adresse.', 'marlys-mail' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Expéditeur', 'marlys-mail' ); ?></th>
						<td><input type="text" name="nom_exp" value="<?php echo esc_attr( $r['nom_exp'] ); ?>"
								class="regular-text" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" /><br>
							<input type="email" name="expediteur" value="<?php echo esc_attr( $r['expediteur'] ); ?>"
								class="regular-text" placeholder="<?php echo esc_attr( MARLMA_Reglages::expediteur() ); ?>" style="margin-top:6px" />
							<p class="description"><?php esc_html_e( "Laissez vide pour garder le réglage actuel du site. L'adresse doit appartenir au domaine, sinon les messageries la rejettent.", 'marlys-mail' ); ?></p></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<hr />
			<h2><?php esc_html_e( 'Voir le résultat', 'marlys-mail' ); ?></h2>
			<p>
				<a class="button" target="_blank" rel="noopener"
					href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=marlma_apercu' ), 'marlma_apercu' ) ); ?>">
					<?php esc_html_e( "Ouvrir l'aperçu", 'marlys-mail' ); ?></a>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="marlma_essai" />
				<?php wp_nonce_field( 'marlma_essai' ); ?>
				<input type="email" name="destinataire" class="regular-text"
					value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>" required />
				<button class="button button-secondary"><?php esc_html_e( 'Envoyer un essai', 'marlys-mail' ); ?></button>
			</form>
		</div>
		<?php
	}

	public static function enregistrer() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Accès refusé.', 'marlys-mail' ) );
		}
		check_admin_referer( 'marlma_enregistrer' );
		MARLMA_Reglages::enregistrer( wp_unslash( $_POST ) );
		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE . '&marlma_msg=enregistre' ) );
		exit;
	}

	private static function exemple() {
		return '<p style="margin:0 0 14px">'
			. esc_html__( 'Bonjour,', 'marlys-mail' ) . '</p>'
			. '<p style="margin:0 0 14px">'
			. esc_html__( "Voici à quoi ressembleront désormais les messages qui partent de votre site : le même en-tête, les mêmes couleurs, le même pied de page, quelle que soit l'extension qui les envoie.", 'marlys-mail' )
			. '</p>';
	}

	public static function apercu() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Accès refusé.', 'marlys-mail' ) );
		}
		check_admin_referer( 'marlma_apercu' );
		$html = MARLMA_Gabarit::habiller(
			self::exemple(),
			array(
				'titre'  => __( 'Un aperçu de vos courriels', 'marlys-mail' ),
				'bouton' => array( 'texte' => __( 'Voir mon compte', 'marlys-mail' ), 'url' => home_url( '/' ) ),
				'note'   => __( 'Ce message est un aperçu : il ne part chez personne.', 'marlys-mail' ),
			)
		);
		header( 'Content-Type: text/html; charset=UTF-8' );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- gabarit composé et échappé en amont.
		exit;
	}

	public static function essai() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Accès refusé.', 'marlys-mail' ) );
		}
		check_admin_referer( 'marlma_essai' );
		$to = isset( $_POST['destinataire'] ) ? sanitize_email( wp_unslash( $_POST['destinataire'] ) ) : '';
		$ok = false;
		if ( is_email( $to ) ) {
			$ok = wp_mail(
				$to,
				__( 'Essai — vos courriels ont un nouveau visage', 'marlys-mail' ),
				self::exemple()
			);
		}
		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE
			. '&marlma_msg=' . ( $ok ? 'essai-ok' : 'essai-ko' ) ) );
		exit;
	}
}
