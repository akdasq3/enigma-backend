<?php
/**
 * Functions and definitions
 * @package WordPress
 * @subpackage FG FCC
 * @since FG FCC 1.0
 */
/* ----------Security points ----------- */

/* Remove weak password start */
add_action('login_init', 'no_weak_password_header');
add_action('admin_head', 'no_weak_password_header');

function no_weak_password_header() {
    if (is_user_logged_in()) {
        echo"<style>.pw-weak{display:none!important}</style>";
        echo'<script>jQuery("input.pw-checkbox").attr("disabled", true);</script>';
    }
}

function remove_weak_pass_custom_script() {
    ?>
    <script>
        jQuery(document).ready(function () {
            jQuery('.pw-weak').remove();
        });
    </script>
    <?php
}

add_action('resetpass_form', 'remove_weak_pass_custom_script');
/* Remove weak password end */

/* disable REST API start */
add_filter('rest_authentication_errors', 'wp_snippet_disable_rest_api');

function wp_snippet_disable_rest_api($access) {
    if (stripos($_SERVER['REQUEST_URI'], 'wp-json/enigma/v1/menu/primary') !== false || stripos($_SERVER['REQUEST_URI'], 'wp-json/enigma/v1/home/links') !== false || stripos($_SERVER['REQUEST_URI'], 'wp-json/enigma/v1/banner/sections') !== false || stripos($_SERVER['REQUEST_URI'], 'wp-json/enigma/v1/page') !== false || stripos($_SERVER['REQUEST_URI'], 'wp-json/enigma/v1/get_works') !== false || stripos($_SERVER['REQUEST_URI'], 'wp-json/enigma/v1/get_work_services') !== false || stripos($_SERVER['REQUEST_URI'], 'wp-json/enigma/v1/site-setting') !== false || stripos($_SERVER['REQUEST_URI'], 'wp-json/enigma/v1/get_work_details') !== false || stripos($_SERVER['REQUEST_URI'], 'wp-json/enigma/v1/privacy_policy') !== false) {
        return $access;
    }
    if (!is_user_logged_in()) {
        return new WP_Error('rest_disabled', __('The WordPress REST API has been disabled.'), array('status' => rest_authorization_required_code()));
    }
}

/* disable REST API end */
/* * ***Remove extra filed from User Profiles code start here*** */
remove_action('admin_color_scheme_picker', 'admin_color_scheme_picker');

function hide_personal_options() {
    echo "\n" . '<script type="text/javascript">jQuery(document).ready(function($) { $(\'form#your-profile > h3:first\').hide(); $(\'form#your-profile > table:first\').hide(); $(\'form#your-profile\').show(); });</script>' . "\n";
}

add_action('admin_head', 'hide_personal_options');
/* * ***Remove extra filed from User Profiles code end here*** */

/* Add Site logo and redirect to home page on wp-admin login */

function admin_home_url() {
    return FRONTEND_URL;
}

add_filter('login_headerurl', 'admin_home_url');

function modify_logo() {
    $logo_style = '<style type="text/css">';
    $logo_style .= '.login h1 a {background-image: url(' . get_template_directory_uri() . '/assets/images/header-logo.png) !important; height: 119px; outline: none;width: 200px;background-size: 150px;}';
    $logo_style .= '</style>';
    echo $logo_style;
}

add_action('login_head', 'modify_logo');

/* Add Site logo and redirect to home page on wp-admin login ends */

/* Change error message for security purpose  */
add_filter('login_errors', 'login_error_message');

function login_error_message($error) {
    //check if that's the error you are looking for
    $pos = strpos($error, 'incorrect');
    $spos = strpos($error, 'registered');
    if (!isset($_POST['g-recaptcha-response']) || empty($_POST['g-recaptcha-response'])) {
        $error = "Please confirm you are not a robot.";
    } else if (is_int($pos) || is_int($spos)) {
        //its the right error so you can overwrite it
        $error = "You have entered an invalid username or password!!";
    }
    return $error;
}

/* Change error message for security purpose ends */

function wpse_159462_login_form() {
    echo '<script>
    document.getElementById( "user_pass" ).autocomplete = "off";
    document.getElementById( "user_login" ).autocomplete = "off";
    document.getElementById( "user_login" ).maxLength = "50";
    document.getElementById( "user_pass" ).maxLength = "50";
    </script>';
}

