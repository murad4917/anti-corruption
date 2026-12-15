<?php
/**
 * Plugin Name:       Anti-corruption
 * Plugin URI:        https://example.com/tip-management-system
 * Description:       Anti-corruption reporting and case management with an anonymous public portal, role-based access, and Amharic-compatible exports.
 * Version:           1.5.1
 * Author:            Senior WP Developer
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tip-management-system
 * Domain Path:       /languages
 *
 * @package TipManagementSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Prevent direct access
}

// ---------------------------------------------------------------------------
// Plugin constants
// ---------------------------------------------------------------------------
define( 'TMS_VERSION', '1.5.1' );
define( 'TMS_PLUGIN_FILE', __FILE__ );
define( 'TMS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TMS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'TMS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// ---------------------------------------------------------------------------
// Autoload plugin classes
// ---------------------------------------------------------------------------
require_once TMS_PLUGIN_DIR . 'includes/class-tms-helpers.php';
require_once TMS_PLUGIN_DIR . 'includes/class-tms-google-drive.php';
require_once TMS_PLUGIN_DIR . 'includes/class-tms-activator.php';
require_once TMS_PLUGIN_DIR . 'includes/class-tms-admin.php';
require_once TMS_PLUGIN_DIR . 'includes/class-tms-shortcodes.php';

/**
 * Main plugin controller — wires hooks and filters.
 *
 * @package TipManagementSystem
 */
final class Tip_Management_System {

    /**
     * Singleton instance.
     *
     * @var Tip_Management_System|null
     */
    private static $instance = null;

    /**
     * Admin handler instance.
     *
     * @var TMS_Admin|null
     */
    public $admin = null;

    /**
     * Shortcodes handler instance.
     *
     * @var TMS_Shortcodes|null
     */
    public $shortcodes = null;

    /**
     * Get singleton instance.
     *
     * @return Tip_Management_System
     */
    public static function instance(): Tip_Management_System {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor — wire all hooks.
     */
    private function __construct() {
        // Activation / Deactivation
        register_activation_hook( TMS_PLUGIN_FILE, array( 'TMS_Activator', 'activate' ) );
        register_deactivation_hook( TMS_PLUGIN_FILE, array( 'TMS_Activator', 'deactivate' ) );

        // Init hooks
        add_action( 'init', array( $this, 'init' ) );

        // Enqueue scripts and styles
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_assets' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

        // REST API
        add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
    }

    /**
     * Initialize plugin components.
     */
    public function init(): void {
        TMS_Activator::maybe_upgrade();
        $this->ensure_staff_dashboard_page();
        $this->admin      = new TMS_Admin();
        $this->shortcodes = new TMS_Shortcodes();
        $this->admin->hooks();
        $this->shortcodes->hooks();
    }

    /**
     * Ensure staff have a frontend dashboard rather than relying on wp-admin.
     */
    public function ensure_staff_dashboard_page(): void {
        $page = get_page_by_path( 'staff-dashboard', OBJECT, 'page' );
        if ( $page ) {
            $updates = array( 'ID' => $page->ID );
            if ( 'publish' !== $page->post_status ) {
                $updates['post_status'] = 'publish';
            }

            $page_content = preg_replace( '/\[\s*tms_staff_dashboard\b[^\]]*\]/i', '', $page->post_content );
            if ( ! is_string( $page_content ) ) {
                error_log( 'Tip Management System could not normalize the staff dashboard page content.' );
                return;
            }
            $page_content = trim( $page_content );
            $page_content = '' === $page_content
                ? '[tms_staff_dashboard]'
                : $page_content . "\n\n[tms_staff_dashboard]";

            if ( $page_content !== $page->post_content ) {
                $updates['post_content'] = $page_content;
            }
            if ( 1 < count( $updates ) ) {
                $result = wp_update_post( $updates, true );
                if ( is_wp_error( $result ) ) {
                    error_log( 'Tip Management System could not repair the staff dashboard page: ' . $result->get_error_message() );
                }
            }
            return;
        }

        $page_id = wp_insert_post(
            array(
                'post_title'   => __( 'Staff Dashboard / የስነ-ምግባር መኮነን', 'tip-management-system' ),
                'post_name'    => 'staff-dashboard',
                'post_content' => '[tms_staff_dashboard]',
                'post_status'  => 'publish',
                'post_type'    => 'page',
            ),
            true
        );

        if ( is_wp_error( $page_id ) ) {
            error_log( 'Tip Management System could not create the staff dashboard page: ' . $page_id->get_error_message() );
            return;
        }

        flush_rewrite_rules( false );
    }

    /**
     * Enqueue frontend (public portal) assets.
     */
    public function enqueue_public_assets(): void {
        // Tailwind CSS via CDN (scoped for rapid prototyping)
        wp_enqueue_style(
            'tms-tailwind',
            'https://cdn.tailwindcss.com',
            array(),
            TMS_VERSION
        );

        // Google Fonts — Noto Sans Ethiopic
        wp_enqueue_style(
            'tms-fonts',
            'https://fonts.googleapis.com/css2?family=Noto+Sans+Ethiopic:wght@400;500;700&display=swap',
            array(),
            TMS_VERSION
        );

        // Plugin public styles
        wp_enqueue_style(
            'tms-public-style',
            TMS_PLUGIN_URL . 'assets/css/tms-public.css',
            array( 'tms-fonts' ),
            TMS_VERSION
        );

        // Plugin public JS (AJAX tracking + form submission)
        wp_enqueue_script(
            'tms-public-script',
            TMS_PLUGIN_URL . 'assets/js/tms-public.js',
            array( 'jquery' ),
            TMS_VERSION,
            true
        );
        wp_enqueue_script(
            'tms-ethiopian-calendar',
            TMS_PLUGIN_URL . 'assets/js/tms-ethiopian-calendar.js',
            array(),
            TMS_VERSION,
            true
        );
        wp_enqueue_script(
            'tms-attachments',
            TMS_PLUGIN_URL . 'assets/js/tms-attachments.js',
            array(),
            TMS_VERSION,
            true
        );
        $current_post = get_post();
        if ( $current_post && has_shortcode( $current_post->post_content, 'tms_staff_dashboard' ) ) {
            wp_enqueue_script(
                'tms-staff-workspace',
                TMS_PLUGIN_URL . 'assets/js/tms-staff.js',
                array(),
                TMS_VERSION,
                true
            );
        }

        // Pass AJAX URL and nonce to frontend
        wp_localize_script( 'tms-public-script', 'tms_ajax', array(
            'url'   => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'tms_public_nonce' ),
        ) );
    }

