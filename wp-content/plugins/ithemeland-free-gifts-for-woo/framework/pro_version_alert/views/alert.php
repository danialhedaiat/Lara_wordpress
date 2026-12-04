<?php
if (!defined('ABSPATH')) exit; // Exit if accessed directly 
?>

<div class="wrap wgb-wp-notice">
    <div class="wgb-license-notice free" id="wgb-pro-version-alert">
        <button class="wgb-license-notice-close wgb-pro-version-alert-dismiss-button" type="button" aria-label="Dismiss notice" onclick="document.getElementById('wgb-pro-version-alert').style.display='none'"><span class="dashicons dashicons-no-alt"></span></button>
        <div>👑</div>
        <div>
            <strong><?php esc_html_e('Unlock the full power of GIFTiT Pro', 'ithemeland-free-gifts-for-woo') ?></strong>
            <p><?php esc_html_e('Advanced gift rules, analytics, smart conditions and priority support are available in Pro.', 'ithemeland-free-gifts-for-woo') ?></p>
        </div>
        <div class="wgb-license-notice-actions">
            <a class="wgb-license-btn wgb-license-btn-outline wgb-license-btn-sm" href="https://demo.ithemelandco.com/free-gift-admin-demo/?utm_source=<?php echo esc_url(get_site_url()); ?>&utm_medium=web_links&utm_campaign=user-lite-buy"><?php esc_html_e('View Live Demo', 'ithemeland-free-gifts-for-woo') ?></a>
            <a class="wgb-license-btn wgb-license-btn-primary wgb-license-btn-sm" href="https://ithemelandco.com/cart/?add-to-cart=18676/?utm_source=<?php echo esc_url(get_site_url()); ?>&utm_medium=web_links&utm_campaign=user-lite-buy"><?php esc_html_e('Upgrade to Pro', 'ithemeland-free-gifts-for-woo') ?></a>
        </div>
    </div>
</div>