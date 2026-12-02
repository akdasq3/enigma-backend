<?php

class Enigma_Page_Controller
{

    public function banner_sections(WP_REST_Request $request)
    {
        if(empty($request->get_param('menu_parent_id'))){
            return rest_ensure_response([
                'success'  => false,
                'message'  => 'Menu Parent Id is required.',
            ]);
        }
        $menu_parent_id = Enigma_Helper::decode($request->get_param('menu_parent_id'));
        if ($menu_parent_id) {

            $page_id = ENIGMA_TOP_BANNER_SETTINS_PAGEID;
            $banner_settings = get_field('banner_settings', $page_id);

            $banner_sections = [];
            
            if (!empty($banner_settings) && is_array($banner_settings)) {
                foreach ($banner_settings as $banner_settings_res) {
                    if($banner_settings_res['menu_parent_id'] == $menu_parent_id){
                        if (!empty($banner_settings_res['banner_section_settings']) && is_array($banner_settings_res['banner_section_settings'])) {

                            foreach ($banner_settings_res['banner_section_settings'] as $section) {
                                if($section['section_onoff'] == 1){
                                    if ($section['banner_setting_option'] == 'manual') {
                                        if($section['display_component'] == 'carousel_showcase'){
                                            $item = [
                                                'render_option'             => $section['banner_setting_option'] ?? '',
                                                'type'                      => $section['display_component'] ?? '',
                                                'banner_images'             => [],
                                                'banner_images_mobile'      => [],
                                                'banner_images_tablet'      => [],
                                                'carousel_speed'            => $section['carousel_speed'] ?? ''
                                            ];
                                          
                                            // Banner Images
                                            if (!empty($section['upload_banner_image']) && is_array($section['upload_banner_image'])) {

                                                foreach ($section['upload_banner_image'] as $banner) {
                                                    
                                                    $url = $banner['banner_image']['url'] ?? '';
                                                    if ($url) {
                                                        $item['banner_images'][] = $url;
                                                    }

                                                    $url = $banner['banner_image_mobile']['url'] ?? '';
                                                    if ($url) {
                                                        $item['banner_images_mobile'][] = $url;
                                                    }

                                                    $url = $banner['banner_image_tablet']['url'] ?? '';
                                                    if ($url) {
                                                        $item['banner_images_tablet'][] = $url;
                                                    }

                                                }
                                            }
                                        }else if($section['display_component'] == 'image_background_move'){
                                            $item = [
                                                'render_option'             => $section['banner_setting_option'] ?? '',
                                                'type'                      => $section['display_component'] ?? '',
                                                'heading_text'              => $section['heading_text'] ?? '',
                                                'heading_notes'             => $section['heading_notes'] ?? '',
                                                'bg_text'                   => $section['bg_text'] ?? '',
                                                'bg_text_color'             => $section['bg_text_color'] ?? '',
                                                'bg_color'                  => $section['bg_color'] ?? '',
                                                'bg_text_animation_speed'   => $section['bg_text_animation_speed'] ?? '',
                                                'hd_text_color'             => $section['hd_text_color'] ?? '',
                                                'hd_notes_color'            => $section['hd_notes_color'] ?? '',
                                            ];
                                        }else {
                                            continue;
                                        }
                                    }else if ($section['banner_setting_option'] == 'snippet') {
                                        $item = [
                                            'render_option'             => $section['banner_setting_option'] ?? '',
                                        ];

                                        $html = '';
                                        $css  = '';
                                        $js   = '';

                                        if (!empty($section['your_html_code_snippet'])) {
                                            $html = wp_kses_post($section['your_html_code_snippet']);
                                        }
                                        if (!empty($section['your_css_code_snippet'])) {
                                            $css = trim($section['your_css_code_snippet']);
                                        }
                                        if (!empty($section['your_js_code_snippet'])) {
                                            $js = trim($section['your_js_code_snippet']);
                                        }
                                        $item['box_height'] = $section['box_height'] ?? '';
                                        $item['box_height_tablet'] = $section['box_height_tablet'] ?? '';
                                        $item['box_height_mobile'] = $section['box_height_mobile'] ?? '';
                                        $item['html'] = $html;
                                        $item['css']  = $css;
                                        $item['js']   = $js;
                                    }else {
                                        continue;
                                    }

                                    $banner_sections[] = $item;
                                }
                            }
                        }
                    }

                }

            }

            $response = $banner_sections;
            if (!$response) {
                return rest_ensure_response([
                    'success'  => false,
                    'message'  => 'No record found.',
                    'data' => [],
                ]);
            }
            return rest_ensure_response([
                'success'  => true,
                'data' => $response,
            ]);
        }
    }

