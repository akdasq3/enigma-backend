<?php

class Enigma_Helper
{
    /**
     * Encode ID securely
     */
    public static function encode($id)
    {
        $secret = ENIGMA_SECRET_KEY;

        $hash = hash_hmac('sha256', $id, $secret);

        return base64_encode($id . '|' . substr($hash, 0, 5));
    }

    /**
     * Decode + verify ID
     */
    public static function decode($token)
    {
        $secret = ENIGMA_SECRET_KEY;

        $decoded = base64_decode($token);

        if (!$decoded || strpos($decoded, '|') === false) {
            return false;
        }

        list($id, $hash) = explode('|', $decoded);

        $expected = substr(hash_hmac('sha256', $id, $secret), 0, 5);

        if (!hash_equals($expected, $hash)) {
            return false;
        }

        return (int) $id;
    }


    public static function get_menu_details_by_item_ids($selected_menus){
        $menu_names = [];
        foreach ($selected_menus as $menu_item_id) {

            $item = wp_setup_nav_menu_item(get_post($menu_item_id));

            if ($item) {
                $page_slug = get_post_field('post_name', $item->object_id);
                $menu_bg_color_code = get_field('menu_bg_color_code', $item->ID);
                $menu_text_color_code = get_field('menu_text_color_code', $item->ID);
                $section_name = get_field('section_name', $item->ID);
                $section_number = get_field('section_number', $item->ID);
                $custom_slug = sanitize_title($item->title);

                $menu_data = [
                    'menu_id'                   => Enigma_Helper::encode($item->ID),
                    'title'                     => $item->title,
                    //'url'                     => $item->url,
                    'page_id'                   => Enigma_Helper::encode($item->object_id),
                    //'pageId'                  => $item->object_id,
                    'bg_color_code'             => $menu_bg_color_code,
                    'text_color_code'           => $menu_text_color_code,
                    'order'                     => $item->menu_order,
                    //'page_slug'               => $page_slug,
                    'slug'                      => $custom_slug,
                    'section_name'              => $section_name,
                    'section_number'            => $section_number,
                ];
               
                $menu_names[] = $menu_data;
            }
        }
        return $menu_names;
    }

    function enigma_get_last_published_revision_id($post_id) {
        $revision_id = get_post_meta(
            $post_id,
            '_enigma_last_published_revision',
            true
        );

        if (empty($revision_id)) {
            return 0;
        }
        $revision = get_post($revision_id);
        if (!$revision) {
            return 0;
        }
        if ($revision->post_type !== 'revision') {
            return 0;
        }
        if ((int) $revision->post_parent !== (int) $post_id) {
            return 0;
        }
        return (int) $revision_id;
    }


}