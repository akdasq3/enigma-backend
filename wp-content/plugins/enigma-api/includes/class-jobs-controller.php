<?php

class Enigma_Jobs_Controller
{

    function getJobsData($search='', $service='', $is_preview='0', $maxLimit){
        $helper = new Enigma_Helper();

        $args = [
            'post_type'      => 'jobs',
            'post_status'    => ['publish'],
            'posts_per_page' => $maxLimit,
            's'              => $search,
            'orderby'        => 'date',
            'order'          => 'DESC',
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

        $query = new WP_Query($args);

        $data = [];

        while ($query->have_posts()) {
            $query->the_post();
            
            $job_id = get_the_ID();
            $post_status = get_post_status($job_id);

           /* if ($post_status === 'publish') {
                $title = get_the_title($job_id);
                $content = apply_filters(
                'the_content',
                get_post_field('post_content', $job_id)
                );
            }
            elseif ($post_status === 'pending') {
                 if($is_preview !== '1' && $post_status !== 'publish'){
                    $revision_id = $helper->enigma_get_last_published_revision_id($job_id);
                    if($revision_id > 0){
                        $job_id = $revision_id;
                    }
                }
                $title = get_the_title($job_id);
                $content = apply_filters(
                'the_content',
                get_post_field('post_content', $job_id)
                );

            }*/

            $title = get_the_title($job_id);
            $content = apply_filters(
            'the_content',
            get_post_field('post_content', $job_id)
            );

            // Skip posts with empty title
            if (trim($title) === '') {
                continue;
            }

            if (empty(get_field('job_onoff'))) {
                continue;
            }

            $apply_now_button_link         = get_field('apply_now_button_link');

            $data[] = [
                'id'            => get_the_ID(),
                'title'         => html_entity_decode($title, ENT_QUOTES, 'UTF-8'),
                'apply_now_btn' => ['button_text' => $apply_now_button_link['title'] ?? '', 'url' => $apply_now_button_link['url'] ?? '', 'target'=>$apply_now_button_link['target'] ?? ''],
                //'slug'        => get_post_field('post_name'),
                'text'          => $content,
               
            ];
        }

        wp_reset_postdata();

        return $data;
    }

}