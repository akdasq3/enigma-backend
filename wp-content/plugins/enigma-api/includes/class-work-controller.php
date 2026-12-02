<?php

class Enigma_Work_Controller
{


    function get_works(WP_REST_Request $request)
    {
        $search  = sanitize_text_field($request->get_param('search'));
        $service = sanitize_text_field($request->get_param('service'));

        $page     = max(1, absint($request->get_param('page') ?: 1));
        $per_page = max(1, absint($request->get_param('per_page') ?: WORK_PAGE_LIMIT));

        $data = $this->getWorksData($search, $service, $page, $per_page);
            
        if (!$data['data']) {
            return rest_ensure_response([
                'success'  => false,
                'message'  => 'No record found.',
                'items' => [],
            ]);
        }
        return rest_ensure_response([
            'success'  => true,
            'total' => $data['total'],
            'total_pages' => $data['total_pages'],
            'per_page' => WORK_PAGE_LIMIT,
            'items' => $data['data'],
        ]);
    }

    function get_work_details(WP_REST_Request $request)
    {
        $id = sanitize_text_field($request->get_param('id'));
        if (!$id) {
            return rest_ensure_response([
                'success'  => false,
                'message'  => 'Work Id is required.',
            ]);
        }
        $is_preview = '0';
        if(!empty($request->get_param('preview')) && $request->get_param('preview') == '1'){
           $is_preview = '1'; 
        }
        $work_id = Enigma_Helper::decode($id);
        $data = $this->getWorkDetails($work_id, $is_preview);
            
        if (!$data) {
            return rest_ensure_response([
                'success'  => false,
                'message'  => 'No work detail found.',
            ]);
        }
        return rest_ensure_response([
            'success'  => true,
            'items' => $data,
        ]);
    }

    function getWorksData($search='', $service='', $page = '', $per_page = ''){
        $helper = new Enigma_Helper();
        //order first, publish date second
        $args = [
            'post_type'      => 'work',
            'post_status'    => ['publish', 'pending'],
            'posts_per_page' => $per_page,
            'paged'          => $page,
            's'              => $search,
            //'orderby'        => 'menu_order', // Page Attributes -> Order
           // 'order'          => 'ASC',
            'orderby' => [
                'menu_order' => 'ASC',
                'date'       => 'DESC',
            ],
        ];

        if (!empty($service)) {
            $args['tax_query'] = [
                [
                    'taxonomy' => 'work_service',
                    'field'    => 'slug',
                    'terms'    => $service,
                ]
            ];
        }

        // Always required
        $args['meta_query'] = [
            [
                'key'     => 'showhide_work_on_frontend',
                'value'   => '1',
                'compare' => '=',
            ],
        ];

        if(empty($search) && empty($service)){
            $args['meta_query'][] = [
                'key'     => 'show_on_all_work',
                'value'   => '1',
                'compare' => '=',
            ];
        }

        $query = new WP_Query($args);

        $data = [];

        while ($query->have_posts()) {
            $query->the_post();

            $original_work_id = get_the_ID();

            /*$work_post = get_post(get_the_ID());

            //$post_status = get_post_status($original_work_id);
            $post_status = $work_post->post_status;
            $work_id = '';
            if ($post_status === 'publish') {
                $acf_data = get_fields($original_work_id);
                $title = get_the_title($original_work_id);
            }
            elseif ($post_status === 'pending') {
                $revision_id = $helper->enigma_get_last_published_revision_id($original_work_id);
                if($revision_id > 0){
                    $work_id = $revision_id;
                }
                $acf_data = get_fields($work_id);
                $title = get_the_title($work_id);
             
                if (empty($acf_data)) {
                    continue;
                }
            }*/

            global $post;

            $post_status = $post->post_status;
            $work_id     = $original_work_id;

            /*
             * For pending posts, get the latest published revision.
             */
            if ($post_status === 'pending') {
                $revision_id = $helper->enigma_get_last_published_revision_id(
                    $original_work_id
                );
                if ($revision_id > 0) {
                    $work_id = $revision_id;
                } else {
                    continue;
                }
            }
            
            $media_type = get_field(
                'media_type',
                $work_id
            );
            $media_poster_image = get_field(
                'media_poster_image',
                $work_id
            );
            $media_poster_image_mobile = get_field(
                'media_poster_image_mobile',
                $work_id
            );
            $media_poster_image_tablet = get_field(
                'media_poster_image_tablet',
                $work_id
            );
            $media_file = get_field(
                'media_file',
                $work_id
            );
            $featured_image = get_field(
                'featured_image',
                $work_id
            );
            $featured_image_mobile = get_field(
                'featured_image_mobile',
                $work_id
            );
            $featured_image_tablet = get_field(
                'featured_image_tablet',
                $work_id
            );
            $description = get_field(
                'description',
                $work_id
            );
            $image_display_type = get_field(
                'image_display_type',
                $work_id
            );
            if (empty($image_display_type)) {
                $image_display_type = 'small';
            }

            $title = get_the_title($work_id);

            // Skip posts with empty title
            if (trim($title) === '') {
                continue;
            }


            // ACF Fields
            /*$media_type = $acf_data['media_type'] ?? '';
            $media_poster_image =
                $acf_data['media_poster_image'] ?? [];
            $media_poster_image_mobile =
                $acf_data['media_poster_image_mobile'] ?? [];
            $media_poster_image_tablet =
                $acf_data['media_poster_image_tablet'] ?? [];
            $media_file =
                $acf_data['media_file'] ?? [];
            $featured_image =
                $acf_data['featured_image'] ?? [];
            $featured_image_mobile =
                $acf_data['featured_image_mobile'] ?? [];
            $featured_image_tablet =
                $acf_data['featured_image_tablet'] ?? [];
            $description =
                $acf_data['description'] ?? '';
            $image_display_type = $acf_data['image_display_type'] ?? 'small';*/
                
            
            $mediaSrc = '';
            if ($media_type === 'image') {
                $mediaSrc = $featured_image['url'] ?? '';
            }
            elseif ($media_type === 'video') {
                $mediaSrc = $media_file['url'] ?? '';
            }

            $item = [
                'id'        => Enigma_Helper::encode(get_the_ID()),
                'title'     => html_entity_decode($title, ENT_QUOTES, 'UTF-8'),
                'text'      => $description, //wp_strip_all_tags(get_the_content()),
                'mediaType' => $media_type ?? '',
                'src'       => $mediaSrc,
                'image_display_type'       => $image_display_type,
                'order'     => (int) $work_post->menu_order,
                //'publish_date' => get_the_date('Y-m-d H:i:s', $original_work_id),
                //'work_id'       => $work_id,
                //'post_status'   => $post_status

            ];
            if ($media_type === 'image') {
                $item['src_mobile'] = $featured_image_mobile['url'] ?? '';
                $item['src_tablet'] = $featured_image_tablet['url'] ?? '';
            }
            if ($media_type === 'video') {
                $item['posterSrc']       = $media_poster_image['url'] ?? '';
                $item['posterSrcMobile'] = $media_poster_image_mobile['url'] ?? '';
                $item['posterSrcTablet'] = $media_poster_image_tablet['url'] ?? '';
            }
            $data[] = $item;

        }

        $workData = [
            'total'         => (int) $query->found_posts,
            'total_pages'   => (int) $query->max_num_pages,
            'per_page'      => WORK_PAGE_LIMIT,
            'data'          => $data
        ];

        wp_reset_postdata();

        return $workData;
    }