add_action('login_form', 'wpse_159462_login_form');

function lost_password_form() {
    echo '<script>
    document.getElementById( "user_login" ).autocomplete = "off";
    document.getElementById( "user_login" ).maxLength = "50";
    </script>';
}

add_action('lostpassword_form', 'lost_password_form');

add_action('validate_password_reset', 'wdm_validate_password_reset', 10, 2);

function wdm_validate_password_reset($errors, $user) {
    if (isset($_POST['pass1'])) {
        $exp = '/^(?=.*[!@#$%^&*-])(?=.*[0-9])(?=.*[A-Z]).{12,20}$/';
        if (!preg_match($exp, $_POST['pass1'])) {
            $errors->add('error', 'Password must contain minimum eight and maximum 12 characters, at least one uppercase letter, one lowercase letter, one number and one special character:', '');
        }
    }
}

add_filter('nocache_headers', function () {
    return array(
        'Cache-Control' => 'no-cache, no-store, must-revalidate, max-age=0',
        'Pragma' => 'no-cache',
        'Expires' => 'Wed, 11 Jan 1984 05:00:00 GMT'
    );
});

function disable_media_comment($open, $post_id) {
    $post = get_post($post_id);
    if ($post->post_type == 'attachment') {
        return false;
    }
    return $open;
}

add_filter('comments_open', 'disable_media_comment', 10, 2);

//Remove WordPress generator meta tag

function remove_wp_version_rss() {
    return'';
}

add_filter('the_generator', 'remove_wp_version_rss');

//change lostpassword error message
function modify_lostpassword_errors_message($errors, $user_data) {

    if ($errors->has_errors()) {
        $error_code = $errors->get_error_code();
        $errors->remove($error_code);
        $errors->add($error_code, __('A link to reset your password has been sent to you.'));
        return $errors;
    }
    if (!$user_data) {
        $errors->add('invalidcombo', __('A link to reset your password has been sent to you.'));
    }
    return $errors;
}

add_filter("lostpassword_errors", "modify_lostpassword_errors_message", 10, 2);

function custom_login_error_message($errors, $redirect_to) {
    // Check if the error message we want to change exists
    if (isset($errors->errors['invalid_email'])) {
        // Change the message
        $errors->errors['invalid_email'][0] = 'You have entered an invalid email or password!!';
    }
    return $errors;
}

add_filter('wp_login_errors', 'custom_login_error_message', 10, 2);

add_action('rest_api_init', 'wp_rest_allow_all_cors', 15);

function wp_rest_allow_all_cors() {
    remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
    add_filter('rest_pre_serve_request', function ($value) {
        $origin = sanitize_url(home_url());
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Methods: OPTIONS, GET, POST, PUT, PATCH, DELETE');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Headers: Authorization, X-WP-Nonce, Content-Disposition, Content-MD5, Content-Type');
        header('Access-Control-Expose-Headers: X-WP-Total, X-WP-TotalPages, Link');
        return $value;
    });
}

/* -----------End Security points-------------------- */


/**
 * Function for work custom post type.
 * 
 */
add_action('init', 'work_custom_post_type_func');

function work_custom_post_type_func() {

    $labels = array(
        'name' => _x('Works', 'work'),
        'singular_name' => _x('Work', 'work'),
        'add_new' => _x('Add Work', 'work'),
        'add_new_item' => _x('Add Work', 'work'),
        'edit_item' => _x('Edit Work', 'work'),
        'new_item' => _x('New work', 'work'),
        'view_item' => _x('View ', 'work'),
        'search_items' => _x('Search Works', 'work'),
        'not_found' => _x('No work found', 'work'),
        'not_found_in_trash' => _x('No work found in Trash', 'work'),
        'parent_item_colon' => _x('Parent work:', 'work'),
        'menu_name' => _x('Works', 'work'),
    );
    $args = array(
        'labels' => $labels,
        'hierarchical' => false,
        'description' => 'Hi, this is my Blogs custom post type.',
        'supports' => array('title', 'editor', 'excerpt', 'author', 'thumbnail', 'custom-fields', 'revisions', 'page-attributes'),
        'public' => true,
        'supports' => [
            'title',
            'page-attributes',
            //'editor',
            // 'excerpt'        => removed
            // 'thumbnail'      => removed
            // 'page-attributes'=> removed
        ],
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_nav_menus' => true,
        'publicly_queryable' => true,
        'exclude_from_search' => false,
        'has_archive' => false,
        'query_var' => true,
        'can_export' => true,
        'rewrite' => true,
        'menu_icon' => 'dashicons-list-view',
        'capability_type' => 'post',
    );
    register_post_type('work', $args);
}

