<?php

class Enigma_Menu_Controller
{

    public function primary(WP_REST_Request $request)
    {
        return $this->get_menu('primary', $request);
    }


    public function secondary()
    {
        return $this->get_menu('secondary');
    }

    public function home_links()
    {
        return $this->get_home_links('home_links');
    }

    private function get_home_links($location)
    {
        $homepage_id = get_option('page_on_front');
       /* $landing_page_links_response = [];
        if ($homepage_id) {
            $acf_fields = get_fields($homepage_id);
            $landing_page_links =  $acf_fields['landing_page_links_settings'] ?? '';
            if(!empty($landing_page_links)){
                foreach ($landing_page_links as $key => $page_link) {

                    if($page_link['link_type'] == 'internal'){
                        $page_id = url_to_postid($page_link['page_link']);
                        $landing_page_links[$key]['page_id'] = Enigma_Helper::encode($page_id);
                        unset($landing_page_links[$key]['page_link']);

                        $parent_id = (int)$page_link['menu_category'];
                        $locations = get_nav_menu_locations();
                        // Get the Primary menu items
                        $menu_items = wp_get_nav_menu_items($locations['primary']);
                        $sub_items = [];
                        $menu_name = '';
                        $cat_slug = '';
                        if ($menu_items) {
                            foreach ($menu_items as $item) {
                                if ((int) $item->menu_item_parent === $parent_id) {
                                    $sub_items[] = $item->ID;
                                }
                                if ((int) $item->ID === $parent_id) {
                                    $menu_name = $item->title;
                                     if ($item->object === 'category' && $item->type === 'taxonomy') {
                                        $category = get_term($item->object_id, 'category');
                                        if ($category && !is_wp_error($category)) {
                                            $cat_slug = $category->slug;
                                        }
                                    }
                                }
                               
                            }
                        }

                        $landing_page_links[$key]['label'] = $menu_name; // Category Name
                        $landing_page_links[$key]['slug'] = $cat_slug; // Category Slug
                        //$landing_page_links[$key]['parent_id'] = $parent_id;
                        $landing_page_links[$key]['menu_parent_id'] = Enigma_Helper::encode($parent_id);
                     
                        $menu_names = Enigma_Helper::get_menu_details_by_item_ids($sub_items) ;
                        unset($landing_page_links[$key]['menu_category']);
                        unset($landing_page_links[$key]['external_url']);
                        $landing_page_links[$key]['selected_menus'] = $menu_names;
                    }else{
                        $parent_id = (int)$page_link['menu_category'];
                        $locations = get_nav_menu_locations();
                        // Get the Primary menu items
                        $menu_items = wp_get_nav_menu_items($locations['primary']);
                        $sub_items = [];
                        $menu_name = '';
                        $cat_slug = '';
                        if ($menu_items) {
                            foreach ($menu_items as $item) {
                                if ((int) $item->menu_item_parent === $parent_id) {
                                    $sub_items[] = $item->ID;
                                }
                                if ((int) $item->ID === $parent_id) {
                                    $menu_name = $item->title;
                                     if ($item->object === 'category' && $item->type === 'taxonomy') {
                                        $category = get_term($item->object_id, 'category');
                                        if ($category && !is_wp_error($category)) {
                                            $cat_slug = $category->slug;
                                        }
                                    }
                                }
                               
                            }
                        }

                        $landing_page_links[$key]['label'] = $menu_name; // Category Name
                        unset($landing_page_links[$key]['menu_category']);
                        unset($landing_page_links[$key]['page_link']);
                    }
                                      
                }
            }
            $landing_page_links_response = $landing_page_links;
        }*/

        $landing_page_links_response = [];
        if ($homepage_id) {
            $acf_fields = get_fields($homepage_id);

            $locations  = get_nav_menu_locations();
            $menu_id    = $locations['primary'] ?? 0;
            $menu_items = $menu_id ? wp_get_nav_menu_items($menu_id) : [];

            $landing_page_img = $acf_fields['landing_page_img']['url'] ?? '';         
            $landing_page_links = $acf_fields['landing_page_links_settings'] ?? [];

            $landing_page_img_mobile = $acf_fields['landing_page_img_mobile']['url'] ?? '';  

            if (!empty($landing_page_links)) {
                foreach ($landing_page_links as $key => $page_link) {

                    // ACF True/False returns 1 when enabled
                    if ((int)($page_link['landing_link_onoff'] ?? 0) !== 1) {
                        continue;
                    }

                    // Work on a copy of the current row
                    $item = $page_link;

                    $parent_id = (int)($page_link['menu_category'] ?? 0);
                    //$locations = get_nav_menu_locations();

                    /*$menu_items = wp_get_nav_menu_items(
                        $locations['primary'] ?? 0
                    );*/

                    $sub_items = [];
                    $menu_name = '';
                    $cat_slug = '';

                    if ($menu_items) {

                        foreach ($menu_items as $menu_item) {

                            if ((int)$menu_item->menu_item_parent === $parent_id) {
                                $sub_items[] = $menu_item->ID;
                            }

                            if ((int)$menu_item->ID === $parent_id) {
                                $menu_name = $menu_item->title;
                                if (
                                    $menu_item->object === 'category' &&
                                    $menu_item->type === 'taxonomy'
                                ) {
                                    $category = get_term(
                                        $menu_item->object_id,
                                        'category'
                                    );

                                    if ($category && !is_wp_error($category)) {
                                        $cat_slug = $category->slug;
                                    }
                                }
                            }
                        }
                    }
                    
                    $item['landing_page_img'] = $landing_page_img;
                    $item['landing_page_img_mobile'] = $landing_page_img_mobile;
                    $item['label'] = $menu_name;
                    $item['slug'] = $cat_slug;
                    $item['menu_parent_id'] = Enigma_Helper::encode($parent_id);

                    $item['selected_menus'] =
                        Enigma_Helper::get_menu_details_by_item_ids($sub_items);

                    if (($page_link['link_type'] ?? '') === 'internal') {

                        $page_id = url_to_postid(
                            $page_link['page_link'] ?? ''
                        );

                        $item['page_id'] = Enigma_Helper::encode($page_id);
                        unset($item['page_link']);
                        unset($item['external_url']);
                    } else {
                        unset($item['page_link']);
                        unset($item['menu_parent_id']);
                        unset($item['selected_menus']);
                    }
                    unset($item['menu_category']);
                    // Add ONLY enabled rows
                    $landing_page_links_response[] = $item;
                }
            }
        }

        if (!$landing_page_links_response) {
            return rest_ensure_response([
                'success'  => false,
                'message'  => 'No record found.',
                'data' => [],
            ]);
        }

        return rest_ensure_response([
            'success'  => true,
            'message'  => 'Fetched successfully.',
            'data' => $landing_page_links_response,
        ]);
    }

}