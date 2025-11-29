<?php
/**
 * Plugin Name: Backlink SaaS
 * Description: Display backlinks from Backlink SaaS platform automatically
 * Version: 1.0.0
 * Author: Backlink SaaS
 * Text Domain: backlink-saas
 */

if (!defined('ABSPATH')) {
    exit;
}

class BacklinkSaaS {
    private $api_url = 'http://localhost/api/ping';
    private $cache_duration = 3600;

    public function __construct() {
        add_action('wp_footer', [$this, 'render_backlinks']);
        add_action('init', [$this, 'register_settings']);
    }

    public function register_settings() {
        register_setting('backlink_saas_settings', 'backlink_saas_api_url');
        register_setting('backlink_saas_settings', 'backlink_saas_display_position');
    }

    private function get_backlinks() {
        $cache_key = 'backlink_saas_links';
        $cached = get_transient($cache_key);

        if ($cached !== false) {
            return $cached;
        }

        $domain = $_SERVER['HTTP_HOST'];
        $encoded_domain = base64_encode($domain);
        $api_url = get_option('backlink_saas_api_url', $this->api_url);
        $url = "{$api_url}/{$encoded_domain}";

        $response = wp_remote_get($url, [
            'timeout' => 5,
            'sslverify' => false,
        ]);

        if (is_wp_error($response)) {
            return null;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || !isset($data['success']) || !$data['success']) {
            return null;
        }

        $backlinks = isset($data['backlinks']) ? $data['backlinks'] : [];

        set_transient($cache_key, $backlinks, $this->cache_duration);

        return $backlinks;
    }

    public function render_backlinks() {
        $backlinks = $this->get_backlinks();

        if (!$backlinks || count($backlinks) === 0) {
            return;
        }

        ?>
        <div id="backlink-saas-container">
            <div class="backlinks-wrapper">
                <h3><?php esc_html_e('Partners', 'backlink-saas'); ?></h3>
                <?php foreach ($backlinks as $link): ?>
                    <div class="backlink-item">
                        <a href="<?php echo esc_url($link['target_url']); ?>"
                           target="_blank"
                           rel="nofollow">
                            <?php echo esc_html($link['anchor_text']); ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <style>
            #backlink-saas-container {
                padding: 20px;
                background-color: #f5f5f5;
                margin: 20px 0;
            }
            #backlink-saas-container .backlinks-wrapper h3 {
                margin-bottom: 15px;
                font-size: 18px;
                font-weight: bold;
            }
            #backlink-saas-container .backlink-item {
                margin: 10px 0;
            }
            #backlink-saas-container .backlink-item a {
                color: #0066cc;
                text-decoration: none;
                font-size: 14px;
            }
            #backlink-saas-container .backlink-item a:hover {
                text-decoration: underline;
            }
        </style>
        <?php
    }
}

new BacklinkSaaS();

if (is_admin()) {
    add_action('admin_menu', 'backlink_saas_admin_menu');
    add_action('admin_init', 'backlink_saas_settings_init');

    function backlink_saas_admin_menu() {
        add_options_page(
            'Backlink SaaS Settings',
            'Backlink SaaS',
            'manage_options',
            'backlink-saas',
            'backlink_saas_settings_page'
        );
    }

    function backlink_saas_settings_init() {
        register_setting('backlink_saas_settings', 'backlink_saas_api_url');
    }

    function backlink_saas_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Backlink SaaS Settings', 'backlink-saas'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('backlink_saas_settings');
                do_settings_sections('backlink_saas_settings');
                ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="backlink_saas_api_url">API URL</label>
                        </th>
                        <td>
                            <input type="text"
                                   id="backlink_saas_api_url"
                                   name="backlink_saas_api_url"
                                   value="<?php echo esc_attr(get_option('backlink_saas_api_url', 'http://localhost/api/ping')); ?>"
                                   class="regular-text" />
                            <p class="description">Enter the Backlink SaaS API URL</p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}
