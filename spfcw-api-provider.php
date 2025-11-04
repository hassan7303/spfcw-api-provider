<?php
/**
 * Plugin Name: SPFCW API Provider
 * Description: Provides a secure API for White Label Affiliate Store clients to fetch WooCommerce products.
 * Version: 1.0.0
 * Author: DaeiDev
 */

if (!defined('ABSPATH')) exit;

// 🔐 کلید امنیتی ثابت — برای تست
define('SPFCW_API_KEY', 'daei-secret-123');

class SPFCW_API_Provider {

    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public function register_routes() {
        register_rest_route('spfcw/v1', '/products', [
            'methods'  => 'GET',
            'callback' => [$this, 'get_products'],
            'permission_callback' => [$this, 'check_api_key']
        ]);

        register_rest_route('spfcw/v1', '/products/(?P<id>\d+)', [
            'methods'  => 'GET',
            'callback' => [$this, 'get_product'],
            'permission_callback' => [$this, 'check_api_key']
        ]);
    }

    // ✅ بررسی کلید API
    public function check_api_key($request) {
        $headers = $request->get_headers();
        $auth = isset($headers['authorization']) ? $headers['authorization'][0] : '';
        $key = str_replace('Bearer ', '', $auth);

        if ($key !== SPFCW_API_KEY) {
            return new WP_Error('unauthorized', 'Invalid API Key', ['status' => 401]);
        }

        return true;
    }

    // ✅ گرفتن لیست محصولات
    public function get_products($request) {
        $products = wc_get_products([
            'status' => 'publish',
            'limit'  => 50,
        ]);

        $data = [];
        foreach ($products as $p) {
            $data[] = [
                'id'          => $p->get_id(),
                'title'       => $p->get_name(),
                'price'       => $p->get_price(),
                'sku'         => $p->get_sku(),
                'image'       => wp_get_attachment_url($p->get_image_id()),
                'permalink'   => get_permalink($p->get_id()),
            ];
        }

        return rest_ensure_response($data);
    }

    // ✅ گرفتن اطلاعات تکی محصول
    public function get_product($request) {
        $id = $request->get_param('id');
        $product = wc_get_product($id);

        if (!$product) {
            return new WP_Error('not_found', 'Product not found', ['status' => 404]);
        }

        $data = [
            'id'          => $product->get_id(),
            'title'       => $product->get_name(),
            'description' => $product->get_description(),
            'price'       => $product->get_price(),
            'sku'         => $product->get_sku(),
            'image'       => wp_get_attachment_url($product->get_image_id()),
            'permalink'   => get_permalink($product->get_id()),
        ];

        return rest_ensure_response($data);
    }
}

new SPFCW_API_Provider();
