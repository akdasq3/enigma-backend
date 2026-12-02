<?php
function custom_starter_theme_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    register_nav_menus([
        'primary' => __('Primary Menu', 'custom-starter-theme'),
    ]);
}
add_action('after_setup_theme', 'custom_starter_theme_setup');

function custom_starter_enqueue_styles() {
    wp_enqueue_style('custom-style', get_stylesheet_uri());
}
add_action('wp_enqueue_scripts', 'custom_starter_enqueue_styles');

add_filter('acf/load_field/name=menu_category', function ($field) {

    $field['choices'] = [
        '' => '- Select -'
    ];

    // Get registered menu locations
    $locations = get_nav_menu_locations();

    // Check if the Primary menu exists
    if (empty($locations['primary'])) {
        return $field;
    }

    // Get the Primary menu items
    $menu_items = wp_get_nav_menu_items($locations['primary']);

    if ($menu_items) {
        foreach ($menu_items as $item) {

            // Only get top-level menu items
            if ((int) $item->menu_item_parent === 0) {
                $field['choices'][$item->ID] = $item->title;
            }
        }
    }

    return $field;
});

add_filter('acf/load_field/name=menu_parent_id', function ($field) {

    $field['choices'] = [
        '' => '- Select -'
    ];

    // Get registered menu locations
    $locations = get_nav_menu_locations();

    // Check if the Primary menu exists
    if (empty($locations['primary'])) {
        return $field;
    }

    // Get the Primary menu items
    $menu_items = wp_get_nav_menu_items($locations['primary']);

    if ($menu_items) {
        foreach ($menu_items as $item) {

            // Only get top-level menu items
            if ((int) $item->menu_item_parent === 0) {
                $field['choices'][$item->ID] = $item->title;
            }
        }
    }

    return $field;
});

/**
 * Function to disable site setting page
 *
 */
add_filter('use_block_editor_for_post', 'disable_gutenberg_on_settings_page', 5, 2);
 
function disable_gutenberg_on_settings_page($can, $post) {
    if ($post) {
        // Replace "site-setting" with the slug of your site settings page.
        if ($post->post_name === "top-banner-settings-new") {
            return false;
        }if ($post->post_name === "footer-section") {
            return false;
        }if ($post->post_name === "site-settings") {
            return false;
        }
    }
    return $can;
}
 
function hide_pages($query) {
    global $typenow;
    if (!is_admin()) {
        return;
    }
    if ($typenow === "page") {

        $slugs = array(
            'top-banner-settings-new',
            'footer-section',
            'site-settings',
        );

        $page_ids = array();
        foreach ($slugs as $slug) {
            $page = get_page_by_path($slug, OBJECT, 'page');

            if ($page) {
                $page_ids[] = $page->ID;
            }
        }

        if (!empty($page_ids)) {
            $query->set('post__not_in', $page_ids);
        }

        // Replace "site-setting" with the slug of your site settings page.
        //$settings_page = get_page_by_path("top-banner-settings-new", NULL, "page")->ID;
        //$query->set('post__not_in', array($settings_page));
    }
    return;
}
 
add_action('pre_get_posts', 'hide_pages');
 
/**
 * Function to add site setting page
 * in admin menu
 */
function add_site_settings_to_menu() {
    add_menu_page('Top Banner Settings', 'Top Banner Settings', 'manage_options', 'post.php?post=' . get_page_by_path("top-banner-settings-new", NULL, "page")->ID . '&action=edit', '', 'dashicons-admin-tools', 20);

    add_menu_page('Footer Settings', 'Footer Settings', 'manage_options', 'post.php?post=' . get_page_by_path("footer-section", NULL, "page")->ID . '&action=edit', '', 'dashicons-admin-tools', 20);

    add_menu_page('Site Settings', 'Site Settings', 'manage_options', 'post.php?post=' . get_page_by_path("site-settings", NULL, "page")->ID . '&action=edit', '', 'dashicons-admin-tools', 20);

    remove_meta_box('postexcerpt', 'page', 'normal');
    remove_meta_box('postexcerpt', 'post', 'normal');
}
 
add_action('admin_menu', 'add_site_settings_to_menu');
 
/**
 * Function change the active menu item
 *
 */
add_filter('parent_file', 'higlight_custom_settings_page');
 
function higlight_custom_settings_page($file) {
    global $parent_file, $pagenow, $typenow, $self;
 
    $settings_page = get_page_by_path("top-banner-settings-new", NULL, "page")->ID;
    $post = "";
    if (!empty($_GET['post'])) {
        $post = (int) $_GET['post'];
    }
    if ($pagenow === "post.php" && $post === $settings_page) {
        $file = "post.php?post=$settings_page&action=edit";
    }
    return $file;
}
 