    public function page(WP_REST_Request $request)
    {
        $get_page_id = Enigma_Helper::decode($request->get_param('page_id'));
        $cat_serv_slug = '';
        if(!empty($request->get_param('cat_slug'))){
           $cat_serv_slug = $request->get_param('cat_slug'); 
        }
        $is_preview = '0';
        if(!empty($request->get_param('preview')) && $request->get_param('preview') == '1'){
           $is_preview = '1'; 
        }
        
        if ($get_page_id) {

            $response = $this->getPageContent($get_page_id, $cat_serv_slug, $is_preview);

            if (!$response) {
                return rest_ensure_response([
                    'success'  => false,
                    'message'  => 'No content found.',
                    'items' => [],
                ]);
            }
            return rest_ensure_response([
                'success'  => true,
                'items' => $response,
            ]);

        }

    }

    function getPageContent($get_page_id = '', $cat_serv_slug = '', $is_preview = '0'){
        $workController = new Enigma_Work_Controller();
        $jobsController = new Enigma_Jobs_Controller();

        $response = [];
        $data = [];

        $content_id = $get_page_id;
        $pageRes = get_post($get_page_id);

        if (!$pageRes) {
            return [];
        }

        $helper = null;

        if($is_preview !== '1' && $pageRes->post_status !== 'publish'){
            $helper = new Enigma_Helper();
            $revision_id = $helper->enigma_get_last_published_revision_id($get_page_id);
            if($revision_id > 0){
                $content_id = $revision_id;
            }
        }
                
        $sections = get_field('section_settings_repeat', $content_id);

        if (!empty($sections) && is_array($sections)) {

            $workResult = null;
            $jobsResult = null;

            foreach ($sections as $section) {

                // Check section_onoff only when NOT in preview mode
                if ($is_preview !== '1' && empty($section['section_onoff'])) {
                    continue;
                }

                if ($section['setting_options'] === 'snippet') {
                    $snippet = $section['your_html_code_snippet'] ?? '';
                    // Remove <style> and <script> from HTML
                    $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $snippet);
                    $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
                    $response[] = [
                        'render_option' => 'snippet',
                        'box_height'    => $section['box_height'] ?? '',
                        'box_height_tablet'    => $section['box_height_tablet'] ?? '',
                        'box_height_mobile'    => $section['box_height_mobile'] ?? '',
                        'html'          => trim($html),
                        'css'           => $section['your_css_code_snippet'] ?? '',
                        'js'            => $section['your_js_code_snippet'] ?? '',
                    ];
                    continue;
                }

                if ($section['setting_options'] !== 'manual') {
                    continue;
                }

                switch ($section['display_component']) {

                    case 'IntroTextSection':

                        $greetings = [];
                        if (!empty($section['greetings_field'])) {
                            foreach ($section['greetings_field'] as $item) {
                                $greetings[] = $item['greeting_text'];
                            }
                        }
                        $data = [
                            'render_option' => 'manual',
                            'type' => 'IntroTextSection',
                            'backgroundColor' => $section['bg_color'],
                            'greetingsTextColor' => $section['greetings_text_color'],
                            'greetings' => $greetings,
                            'animationSpeedMs' => $section['animation_speed'],
                        ];

                    break;

                    case 'WorkHighlightSection':

                        $data = [
                            'render_option' => 'manual',
                            'type' => 'WorkHighlightSection',
                            'videoSrc' => $section['bg_video']['url'] ?? '',
                            'posterSrc' => $section['background_poster_image']['url'] ?? '',
                            'lockupSrc' => $section['foreground_lockup_image']['url'] ?? '',
                            'lockupAlt' => $section['foreground_lockup_image_alt_text'],
                        ];
                     
                    break;

                    case 'AboutStorySection':
                        $content = $section['story_paragraph'];
                        $content = preg_replace('/<div>\s*<\/div>/i', '<br>', $content);

                        $data = [
                            'render_option' => 'manual',
                            'type' => 'AboutStorySection',
                            'tag' => $section['headline_tag'],
                            'paragraphs' => $content,
                            'backgroundColor' => $section['bg_color'],
                            'tagTextColor' => $section['headline_tag_text_color'],
                        ];

                        break;

                    case 'HeroSection':
                       
                        $data = [
                            'render_option' => 'manual',
                            'type' => 'HeroSection',
                            'heading_text' => $section['heading_text'],
                            'heading_text_color' => $section['heading_text_color'],
                            'backgroundColor' => $section['bg_color'],
                        ];

                    break;

                    /*case 'UnignorabilityLettersSection':
                       
                        $data = [
                            'render_option' => 'manual',
                            'type' => 'UnignorabilityLettersSection',
                            'backgroundColor' => $section['bg_color'],
                        ];

                    break;*/

                    case 'CapabilitiesHeaderSection':
                       
                        $data = [
                            'render_option' => 'manual',
                            'type' => 'CapabilitiesHeaderSection',
                            'backgroundColor' => $section['bg_color'],
                            'heading_text' => $section['heading_text'],
                            'heading_text_color' => $section['heading_text_color'],
                        ];

                    break;

                    case 'CapabilitiesGridSection':
                       
                        $data = [
                            'render_option' => 'manual',
                            'type' => 'CapabilitiesGridSection',
                            'backgroundColor' => $section['bg_color'],
                            'table_border_color' => $section['table_border_color'],
                            'heading_title_color' => $section['heading_title_color'],
                            'item_text_color' => $section['item_text_color'],
                        ];
                        $columnsRes = [];
                        if (!empty($section['table_settings'])) {
                            foreach ($section['table_settings'] as $table_data) {
                                $heading_title = $table_data['heading_title'];
                                $item_text = [];
                                if(!empty($table_data['item_text_settings'])){
                                    foreach ($table_data['item_text_settings'] as $item_text_data) {
                                        $item_text[] = $item_text_data['item_text'];
                                    }
                                }
                                $columnsRes[] = ['title'=>$heading_title,'items'=>$item_text];
                            }
                        }
                        if(!empty($columnsRes)){
                            $data += [
                                'columns' => $columnsRes,
                            ];
                        }

                    break;

                    case 'ProjectsMasonryGallery':
                       
                        $data = [
                            'render_option' => 'manual',
                            'type' => 'ProjectsMasonryGallery',
                            //'backgroundColor' => $section['bg_color'],
                            'titleFontWeight' => $section['title_font_weight'],
                            'textFontWeight' => $section['text_font_weight'],
                            'heading_title_color' => $section['heading_title_color'],
                            'item_text_color' => $section['item_text_color'],
                        ];
                        if ($workResult === null) {
                            $workResult = $workController->getWorksData($search='', $cat_serv_slug, $page='', $per_page=WORK_PAGE_MAX_LIMIT);
                        }
                        if(!empty($workResult['data'])){
                            $data += [
                                'columns' => $workResult['data'],
                            ];
                        }

                    break;

                    case 'ImageOverlaySection':
                       
                       $data = [
                            'render_option' => 'manual',
                            'type' => 'ImageOverlaySection',
                            'headline' => $section['heading_text'],
                            'headlineColor' => $section['heading_text_color'] ?? '',
                            'showTrademark' => $section['show_trade_mark'],
                            'animationSpeedMs' => $section['animation_speed'],
                            //'background_type' => $section['background_type'],
                        ];

                        $mediaRes = [];
                        $background_carousel = $section['background_carousel'] ?? [];
                        if (!empty($background_carousel) && is_array($background_carousel)) {
                            foreach ($background_carousel as $media_block) {
                                $image = $media_block['upload_image'] ?? [];
                                if (!empty($image['url'])) {
                                    $mediaRes[] = [
                                        'src'   => $image['url'],
                                    ];
                                }
                            }
                        }

                        $data += [
                                'backgroundImageSrc' => $mediaRes
                            ];
                       
                    break;

                    case 'MediaSection':
                        if($section['media_type'] == 'video'){
                            $mediaFileUrl = $section['media_file']['url'] ?? '';
                        }else{
                            $mediaFileUrl = $section['media_file_image']['url'] ?? '';
                        }

                        $work_upload_video_popup_in_work_detail  = $section['work_upload_video_popup_in_work_detail'] ?? [];
                        $video_popup = [];
                        if (!empty($work_upload_video_popup_in_work_detail['url'])) {
                            $work_video_popup_poster_image_in_work_detail = $section['work_video_popup_poster_image_in_work_detail'] ?? [];
                            $work_video_popup_poster_image_in_work_detail_mobile = $section['work_video_popup_poster_image_in_work_detail_mobile'] ?? [];
                            $work_video_popup_poster_image_in_work_detail_tablet = $section['work_video_popup_poster_image_in_work_detail_tablet'] ?? [];
                            $video_popup = [
                                'posterSrc'         => $work_video_popup_poster_image_in_work_detail['url'] ?? '',
                                'posterSrcMobile'   => $work_video_popup_poster_image_in_work_detail_mobile['url'] ?? '',
                                'posterSrcTablet'   => $work_video_popup_poster_image_in_work_detail_tablet['url'] ?? '',
                                'video_src'         => $work_upload_video_popup_in_work_detail['url'],
                            ];
                        }

                        $data = [
                            'render_option' => 'manual',
                            'type' => 'MediaSection',
                            'media_type' => $section['media_type'],
                            'mediaFile' => $mediaFileUrl,
                            'enable_video_popup'     => $section['enable_video_popup_in_work_detail'] ?? '',
                            'video_popup'       => $video_popup ?? '',
                        ];
                       
                    break;

                    case 'LeadershipTeamGrid':
                       
                        $data = [
                            'render_option' => 'manual',
                            'type' => 'LeadershipTeamGrid',
                            'backgroundColor' => $section['bg_color'],
                            //'borderColor' => $section['border_color'],
                            'nameColor' => $section['name_color'],
                            'roleColor' => $section['role_name_color'],
                            'bioColor' => $section['bio_color'],
                        ];
                        $imageRes = [];
                        if (!empty($section['gallery_settings'])) {
                            foreach ($section['gallery_settings'] as $media_gallery) {
                                $imageRes[] = [
                                    'name' => $media_gallery['name'] ?? '',
                                    'role' => $media_gallery['role'] ?? '',
                                    'bio' => $media_gallery['bio_text'] ?? '',
                                    'imageAlt' => $media_gallery['image_alt'] ?? '',
                                    'imageSrc' => $media_gallery['image']['url'] ?? '',
                                ];
                            }
                        }
                        if(!empty($imageRes)){
                            $data += [
                                'cards' => $imageRes,
                            ];
                        }

                    break;

                    case 'AreYouUnignorableSection':
                        $content = $section['description'];
                        $content = preg_replace('/<div>\s*<\/div>/i', '<br>', $content);
                        $data = [
                            'render_option' => 'manual',
                            'type' => 'AreYouUnignorableSection',
                            'backgroundColor' => $section['bg_color'],
                            'heading_text_color' => $section['heading_text_color'],
                            'headingTop' => $section['heading_top_text'],
                            'headingBottom' => $section['heading_bottom_text'],
                            'description' => $content ?? '',
                        ];

                    break;

                    case 'JobOpeningsSection':
                       
                        $data = [
                            'render_option' => 'manual',
                            'type' => 'JobOpeningsSection',
                            'backgroundColor' => $section['bg_color'],
                            'heading_text' => $section['heading_text'],
                            'heading_text_color' => $section['heading_text_color'],
                            'heading_blink_color' => $section['heading_blink_color'],
                            'is_all_work_button' => $section['onoff_all_work_button'],
                        ];
                        if ($jobsResult === null) {
                            $maxLimit = JOBS_MAX_LIMIT;
                            $jobsResult = $jobsController->getJobsData($search='', $cat_serv_slug, $is_preview, $maxLimit);
                        }
                        if(!empty($jobsResult)){
                            $data += [
                                'jobs' => $jobsResult,
                            ];
                        }

                    break;

                    case 'ContactCardSection':

                        $data = [
                            'render_option' => 'manual',
                            'type' => 'ContactCardSection',
                        ];
                        $contactCardRes = [];
                        if (!empty($section['contact_card_settings'])) {
                            foreach ($section['contact_card_settings'] as $contact_card) {
                                $target = '';
                                if(!empty($contact_card['page_to_be_open'])){
                                    $contact_card['talk_button_email'] = '';
                                    $target = '_blank';
                                }else{
                                    $contact_card['page_url'] = '';
                                }

                                $contactCardRes[] = [
                                    'heading_text' => $contact_card['heading_text'] ?? '',
                                    'title' => $contact_card['title'] ?? '',
                                    'text_color' => $contact_card['text_color'] ?? '',
                                    'backgroundColor' => $contact_card['bg_color'] ?? '',
                                    'talk_button' => ['button_text' => $contact_card['talk_button_text'] ?? '', 'email_id' => $contact_card['talk_button_email'] ?? '', 'page_url' => $contact_card['page_url'] ?? '', 'target' => $target]

                                ];
                            }
                        }
                        if(!empty($contactCardRes)){
                            $data += [
                                'cards' => $contactCardRes,
                            ];
                        }


                    break;

                    case 'ContactFooter':

                        $data = [
                            'render_option' => 'manual',
                            'type' => 'ContactFooter',
                            'backgroundColor' => $section['bg_color'] ?? '',
                            'item_text_color' => $section['item_text_color'],
                        ];

                        $page_id = ENIGMA_FOOTER_SETTINS_PAGEID;
                        $contact_address = get_field('contact_address', $page_id);
                        $connect_links   = get_field('connect_links', $page_id);
                        $footer_logo     = get_field('footer_logo', $page_id);

                        $addressRes = [];
                        if (!empty($contact_address) && is_array($contact_address)) {
                            foreach ($contact_address as $address) {
                                $addressRes[] = [
                                    'location' => $address['location'] ?? '',
                                    'address'  => $address['address'] ?? '',
                                ];
                            }
                        }

                        $contactLinkRes = [];
                        if (!empty($connect_links) && is_array($connect_links)) {
                            foreach ($connect_links as $connect_link) {
                                $contactLinkRes[] = [
                                    'contact_links' => [
                                        'title'  => $connect_link['contact_url']['title'] ?? '',
                                        'url'    => $connect_link['contact_url']['url'] ?? '',
                                        'target' => $connect_link['contact_url']['target'] ?? '',
                                    ],
                                ];
                            }
                        }

                        if (!empty($footer_logo)) {
                            $data['footer_logo'] = $footer_logo['url'] ?? '';
                        }

                        if (!empty($addressRes)) {
                            $data['address'] = $addressRes;
                        }

                        if (!empty($contactLinkRes)) {
                            $data['contact'] = $contactLinkRes;
                        }

                    break;

                    case 'FooterCopyright':
                        $content = $section['description'];
                        $content = preg_replace('/<div>\s*<\/div>/i', '<br>', $content);
                        $data = [
                            'render_option' => 'manual',
                            'type' => 'FooterCopyright',
                            'description' => $content ?? '',
                        ];

                        /*if(!empty($section['copyright_privacy_link']['title'])){
                            $data += [
                                    'privacy_link' => ['title'=>$section['copyright_privacy_link']['title'] ?? '', 'url'=>$section['copyright_privacy_link']['url'] ?? '', 'target'=>$section['copyright_privacy_link']['target'] ?? ''],
                                ];
                        }*/

                    break;

                    case 'MediaBlockView':
                       
                        $data = [
                            'render_option' => 'manual',
                            'type' => 'MediaBlockView',
                        ];
                        if($section['media_type'] == 'video'){
                            $mediaRes = [];
                            $media_blocks = $section['left_right_media_block'] ?? [];
                            if (!empty($media_blocks) && is_array($media_blocks)) {
                                foreach ($media_blocks as $media_block) {
                                    $poster = $media_block['poster_image'] ?? [];
                                    $poster_image_mobile = $media_block['poster_image_mobile'] ?? [];
                                    $poster_image_tablet = $media_block['poster_image_tablet'] ?? [];
                                    $media  = $media_block['media'] ?? [];
                                    $work_upload_video_popup  = $media_block['work_upload_video_popup'] ?? [];
                                    $video_popup = [];
                                    if (!empty($work_upload_video_popup['url'])) {
                                        $work_video_popup_poster_image = $media_block['work_video_popup_poster_image'] ?? [];
                                        $work_video_popup_poster_image_mobile = $media_block['work_video_popup_poster_image_mobile'] ?? [];
                                        $work_video_popup_poster_image_tablet = $media_block['work_video_popup_poster_image_tablet'] ?? [];
                                        $video_popup = [
                                            'posterSrc'         => $work_video_popup_poster_image['url'] ?? '',
                                            'posterSrcMobile'   => $work_video_popup_poster_image_mobile['url'] ?? '',
                                            'posterSrcTablet'   => $work_video_popup_poster_image_tablet['url'] ?? '',
                                            'video_src'         => $work_upload_video_popup['url'],
                                            'video_button_text' => $media_block['video_button_text'],
                                        ];
                                    }
                                    if (!empty($media['url'])) {
                                        $mediaRes[] = [
                                            'mediaType'         => 'video',
                                            'posterSrc'         => $poster['url'] ?? '',
                                            'posterSrcMobile'   => $poster_image_mobile['url'] ?? '',
                                            'posterSrcTablet'   => $poster_image_tablet['url'] ?? '',
                                            'src'               => $media['url'],
                                            'enable_video_popup'     => $media_block['enable_video_popup'] ?? '',
                                            'video_popup'       => $video_popup ?? '',
                                        ];
                                    }
                                }
                            }
                        }
                        if($section['media_type'] == 'image'){
                            $mediaRes = [];
                            $media_blocks = $section['left_right_media_block'] ?? [];
                            if (!empty($media_blocks) && is_array($media_blocks)) {
                                foreach ($media_blocks as $media_block) {
                                    $image = $media_block['image'] ?? [];
                                    $image_mobile = $media_block['image_mobile'] ?? [];
                                    $image_tablet = $media_block['image_tablet'] ?? [];
                                    $work_upload_video_popup  = $media_block['work_upload_video_popup'] ?? [];
                                    $video_popup = [];
                                    if (!empty($work_upload_video_popup['url'])) {
                                        $work_video_popup_poster_image = $media_block['work_video_popup_poster_image'] ?? [];
                                        $work_video_popup_poster_image_mobile = $media_block['work_video_popup_poster_image_mobile'] ?? [];
                                        $work_video_popup_poster_image_tablet = $media_block['work_video_popup_poster_image_tablet'] ?? [];
                                        $video_popup = [
                                            'posterSrc'         => $work_video_popup_poster_image['url'] ?? '',
                                            'posterSrcMobile'   => $work_video_popup_poster_image_mobile['url'] ?? '',
                                            'posterSrcTablet'   => $work_video_popup_poster_image_tablet['url'] ?? '',
                                            'video_src'         => $work_upload_video_popup['url'],
                                            'video_button_text' => $media_block['video_button_text'],
                                        ];
                                    }
                                    if (!empty($image['url'])) {
                                        $mediaRes[] = [
                                            'backgroundColor'       => $media_block['bg_color'] ?? '',
                                            'mediaType'             => 'image',
                                            //'posterSrc'             => '',
                                            'src'                   => $image['url'] ?? '',
                                            'src_mobile'            => $image_mobile['url'] ?? '',
                                            'src_tablet'            => $image_tablet['url'] ?? '',
                                            'spacing'               => $media_block['spacing'] ?? '',
                                            'enable_video_popup'    => $media_block['enable_video_popup'] ?? '',
                                            'video_popup'           => $video_popup ?? '',
                                        ];
                                    }
                                }
                            }
                        }

                        if($section['media_type'] == 'image_video'){
                            $mediaRes = [];
                            $media_blocks = $section['left_right_media_block'] ?? [];
                            if (!empty($media_blocks) && is_array($media_blocks)) {
                                foreach ($media_blocks as $media_block) {
                                    if($media_block['work_media_type'] == 'image'){
                                        $media  = $media_block['work_upload_image'] ?? [];
                                        $media_mobile = $media_block['work_upload_image_mobile'] ?? [];
                                        $media_tablet = $media_block['work_upload_image_tablet'] ?? [];
                                    }else{
                                        $media  = $media_block['work_upload_video'] ?? [];
                                    }
                                    $work_upload_video_popup  = $media_block['work_upload_video_popup'] ?? [];
                                    $video_popup = [];
                                    if (!empty($work_upload_video_popup['url'])) {
                                        $work_video_popup_poster_image = $media_block['work_video_popup_poster_image'] ?? [];
                                        $work_video_popup_poster_image_mobile = $media_block['work_video_popup_poster_image_mobile'] ?? [];
                                        $work_video_popup_poster_image_tablet = $media_block['work_video_popup_poster_image_tablet'] ?? [];
                                        $video_popup = [
                                            'posterSrc'         => $work_video_popup_poster_image['url'] ?? '',
                                            'posterSrcMobile'   => $work_video_popup_poster_image_mobile['url'] ?? '',
                                            'posterSrcTablet'   => $work_video_popup_poster_image_tablet['url'] ?? '',
                                            'video_src'         => $work_upload_video_popup['url'],
                                            'video_button_text' => $media_block['video_button_text'],
                                        ];
                                    }
                                    if (!empty($media['url'])) {
                                        if($media_block['work_media_type'] == 'image'){
                                             $mediaRes[] = [
                                                'backgroundColor'       => $media_block['bg_color'] ?? '',
                                                'mediaType'             => $media_block['work_media_type'],
                                                'src'                   => $media['url'] ?? '',
                                                'src_mobile'            => $media_mobile['url'] ?? '',
                                                'src_tablet'            => $media_tablet['url'] ?? '',
                                                'spacing'               => $media_block['spacing'] ?? '',
                                                'enable_video_popup'    => $media_block['enable_video_popup'] ?? '',
                                                'video_popup'           => $video_popup ?? '',
                                            ];
                                        }else{
                                            $mediaRes[] = [
                                                'mediaType'         => $media_block['work_media_type'],
                                                'src'               => $media['url'],
                                                'enable_video_popup'    => $media_block['enable_video_popup'] ?? '',
                                                'video_popup'       => $video_popup ?? '',
                                            ];
                                        }
                                    }
                                }
                            }
                        }
                        
                        if(!empty($mediaRes)){
                            $data += [
                                'data'=>$mediaRes
                            ];
                        }

                    break;

                    case 'ContentBlockView':
                       
                        $data = [
                            'render_option' => 'manual',
                            'type' => 'ContentBlockView',
                        ];
                       
                        $contentBlockRes = [];
                        $content_blocks = $section['lef_right_content_block'] ?? [];
                        if (!empty($content_blocks) && is_array($content_blocks)) {
                            foreach ($content_blocks as $content_block) {
                                if(!empty($content_block['is_progress_block_view'])){
                                    $contentBlockRes[] = [
                                        'is_progress_block_view'      => $content_block['is_progress_block_view'] ?? '',
                                        'backgroundColor'           => $content_block['bg_color'] ?? '',
                                        'heading_text'      => $content_block['heading_text'] ?? '',
                                        'introHtml'         => $content_block['intro_text'] ?? '',
                                        'outroHtml'         => $content_block['outro_text'] ?? '',
                                        'results'           => $content_block['progress_settings'],
                                    ];
                                }else{
                                    $contentBlockRes[] = [
                                        'is_progress_block_view'    => $content_block['is_progress_block_view'] ?? '',
                                        'backgroundColor'           => $content_block['bg_color'] ?? '',
                                        'heading_text'              => $content_block['heading_text'] ?? '',
                                        'content_description'       => $content_block['content_description'] ?? '',
                                    ];
                                }
                            }
                        }
                        
                        if(!empty($contentBlockRes)){
                            $data += [
                                'data'=>$contentBlockRes
                            ];
                        }

                    break;

                    default:
                        $data = [];
                        break;

                }

                /*$is_line_color = false;
                if(!empty($section['line_color'])){
                    $is_line_color = true;
                    $data += [
                        'lineColor' => $section['line_color'],
                    ];
                }*/

                $lineColor = $section['line_color'] ?? '';
                if ($lineColor !== '') {
                    $data['lineColor'] = $lineColor;
                }
                $is_line_color = !empty($lineColor);

                if($section['display_component'] != 'ContentBlockView' && $section['display_component'] != 'MediaBlockView'){
                    $data += [
                        'is_page_number' => $section['on_off_page_number_on_frontend'],
                        'is_line_color' => $is_line_color,
                    ];
                }
                

                if (!empty($section['on_off_page_number_on_frontend'])) {
                    $data += [
                        'bottomNumberText' => $section['page_number'],
                        'bottomNumberBackgroundColor' => $section['page_number_bg_color'],
                        'bottomNumberAlign' => $section['page_number_position'],
                    ];
                }

                /*$data += [
                    'enable_dark_theme' => $section['enable_dark_theme'],
                ];
                if(!empty($section['enable_dark_theme'])){
                    if (!empty(array_filter($section['dark_theme_settings']))) {
                        $data += [
                            'dark_theme_settings' => $section['dark_theme_settings']
                        ];
                    }
                }*/

                $enableDarkTheme = !empty($section['enable_dark_theme']);
                $data['enable_dark_theme'] = $enableDarkTheme;
                if ($enableDarkTheme) {
                    $darkThemeSettings = $section['dark_theme_settings'] ?? [];
                    if (!empty(array_filter($darkThemeSettings))) {
                        $data['dark_theme_settings'] = $darkThemeSettings;
                    }
                }

                $response[] = $data;
            }
        }
        return $response;
    }

    public function site_settings(WP_REST_Request $request)
    {
        $page_id = ENIGMA_SITE_SETTINS_PAGEID;

        $primary_theme_settings   = get_field('primary_theme_settings', $page_id);
        $secondary_theme_settings = get_field('secondary_theme_settings', $page_id);
        $dark_theme_settings      = get_field('dark_theme_settings', $page_id);

        $response = [
            'theme' => [
                'primary' => [
                    'primary_color' => $primary_theme_settings['primary_color'] ?? '',
                    'logo_image'    => $primary_theme_settings['logo_image']['url'] ?? '',
                ],

                'secondary' => [
                    'secondary_color' => $secondary_theme_settings['secondary_color'] ?? '',
                    'logo_image'      => $secondary_theme_settings['logo_image']['url'] ?? '',
                ],

                'work_detail' => [
                    'bg_color' => get_field('work_detail_bg_color', $page_id) ?: '',
                ],

                'dark_theme_settings' => [
                    'all_work' => [
                        'text_color' => $dark_theme_settings['all_work_text_color'] ?? '',
                    ],
                ],
            ],

            'button' => [
                'show_all_work_button' => (bool) get_field(
                    'show_all_work_button',
                    $page_id
                ),

                'show_privacy_policy' => (bool) get_field(
                    'show_privacy_policy',
                    $page_id
                ),

                'privacy_policy_text' => get_field(
                    'privacy_policy_text',
                    $page_id
                ) ?: '',
            ],
        ];

        if (!$response) {
            return rest_ensure_response([
                'success'  => false,
                'message'  => 'No record found.',
                'data' => [],
            ]);
        }
        return rest_ensure_response([
            'success'  => true,
            'data' => $response,
        ]);
    }


    public function privacy_policy(WP_REST_Request $request)
    {
        $page_id = ENIGMA_PRIVACY_POLICY_PAGEID;
        if ($page_id) {

            $privacy_policy_description = get_field('privacy_policy_description', $page_id);
            $policy_list                = get_field('policy_list', $page_id);
            $bg_color                   = get_field('bg_color', $page_id);
            $text_color                 = get_field('text_color', $page_id);

            if (
                empty($privacy_policy_description) &&
                empty($policy_list)
            ) {
                return rest_ensure_response([
                    'success' => false,
                    'message' => 'Privacy policy data not found.',
                ]);
            }

            $policies = [];

            if (!empty($policy_list) && is_array($policy_list)) {
                foreach ($policy_list as $policy) {
                    $policies[] = [
                        'title'       => $policy['title'] ?? '',
                        'description' => $policy['description'] ?? '',
                    ];
                }
            }

            $title = get_the_title($page_id);
           
            $response = [
                'title'           => html_entity_decode($title, ENT_QUOTES, 'UTF-8'),
                'backgroundColor' => $bg_color ?? '',
                'text_color'      => $text_color ?? '',
                'description'     => $privacy_policy_description ?? '',
                'policy_list'     => $policies,
            ];

            return rest_ensure_response([
                'success'  => true,
                'data' => $response,
            ]);

        }
    }
    
}