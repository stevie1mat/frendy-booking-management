<?php
/**
 * Plugin Name: Frendy Booking Manager
 * Description: Booking management dashboard for Frendy pet bookings.
 * Version: 2.0.0
 * Author: Steven Mathew
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register Provider Custom Post Type
 */
add_action('init', 'frendy_register_provider_cpt');

function frendy_register_provider_cpt()
{

    register_post_type('provider', [
        'labels' => [
            'name' => 'Providers',
            'singular_name' => 'Provider',
            'add_new' => 'Add New',
            'add_new_item' => 'Add New Provider',
            'edit_item' => 'Edit Provider',
            'new_item' => 'New Provider',
            'view_item' => 'View Provider',
            'search_items' => 'Search Providers',
            'not_found' => 'No providers found',
            'not_found_in_trash' => 'No providers found in Trash',
            'menu_name' => 'Providers',
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'menu_icon' => 'dashicons-store',
        'supports' => ['title'],
        'show_in_rest' => true,
        'has_archive' => false,
        'rewrite' => false,
        'capability_type' => 'post',
        'map_meta_cap' => true,
    ]);
}

/**
 * Register API Routes
 */
add_action('rest_api_init', function () {

    register_rest_route('frendy/v1', '/providers', [
        'methods' => 'GET',
        'callback' => 'frendy_get_providers',
        'permission_callback' => '__return_true',
    ]);

    register_rest_route('frendy/v1', '/availability', [
        'methods' => 'GET',
        'callback' => 'frendy_get_availability',
        'permission_callback' => '__return_true',
    ]);

    register_rest_route('frendy/v1', '/booking-checkout', [
        'methods' => 'POST',
        'callback' => 'frendy_create_booking_checkout',
        'permission_callback' => '__return_true',
    ]);

});

function frendy_count_todays_bookings()
{
    if (!function_exists('wc_get_orders'))
        return 0;

    $orders = wc_get_orders([
        'limit' => -1,
        'return' => 'ids',
    ]);

    return count($orders);
}

function frendy_count_pending_payments()
{
    if (!function_exists('wc_get_orders'))
        return 0;

    $orders = wc_get_orders([
        'limit' => -1,
        'status' => ['pending', 'failed', 'on-hold'],
        'return' => 'ids',
    ]);

    return count($orders);
}

function frendy_count_confirmed_today()
{
    if (!function_exists('wc_get_orders'))
        return 0;

    $orders = wc_get_orders([
        'limit' => -1,
        'status' => ['processing', 'completed'],
        'return' => 'ids',
    ]);

    return count($orders);
}

function frendy_get_todays_revenue()
{
    if (!function_exists('wc_get_orders'))
        return '0.00';

    $orders = wc_get_orders([
        'limit' => -1,
        'status' => ['processing', 'completed'],
    ]);

    $total = 0;

    foreach ($orders as $order) {
        $total += $order->get_total();
    }

    return number_format($total, 2);
}

function frendy_booking_manager_page()
{

    if (!function_exists('wc_get_orders')) {
        echo '<div class="notice notice-error"><p>WooCommerce is required for Frendy Booking Manager.</p></div>';
        return;
    }

    $today_bookings = frendy_count_todays_bookings();
    $pending_payments = frendy_count_pending_payments();
    $confirmed_today = frendy_count_confirmed_today();
    $todays_revenue = frendy_get_todays_revenue();
    $pet_count = wp_count_posts('pet')->publish ?? 0;

    $filter_date = isset($_GET['booking_date']) ? sanitize_text_field($_GET['booking_date']) : '';
    $filter_status = isset($_GET['booking_status']) ? sanitize_text_field($_GET['booking_status']) : '';

    $order_args = [
        'limit' => 50,
        'orderby' => 'date',
        'order' => 'DESC',
    ];

    if (!empty($filter_date)) {
        $order_args['meta_key'] = 'booking_date';
        $order_args['meta_value'] = $filter_date;
    }

    if (!empty($filter_status)) {
        $order_args['status'] = [$filter_status];
    }

    $orders = wc_get_orders($order_args);

    $today_label = date('l, F j', current_time('timestamp'));
    ?>

    <div class="frnd-wrap">

        <div class="frnd-header">
            <div class="frnd-header-left">
                <div>
                    <h1 class="frnd-title">Frendy Bookings</h1>
                    <p class="frnd-subtitle"><?php echo esc_html($today_label); ?></p>
                </div>
            </div>



            <div class="frnd-header-right">
                <a href="<?php echo esc_url(admin_url('edit.php?post_type=provider')); ?>" class="frnd-btn frnd-btn-ghost">
                    Providers
                </a>

                <a href="<?php echo esc_url(admin_url('post-new.php?post_type=provider')); ?>"
                    class="frnd-btn frnd-btn-ghost">
                    + Add Provider
                </a>
                <a href="<?php echo esc_url(admin_url('post-new.php?post_type=pet')); ?>" class="frnd-btn frnd-btn-ghost">
                    + Add Pet
                </a>

                <a href="<?php echo esc_url(admin_url('admin.php?page=wc-orders')); ?>" class="frnd-btn frnd-btn-primary">
                    + New Booking
                </a>
            </div>
        </div>

        <div class="frnd-stats">

            <div class="frnd-stat frnd-stat--green">
                <div class="frnd-stat-body">
                    <span class="frnd-stat-label">Total Bookings</span>
                    <span class="frnd-stat-value"><?php echo esc_html($today_bookings); ?></span>
                    <span class="frnd-stat-sub">All bookings</span>
                </div>
            </div>

            <div class="frnd-stat frnd-stat--blue">
                <div class="frnd-stat-body">
                    <span class="frnd-stat-label">Confirmed Bookings</span>
                    <span class="frnd-stat-value"><?php echo esc_html($confirmed_today); ?></span>
                    <span class="frnd-stat-sub">Processing & completed</span>
                </div>
            </div>

            <div class="frnd-stat frnd-stat--amber">
                <div class="frnd-stat-body">
                    <span class="frnd-stat-label">Pending Payments</span>
                    <span class="frnd-stat-value"><?php echo esc_html($pending_payments); ?></span>
                    <span class="frnd-stat-sub">Awaiting payment</span>
                </div>
            </div>

            <div class="frnd-stat frnd-stat--teal">
                <div class="frnd-stat-body">
                    <span class="frnd-stat-label">Total Revenue</span>
                    <span class="frnd-stat-value">$<?php echo esc_html($todays_revenue); ?></span>
                    <span class="frnd-stat-sub">All confirmed orders</span>
                </div>
            </div>

            <div class="frnd-stat frnd-stat--pink">
                <div class="frnd-stat-body">
                    <span class="frnd-stat-label">Registered Pets</span>
                    <span class="frnd-stat-value"><?php echo esc_html($pet_count); ?></span>
                    <span class="frnd-stat-sub">Active pet profiles</span>
                </div>
            </div>

        </div>

        <div class="frnd-section">

            <div class="frnd-section-header">
                <div class="frnd-section-title-row">
                    <h2 class="frnd-section-title">Booking List</h2>

                    <?php if (!empty($orders)): ?>
                        <span class="frnd-badge"><?php echo count($orders); ?> results</span>
                    <?php endif; ?>
                </div>

                <form method="get" class="frnd-filters">
                    <input type="hidden" name="page" value="frendy-bookings">

                    <div class="frnd-filter-field">
                        <label>Date</label>
                        <input type="date" name="booking_date" value="<?php echo esc_attr($filter_date); ?>">
                    </div>

                    <div class="frnd-filter-field">
                        <label>Status</label>
                        <select name="booking_status">
                            <option value="">All Statuses</option>
                            <option value="pending" <?php selected($filter_status, 'pending'); ?>>Pending</option>
                            <option value="processing" <?php selected($filter_status, 'processing'); ?>>Confirmed</option>
                            <option value="completed" <?php selected($filter_status, 'completed'); ?>>Completed</option>
                            <option value="on-hold" <?php selected($filter_status, 'on-hold'); ?>>On Hold</option>
                            <option value="cancelled" <?php selected($filter_status, 'cancelled'); ?>>Cancelled</option>
                        </select>
                    </div>

                    <button type="submit" class="frnd-btn frnd-btn-primary frnd-btn-sm">Filter</button>

                    <a href="<?php echo esc_url(admin_url('admin.php?page=frendy-bookings')); ?>"
                        class="frnd-btn frnd-btn-ghost frnd-btn-sm">
                        Reset
                    </a>
                </form>
            </div>

            <?php if (!empty($orders)): ?>

                <div class="frnd-table-wrap">
                    <table class="frnd-table">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Pet</th>
                                <th>Provider</th>
                                <th>Date</th>
                                <th>Drop-off</th>
                                <th>Pick-up</th>
                                <th>Status</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($orders as $order):

                                $order_id = $order->get_id();
                                $pet_id = $order->get_meta('pet_id');
                                $provider_id = $order->get_meta('provider_id');
                                $booking_date = $order->get_meta('booking_date');
                                $drop_off_time = $order->get_meta('drop_off_time');
                                $pick_up_time = $order->get_meta('pick_up_time');
                                $customer_name = trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
                                $customer_email = $order->get_billing_email();
                                $pet_name = $pet_id ? get_the_title($pet_id) : '-';
                                $provider_name = $provider_id ? get_the_title($provider_id) : '-';
                                $order_link = admin_url('post.php?post=' . $order_id . '&action=edit');
                                $status = $order->get_status();
                                $status_label = wc_get_order_status_name($status);
                                $initials = strtoupper(substr($order->get_billing_first_name(), 0, 1) . substr($order->get_billing_last_name(), 0, 1));

                                ?>

                                <tr class="frnd-row">

                                    <td>
                                        <span class="frnd-order-id">#<?php echo esc_html($order_id); ?></span>
                                    </td>

                                    <td>
                                        <div class="frnd-customer">
                                            <div class="frnd-avatar"><?php echo esc_html($initials ?: '?'); ?></div>

                                            <div>
                                                <div class="frnd-customer-name">
                                                    <?php echo esc_html($customer_name ?: 'Guest'); ?>
                                                </div>

                                                <?php if ($customer_email): ?>
                                                    <div class="frnd-customer-email">
                                                        <?php echo esc_html($customer_email); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="frnd-pet-pill">
                                            🐾 <?php echo esc_html($pet_name ?: '-'); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="frnd-provider-pill">
                                            🏠 <?php echo esc_html($provider_name ?: '-'); ?>
                                        </span>
                                    </td>

                                    <td class="frnd-date-cell">
                                        <?php echo $booking_date ? esc_html(date('M j, Y', strtotime($booking_date))) : '-'; ?>
                                    </td>

                                    <td>
                                        <span class="frnd-time"><?php echo esc_html($drop_off_time ?: '-'); ?></span>
                                    </td>

                                    <td>
                                        <span class="frnd-time"><?php echo esc_html($pick_up_time ?: '-'); ?></span>
                                    </td>

                                    <td>
                                        <span class="frnd-status frnd-status--<?php echo esc_attr($status); ?>">
                                            <?php echo esc_html($status_label); ?>
                                        </span>
                                    </td>

                                    <td class="frnd-total">
                                        <?php echo wp_kses_post($order->get_formatted_order_total()); ?>
                                    </td>

                                    <td>
                                        <a href="<?php echo esc_url($order_link); ?>" class="frnd-view-btn">View →</a>
                                    </td>

                                </tr>

                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>

                <div class="frnd-empty">
                    <div class="frnd-empty-icon">📭</div>
                    <h3>No bookings found</h3>
                    <p>Try adjusting your filters, or bookings will appear here once WooCommerce orders are created.</p>

                    <a href="<?php echo esc_url(admin_url('admin.php?page=frendy-bookings')); ?>"
                        class="frnd-btn frnd-btn-ghost">
                        Clear Filters
                    </a>
                </div>

            <?php endif; ?>

        </div>
    </div>

    <style>
        #wpbody-content {
            background: #f0f2f5;
        }

        .frnd-wrap {
            max-width: 1320px;
            margin: 0 auto;
            padding: 36px 40px 60px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: #1a1a2e;
        }

        .frnd-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 36px;
            padding-bottom: 28px;
            border-bottom: 1.5px solid #e8eaef;
        }

        .frnd-title {
            margin: 0 0 2px !important;
            font-size: 26px !important;
            font-weight: 700 !important;
            color: #1a1a2e !important;
            line-height: 1.2 !important;
        }

        .frnd-subtitle {
            margin: 0 !important;
            font-size: 13px !important;
            color: #8b8fa8 !important;
        }

        .frnd-header-right {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .frnd-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 20px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none !important;
            transition: all 0.18s ease;
            border: none;
            white-space: nowrap;
        }

        .frnd-btn-primary {
            background: linear-gradient(135deg, #00c896 0%, #00a878 100%);
            color: #fff !important;
            box-shadow: 0 4px 14px rgba(0, 200, 150, 0.35);
        }

        .frnd-btn-ghost {
            background: #fff;
            color: #4a4e6a !important;
            border: 1.5px solid #e0e3ef;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .frnd-btn-sm {
            padding: 8px 16px;
            font-size: 13px;
        }

        .frnd-stats {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 18px;
            margin-bottom: 32px;
        }

        .frnd-stat {
            background: #fff;
            border-radius: 20px;
            padding: 24px 22px;
            border: 1.5px solid transparent;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
        }

        .frnd-stat--green {
            border-color: #d0f5ea;
        }

        .frnd-stat--blue {
            border-color: #d0e8ff;
        }

        .frnd-stat--amber {
            border-color: #fde8c0;
        }

        .frnd-stat--teal {
            border-color: #c8f0e8;
        }

        .frnd-stat--pink {
            border-color: #fdd8ec;
        }

        .frnd-stat-body {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .frnd-stat-label {
            font-size: 11.5px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #8b8fa8;
        }

        .frnd-stat-value {
            font-size: 36px;
            font-weight: 700;
            line-height: 1.1;
            color: #1a1a2e;
            letter-spacing: -1px;
        }

        .frnd-stat--green .frnd-stat-value {
            color: #00a878;
        }

        .frnd-stat--blue .frnd-stat-value {
            color: #2a6aad;
        }

        .frnd-stat--amber .frnd-stat-value {
            color: #c07810;
        }

        .frnd-stat--teal .frnd-stat-value {
            color: #0a9080;
        }

        .frnd-stat--pink .frnd-stat-value {
            color: #c0408a;
        }

        .frnd-stat-sub {
            font-size: 12px;
            color: #aab0c8;
            margin-top: 2px;
        }

        .frnd-section {
            background: #fff;
            border-radius: 24px;
            border: 1.5px solid #e8eaef;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .frnd-section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            padding: 26px 30px 22px;
            border-bottom: 1.5px solid #f0f2f7;
        }

        .frnd-section-title-row {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .frnd-section-title {
            margin: 0 !important;
            font-size: 18px !important;
            font-weight: 700 !important;
            color: #1a1a2e !important;
        }

        .frnd-badge {
            background: #f0f2f7;
            color: #6b6f8a;
            font-size: 12px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
        }

        .frnd-filters {
            display: flex;
            align-items: flex-end;
            gap: 12px;
            flex-wrap: wrap;
        }

        .frnd-filter-field {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .frnd-filter-field label {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #8b8fa8;
        }

        .frnd-filter-field input[type="date"],
        .frnd-filter-field select {
            height: 38px;
            border: 1.5px solid #e0e3ef;
            border-radius: 10px;
            padding: 0 12px;
            font-size: 13.5px;
            color: #1a1a2e;
            background: #fafbfc;
            outline: none;
            min-width: 150px;
        }

        .frnd-table-wrap {
            overflow-x: auto;
        }

        .frnd-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }

        .frnd-table thead th {
            padding: 14px 20px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            color: #9ba0b8;
            background: #fafbfc;
            border-bottom: 1.5px solid #f0f2f7;
            white-space: nowrap;
        }

        .frnd-table thead th:first-child {
            padding-left: 30px;
        }

        .frnd-table thead th:last-child {
            padding-right: 30px;
        }

        .frnd-table tbody tr {
            border-bottom: 1px solid #f4f5f9;
        }

        .frnd-table tbody tr:hover {
            background: #f8fffe;
        }

        .frnd-table td {
            padding: 16px 20px;
            vertical-align: middle;
            color: #2c2e45;
        }

        .frnd-table td:first-child {
            padding-left: 30px;
        }

        .frnd-table td:last-child {
            padding-right: 30px;
        }

        .frnd-order-id {
            font-family: monospace;
            font-size: 13px;
            font-weight: 500;
            color: #5a5e80;
            background: #f2f3f8;
            padding: 4px 10px;
            border-radius: 8px;
        }

        .frnd-customer {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .frnd-avatar {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: linear-gradient(135deg, #00c896 0%, #3b8bdd 100%);
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .frnd-customer-name {
            font-weight: 600;
            font-size: 13.5px;
            color: #1a1a2e;
        }

        .frnd-customer-email {
            font-size: 12px;
            color: #9ba0b8;
            margin-top: 1px;
        }

        .frnd-pet-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #f0fdf8;
            color: #00906a;
            font-size: 12.5px;
            font-weight: 600;
            padding: 5px 11px;
            border-radius: 20px;
            border: 1px solid #c0f0e0;
            white-space: nowrap;
        }

        .frnd-provider-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #eef6ff;
            color: #2a6aad;
            font-size: 12.5px;
            font-weight: 600;
            padding: 5px 11px;
            border-radius: 20px;
            border: 1px solid #c8ddff;
            white-space: nowrap;
        }

        .frnd-date-cell {
            font-weight: 500;
            color: #4a4e6a;
        }

        .frnd-time {
            font-family: monospace;
            font-size: 12.5px;
            color: #6a6e8a;
            background: #f4f5fb;
            padding: 4px 9px;
            border-radius: 7px;
        }

        .frnd-total {
            font-weight: 700;
            font-size: 14px;
            color: #1a1a2e;
        }

        .frnd-status {
            display: inline-flex;
            align-items: center;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .frnd-status--processing {
            background: #e6f9f2;
            color: #00906a;
            border: 1px solid #b0ecd8;
        }

        .frnd-status--completed {
            background: #e8f0fe;
            color: #2a6aad;
            border: 1px solid #b8d0f8;
        }

        .frnd-status--pending {
            background: #fff8e6;
            color: #b07010;
            border: 1px solid #f8dca0;
        }

        .frnd-status--on-hold {
            background: #fff0e6;
            color: #a05020;
            border: 1px solid #f8c8a0;
        }

        .frnd-status--cancelled {
            background: #fef0f0;
            color: #a02828;
            border: 1px solid #f8c0c0;
        }

        .frnd-status--failed {
            background: #fce8e8;
            color: #902020;
            border: 1px solid #f0b0b0;
        }

        .frnd-view-btn {
            display: inline-flex;
            align-items: center;
            padding: 7px 14px;
            background: #f4f5fb;
            color: #4a4e6a !important;
            border-radius: 9px;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none !important;
            white-space: nowrap;
        }

        .frnd-view-btn:hover {
            background: #00c896;
            color: #fff !important;
        }

        .frnd-empty {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 70px 30px;
            text-align: center;
        }

        .frnd-empty-icon {
            font-size: 52px;
            margin-bottom: 16px;
            opacity: 0.7;
        }

        .frnd-empty h3 {
            font-size: 20px !important;
            font-weight: 700 !important;
            color: #1a1a2e !important;
            margin: 0 0 8px !important;
        }

        .frnd-empty p {
            color: #8b8fa8;
            font-size: 14px;
            margin: 0 0 20px !important;
            max-width: 360px;
        }

        @media (max-width: 1200px) {
            .frnd-stats {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 900px) {
            .frnd-wrap {
                padding: 24px 20px 40px;
            }

            .frnd-stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .frnd-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 16px;
            }

            .frnd-section-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 600px) {
            .frnd-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <?php
}

/**
 * Show booking details inside WooCommerce order admin page
 */
add_action('woocommerce_admin_order_data_after_billing_address', 'frendy_show_booking_details_in_order_admin');

function frendy_show_booking_details_in_order_admin($order)
{

    $pet_id = $order->get_meta('pet_id');
    $provider_id = $order->get_meta('provider_id');
    $booking_date = $order->get_meta('booking_date');
    $drop_off_time = $order->get_meta('drop_off_time');
    $pick_up_time = $order->get_meta('pick_up_time');
    $booking_type = $order->get_meta('booking_type');
    $remaining_balance = $order->get_meta('remaining_balance');

    if (!$pet_id && !$provider_id && !$booking_date && !$drop_off_time && !$pick_up_time && !$booking_type && !$remaining_balance) {
        return;
    }

    echo '<div style="margin-top:20px;padding:20px;border:1.5px solid #e0f5ec;border-radius:16px;background:#f6fdfb;">';
    echo '<h3 style="margin:0 0 14px;font-size:15px;font-weight:700;color:#00906a;">🐾 Frendy Booking Details</h3>';
    echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;">';

    $fields = [
        'Pet' => $pet_id ? get_the_title($pet_id) . ' (#' . $pet_id . ')' : null,
        'Provider' => $provider_id ? get_the_title($provider_id) . ' (#' . $provider_id . ')' : null,
        'Booking Type' => $booking_type,
        'Booking Date' => $booking_date ? date('F j, Y', strtotime($booking_date)) : null,
        'Drop-off Time' => $drop_off_time,
        'Pick-up Time' => $pick_up_time,
        'Remaining Balance' => $remaining_balance,
    ];

    foreach ($fields as $label => $value) {
        if (!$value)
            continue;

        echo '<div style="background:#fff;border:1px solid #d8f0e8;border-radius:10px;padding:12px 14px;">';
        echo '<div style="font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#8bc8b0;margin-bottom:4px;">' . esc_html($label) . '</div>';
        echo '<div style="font-size:14px;font-weight:600;color:#1a1a2e;">' . esc_html($value) . '</div>';
        echo '</div>';
    }

    echo '</div></div>';
}

/**
 * Get providers API data
 */
function frendy_get_providers($request)
{

    $providers = get_posts([
        'post_type' => 'provider',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ]);

    $data = [];

    foreach ($providers as $provider) {

        $is_active = function_exists('get_field') ? get_field('is_active', $provider->ID) : false;

        if (!$is_active) {
            continue;
        }

        $data[] = [
            'id' => $provider->ID,
            'name' => get_the_title($provider->ID),
            'service_type' => function_exists('get_field') ? get_field('service_type', $provider->ID) : '',
            'daily_capacity' => function_exists('get_field') ? get_field('daily_capacity', $provider->ID) : '',
            'daily_rate' => function_exists('get_field') ? (float) get_field('daily_rate', $provider->ID) : 35.0,
            'dropoff_start_time' => function_exists('get_field') ? get_field('dropoff_start_time', $provider->ID) : '',
            'dropoff_end_time' => function_exists('get_field') ? get_field('dropoff_end_time', $provider->ID) : '',
            'pickup_start_time' => function_exists('get_field') ? get_field('pickup_start_time', $provider->ID) : '',
            'pickup_end_time' => function_exists('get_field') ? get_field('pickup_end_time', $provider->ID) : '',
            'is_active' => true,
        ];
    }

    return rest_ensure_response($data);
}

/**
 * Availability API
 */
function frendy_get_availability($request)
{

    if (!function_exists('wc_get_orders')) {
        return new WP_REST_Response([
            'available' => false,
            'message' => 'WooCommerce is required.',
        ], 400);
    }

    $provider_id = absint($request->get_param('provider_id'));
    $date = sanitize_text_field($request->get_param('date'));

    if (!$provider_id || empty($date)) {
        return new WP_REST_Response([
            'available' => false,
            'message' => 'provider_id and date are required.',
        ], 400);
    }

    $provider = get_post($provider_id);

    if (!$provider || $provider->post_type !== 'provider') {
        return new WP_REST_Response([
            'available' => false,
            'message' => 'Provider not found.',
        ], 404);
    }

    $is_active = function_exists('get_field') ? get_field('is_active', $provider_id) : false;

    if (!$is_active) {
        return new WP_REST_Response([
            'available' => false,
            'message' => 'Provider is not active.',
        ], 400);
    }

    $capacity = function_exists('get_field') ? (int) get_field('daily_capacity', $provider_id) : 0;

    $orders = wc_get_orders([
        'limit' => -1,
        'status' => ['pending', 'processing', 'completed', 'on-hold'],
        'meta_query' => [
            'relation' => 'AND',
            [
                'key' => 'provider_id',
                'value' => $provider_id,
            ],
            [
                'key' => 'booking_date',
                'value' => $date,
            ],
        ],
        'return' => 'ids',
    ]);

    $booked = count($orders);
    $remaining = max(0, $capacity - $booked);

    return rest_ensure_response([
        'available' => $remaining > 0,
        'capacity' => $capacity,
        'booked' => $booked,
        'remaining' => $remaining,
        'dropoff_start_time' => function_exists('get_field') ? get_field('dropoff_start_time', $provider_id) : '',
        'dropoff_end_time' => function_exists('get_field') ? get_field('dropoff_end_time', $provider_id) : '',
        'pickup_start_time' => function_exists('get_field') ? get_field('pickup_start_time', $provider_id) : '',
        'pickup_end_time' => function_exists('get_field') ? get_field('pickup_end_time', $provider_id) : '',
    ]);
}

function frendy_create_booking_checkout($request)
{
    if (!function_exists('wc_create_order') || !function_exists('wc_get_orders')) {
        return new WP_REST_Response([
            'message' => 'WooCommerce is required.',
        ], 400);
    }

    $payload = $request->get_json_params();
    $provider_id = isset($payload['provider_id']) ? absint($payload['provider_id']) : 0;
    $pet_id = isset($payload['pet_id']) ? absint($payload['pet_id']) : 0;
    $booking_date = isset($payload['booking_date']) ? sanitize_text_field($payload['booking_date']) : '';
    $drop_off_time = isset($payload['drop_off_time']) ? sanitize_text_field($payload['drop_off_time']) : '';
    $pick_up_time = isset($payload['pick_up_time']) ? sanitize_text_field($payload['pick_up_time']) : '';
    $daily_rate = isset($payload['daily_rate']) ? (float) $payload['daily_rate'] : 0.0;
    $customer_email = isset($payload['customer_email']) ? sanitize_email($payload['customer_email']) : '';
    $customer_first_name = isset($payload['customer_first_name']) ? sanitize_text_field($payload['customer_first_name']) : '';
    $customer_last_name = isset($payload['customer_last_name']) ? sanitize_text_field($payload['customer_last_name']) : '';

    if (!$provider_id || !$pet_id || empty($booking_date) || empty($drop_off_time) || empty($pick_up_time) || empty($customer_email)) {
        return new WP_REST_Response([
            'message' => 'provider_id, pet_id, booking_date, drop_off_time, pick_up_time and customer_email are required.',
        ], 400);
    }

    if (!get_post($provider_id) || get_post_type($provider_id) !== 'provider') {
        return new WP_REST_Response([
            'message' => 'Provider not found.',
        ], 404);
    }

    if (!get_post($pet_id) || get_post_type($pet_id) !== 'pet') {
        return new WP_REST_Response([
            'message' => 'Pet not found.',
        ], 404);
    }

    $is_active = function_exists('get_field') ? get_field('is_active', $provider_id) : false;
    if (!$is_active) {
        return new WP_REST_Response([
            'message' => 'Provider is not active.',
        ], 400);
    }

    $capacity = function_exists('get_field') ? (int) get_field('daily_capacity', $provider_id) : 0;
    $booked_orders = wc_get_orders([
        'limit' => -1,
        'status' => ['pending', 'processing', 'completed', 'on-hold'],
        'meta_query' => [
            'relation' => 'AND',
            [
                'key' => 'provider_id',
                'value' => $provider_id,
            ],
            [
                'key' => 'booking_date',
                'value' => $booking_date,
            ],
        ],
        'return' => 'ids',
    ]);
    $booked = count($booked_orders);
    if ($capacity > 0 && $booked >= $capacity) {
        return new WP_REST_Response([
            'message' => 'This date is fully booked for this provider.',
        ], 409);
    }

    $drop_timestamp = strtotime($booking_date . ' ' . $drop_off_time);
    $pick_timestamp = strtotime($booking_date . ' ' . $pick_up_time);
    if (!$drop_timestamp || !$pick_timestamp || $pick_timestamp <= $drop_timestamp) {
        return new WP_REST_Response([
            'message' => 'Invalid drop-off or pick-up time.',
        ], 400);
    }

    // Validate latest pick-up time (6:30 PM) for daycare
    $latest_pickup_time = strtotime($booking_date . ' 18:30');
    if ($pick_timestamp > $latest_pickup_time) {
        return new WP_REST_Response([
            'message' => 'Latest check-out time is 6:30 PM.',
        ], 400);
    }

    // Daily rate model: always charge for 1 full day per booking date
    $number_of_days = 1;

    if ($daily_rate <= 0) {
        $daily_rate = function_exists('get_field') ? (float) get_field('daily_rate', $provider_id) : 0.0;
    }
    if ($daily_rate <= 0) {
        $daily_rate = 35.0; // default fallback rate
    }

    $total_amount = round($number_of_days * $daily_rate, 2);
    $deposit_amount = round($total_amount * 0.10, 2);
    $remaining_balance = $total_amount - $deposit_amount;

    try {
        $order = wc_create_order([
            'status' => 'pending',
        ]);

        $fee_item = new WC_Order_Item_Fee();
        $fee_item->set_name('Frendy Boarding Service (10% Deposit)');
        $fee_item->set_amount($deposit_amount);
        $fee_item->set_total($deposit_amount);
        $fee_item->set_tax_status('taxable');
        $order->add_item($fee_item);

        $order->set_billing_first_name($customer_first_name);
        $order->set_billing_last_name($customer_last_name);
        $order->set_billing_email($customer_email);

        $order->update_meta_data('pet_id', $pet_id);
        $order->update_meta_data('provider_id', $provider_id);
        $order->update_meta_data('booking_type', 'dog_daycare');
        $order->update_meta_data('booking_date', $booking_date);
        $order->update_meta_data('drop_off_time', $drop_off_time);
        $order->update_meta_data('pick_up_time', $pick_up_time);
        $order->update_meta_data('number_of_days', $number_of_days);
        $order->update_meta_data('daily_rate', $daily_rate);
        $order->update_meta_data('total_amount', $total_amount);
        $order->update_meta_data('deposit_amount', $deposit_amount);
        $order->update_meta_data('remaining_balance', $remaining_balance);

        $order->calculate_totals(true);
        $order->save();

        return rest_ensure_response([
            'order_id' => $order->get_id(),
            'checkout_url' => $order->get_checkout_payment_url(),
            'deposit_amount' => $deposit_amount,
            'total_amount' => $total_amount,
            'remaining_balance' => $remaining_balance,
            'tax_total' => (float) $order->get_total_tax(),
            'payable_total' => (float) $order->get_total(),
        ]);
    } catch (Exception $e) {
        return new WP_REST_Response([
            'message' => 'Unable to create booking checkout.',
            'error' => $e->getMessage(),
        ], 500);
    }
}