add_action('init', function () {
    add_post_type_support('work', 'revisions');
});

add_action('init', function () {
    add_post_type_support('jobs', 'revisions');
});


/**
 * Function for work Category Services custom post type.
 * 
 */
function services_taxonomies_work() {
    $labels = array(
        'name' => _x('Services', 'taxonomy general name'),
        'singular_name' => _x('Services', 'taxonomy singular name'),
        'search_items' => __('Search Services'),
        'all_items' => __('All Services'),
        'parent_item' => __('Parent Services'),
        'parent_item_colon' => __('Parent Services:'),
        'edit_item' => __('Edit Service'),
        'update_item' => __('Update Service'),
        'add_new_item' => __('Add New Service'),
        'new_item_name' => __('New Service '),
        'menu_name' => __('Services'),
    );
    $args = array(
        'labels' => $labels,
        'hierarchical' => true,
    );
    register_taxonomy('work_service', array('work', 'jobs'), $args);
}

add_action('init', 'services_taxonomies_work', 0);

/**
 * Function for jobs custom post type.
 * 
 */
add_action('init', 'jobs_custom_post_type_func');

function jobs_custom_post_type_func() {

    $labels = array(
        'name' => _x('Jobs', 'job'),
        'singular_name' => _x('Job', 'job'),
        'add_new' => _x('Add Job', 'job'),
        'add_new_item' => _x('Add Job', 'job'),
        'edit_item' => _x('Edit Job', 'job'),
        'new_item' => _x('Add Job', 'job'),
        'view_item' => _x('View ', 'job'),
        'search_items' => _x('Search Jobs', 'job'),
        'not_found' => _x('No jobs found', 'job'),
        'not_found_in_trash' => _x('No job found in Trash', 'job'),
        'parent_item_colon' => _x('Parent job:', 'job'),
        'menu_name' => _x('Jobs', 'job'),
    );
    $args = array(
        'labels' => $labels,
        'hierarchical' => false,
        'description' => 'Hi, this is my Blogs custom post type.',
        'supports' => array('title', 'editor', 'excerpt', 'author', 'thumbnail', 'custom-fields', 'revisions', 'page-attributes'),
        'public' => true,
        'supports' => [
            'title',
            'editor',
            // 'excerpt'        => removed
            // 'thumbnail'      => removed
            // 'page-attributes'=> removed
        ],
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_nav_menus' => true,
        'publicly_queryable' => true,
        'exclude_from_search' => false,
        'has_archive' => false,
        'query_var' => true,
        'can_export' => true,
        'rewrite' => true,
        'menu_icon' => 'dashicons-list-view',
        'capability_type' => 'post',
    );
    register_post_type('jobs', $args);
}

/**
 * Hide Preview button for custom post types.
 */
add_action('admin_head-post.php', 'hide_sections');
add_action('admin_head-post-new.php', 'hide_sections');

function hide_sections() {
    global $post;
   // if ($post->ID == ENIGMA_TOP_BANNER_SETTINS_PAGEID || $post->ID == ENIGMA_FOOTER_SETTINS_PAGEID || $post->ID == ENIGMA_SITE_SETTINS_PAGEID || $post->ID == ENIGMA_LANDING_PAGEID) {
        ?>
    <style>
        #preview-action {
            display: none !important;
        }
        #revisionsdiv,
        #discussiondiv,
        #commentstatusdiv,
        #slugdiv,
        #authordiv,
        #postimagediv,
        #edit-slug-box,
        #commentsdiv {
            display: none !important;
        }
    </style>
    <?php
   // }
   /* if (!$post || !in_array($post->post_type, ['work', 'jobs'], true)) {
        return;
    }*/
    ?>
    <style>
      /*  #preview-action {
            display: none !important;
        }*/
    </style>
    <?php
}

function hide_settings_content_editor() {
    remove_post_type_support('page', 'editor');
}

add_action('admin_init', 'hide_settings_content_editor');

