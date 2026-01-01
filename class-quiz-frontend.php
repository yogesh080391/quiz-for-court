<?php

if ( ! defined( 'ABSPATH' ) ) exit;



require __DIR__.'/class-qr-helper.php';

Class QFC_QuizFrontend

{

    public function enqueueScripts()
    {
        global $lang_label,$want_keys_js;

        $language = isset($_COOKIE['qz_lang']) ? $_COOKIE['qz_lang'] : 'en';
        $language_data = $lang_label[$language];
        $language_data = array_intersect_key($language_data, array_flip($want_keys_js));

        //wp_register_style( 'qfc-style', QFC_PLUGIN_URL. 'css/style.css' );
        wp_register_style( 'qfc-style', QFC_PLUGIN_URL. 'css/style-new.css' );

        wp_enqueue_style( 'qfc-style' );

        // Register the script, setting the $in_footer parameter to true
        wp_register_script( 
            'qfc-script', 
            QFC_PLUGIN_URL . '/js/script.js', 
            array(), // Dependencies
            '1.0.0', // Version
            true // Load in footer
        );

        
        // Enqueue the script

        
        wp_enqueue_script( 'qfc-script' );
        // Localize the script with the ajax URL
        wp_localize_script( 
            'qfc-script', 
            'ajax', 
            array( 
                'ajaxurl' => admin_url( 'admin-ajax.php' ),
                'nonce' => wp_create_nonce('wp_rest'),
                'language_data' => $language_data, 
            ) 

        );

    }

    public function getSearch(WP_REST_Request $request) {

        $certificate_number = $request->get_param('certificate_number');

        $certificate_holder_name = $request->get_param('certificate_holder_name');

        $certificate_date = $request->get_param('certificate_date');

        $email = $request->get_param('email');

    

        // Validation

        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {

            return new WP_REST_Response(['message' => 'Invalid email format'], 401);

        }

        if (empty($certificate_holder_name)) {

            return new WP_REST_Response(['message' => 'Certificate holder name is required'], 401);

        }

        if (empty($certificate_date)) {

            return new WP_REST_Response(['message' => 'Certificate completion date is required'], 401);

        }

        if (empty($certificate_number)) {

            return new WP_REST_Response(['message' => 'Certificate number is required'], 401);

        }

        if(!empty($email))

        {

            // Query WooCommerce orders for the given email and status

            $order_query = new WC_Order_Query([

                'limit'    => -1, // Retrieve all orders

                'customer' => $email, // Filter by email

                'status'   => ['completed', 'processing'],

                'return'   => 'ids', // Return only order IDs for efficiency

            ]);

        

            $order_ids = $order_query->get_orders();

        

            // If no orders found with the email

            if (empty($order_ids)) {

                return new WP_REST_Response(['message' => 'No orders found for this email'], 401);

            }

        }

        // Query orders based on the certificate details

        $query = new WP_Query([

            'post_type'      => 'shop_order_placehold',

            'post_status'    => 'draft', 

            'posts_per_page' => -1,

            'meta_query'     => [

                'relation' => 'AND',

                [

                    'key'     => 'certificate_holder',

                    'value'   => $certificate_holder_name,

                    'compare' => '=',

                ],

                [

                    'key'     => 'certificate_number',

                    'value'   => $certificate_number,

                    'compare' => '=',

                ],

                [

                    'key' => 'certificate_date',

                    'value'   => $certificate_date,

                    'compare' => '=',

                ]

            ],

        ]);

        // If matching posts are found

        if ($query->have_posts()) {

            $certificate_data = [];

            while ($query->have_posts()) {

                $query->the_post();

                $order_id = get_the_ID(); // Assuming the post ID is the order ID

                $certificate_url = get_post_meta($order_id, 'certificate_url', true);

    

                $certificate_data = [

                    'certificate_url' => $certificate_url,

                    'certificate_number' => $certificate_number

                ];

            }

            wp_reset_postdata();

            // Return the result

            return new WP_REST_Response($certificate_data, 200);

        }

        // If no matching certificate found

        return new WP_REST_Response(['message' => 'Certificate number or certificate holder name not found'], 401);

    }

    public function textCenterToImgae($img,$font_size = 32,$start_y_offset=235,$fontColor, $fontFile ,$text){



        $image_width = imagesx($img);

        $image_height = imagesy($img);

        $text_bound = imageftbbox($font_size, $angle = 0, $fontFile, $text);

        //Get the text upper, lower, left and right corner bounds

        $lower_left_x =  $text_bound[0]; 

        $lower_left_y =  $text_bound[1];

        $lower_right_x = $text_bound[2];

        $lower_right_y = $text_bound[3];

        $upper_right_x = $text_bound[4];

        $upper_right_y = $text_bound[5];

        $upper_left_x =  $text_bound[6];

        $upper_left_y =  $text_bound[7];

        //Get Text Width and text height

        $text_width =  $lower_right_x - $lower_left_x; //or  $upper_right_x - $upper_left_x

        $text_height = $lower_right_y - $upper_right_y; //or  $lower_left_y - $upper_left_y

        //Get the starting position for centering

        $start_x_offset = ($image_width - $text_width) / 2;

         

        imagettftext($img, $font_size, 0, $start_x_offset, $start_y_offset, $fontColor, $fontFile, $text);  

    }

    public function getCertificate()

    {

        if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {

            wp_send_json_error([

                'message' => __('Unauthorized request.', 'your-text-domain'),

            ], 403);

            wp_die();

        }

        global $wpdb,$QFC_QuizCourt;

        

        if(!isset($_REQUEST['order']) || empty($_REQUEST['order']) || $_REQUEST['order']==0) return false;

        //echo is_user_logged_in(); die();

        $tableQuizResult = $QFC_QuizCourt->tableQuizResult;

        $quiz_options = $QFC_QuizCourt->tableQuizOptions;

        $order_id = $_REQUEST['order'];

        $order = wc_get_order($order_id);

        

        $sql = $wpdb->prepare(

            "SELECT * FROM $tableQuizResult WHERE order_id = %d",

            $order_id

        );

        $QuizResult = $wpdb->get_row($sql);

        $is_demo_user = isset($_REQUEST['is_demo_user']) ? $_REQUEST['is_demo_user'] : false;

        $qfc_certificate_prefix = get_option('qfc_certificate_prefix');

        if(empty($qfc_certificate_prefix)) $qfc_certificate_prefix = QFC_CERTIFICATE_PREFIX;

        $certificate_number = $qfc_certificate_prefix.str_pad($QuizResult->id, 3, '0', STR_PAD_LEFT); // Add leading zeros to make it 3 digits

        

        if(isset($_REQUEST['certificate_holder'])){

            $certificate_holder = $_REQUEST['certificate_holder'];

        }

        else{

            $certificate_holder =  get_post_meta($order_id,'certificate_holder',true);  

        }

        if($is_demo_user) $certificate_holder = "Demo User";

        $certificate_date = get_post_meta($order_id,'certificate_date',true);

        

        if(empty($certificate_date)) $certificate_date = date('Y-m-d');



        update_post_meta($order_id,'certificate_date',$certificate_date);

        update_post_meta($order_id,'certificate_number',$certificate_number);



        $post = get_post($order_id);

        



        $certificate_path = get_post_meta($order_id,'certificate_path',true);

        if(file_exists($certificate_path)) unlink($certificate_path);



        update_post_meta($order_id,'certificate_holder',$certificate_holder);



        $data = array("current_step"=>2,"quiz_end"=>date('Y-m-d H:i:s'));



        $wpdb->update($tableQuizResult,$data,array( 'order_id' => $order_id) );

        $order = wc_get_order($order_id);

        

        $date_created = $order->get_date_created();

        

        $date = date('m/d/Y',strtotime($data["quiz_end"]));

        $first_name = $order->get_billing_first_name();

        $last_name = $order->get_billing_last_name();

        if(empty($certificate_holder)) $certificate_holder = $first_name.' '.$last_name;

        $product_title = "";

        $product_id = "";

        $product_variation_id = "";

        foreach($order->get_items() as $item ){

            $product = $item->get_product();

            $product_title = $product->get_title();

            

            $product_id = $item->get_product_id();

            $product_variation_id = $item->get_variation_id();

        }

        $sql = $wpdb->prepare(

            "SELECT certificate_content FROM $quiz_options WHERE product_id = %d",

            $product_id

        );

        

        $row = $wpdb->get_row($sql);

        $certificate_content = $row->certificate_content;

        

        $varition = get_post($product_variation_id);

        $varition_title = end(explode('-',$varition->post_title));

        

        $line_items = $order->get_items(); // Fetch the line items from the order

        $county = "";

        

        // Iterate through line items

        foreach ($line_items as $line_item) {

            $meta_data = $line_item->get_meta_data(); // Get the meta data of the line item

        

            foreach ($meta_data as $mdata) {

                if ($mdata->key == "County") { // Check if the key is "County"

                    $county = $mdata->value; // Get the county value

                    break 2; // Break out of both loops since we found the value

                }

            }

        }



        //exit;

        

        // /* Attempt to open */

        $img = imagecreatefromjpeg(__DIR__.'/images/certificate.jpg');

        if (!$img) {

            die('Failed to load base image.');

        }

        $certificate_logo = get_option('certificate_logo');



        if(!empty( $certificate_logo))

        { 

            // Load the logo image

            $logo_path = $certificate_logo['file']; // Ensure this path is correct

            $logo_image = imagecreatefrompng($logo_path);

            if (!$logo_image) {

                die('Failed to load logo image.');

            }

            // Get dimensions of the base image

            $img_width = imagesx($img);



            // Get dimensions of the logo image

            $logo_width = imagesx($logo_image);

            $logo_height = imagesy($logo_image);



            // Calculate the position for centering the logo

            $logo_x = ($img_width - $logo_width) / 2;

            $logo_y = 96;



            // Preserve transparency in PNG

            imagealphablending($logo_image, false);

            imagesavealpha($logo_image, true);



            // Merge the logo onto the base image

            imagecopy($img, $logo_image, $logo_x, $logo_y, 0, 0, $logo_width, $logo_height);

        }



        //top-left and top right

        $fontFile = __DIR__.'/fonts/OpenSans-Bold.ttf';

        //font file for both label

        $fontColor = imagecolorallocate($img, 0, 0, 0);

        

        //Label of cerificate number & date

        imagettftext($img, 22, 0, 260, 150, $fontColor, $fontFile, 'Certificate Number:');

        imagettftext($img, 22, 0, 1300, 150, $fontColor, $fontFile, 'Date of Completion:');

        

        //font file for date and number

        $fontFile = __DIR__.'/fonts/OpenSans-Regular.ttf';

        

        //Cerificate number & date

        imagettftext($img, 22, 0, 560, 150, $fontColor, $fontFile, $certificate_number);

        imagettftext($img, 22, 0, 1600, 150, $fontColor, $fontFile, date('m/d/Y',strtotime($certificate_date)));

        //top-left and top right end

        

        //Cerificate heading

        $fontFile = __DIR__."/fonts/CinzelDecorative-Bold.ttf";

        $certificate_heading = "CERTIFICATE OF COMPLETION";

        $fontColor = imagecolorallocate($img, 26,43, 68);

        $this->textCenterToImgae($img,$font_size = 58,$start_y_offset=500,$fontColor, $fontFile,$certificate_heading);

        //Cerificate heading end

        

        //Product name & varition start

        $fontFile = __DIR__."/fonts/PlayfairDisplay-Bold.ttf";

        $fontColor = imagecolorallocate($img, 189, 31, 37);

        

        //Removing In statename from product

        $product_title = preg_replace('/\sIn\s(?:[A-Z][a-z]+\s?){1,3}$/', '', $product_title);

        $product_title = trim($product_title);



        $this->textCenterToImgae($img,$font_size = 42,$start_y_offset=600,$fontColor, $fontFile,$product_title);

        

        $this->textCenterToImgae($img,$font_size = 42,$start_y_offset=680,$fontColor, $fontFile,'('.trim($varition_title).')');

        //Product name & varition end

        

        //For County Start

        $fontFile = __DIR__."/fonts/OpenSans-Bold.ttf";

        $fontColor = imagecolorallocate($img, 0, 0, 0);

        // $this->textCenterToImgae($img,$font_size = 24,$start_y_offset=740,$fontColor, $fontFile,$county);

        $this->textCenterToImgae($img,$font_size = 34,$start_y_offset=760,$fontColor, $fontFile,'County: '.$county);

        //For County End

        

        //Certificate content start

        $fontFile = __DIR__.'/fonts/PlayfairDisplay-Italic.ttf';

        $fontColor = imagecolorallocate($img, 0, 0, 0);

        

        $wrappedText = wordwrap($certificate_content, $maxWidth =125, "\n", true);

        $lines = explode("\n", $wrappedText);

        

        $start_y_offset=860;

        $lineHeight = 50;

        // Loop through each line and center it on the image

        foreach ($lines as $line) {

            $this->textCenterToImgae($img, $font_size=24, $start_y_offset, $fontColor, $fontFile, $line);

            $start_y_offset += $lineHeight; // Move to the next line

        }

        //Certificate content end

        
        //Cerificate holder start
        $certificate_holder_explode =  explode(' ',strtolower($certificate_holder));
        $certificate_holder_uppercase = "";

        foreach($certificate_holder_explode as $key=>$value){
            $certificate_holder_uppercase .= ucfirst($value);
            if($key < sizeof($certificate_holder_explode)-1 ) $certificate_holder_uppercase .= " ";
        }

        $fontFile = __DIR__."/fonts/PinyonScript-Regular.ttf"; // CHANGE TO YOUR OWN!

        $fontColor = imagecolorallocate($img, 30, 47, 71);

        //Cerificate holder full name

        $this->textCenterToImgae($img,$font_size = 80,$start_y_offset=1100,$fontColor, $fontFile,$certificate_holder_uppercase);

        //Cerificate holder end

        

        //blank line

        $lineColor = imagecolorallocate($img, 0, 0, 0); // Black color

        // Draw the horizontal line

        imageline($img, $x1=400, $y1=1110, $x2=1600, $y2=1110, $lineColor);

        //blank line end

        

        $data = [

            'certificate_name' => $certificate_holder_uppercase,

            'certificate_number' => $certificate_number,

            'certificate_date' => $certificate_date,

        ];

        $queryString = http_build_query($data);

        $token = base64_encode($queryString);

        $rand= rand(1,100);

        $URL = site_url("/verify?token=$token&nocache=$rand");

        

        $matrix = QRHelper::getMatrix($URL);

        $certWidth = imagesx($img);

        $certHeight = imagesy($img);

        $qrSize = 150;

        $margin = 0;

        $boxSize = floor(($qrSize - 2 * $margin) / count($matrix));

        $space = ($qrSize - ($boxSize * count($matrix)))/2;

        $qrImage = imagecreatetruecolor($qrSize, $qrSize);

        $white = imagecolorallocate($qrImage, 255, 255, 255);

        $black = imagecolorallocate($qrImage, 0, 0, 0); // QR color



        imagefill($qrImage, 0, 0, $white);



        $actualSize = $boxSize * $matrixSize;

        $marginX = ($qrSize - $actualSize) / 2;

        $marginY = 0; // top aligned

        

        foreach ($matrix as $y => $row) {

            foreach ($row as $x => $val) {

                if ((int)$val === 1) {

                    imagefilledrectangle(

                        $qrImage,

                        $space + $margin + $x * $boxSize,

                        $space + $margin + $y * $boxSize,

                        $space + $margin + ($x + 1) * $boxSize - 1,

                        $space + $margin + ($y + 1) * $boxSize - 1,

                        $black

                    );

                }

            }

        }

        



        $qrX = 925;  // Adjust as needed

        //$qrX = ( $certWidth - $qrSize ) / 2;

        $qrY = 1160;

        imagecopy($img, $qrImage, $qrX, $qrY, 0, 0, $qrSize, $qrSize);



        //botton text

        $fontFile = __DIR__."/fonts/OpenSans-Regular.ttf";

        $fontColor = imagecolorallocate($img, 0, 0, 0);

        $verify_content = "Scan to verify the authenticity of this certificate";

        $this->textCenterToImgae($img,$font_size = 16,$start_y_offset=1355,$fontColor, $fontFile,$verify_content);

        //botton end

        

        //For watermark

        if($is_demo_user){

            $watermark = imagecreatefrompng(__DIR__.'/images/watermark.png');



            // Get dimensions

            $wm_width  = imagesx($watermark);

            $wm_height = imagesy($watermark);

            $img_width = imagesx($img);

            $img_height = imagesy($img);



            // Position bottom right

            $dest_x = $img_width - $wm_width - 20;

            $dest_y = $img_height - $wm_height - 20;



            // Merge watermark onto main image

            imagecopy($img, $watermark, $dest_x, $dest_y, 0, 0, $wm_width, $wm_height);



            // Free memory

            imagedestroy($watermark);

        }

        // (C) OUTPUT IMAGE

        // (C1) DIRECTLY SHOW IMAGE

        // header("Content-type: image/jpeg");

        // imagejpeg($img);

        // exit;

        $wp_upload_dir = wp_upload_dir();

        $get_current_blog_id = get_current_blog_id();

        

        $name = "certicficate-".rand(10000, 99999).$order_id.".jpg";

        //$name = "certicficate-{$order_id}.jpg";

        imagejpeg($img,$wp_upload_dir['path']."/$name");

        

        

        imagedestroy($img);

        imagedestroy($qrImage);

        

        $certificate_url = $wp_upload_dir['url']."/$name";

        $certificate_path = $wp_upload_dir['path']."/$name";

        update_post_meta($order_id,'certificate_url',$certificate_url);

        update_post_meta($order_id,'certificate_path',$certificate_path);

        $certificate_email_send = get_post_meta($order_id,'certificate_email_send',true);

        if(empty($certificate_email_send) && !isset($_POST['downloaded']))
        {
            require_once __DIR__.'/email-template.php';

            //Send Email
            $subject = "Well Done! Your Certificate & Study Material Are Ready - Please Leave Us a Review!";

            $to = $order->get_billing_email();  
            $first_name = $order->get_billing_first_name();
            $link = get_permalink($product_id);
            $body = get_email_template($first_name,$link);

            // Headers
            $headers = array(
                'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>',
                'Content-Type: text/html; charset=UTF-8'
            );

            $attachments = array($certificate_path);

            $study_materials_attach_id = get_post_meta($product_id,'study_materials_attach_id',true);

            if(!empty($study_materials_attach_id)) $attachments[] = get_attached_file($study_materials_attach_id);

            if (wp_mail($to, $subject, $body, $headers, $attachments)) {
                update_post_meta($order_id,'certificate_email_send',1);
            }
        }



        $response = [
            "url" => $certificate_url,
            "path" => $certificate_path,
            "name" => $name,
            "downloaded" => isset($_POST['downloaded']) ? true : false
        ];

        

        wp_send_json($response);

        wp_die();        

    }

    public function chageStepCallback()

    {

        global $wpdb,$QFC_QuizCourt;

        $id = $_POST['id'];

        $step = $_POST['step'];

        $tableQuizResult = $QFC_QuizCourt->tableQuizResult;

        $wpdb->update($tableQuizResult,array("current_step"=>$step),array('id'=>$id));

        exit;

    }

    public function LoadQuizShortcode($atts)
    {   

        

        global $wpdb;

        global $QFC_QuizCourt;

        global $lang_label;

        $tableQuestions  = $QFC_QuizCourt->tableQuestions;

        $tableQuiz = $QFC_QuizCourt->tableQuiz;

        $tableQuizOptions = $QFC_QuizCourt->tableQuizOptions;

        $tableQuizResult = $QFC_QuizCourt->tableQuizResult;



        $atts = shortcode_atts(

            array(

                'page' => 'questions',

                'order_id'=> '',

            ), $atts, 'qfc_quiz_court' 

        );



        $order_page_url = wc_get_endpoint_url( 'orders', '', wc_get_page_permalink( 'myaccount' ) );

        

        if($atts['order_id'] && !empty($atts['order_id'])) $order_id = $atts['order_id'];

        else if($_POST['order'] && !empty($_POST['order'])) $order_id = $_POST['order'];

        

        ob_start();

        if($atts['page']=="questions"){

           

            if($order_id==0){

                echo '<script>window.location.href = "' . esc_url($order_page_url) . '";</script>';

                exit;

            }

            

            $order = wc_get_order( $order_id );

            

            if ( ! $order ) { 

                wp_safe_redirect($order_page_url);

                exit;

            }

            

            $product_id = "";

            

            foreach ($order->get_items() as $item ) {

                $product_id = $item->get_product_id();

            }

            

            // Securely prepare the SQL query

            $sql = $wpdb->prepare(

                "SELECT COUNT(*) AS count FROM $tableQuiz WHERE product_id = %d",

                $product_id

            );



            // Execute the query and fetch the result

            $quiz = $wpdb->get_row($sql);



            if (!is_null($quiz) && $quiz->count == 0) {

                echo "No Course Found";

            } 

            else {

                require __DIR__ . '/shortcode.php';

            }

        }

        else if($atts['page']=="order"){

            

            $order_id =  $atts['order_id'];



            if ( empty($order_id) || $order_id == 0 ) return; // Exit;



            $current_step = 2;

            $sql = $wpdb->prepare(

                "SELECT COUNT(*) AS count FROM $tableQuizResult WHERE order_id = %d AND current_step = %d",

                $order_id,

                $current_step

            );

            $row = $wpdb->get_row($sql);

            $order = wc_get_order($order_id);

            if($row->count==0){

                $cfc_quiz_page = get_option('cfc_quiz_page');

                if(in_array($order->get_status(),["processing","completed"]))

                {

                    echo '<form action="'.get_the_permalink($cfc_quiz_page).'" method="post" class="start_course_form">';

                        echo '<input type="hidden" value="'.$order_id.'" name="order">';

                        echo '<input type="submit" value="Start Your Course" name="start_quiz" class="woocommerce-button button">';

                    echo '</form>';

                }

                

            }

            else{

                

                echo '<form method="post" class="next_quiz" action="'.site_url('?rest_route=/certificate/get').'">';

                    echo '<input type="hidden" value="'.$order_id.'" name="order">';

                    echo '<input type="hidden" value="1" name="downloaded">';

                    echo '<input type="submit" value="Download Certificate" name="start_quiz"  class="woocommerce-button button">';

                echo '</form>';

            }

           

        }

        else if($atts['page']=="quiz"){

            if( ! is_wc_endpoint_url( 'order-received' ) ) return; // Exit

            

            global $wp;



            

            // Get the order ID

            $order_id  = absint( $wp->query_vars['order-received'] );



            if ( empty($order_id) || $order_id == 0 ) return; // Exit;



            $current_step = 2;

            $sql = $wpdb->prepare(

                "SELECT COUNT(*) AS count FROM $tableQuizResult WHERE order_id = %d AND current_step = %d",

                $order_id,

                $current_step

            );

            $row = $wpdb->get_row($sql);

            

            

            if($row->count==0){

                $cfc_quiz_page = get_option('cfc_quiz_page');



                echo '<form action="'.get_the_permalink($cfc_quiz_page).'" method="post" class="start_course_form">';

                    echo '<h3> Please click here to start your course. Here will be a dynamic link to the respective that the client had purchased!</h3>';

                    echo '<input type="hidden" value="'.$order_id.'" name="order">';

                    echo '<input type="submit" value="Start Your Course" name="start_quiz">';

                echo '</form>';

                // $view_quiz_url = (!empty($cfc_quiz_page)) ? get_the_permalink($cfc_quiz_page).$order_id : $order_id; 

                

                // echo '<a href="'.$view_quiz_url.'" class="start_course_form">Start Your Course</a>';

            }

        }



        return ob_get_clean();

    }   

}