    /**
     * Enqueue WP-Admin assets.
     *
     * @param string $hook Current admin page hook suffix.
     */
    public function enqueue_admin_assets( string $hook ): void {
        // Only load on our plugin pages
        if ( false === strpos( $hook, 'tms-' ) && false === strpos( $hook, 'tip-management' ) ) {
            return;
        }

        // Tailwind for admin pages
        wp_enqueue_style(
            'tms-tailwind',
            'https://cdn.tailwindcss.com',
            array(),
            TMS_VERSION
        );

        // Google Fonts
        wp_enqueue_style(
            'tms-fonts',
            'https://fonts.googleapis.com/css2?family=Noto+Sans+Ethiopic:wght@400;500;700&display=swap',
            array(),
            TMS_VERSION
        );

        // Admin styles
        wp_enqueue_style(
            'tms-admin-style',
            TMS_PLUGIN_URL . 'assets/css/tms-admin.css',
            array( 'tms-fonts' ),
            TMS_VERSION
        );
        wp_enqueue_style(
            'tms-attachment-style',
            TMS_PLUGIN_URL . 'assets/css/tms-public.css',
            array( 'tms-fonts' ),
            TMS_VERSION
        );

        // Admin JS
        wp_enqueue_script(
            'tms-admin-script',
            TMS_PLUGIN_URL . 'assets/js/tms-admin.js',
            array( 'jquery' ),
            TMS_VERSION,
            true
        );
        wp_enqueue_script(
            'tms-attachments',
            TMS_PLUGIN_URL . 'assets/js/tms-attachments.js',
            array(),
            TMS_VERSION,
            true
        );
        wp_enqueue_script(
            'tms-ethiopian-calendar',
            TMS_PLUGIN_URL . 'assets/js/tms-ethiopian-calendar.js',
            array(),
            TMS_VERSION,
            true
        );

        wp_localize_script( 'tms-admin-script', 'tms_admin_ajax', array(
            'url'   => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'tms_admin_nonce' ),
        ) );
    }

    /**
     * Register REST API routes.
     */
    public function register_rest_routes(): void {
        register_rest_route( 'tms/v1', '/public/submit', array(
            'methods'             => 'POST',
            'callback'            => array( $this->shortcodes, 'rest_submit_tip' ),
            'permission_callback' => '__return_true', // Public endpoint
        ) );

        register_rest_route( 'tms/v1', '/public/track', array(
            'methods'             => 'GET',
            'callback'            => array( $this->shortcodes, 'rest_track_tip' ),
            'permission_callback' => '__return_true', // Public endpoint
        ) );
    }
}

/**
 * Boot the plugin.
 */
function tip_management_system(): Tip_Management_System {
    return Tip_Management_System::instance();
}

tip_management_system();