    function get_work_services(WP_REST_Request $request)
    {
      
        $terms = get_terms([
            'taxonomy'   => 'work_service',
            'hide_empty' => false,
            'object_type' => ['work'],
        ]);

        if (is_wp_error($terms)) {
            return rest_ensure_response([
                'success'  => false,
                'message'  => 'No record found.',
                'items' => [],
            ]);
        }

        $data = [];

        foreach ($terms as $term) {
            $data[] = [
                'id'          => $term->term_id,
                'name'        => $term->name,
                'slug'        => $term->slug,
                //'description' => $term->description,
                //'count'       => $term->count,
            ];
        }
            
        if (!$data) {
            return rest_ensure_response([
                'success'  => false,
                'message'  => 'No record found.',
                'items' => [],
            ]);
        }
        return rest_ensure_response([
            'success'  => true,
            'items' => $data,
        ]);
    }

    function getWorkDetails($id, $is_preview){

        $post_id = (int) $id;
        $post    = get_post($post_id);

        if (!$post) {
            return $post;
        }
      
        $pageController = new Enigma_Page_Controller();

        $menu_name = get_field('menu_name', $post_id);
        $menu_notes = get_field('menu_notes', $post_id);
        $year_service = get_field('year_service', $post_id);
        $work_categories = get_field('work_categories', $post_id);
        $response = [];

        $response = $pageController->getPageContent($post_id, '', $is_preview);

        $expand_menu_content = [
            'menu_name'       => $menu_name,
            'menu_notes'      => $menu_notes,
            'year_service'    => $year_service,
            'work_categories' => $work_categories,
        ];

        if (!empty(array_filter($expand_menu_content))) {
            $response[] = [
                'expand_menu_content' => $expand_menu_content
            ];
        }
        
        return $response;
    }

    

}