add_filter('acf/load_field/key=field_6a68a369a09a6', function ($field) {
    if (get_post_type() === 'work') {
        $field['label'] = 'Work Sections';
        $field['instructions'] = 'Manage the sections displayed on the work detail page.';
    }else{
        $field['instructions'] = '';
    }
    return $field;
});

add_action('acf/render_field_settings', function ($field) {

    if ($field['type'] !== 'wysiwyg') {
        return;
    }

    acf_render_field_setting($field, array(
        'label'        => __('Max Characters', 'enigma'),
        'instructions' => __('Maximum number of characters allowed. Leave blank for unlimited.', 'enigma'),
        'type'         => 'number',
        'name'         => 'max_chars',
        'min'          => 1,
        'step'         => 1,
        'placeholder'  => 'Unlimited',
    ));

}, 10, 1);

add_filter('acf/validate_value/type=wysiwyg', function ($valid, $value, $field, $input) {

    if ($valid !== true) {
        return $valid;
    }

    $max_chars = isset($field['max_chars'])
        ? (int) $field['max_chars']
        : 0;

    if ($max_chars <= 0) {
        return $valid;
    }

    $text = wp_strip_all_tags($value);
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = trim($text);

    $length = mb_strlen($text);

    if ($length > $max_chars) {
        return sprintf(
            __('Maximum %d characters allowed. You entered %d characters.', 'enigma'),
            $max_chars,
            $length
        );
    }

    return $valid;

}, 10, 4);


add_action('admin_footer-post.php', 'validate_jobs_work_title');
add_action('admin_footer-post-new.php', 'validate_jobs_work_title');

function validate_jobs_work_title() {
    global $post_type;

    if (!in_array($post_type, array('jobs', 'work'), true)) {
        return;
    }
    ?>
    <script>
    jQuery(function($) {

        const maxLength = 100; // Max char

        $('#post').on('submit', function(e) {

            const title = $('#title').val().trim();

            // Remove previous error
            $('#cpt-title-error').remove();

            // Required validation
            if (title.length === 0) {
                e.preventDefault();

                $('#titlediv').after(
                    '<div id="cpt-title-error" class="notice notice-error">' +
                    '<p><strong>Title is required.</strong> Please enter a title.</p>' +
                    '</div>'
                );

                $('#title').focus();
                return false;
            }

            // Maximum character validation
            if (title.length > maxLength) {
                e.preventDefault();

                $('#titlediv').after(
                    '<div id="cpt-title-error" class="notice notice-error">' +
                    '<p><strong>Title is too long.</strong> Maximum ' +
                    maxLength +
                    ' characters are allowed.</p>' +
                    '</div>'
                );

                $('#title').focus();
                return false;
            }

        });

    });
    </script>
    <?php
}

add_filter('manage_work_posts_columns', function ($columns) {
    return [
        'cb'         => $columns['cb'],
        'title'      => 'Title',
        'menu_order' => 'Order',
        'frontend'   => 'Status',
        'date'       => 'Date',
    ];
});

add_action('manage_work_posts_custom_column', function ($column, $post_id) {
    if ($column === 'menu_order') {
        echo esc_html(get_post_field('menu_order', $post_id));
    }
    if ($column === 'frontend') {
        $value = get_field('showhide_work_on_frontend', $post_id);
        if ((string) $value === '1') {
            echo '<span style="color:green;font-weight:600;">Shown</span>';
        } else {
            echo '<span style="color:red;font-weight:600;">Hidden</span>';
        }
    }

}, 10, 2);

// Make Order column sortable
add_filter('manage_edit-work_sortable_columns', function ($columns) {
    $columns['menu_order'] = 'menu_order';
    return $columns;
});

// Sort by menu_order when Order column is clicked
add_action('pre_get_posts', function ($query) {
    if (
        !is_admin() ||
        !$query->is_main_query() ||
        $query->get('post_type') !== 'work'
    ) {
        return;
    }
    if ($query->get('orderby') === 'menu_order') {
        $query->set('orderby', 'menu_order');
    }
});