function edit_site_settings_title() {
    global $post, $title, $action, $current_screen;
    if (isset($current_screen->post_type) && $current_screen->post_type === 'page' && $action == 'edit' && $post->post_name === "top-banner-settings-new") {
        $title = $post->post_title . ' - ' . get_bloginfo('name');
    }
    if (isset($current_screen->post_type) && $current_screen->post_type === 'page' && $action == 'edit' && $post->post_name === "footer-section") {
        $title = $post->post_title . ' - ' . get_bloginfo('name');
    }
    if (isset($current_screen->post_type) && $current_screen->post_type === 'page' && $action == 'edit' && $post->post_name === "site-settings") {
        $title = $post->post_title . ' - ' . get_bloginfo('name');
    }
    return $title;
}
 
add_action('admin_title', 'edit_site_settings_title');


add_action('add_meta_boxes', function () {

    global $post;

    if ($post && $post->post_name === 'top-banner-settings-new' ) {
       // remove_post_type_support('page', 'editor');
    }

    // Change 50 to your page ID
    if ($post->post_type === 'page' && ($post->ID == ENIGMA_TOP_BANNER_SETTINS_PAGEID || $post->ID == ENIGMA_FOOTER_SETTINS_PAGEID || $post->ID == ENIGMA_SITE_SETTINS_PAGEID) ) {

        remove_post_type_support('page', 'editor'); // Hide Content/Description Text Area field

        // Hide Featured Image
        remove_meta_box('postimagediv', 'page', 'side');

        // Hide Page Attributes
        remove_meta_box('pageparentdiv', 'page', 'side');
    }

});

add_filter('acf/fields/wysiwyg/toolbars', function ($toolbars) {

    $toolbars['TextStyles'] = [];

    $toolbars['TextStyles'][1] = [
        'bold',
        'italic',
        'forecolor',
    ];

    if (isset($toolbars['Basic'])) {
        $toolbars['Basic'][1][] = 'forecolor';
    }

    if (isset($toolbars['Full'])) {
        $toolbars['Full'][1][] = 'forecolor';
    }

    return $toolbars;
});

add_action('admin_enqueue_scripts', function () {
    wp_add_inline_style(
        'media-views',
        '.media-modal .max-upload-size{display:none!important;}'
    );
});

add_filter('wp_handle_upload_prefilter', function ($file) {

    $image_max = 5 * 1024 * 1024;   // 10 MB
    $video_max = 10 * 1024 * 1024;  // 128 MB

    $mime = wp_check_filetype($file['name']);

    // Images
    if (strpos($mime['type'], 'image/') === 0) {
        if ($file['size'] > $image_max) {
            $file['error'] = 'Image size must not exceed 5 MB.';
        }
    }

    // Videos
    if (strpos($mime['type'], 'video/') === 0) {
        if ($file['size'] > $video_max) {
            $file['error'] = 'Video size must not exceed 10 MB.';
        }
    }

    return $file;
});

add_action('admin_head', function () {
    global $post_type;

    if ($post_type === 'work' || $post_type === 'jobs') {
        ?>
        <style>
            #wp-content-media-buttons {
                display: none !important;
            }

            .acf-hndle-cog {
                display: none !important;
            }

        </style>
        <?php
    }

    global $post;

    if ( $post_type === 'page' || $post_type === 'work' || $post_type === 'jobs') {
        ?>
        <style>
            .updated.notice a {
                display: none !important;
            }

           .acf-hndle-cog {
                display: none !important;
            }
        </style>
        <?php
    }

    $screen = get_current_screen();
    if( !empty($post->ID) && ($post->ID == ENIGMA_TOP_BANNER_SETTINS_PAGEID || $post->ID ==  ENIGMA_FOOTER_SETTINS_PAGEID || $post->ID ==  ENIGMA_SITE_SETTINS_PAGEID || $post->ID ==  ENIGMA_LANDING_PAGEID) ){
        ?>
        <style>
             #titlediv {
                display: none !important;
            }
        </style>
    <?php
    }
    /*if ($screen && $screen->post_type === 'work') {
        ?>
        <style>
            .wp-editor-tools,
            .mce-toolbar-grp {
                display: none !important;
            }
        </style>
        <?php
    }*/
});

