<?php
/**
 * Recommend the free Turbo Guard security plugin.
 *
 * A calm, dismissible admin notice that offers a free malware / SEO-spam
 * scan. Rules (see specs/turbo-guard-cross-promo.md):
 * - Only for users who can install or activate plugins.
 * - Only on the Dashboard, the Plugins screen and this plugin's own page.
 * - Not before the plugin has been in use for 7 days.
 * - Never while Turbo Guard is active, and never at the same time as this
 *   plugin's Turbo Addons recommendation (one promotion at a time).
 * - Dismissing it hides it for good for that user. The same dismissal is
 *   shared with our other plugins, so the user is not asked again by them.
 * - Shown once per page even when several of our plugins are active.
 *
 * Local only: no remote requests.
 *
 * @package HeaderFooterBuilderForElementor
 * @since   1.3.6
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HFB_Recommend_Turbo_Guard {

    /** Shared by all WP-Turbo plugins: per-user permanent dismissal. */
    const DISMISS_META = 'wpturbo_tg_promo_dismissed';

    /** Shared by all WP-Turbo plugins: first time any of them showed up. */
    const FIRST_SEEN_OPTION = 'wpturbo_tg_promo_first_seen';

    /** Days of use before the notice may appear. */
    const MIN_DAYS = 7;

    const TG_FILE = 'turbo-guard/turbo-guard.php';

    public function __construct() {
        add_action( 'admin_init', [ $this, 'maybe_record_first_seen' ] );
        add_action( 'admin_init', [ $this, 'maybe_handle_dismiss' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_styles' ] );
        add_action( 'admin_notices', [ $this, 'render' ] );
    }

    /* ── State ─────────────────────────────────────────────── */

    public function maybe_record_first_seen() {
        if ( ! get_option( self::FIRST_SEEN_OPTION ) ) {
            update_option( self::FIRST_SEEN_OPTION, time(), false );
        }
    }

    private function is_turbo_guard_installed() {
        return file_exists( WP_PLUGIN_DIR . '/' . self::TG_FILE );
    }

    private function is_turbo_guard_active() {
        if ( ! function_exists( 'is_plugin_active' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        return is_plugin_active( self::TG_FILE );
    }

    /**
     * Whether this plugin's own Turbo Addons notice is showing (one promo at a time).
     */
    private function is_turbo_addons_notice_showing() {
        if ( ! function_exists( 'is_plugin_active' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        if ( is_plugin_active( 'turbo-addons-elementor/turbo-addons-elementor.php' ) ) {
            return false;
        }
        return '1' !== get_user_meta( get_current_user_id(), 'hfb_turbo_notice_dismissed', true );
    }

    private function should_show() {
        if ( ! empty( $GLOBALS['wpturbo_tg_promo_rendered'] ) ) {
            return false;
        }

        $installed = $this->is_turbo_guard_installed();
        if ( ! current_user_can( $installed ? 'activate_plugins' : 'install_plugins' ) ) {
            return false;
        }

        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        $allowed_screens = [ 'dashboard', 'plugins', 'toplevel_page_tahefobu_templates' ];
        if ( ! $screen || ! in_array( $screen->id, $allowed_screens, true ) ) {
            return false;
        }

        if ( '1' === get_user_meta( get_current_user_id(), self::DISMISS_META, true ) ) {
            return false;
        }

        $first_seen = (int) get_option( self::FIRST_SEEN_OPTION, 0 );
        if ( ! $first_seen || ( time() - $first_seen ) < self::MIN_DAYS * DAY_IN_SECONDS ) {
            return false;
        }

        if ( $this->is_turbo_guard_active() || $this->is_turbo_addons_notice_showing() ) {
            return false;
        }

        return true;
    }

    /* ── Dismiss (no JavaScript needed) ────────────────────── */

    public function maybe_handle_dismiss() {
        if ( ! isset( $_GET['wpturbo_tg_promo'] ) || 'dismiss' !== sanitize_key( wp_unslash( $_GET['wpturbo_tg_promo'] ) ) ) {
            return;
        }
        if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wpturbo_tg_promo_dismiss' ) ) {
            return;
        }

        update_user_meta( get_current_user_id(), self::DISMISS_META, '1' );

        wp_safe_redirect( remove_query_arg( [ 'wpturbo_tg_promo', '_wpnonce' ] ) );
        exit;
    }

    /* ── Assets ────────────────────────────────────────────── */

    public function enqueue_styles() {
        if ( ! $this->should_show() ) {
            return;
        }
        wp_enqueue_style(
            'hfb-turbo-guard-notice',
            plugins_url( 'assets/css/turbo-guard-notice.css', dirname( __FILE__ ) ),
            [],
            defined( 'TAHEFOBU_HEADER_FOOTER_BUILDER_FOR_ELEMENTOR_PLUGIN_VERSION' ) ? TAHEFOBU_HEADER_FOOTER_BUILDER_FOR_ELEMENTOR_PLUGIN_VERSION : '1.0.0'
        );
    }

    /* ── Render ────────────────────────────────────────────── */

    public function render() {
        if ( ! $this->should_show() ) {
            return;
        }
        $GLOBALS['wpturbo_tg_promo_rendered'] = true;

        if ( $this->is_turbo_guard_installed() ) {
            $action_url   = wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( self::TG_FILE ) ), 'activate-plugin_' . self::TG_FILE );
            $action_label = __( 'Activate Turbo Guard', 'header-footer-builder-for-elementor' );
        } else {
            $action_url   = wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=turbo-guard' ), 'install-plugin_turbo-guard' );
            $action_label = __( 'Install Turbo Guard — Free', 'header-footer-builder-for-elementor' );
        }

        $learn_url = add_query_arg(
            [
                'utm_source'   => 'header-footer-builder',
                'utm_medium'   => 'plugin',
                'utm_campaign' => 'tg-cross-promo',
                'utm_content'  => 'admin-notice',
            ],
            'https://wp-turbo.com/turbo-guard/'
        );

        $dismiss_url = wp_nonce_url( add_query_arg( 'wpturbo_tg_promo', 'dismiss' ), 'wpturbo_tg_promo_dismiss' );
        ?>
        <div class="notice wpturbo-tg-notice" role="region" aria-label="<?php esc_attr_e( 'Turbo Guard recommendation', 'header-footer-builder-for-elementor' ); ?>">
            <span class="wpturbo-tg-notice__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22"><path fill="currentColor" d="M12 2 4 5v6c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5l-8-3Zm-1.2 13.6-3.5-3.5 1.4-1.4 2.1 2.1 4.6-4.6 1.4 1.4-6 6Z"/></svg>
            </span>
            <div class="wpturbo-tg-notice__body">
                <strong class="wpturbo-tg-notice__title"><?php esc_html_e( 'Is this site clean? Run a free malware scan.', 'header-footer-builder-for-elementor' ); ?></strong>
                <p class="wpturbo-tg-notice__text">
                    <?php esc_html_e( 'Turbo Guard, from the team behind Header Footer Builder, checks your files and database for malware, backdoors and Japanese SEO spam. Free, no account needed, and your files stay on your server.', 'header-footer-builder-for-elementor' ); ?>
                </p>
                <p class="wpturbo-tg-notice__actions">
                    <a class="button button-primary" href="<?php echo esc_url( $action_url ); ?>"><?php echo esc_html( $action_label ); ?></a>
                    <a class="button" href="<?php echo esc_url( $learn_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'How it works', 'header-footer-builder-for-elementor' ); ?></a>
                </p>
            </div>
            <a class="wpturbo-tg-notice__dismiss" href="<?php echo esc_url( $dismiss_url ); ?>">
                <span aria-hidden="true">&times;</span>
                <span class="screen-reader-text"><?php esc_html_e( 'Dismiss this notice', 'header-footer-builder-for-elementor' ); ?></span>
            </a>
        </div>
        <?php
    }
}

new HFB_Recommend_Turbo_Guard();