add_filter('acf/validate_value/name=page_number', function ($valid, $value, $field, $input) {
    if (!$valid) {
        return $valid;
    }
    $min = isset($field['min']) && $field['min'] !== '' ? (int) $field['min'] : 1;
    $max = isset($field['max']) && $field['max'] !== '' ? (int) $field['max'] : 50;

    $value = trim((string) $value);
    // Must contain only digits.
    if (!ctype_digit($value)) {
        return sprintf('Please enter a number between %02d and %02d.', $min, $max);
    }
    // Remove leading zeros for numeric comparison.
    $number = (int) $value;
    if (strlen($value) > 1 && $value[0] === '0' && strlen($value) !== 2) {
        return sprintf('Please enter a number between %02d and %02d.', $min, $max);
    }
    if ($number < $min || $number > $max) {
        return sprintf('Please enter a number between %02d and %02d.', $min, $max);
    }
    return $valid;
}, 10, 4);

add_filter('manage_jobs_posts_columns', function ($columns) {
    return [
        'cb'         => $columns['cb'],
        'title'      => 'Title',
        'frontend'   => 'Status',
        'date'       => 'Date',
    ];
});

add_action('manage_jobs_posts_custom_column', function ($column, $post_id) {
    if ($column === 'frontend') {
        $value = get_field('job_onoff', $post_id);
        if ((string) $value === '1') {
            echo '<span style="color:green;font-weight:600;">Shown</span>';
        } else {
            echo '<span style="color:red;font-weight:600;">Hidden</span>';
        }
    }

}, 10, 2);

add_filter('acf/validate_value/type=text', function ($valid, $value, $field, $input) {

    if ($valid !== true) {
        return $valid;
    }

    // Only validate required fields
    if (!empty($field['required']) && trim($value) === '') {
        return __('This field is required and cannot contain only spaces.', 'enigma');
    }

    return $valid;

}, 10, 4);

add_filter('page_row_actions', function ($actions, $post) {
    if ($post->post_type === 'page') {
        unset($actions['trash']);
    }
    return $actions;
}, 10, 2);

add_action('admin_head-post.php', function () {
    global $post;
    if ($post && $post->post_type === 'page') {
        echo '<style>
            #delete-action {
                display: none !important;
            }
        </style>';
    }
});
// Hide link from login page
add_action('login_enqueue_scripts', function () {
    echo '<style>
        .login #backtoblog {
            display: none !important;
        }
    </style>';
});

//svg image upload support
add_filter('upload_mimes', function ($mimes) {
    $mimes['svg'] = 'image/svg+xml';
    return $mimes;
});
add_filter('wp_check_filetype_and_ext', function ($data, $file, $filename, $mimes) {
    $filetype = wp_check_filetype($filename, $mimes);

    if ($filetype['ext'] === 'svg') {
        $data['ext']  = 'svg';
        $data['type'] = 'image/svg+xml';
    }

    return $data;
}, 10, 4);

add_action('acf/input/admin_footer', function () {
    ?>
    <script>
    (function($) {

        function updateMediaType($row) {
            var $displayComponent = $row.find(
                '[data-key="field_6a6b3429f0e0e"] select'
            );
            var $mediaType = $row.find(
                '[data-key="field_6a747055a4f85"] select'
            );
            if (!$displayComponent.length || !$mediaType.length) {
                return;
            }
            var $imageVideo = $mediaType.find('option[value="image_video"]');
            if ($displayComponent.val() === 'MediaSection') {

                // Disable Image With Video
                $imageVideo.prop('disabled', true);

                // Reset if it was already selected
                if ($mediaType.val() === 'image_video') {
                    $mediaType.val('');
                }
            } else {
                // Enable Image With Video
                $imageVideo.prop('disabled', false);
            }
        }

        // Initial load
        $(document).ready(function() {
            $('[data-key="field_6a747055a4f85"]').each(function() {
                var $row = $(this).closest('.acf-row, .layout, .acf-fields');
                updateMediaType($row);
            });
        });

        // When Display Component changes
        $(document).on(
            'change',
            '[data-key="field_6a6b3429f0e0e"] select',
            function() {
                var $row = $(this).closest('.acf-row, .layout, .acf-fields');
                updateMediaType($row);
            }
        );

        // When ACF adds a new repeater/flexible row
        if (typeof acf !== 'undefined') {
            acf.addAction('append', function($el) {
                var $row = $el.closest('.acf-row, .layout, .acf-fields');
                updateMediaType($row);
            });
        }
    })(jQuery);
    </script>
    <?php
});