add_action('edit_form_after_title', function ($post) {
    global $post;
    if ($post->post_type === 'jobs') {
        echo '<h2 class="work-description-label">Description</h2>';
    }

    $component_sample_file = get_template_directory_uri()."/".ENIGMA_COMPONENT_SAMPLE_FILE_PATH;

    $notShowPageIdArr = [ENIGMA_TOP_BANNER_SETTINS_PAGEID, ENIGMA_FOOTER_SETTINS_PAGEID, ENIGMA_LANDING_PAGEID, ENIGMA_SITE_SETTINS_PAGEID, ENIGMA_PRIVACY_POLICY_PAGEID];
    if(isset($_GET['post']) &&  !empty($post->ID) && esc_html($post->post_type) == 'page' && !in_array((int) $post->ID, $notShowPageIdArr, true ) ){
        $page_id = Enigma_Helper::encode($post->ID);
        $preview_url = ENIGMA_PREVIEW_PAGE_URL.'page_id='.$page_id.'&preview=1';
        echo '<div style="text-align: right; margin: 10px 0;">
            <a href="' . esc_url($preview_url) . '" 
               target="_blank" 
               class="button button-primary">
                Preview
            </a>
            <div style="font-size: 12px; color: #646970; margin-top: 5px;">
                Note: Before clicking Preview, you need to click the Update button.
            </div>
        </div>';
        echo '<div style="text-align: right; margin: 10px 0;">
            <a href="' . esc_url($component_sample_file) . '" 
               target="_blank" 
               class="button button-primary">
                <span class="dashicons dashicons-download"></span>
                Component File
            </a>
        </div>';
    }

    if (isset($_GET['post']) && $post->post_type === 'work'){
        $page_id = Enigma_Helper::encode($post->ID);
        $preview_url = ENIGMA_PREVIEW_PAGE_URL.'work_id='.$page_id.'&preview=1';
        echo '<div style="text-align: right; margin: 10px 0;">
            <a href="' . esc_url($preview_url) . '" 
               target="_blank" 
               class="button button-primary">
                Preview
            </a>
            <div style="font-size: 12px; color: #646970; margin-top: 5px;">
                Note: Before clicking Preview, you need to click the Update button.
            </div>
        </div>';
        echo '<div style="text-align: right; margin: 10px 0;">
            <a href="' . esc_url($component_sample_file) . '" 
               target="_blank" 
               class="button button-primary">
                <span class="dashicons dashicons-download"></span>
                Component File
            </a>
        </div>';
    }

});

add_filter( 'use_block_editor_for_post_type', function( $use_block_editor, $post_type ) {
if ( $post_type === 'page' ) {
return false; // 
}
return $use_block_editor;
}, 10, 2 );

