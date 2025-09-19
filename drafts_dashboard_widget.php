<?php
/*
 * Plugin Name: Drafts Manager Dashboard Widget
 * Version: 1.0.0
 * Description: Adds a custom dashboard widget to display drafts.
 * Author: Rici86
 * Text Domain: drafts-dashboard-widget
 */


// Enqueue the custom CSS stylesheet and JS
function drafts_enqueue_custom_dashboard_widget_scripts() {
    wp_enqueue_style('drafts_dashboard_widget', plugin_dir_url(__FILE__) . 'drafts_dashboard_widget.css?ver=6.4.2');    
}
add_action('admin_enqueue_scripts', 'drafts_enqueue_custom_dashboard_widget_scripts');

// Dashboard widget 
function drafts_dashboard_widget() {
    wp_add_dashboard_widget(
        'drafts_dashboard_widget',        // Widget ID
        'Drafts Manager',
        'drafts_dashboard_widget_content' // Widget Content Callback
    );
}
add_action('wp_dashboard_setup', 'drafts_dashboard_widget');

function drafts_dashboard_widget_content() {
    // Check if the filter form has been submitted
    if (isset($_POST['post_type_filter'])) {
        $selected_post_types = $_POST['post_type_filter'];
        update_user_meta(get_current_user_id(), 'drafts_custom_dashboard_post_type_filter', $selected_post_types);
    }

    // Get the selected post types from the user meta
    $selected_post_types = get_user_meta(get_current_user_id(), 'drafts_custom_dashboard_post_type_filter', true);
    if (!is_array($selected_post_types)) {
        $selected_post_types = array(); // default to empty array
    }

    // Get all registered post types
    $registered_post_types = get_post_types(array('public' => true), 'objects');

    // Output filter form
    ?>
    <div style="margin-bottom: 1rem;">
        <form method="post">
            <div class="drafts-dashboard-filtering">
                <label>Filter post types</label>
                <input type="submit" value="filter">
            </div>
            <div class="drafts-dashboard-check-container">
                <?php foreach ($registered_post_types as $post_type) : ?>
                    <label>
                        <input type="checkbox" name="post_type_filter[]" value="<?php echo esc_attr($post_type->name); ?>" <?php checked(in_array($post_type->name, $selected_post_types), true); ?>>
                        <?php echo esc_html($post_type->label); ?>
                    </label>
                    <br>
                <?php endforeach; ?>
            </div>
        </form>
    </div>
    <?php

    $selected_post_types = ($selected_post_types !== 'all') ? $selected_post_types : wp_list_pluck($registered_post_types, 'name');
    // Use the selected post types as default filter
    $args = array(
        'post_type'      => ($selected_post_types !== 'all') ? $selected_post_types : wp_list_pluck($registered_post_types, 'name'),
        'post_status'    => 'draft',
        'orderby'        => 'modified',
        'order'          => 'DESC',
        'posts_per_page' => -1,
        'post_type__in'  => $selected_post_types, // Use 'post_type__in' for multiple post types
    );

    $draft_posts = new WP_Query($args);
    
    // Total number of posts
    echo '<div style="text-align:right; margin-bottom:0.25rem;"><small>Total drafts: ' . $draft_posts->found_posts . '</small></div>';
	
    if ($draft_posts->have_posts()) {
        echo '<table class="widefat striped" style="border: none;">';
        echo '<thead><tr><th>Last edit</th><th>Title</th><th style="white-space:nowrap;">Type</th><th></th></tr></thead>';
        echo '<tbody>';
        while ($draft_posts->have_posts()) {
            $draft_posts->the_post();
            echo '<tr>';
            echo '<td style="white-space: nowrap; font-size:12px;">' . get_the_modified_date('D d/m, H:i') . '</td>';

            echo '<td><a href="' . get_edit_post_link() . '"><strong>' . get_the_title() . '</strong></a>';
            // Get post categories
            $post_categories = get_the_category();
            if (!empty($post_categories)) {
                echo '<br><span class="post-categories draft-cat" style="font-size:0.75rem;">(';
                $category_names = wp_list_pluck($post_categories, 'name');
                echo implode(', ', $category_names);
                echo ')</span>';
            }            
            echo '</td>';
            echo '<td style="font-size:12px;">' . esc_html($registered_post_types[get_post_type()]->label) . '</td>';
            echo '<td><a href="' . esc_url(get_preview_post_link(get_the_ID())) . '" target="_blank" class="button">Preview</a></td>';
            echo '</tr>';
        }
        echo '</tbody>';
        echo '</table>';
        wp_reset_postdata();
    } else {
        echo 'No draft posts found';
    }

    // Display the widget footer 
    echo '<div class="drafts-dashboard-footer">';
    echo '<span>Widget by Rici86</span>';
    echo '</div>';
}
add_action('wp_dashboard_setup', 'drafts_dashboard_widget');