add_filter('wp_insert_post_data', function ($data, $postarr) {

    // Only for Work CPT
    if (isset($data['post_type']) && ($data['post_type'] === 'work' || $data['post_type'] === 'jobs') ) {

        $title = trim($data['post_title'] ?? '');

        // If title is empty, prevent publishing
        if (empty($title) && in_array($data['post_status'], ['publish', 'future'], true)) {
            $data['post_status'] = 'draft';
            wp_die('Title is required.');
        }elseif (mb_strlen($title) > 50) {
            $data['post_status'] = 'draft';
            add_filter('redirect_post_location', function ($location) {
                return add_query_arg('title_max_error', 'max_length', $location);
            });
        }

        // Only apply to the Jobs custom post type.
        if (
            isset($data['post_type']) &&
            $data['post_type'] === 'jobs' &&
            $data['post_status'] === 'publish'
        ) {
            // Count currently published Jobs.
            $count = wp_count_posts('jobs')->publish;
            $post_id = isset($postarr['ID']) ? (int) $postarr['ID'] : 0;
            // Get existing post if an ID was supplied.
            $existing_post = $post_id ? get_post($post_id) : false;
            $published_jobs = wp_count_posts('jobs')->publish;
            if (
                $published_jobs >= JOBS_MAX_LIMIT &&
                (
                    !$existing_post ||
                    $existing_post->post_status !== 'publish'
                )
            ) {
                $data['post_status'] = 'draft';
                add_filter('redirect_post_location', function ($location) {
                    return add_query_arg(
                        'job_limit_reached',
                        '1',
                        $location
                    );
                });
            }

        }


    }

    // ACF WYSIWYG character validation
    if (
        in_array($data['post_status'], ['pending', 'future'], true) &&
        function_exists('get_field_objects')
    ) {

        $post_id = !empty($postarr['ID'])
            ? (int) $postarr['ID']
            : 0;

        if ($post_id) {

            $fields = get_field_objects($post_id);

            if ($fields) {

                foreach ($fields as $field) {

                    // Only WYSIWYG fields
                    if (
                        empty($field['type']) ||
                        $field['type'] !== 'wysiwyg'
                    ) {
                        continue;
                    }

                    // max_chars must be configured on the ACF field
                    $max_chars = isset($field['max_chars'])
                        ? (int) $field['max_chars']
                        : 0;

                    if ($max_chars <= 0) {
                        continue;
                    }

                    /*
                     * Get the value submitted by ACF.
                     * ACF fields are submitted using their field key.
                     */
                    $value = '';

                    if (
                        isset($_POST['acf']) &&
                        isset($_POST['acf'][$field['key']])
                    ) {
                        $value = wp_unslash($_POST['acf'][$field['key']]);
                    }

                    $text = wp_strip_all_tags($value);
                    $text = html_entity_decode(
                        $text,
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    $text = trim($text);

                    $length = mb_strlen($text);

                    if ($length > $max_chars) {

                        // Prevent Publish / Pending Review
                        $data['post_status'] = 'draft';

                        add_filter(
                            'redirect_post_location',
                            function ($location) use (
                                $field,
                                $max_chars,
                                $length
                            ) {
                                return add_query_arg(
                                    [
                                        'wysiwyg_error' => 'max_length',
                                        'wysiwyg_field' => $field['name'],
                                        'max_chars'     => $max_chars,
                                        'char_count'    => $length,
                                    ],
                                    $location
                                );
                            }
                        );

                        // Stop checking other fields
                        break;
                    }
                }
            }
        }
    }

    return $data;

}, 10, 2);

add_action('admin_notices', function () {
    if (isset($_GET['job_limit_reached'])) {
        echo '<div class="notice notice-error is-dismissible">
            <p><strong>Job limit reached:</strong> You can publish a maximum of 4 Jobs.</p>
        </div>';
    }
    if (isset($_GET['title_max_error'])) {
        echo '<div class="notice notice-error is-dismissible">
            <p><strong>Title limit reached:</strong> The title cannot exceed 50 characters.</p>
        </div>';
    }
});

add_filter('acf/validate_value/key=menu_parent_id', function ($valid, $value, $field, $input) {

    if ($valid !== true || empty($value)) {
        return $valid;
    }

    // Get repeater rows from submitted ACF data
    $repeater_key = 'banner_settings';

    if (empty($_POST['acf'][$repeater_key]) || !is_array($_POST['acf'][$repeater_key])) {
        return $valid;
    }

    $values = [];

    foreach ($_POST['acf'][$repeater_key] as $row) {

        if (!isset($row[$field['key']])) {
            continue;
        }

        $row_value = $row[$field['key']];

        if (empty($row_value)) {
            continue;
        }

        $values[] = $row_value;
    }

    // Check duplicate values
    $count = array_count_values($values);

    if (!empty($count[$value]) && $count[$value] > 1) {
        return 'This option has already been selected in another row. Please choose a different option.';
    }

    return $valid;

}, 10, 4);

add_action('admin_enqueue_scripts', function () {
    wp_enqueue_script(
        'my-admin-js',
        get_stylesheet_directory_uri() . '/js/admin.js',
        ['jquery'],
        '1.0',
        true
    );
});

add_action(
    'transition_post_status',
    'enigma_store_last_published_revision',
    10,
    3
);

function enigma_store_last_published_revision(
    $new_status,
    $old_status,
    $post
) {
    if (!$post instanceof WP_Post) {
        return;
    }

    // Your supported post types.
    if (!in_array($post->post_type, ['page', 'work', 'jobs'], true)) {
        return;
    }

    /*
     * When the post becomes published,
     * save the current revision as the published version.
     */
    if ($new_status === 'publish') {

        // Get latest revision.
        $revision_id = wp_get_post_revisions(
            $post->ID,
            [
                'posts_per_page' => 1,
                'order'          => 'DESC',
                'orderby'        => 'date',
            ]
        );

        if (!empty($revision_id)) {

            $revision = reset($revision_id);

            update_post_meta(
                $post->ID,
                '_enigma_last_published_revision',
                $revision->ID
            );
        }

        /*
         * Also make sure ACF values are stored
         * with the revision.
         */
        if (function_exists('acf_save_post_revision')) {
            acf_save_post_revision($post->ID);
        }
    }
}


require_once get_template_directory() . '/inc/webhooks.php';
require get_template_directory() . '/custom-function.php';