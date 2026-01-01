<?php

if ( ! defined( 'ABSPATH' ) ) exit;

Class QFC_QuizCourt

{



    private $my_plugin_screen_name;

    private static $instance;

    public $QFC_QuizFrontend;

    public $tableQuiz,$tableQuestions,$tableQuizOptions,$tableQuizResult;



    function __construct()

    {

        global $wpdb;

        $this->tableQuiz = $wpdb->prefix . 'qfc_quiz';

        $this->tableQuestions = $wpdb->prefix . 'qfc_quiz_questions';

        $this->tableQuizOptions = $wpdb->prefix . 'qfc_quiz_options';

        $this->tableQuizResult = $wpdb->prefix . 'qfc_quiz_result';

        $this->QFC_QuizFrontend = new QFC_QuizFrontend();

    }

    static function GetInstance()

    {

        if (!isset(self::$instance)) {

            self::$instance = new self();

        }

        return self::$instance;

    }

    public function InitPlugin()

    {

        register_deactivation_hook(__FILE__, array($this, 'Deactivation'));

        add_action('admin_menu', array($this, 'PluginMenu'));

        add_action('admin_enqueue_scripts', array($this,'LoadAdminStyle'));

        add_action('wp_ajax_getOption', array($this,'getOptionCallback'));

        add_action('wp_ajax_reattempt',array($this,'reattemptCallback'));

        add_action("wp_ajax_getVariations",array($this,'getVariationsCallback'));

        add_action('wp_ajax_nopriv_getQuiz', array($this,'getQuizCallback'));

        add_action('wp_ajax_getQuiz', array($this,'getQuizCallback'));

        add_action('wp_ajax_nopriv_getStudyMaterial', array($this,'getStudyMaterialCallback'));

        add_action('wp_ajax_getStudyMaterial', array($this,'getStudyMaterialCallback'));

        add_action('wp_ajax_nopriv_getQuestion', array($this,'getQuestionCallback'));

        add_action('wp_ajax_getQuestion', array($this,'getQuestionCallback'));

        add_action('wp_ajax_updateResult',array($this,'updateResultCallback'));

        add_action('wp_ajax_nopriv_updateResult', array($this,'updateResultCallback'));

        add_action( 'wp_enqueue_scripts', [$this->QFC_QuizFrontend,'enqueueScripts'] );

        add_action('wp_ajax_chageStep',array($this->QFC_QuizFrontend,'chageStepCallback'));

        add_action('wp_ajax_nopriv_chageStep', array($this->QFC_QuizFrontend,'chageStepCallback'));

        add_shortcode( 'qfc_quiz_court', array($this->QFC_QuizFrontend,'LoadQuizShortcode'));

        add_action('rest_api_init', 

            function () {

                register_rest_route( 'certificate/', 'get', array(

                    'methods' => 'POST',

                    'callback' => array($this->QFC_QuizFrontend,'getCertificate'),

                    'permission_callback' => function () {

                        return true; // security can be done in the handler

                        //return is_user_logged_in();

                    }  

                ));

            }

        );

        add_action('rest_api_init', 

            function () {

                register_rest_route( 'certificate/', 'search', array(

                    'methods' => 'POST',

                    'callback' => array($this->QFC_QuizFrontend,'getSearch'),

                    'permission_callback' => function () {

                        return true; // security can be done in the handler

                    }  

                ));

            }

        );

        add_action('wp_ajax_change_county',[$this,'ChangeCountyCallback']);

        add_action('wp_ajax_send_certificate',[$this,'SendCertificateCallback']); 

        add_action('wp_ajax_reset_course',[$this,'ResetCourseCallback']); 

        add_action( 'woocommerce_admin_order_data_after_shipping_address', [$this,'certificate_buttons'] );



        add_action( 'init', [ $this, 'register_study_material_endpoint' ] );

        add_filter( 'woocommerce_account_menu_items', [ $this, 'study_material_account_menu' ]);

        add_action( 'woocommerce_account_study-material_endpoint', [ $this,'study_material_endpoint_content']);

        add_filter( 'query_vars', [$this,'study_material_query_vars'], 0 );

        add_action( 'wp_loaded', [$this,'flush_rewrite_rules'] );

    }

    public function flush_rewrite_rules() {

        flush_rewrite_rules();

    }

    public function study_material_query_vars($vars){

        $vars[] = 'study-material';

        return $vars;

    }

    public function register_study_material_endpoint() {

        add_rewrite_endpoint( 'study-material', EP_ROOT | EP_PAGES );

    }

    public function study_material_account_menu($items){

        $new_items = [];



        foreach ( $items as $key => $value ) {

            $new_items[ $key ] = $value;



            if ( 'orders' === $key ) {

                $new_items['study-material'] = 'Study Material';

            }

        }



        return $new_items;

    }

    public function study_material_endpoint_content(){

    

        $orders = wc_get_orders([

            'customer_id' => get_current_user_id(),

            'status'      => ['processing', 'completed'],

            'limit'       => -1,

        ]);

        echo '<table class="study-material-content">';

            echo '<thead>';

                echo '<tr>';

                    echo '<th>Course</th>';

                    echo '<th>View PDF</th>';

                echo '</tr>';

            echo '</thead>';

            echo '<tbody>';

                if(sizeof($orders)==0){

                    echo '<tr>';

                        echo '<td colspan="2">';

                            echo "No courses purchased so far";

                        echo '</td>';

                    echo '</tr>';

                }

                foreach($orders as $order){

                    $order_id = $order->get_id();

                    foreach ( $order->get_items() as $item_id => $item ) {

                        $item_name = $item->get_name();

                        $product_id = $item->get_product_id();

                    }

                    $study_materials_attach_id = get_post_meta($product_id,'study_materials_attach_id',true);

                    

                    echo '<tr>';

                        echo '<td>'.$item_name.'</td>';

                        echo '<td>';

                            echo (!empty($study_materials_attach_id)) ? '<a href="'.wp_get_attachment_url($study_materials_attach_id).'" target="_blank" class="woocommerce-button button">View PDF</a>' : "";

                        echo '</td>';

                    echo '</tr>';

                }

            echo '</tbody>';

        echo '</table>';

        

    }

    public function reattemptCallback(){

        global $wpdb;

        $order_id = $_POST['order'];

        $wpdb->delete(

            $this->tableQuizResult,

            [ 'order_id' => $order_id ]

        );

        $certificate_path = get_post_meta($order_id, 'certificate_path',true);

        if ( $certificate_path && file_exists($certificate_path) ) {

            unlink($certificate_path);

        }

        $meta_keys = [

            'certificate_date',

            'certificate_number',

            'certificate_holder',

            'certificate_path',

            'certificate_email_send',

            'certificate_url'

        ];



        foreach ( $meta_keys as $meta_key ) {

            delete_post_meta($order_id, $meta_key);

        }

        update_post_meta($order_id,'confirm_reattempt',1);

        wp_send_json_success(["message"=>"Course reattempt successful."]);

    }

    public function getVariationsCallback(){

        $product_id = absint($_POST['product_id']);

        $product = wc_get_product($product_id);

        if (!$product || !$product->is_type('variable')) {

            wp_send_json_error('Invalid or non-variable product');

        }

        $variations = [];

        foreach ($product->get_children() as $variation_id) {

            $variation = wc_get_product($variation_id);

            $variations[] = [

                "title" => $variation->get_name(),

                "id" => $variation_id

            ];

                

        }

        wp_send_json_success(["variations"=>$variations]);

    }

    public function ChangeCountyCallback(){

        $County = $_POST['County'];

        $line_item_id = $_POST['line_item_id'];

        $order_id = $_POST['order_id'];

        $current_county = $_POST["current_county"];

        $notify_certificate_email = $_POST['notify_certificate_email'];

        $order = wc_get_order($order_id);

        if(!$order){

            wp_send_json_error(["message"=>"Order id not exist"]);

        }

        if ( ! in_array( $order->get_status(), array( 'processing', 'completed' )) ) {

            wp_send_json_error(["message"=>"Order status should be processing or completed"]);

        }

        wc_update_order_item_meta( $line_item_id, 'County', $County );



        $old_certificate_path = get_post_meta($order_id,'certificate_path',true);

        $url = site_url('?rest_route=/certificate/get&order='.$order_id);

        $response = wp_remote_post($url, array(

            'method'      => 'POST',

            'timeout'     => 45,

            'headers'     => array(

                'X-Requested-With' => 'XMLHttpRequest',

            ),

            'body'    => wp_json_encode( array(

                'order' => $order_id,

            ) ),

        ) );

        if (!is_wp_error( $response ) ) { 

            $body = wp_remote_retrieve_body( $response );

            $body_decode = json_decode($body,true);

            if($body_decode["path"]){

                $certificate_path = $body_decode["path"];

                unset($old_certificate_path);

                if($notify_certificate_email){

                    $billing_email  = $order->get_billing_email();

                    

                    $first_name  = $order->get_billing_first_name();

                    $blogname = get_option("blogname");

                    $siteurl = get_option("siteurl");

                    $admin_email = get_option("admin_email");

                    $headers[] = 'From: '.get_option('blogname').'<'.get_option( 'admin_email' ).'>';

                    $headers[] = 'Content-Type: text/html; charset=UTF-8';

                    $attachments = [$certificate_path];

                    $subject = "Your Updated Course Completion Certificate";

                    $body = "Hi $first_name
                        <br><br>
                        Your course completion certificate has been updated to reflect your new county information. The county has been changed from <b>$current_county</b> to <b>$County</b> on your certificate.
                        <br><br>
                        You can download your updated certificate anytime from your account by following these steps:
                        <br>
                        <ol>
                            <li>Log in to your <b>Account</b></li>
                            <li>Go to <b>My Courses</b> tab.</li>
                            <li>Select your course and click on <b>Download Certificate</b>.</li>
                        </ol>

                        We’ve also attached the updated certificate here for your reference.

                        <br><br>

                        Thanks & Regards,

                        <br>

                        $blogname

                        <br>

                        <b>Email: </b>$admin_email

                        <br>

                        <b>Website: </b>$siteurl";

                    if(wp_mail( $billing_email, $subject, $body, $headers, $attachments ))
                    {
                        $response = ["status"=>1,"message"=>"Certificate successfully regenrated and send to customer"];
                    }
                    else{

                        $response = ["status"=>0,"message"=>"Failed to send email to customer"];

                    }

                }
                else{
                    $response = ["status"=>1,"message"=>"Certificate successfully regenrated","url"=> $body_decode["url"]];
                }
            }
            else{
                $response = ["status"=>0,"message"=>"Failed to regenrate certificate"];
            }
        }
        else{
            $response = ["status"=>0,"message"=>"Failed to regenrate certificate"];
        }

        wp_send_json($response);
        die();
    }
    public function certificate_buttons(){

        global $wpdb;

        

        $order_id = (isset($_GET['id'])) ? intval($_GET['id']) : 0;

        $order = wc_get_order($order_id);

        if(!$order){

            return;

        }

        if ( ! in_array( $order->get_status(), array( 'processing', 'completed' )) ) {

            return;

        }

        $sql = $wpdb->prepare(

            "SELECT * FROM {$this->tableQuizResult} WHERE order_id = %d", 

            $order_id

        );

        $quizResult = $wpdb->get_row($sql);



        echo '<div class="cert_btn_main">';

            echo '<h3>' . esc_html__('Certificate') . '</h3>';

            

            if (isset($quizResult) && $quizResult->current_step == 2) {

                $certificate_url = get_post_meta($order_id, 'certificate_url', true);

                $certificate_path = get_post_meta($order_id, 'certificate_path', true);



                // Check if the certificate file exists

                if (!file_exists($certificate_path)) {
                    echo $this->render_certificate_error_message();
                } 
                else 

                {

                    echo $this->render_certificate_buttons($certificate_url, $order_id);

                    foreach ( $order->get_items() as $item ) {

                        $current_county = $item->get_meta('County');

                        $line_item_id   = $item->get_id();

                    }

                    

                    $counties = explode(',',get_option('options_counties'));

                    echo '<div id="change-county-modal">';

                        echo'<button id="close-change-county" type="button">×</button>';

                        echo '<div id="change-county-content">';

                            

                                echo '<label>County: </label>';

                                echo '<select name="County">';

                                    foreach($counties as $county){ 

                                        $county = trim($county);

                                        $selected = ($current_county == $county) ? "selected" : '';

                                        echo '<option value="'.$county.'" '.$selected.'>'.$county.'</option>';

                                    }

                                    

                                echo '</select>';

                                echo '<input type="hidden" value="'.$line_item_id.'" name="line_item_id">';

                                echo '<input type="hidden" value="'.$order_id.'" name="order_id">';

                                echo '<input type="hidden" value="'.$current_county.'" name="current_county">';

                                echo '<div class="checkbox-wrapper">';

                                    echo '<input type="checkbox" name="notify-certificate-email" id="notify-certificate-email" value="1" checked>';

                                    echo '<label for="notify-certificate-mail">Send Regenrated certificate to customer\'s email</label>';

                                echo '</div>';

                                echo '<button id="change-county-btn" type="button">Update County & Regenrate Certificate</button>';

                            ;

                        echo '</div>';

                    echo '</div>';

                    echo '<div id="modal-overlay"></div>';

                }

                

            } 

            else {

                echo $this->render_certificate_error_message();

            } 

            

            if($order->get_meta('_afe_followup_email_status') =="success"){



                echo '<p class="form-field form-field-wide">

                    <a  class="button" id="view-followup-email">' . esc_html__('View Follow-Up Email') . '</a>

                </p>';



                $receiver = sanitize_email($order->get_meta('_afe_followup_email_receiver'));

                $subject = sanitize_text_field($order->get_meta('_afe_followup_email_subject'));

                $time = esc_html($order->get_meta('_afe_followup_email_time'));

                $headers = maybe_unserialize($order->get_meta('_afe_followup_email_headers'));

                $message = wp_kses_post($order->get_meta('_afe_followup_email_message'));

            ?>

                <div id="followup-email-modal">

                    <button id="close-followup-email" type="button">×</button>

                    <div id="followup-email-content">

                        <h2>Message</h2>

                        <p><strong>To:</strong> <?php echo esc_html($receiver); ?></p>

                        <p><strong>Subject:</strong> <?php echo esc_html($subject); ?></p>

                        <p><strong>Time:</strong> <?php echo esc_html($time); ?></p>

                        <?php if (!empty($headers) && is_array($headers)): ?>

                            <p>

                                <strong>Headers:</strong><br>

                                <pre><?php echo esc_html(implode("\n", $headers)); ?></pre>

                            </p>

                        <?php endif; ?>



                        <hr style="margin: 20px 0;">

                        <?php echo $message; ?>

                    </div>

                </div>

                <div id="modal-overlay"></div>
            <?php
            } 
        echo '</div>';
    }
    private function render_certificate_error_message() {

        return '<p class="form-field form-field-wide" style="color:#d51313;">' .

            esc_html__('The customer has not finished the quiz yet.') . 

        '</p>

        <p class="form-field form-field-wide">

            <button class="button" disabled="disabled">' . esc_html__('Download Certificate') . '</button>

        </p>

        <p class="form-field form-field-wide">

            <button class="button send-certificate" disabled="disabled">' . esc_html__('Send Certificate') . '</button>

        </p>

        <p class="form-field form-field-wide">

            <button class="button" disabled="disabled">' . esc_html__('Reset Course') . '</button>

        </p>';

    }

    

    private function render_certificate_buttons($certificate_url, $order_id) {

        return '<p class="form-field form-field-wide">

            <a href="' . esc_url($certificate_url) . '" class="button" download>' . esc_html__('Download Certificate') . '</a>

        </p>

        <p class="form-field form-field-wide">

            <button type="button" class="button send-certificate" data-id="' . esc_attr($order_id) . '">' . esc_html__('Send Certificate') . '</button>

        </p>

        <p class="form-field form-field-wide">

            <button type="button" class="button reset-course" data-id="' . esc_attr($order_id) . '">' . esc_html__('Reset Course') . '</button>

        </p>

        <p class="form-field form-field-wide">

            <button type="button" class="button change-county" data-id="' . esc_attr($order_id) . '">' . esc_html__('Change County') . '</button>

        </p>';
    }

    public function ResetCourseCallback(){

        global $wpdb;

        $order_id = $_POST['order_id'];

        $sql = $wpdb->prepare(

            "SELECT * FROM {$this->tableQuizResult} WHERE order_id = %d", 

            $order_id

        );

        $quizResult = $wpdb->get_row($sql);

        if($quizResult->current_step==2){

            $certificate_path = get_post_meta($order_id,'certificate_path',true);

            $result = $wpdb->delete(

                $this->tableQuizResult,

                ['order_id' => $order_id], // WHERE clause

                ['%d'] // Data format

            );

            if($result == false){

                $response = ["status"=>0,"message"=>"Not able to reset course."];

            }

            else{

                unlink($certificate_path);

                $meta_keys = [

                    'certificate_date',

                    'certificate_number',

                    'certificate_holder',

                    'certificate_path',

                    'certificate_email_send',

                    'certificate_url'

                ];



                foreach ( $meta_keys as $meta_key ) {

                    delete_post_meta($order_id, $meta_key);

                }

                $response = ["status"=>1,"message"=>"Course reset successfully."];

            }

            return wp_send_json($response);

        }

        $response = ["status"=>0,"message"=>"The customer has not finished the quiz yet."];

        return wp_send_json($response);

    }
    public function SendCertificateCallback(){

        global $wpdb;

        $order_id = $_POST['order_id'];

        $sql = $wpdb->prepare(
            "SELECT * FROM {$this->tableQuizResult} WHERE order_id = %d", 
            $order_id
        );

        $quizResult = $wpdb->get_row($sql);

        if($quizResult->current_step==2){

            $certificate_path = get_post_meta($order_id,'certificate_path',true);

            if(file_exists($certificate_path))
            {

                require_once __DIR__.'/email-template.php';



                $order = wc_get_order($order_id);

                $billing_email  = $order->get_billing_email();

                $first_name  = $order->get_billing_first_name();

                

                $items = $order->get_items();

                // Loop through each item
                foreach ($items as $item_id => $item) {
                    // Get the item name
                    $item_name = $item->get_name();
                }

                $headers[] = 'From: '.get_option('blogname').'<'.get_option( 'admin_email' ).'>';
                $headers[] = 'Content-Type: text/html; charset=UTF-8';

                $attachments = [$certificate_path];

                $subject = "Your Certificate of Course Completion";

                $body = get_adminemail_template($first_name);

                if(wp_mail( $billing_email, $subject, $body, $headers, $attachments ))
                {
                    $response = ["status"=>1,"message"=>"Certificate send successfully"];
                }
                else{
                    $response = ["status"=>0,"message"=>"Failed to send email to customer"];
                }
            }
            else{
                $response = ["status"=>0,"message"=>"Failed to find certificate"];
            }
            return wp_send_json($response);
        }

        $response = ["status"=>0,"message"=>"The customer has not finished the quiz yet."];

        return wp_send_json($response);

    }
    public function updateResultCallback(){

        global $wpdb;

        $tableQuizResult = $this->tableQuizResult;

        $id = $_POST['id'];

        $question_number = $_POST['question_number'];

        $quiz_number = $_POST['quiz_number'];

        $answer = $_POST['answer'];



        if($quiz_number==1 && $question_number==1){

            $result = array(0 => [$answer]);

        }

        else{

            $sql = "select * from $tableQuizResult where id=$id";

            $row = $wpdb->get_row($sql);

            $result = json_decode($row->result);

            if(isset($result[$quiz_number-1])){ 
                array_push($result[$quiz_number-1], $answer);
            }
            else{
                $result[$quiz_number-1] = [$answer]; 
            }
        }

        $result = json_encode($result);

        $wpdb->update($tableQuizResult,array("result"=>$result,"quiz_end"=>date('Y-m-d H:i:s')),array('id'=>$id));

        exit;
    }
    public function getQuestionCallback(){

        global $wpdb;

        $tableQuizResult = $this->tableQuizResult;
        $tableQuiz = $this->tableQuiz;
        $tableQuestions  = $this->tableQuestions;

        $question_number = $_POST['question_number'];

        $quiz_id = $_POST['quiz_id'];

        $id = $_POST['id'];

        $data = array("current_question"=>$question_number,"quiz_end"=>date('Y-m-d H:i:s'));

        $wpdb->update($tableQuizResult,$data,array( 'id' => $id) );

        $limit = $question_number - 1;

        // Securely prepare the query
        $sql = "select * from $tableQuiz where id=$quiz_id";
        $quizz = $wpdb->get_row($sql);
        
        $sql = $wpdb->prepare(
            "SELECT * FROM $tableQuestions WHERE quiz_id = %d LIMIT %d, 1",
            $quiz_id,
            $limit
        );

        // Fetch the question

        $questions = $wpdb->get_row($sql);
        $questions->quiz = $quizz->name;
        $questions->explanation = wp_unslash($questions->explanation);

        $questions->answers = json_decode(wp_unslash($questions->answers));

        echo json_encode(array("data"=>$questions));

        exit;

    }
    public function getStudyMaterialCallback(){

        global $wpdb,$lang_label;
        $language = isset($_COOKIE['qz_lang']) ? $_COOKIE['qz_lang'] : 'en';
        $product_id = $_POST['product_id'];

        $variation_id = $_POST['varition_id'];

        $study_materials = get_post_meta($product_id,'study_materials',true);

        $study_materials_attach_id = get_post_meta($product_id,'study_materials_attach_id',true);
        $study_materials_attach_es_id = get_post_meta($product_id,'study_materials_attach_es_id',true);
        $study_materials_attach_id = ($language == "es") ? $study_materials_attach_es_id : $study_materials_attach_id;

        $study_materials_attach = (!empty($study_materials_attach_id)) ? wp_get_attachment_url($study_materials_attach_id) : "";
        
        echo json_encode(
            array("data"=>[
                "title"=> $lang_label[$language]["course_material_heading"],
                "description" => $lang_label[$language]["course_material_desc"],
                "study_materials"=> $study_materials,
                "study_materials_attach" => $study_materials_attach 
            ])
        );

        exit;
    } 
    public function getQuizCallback(){

        global $wpdb;

        $tableQuizResult = $this->tableQuizResult;

        $tableQuiz = $this->tableQuiz;

        $tableQuestions  = $this->tableQuestions;

        $varition_id = $_POST['varition_id']; 

        $product_id = $_POST['product_id'];

        $quiz_number = $_POST['quiz_number'];

        $id = $_POST['id'];

        $data = array("current_quiz"=>$quiz_number);

        if(isset($_POST['question_number'])){ $data["current_question"] = 1; $data['current_quiz']++; }

        else{ $data["current_question"] = 0; }

        $data["quiz_end"] = date('Y-m-d H:i:s');

        $wpdb->update($tableQuizResult,$data,array( 'id' => $id) );

        $limit = $quiz_number-1;

        $language = isset($_COOKIE['qz_lang']) ? $_COOKIE['qz_lang'] : 'en';
        $sql = $wpdb->prepare(
            "SELECT * FROM $tableQuiz WHERE product_id = %d AND variation_id = %d AND language = %s   LIMIT %d, 1",
            $product_id,
            $varition_id,
            $language,
            $limit
        );

        $quiz = $wpdb->get_row($sql);
        $quiz->description = wp_unslash($quiz->description);

        $sql = $wpdb->prepare(
            "SELECT COUNT(*) FROM $tableQuestions WHERE quiz_id = %d",
            $quiz->id
        );

        // Execute the query and fetch the result

        $question_total = $wpdb->get_var($sql);

        echo json_encode(array("data"=>$quiz,"question_total"=>$question_total));

        exit;
    }
    public function Activate()
    {
        global $wpdb;

        // Database charset and collation
        $charset_collate = $wpdb->get_charset_collate();

        // Table names
        $tableQuiz = $this->tableQuiz; 

        $tableQuestions = $this->tableQuestions;

        $tableQuizOptions = $this->tableQuizOptions;

        $tableQuizResult = $this->tableQuizResult;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // SQL for `quiz` table
        $sql = "CREATE TABLE {$tableQuiz} (
            id int(11) NOT NULL AUTO_INCREMENT,
            name varchar(200) NOT NULL,
            description text NOT NULL,
            product_id int(11) NOT NULL,
            variation_id int(11) NOT NULL DEFAULT 0,
            PRIMARY KEY  (id)
        ) $charset_collate;";

        dbDelta($sql);

        // SQL for `questions` table
        $sql = "CREATE TABLE {$tableQuestions} (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            question varchar(255) NOT NULL,
            answers text NOT NULL,
            countCorrectAns int(11) NOT NULL,
            quiz_id int(11) NOT NULL,
            explanation text NOT NULL,
            response_correct_answer text NOT NULL,
            response_incorrect_answer text NOT NULL,
            PRIMARY KEY  (id)
        ) $charset_collate;";

        dbDelta($sql);

        // SQL for `quiz_options` table
        $sql = "CREATE TABLE {$tableQuizOptions} (
            id int(11) NOT NULL AUTO_INCREMENT,
            product_id int(11) NOT NULL,
            introduction text NOT NULL,
            conclusion text NOT NULL,
            certificate_content text DEFAULT NULL,
            PRIMARY KEY  (id)
        ) $charset_collate;";
        dbDelta($sql);

        // SQL for `quiz_result` table
        $sql = "CREATE TABLE {$tableQuizResult} (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            order_id int(11) NOT NULL,
            result text DEFAULT NULL,
            current_question int(11) NOT NULL DEFAULT 0,
            current_quiz int(11) NOT NULL DEFAULT 0,
            current_step int(11) NOT NULL,
            quiz_start datetime NOT NULL,
            quiz_end datetime NOT NULL,
            PRIMARY KEY  (id)
        ) $charset_collate;";
        dbDelta($sql);
    }
    public function Deactivation() 
    { 


    }
    public function PluginMenu()
    {

        $this->my_plugin_screen_name = add_menu_page(
            'Courses',
            'Courses',
            'manage_options',
            'qfc-courses',
            array($this, 'ProductList'),
            'dashicons-shield',
            36
        );

        $this->my_plugin_screen_name = add_submenu_page(
            $parent_slug='qfc-courses', 
            $page_title='Quiz',
            $menu_title='Quiz', 
            'manage_options', 
            'qfc-quiz', 
            array($this, 'QuizList')
        );

        $this->my_plugin_screen_name = add_submenu_page(
            $parent_slug='qfc-courses', 
            $page_title='Quiz',
            $menu_title='Add Quiz', 
            'manage_options', 
            'qfc-addquiz', 
            array($this, 'AddQuiz')
        );

        $this->my_plugin_screen_name = add_submenu_page(
            $parent_slug='qfc-courses', 
            $page_title='Question',
            $menu_title='Add Question', 
            'manage_options', 
            'qfc-addquestion', 
            array($this, 'AddQuestion')
        );

        $this->my_plugin_screen_name = add_submenu_page(
            $parent_slug='qfc-courses', 
            $page_title='Questions',
            $menu_title='Questions', 
            'manage_options', 
            'qfc-questions', 
            array($this, 'QuestionList')
        );

        $this->my_plugin_screen_name = add_submenu_page(
            $parent_slug='qfc-courses', 
            $page_title='Study Material',
            $menu_title='Study Material', 
            'manage_options', 
            'qfc-study-material', 
            array($this, 'StudyMaterial')
        );

        $this->my_plugin_screen_name = add_submenu_page(
            $parent_slug='qfc-courses', 
            $page_title='Quiz Option',
            $menu_title='Quiz Option', 
            'manage_options', 
            'qfc-option', 
            array($this, 'QuizOption')
        );

        $this->my_plugin_screen_name = add_submenu_page(
            $parent_slug='qfc-courses', 
            $page_title='Setting',
            $menu_title='Setting', 
            'manage_options', 
            'qfc-setting', 
            array($this, 'CertificateSetting')
        );

        $this->my_plugin_screen_name = add_submenu_page(
            $parent_slug='qfc-courses', 
            $page_title='Import Quiz',
            $menu_title='Import Quiz', 
            'manage_options', 
            'qfc-import', 
            array($this, 'ImportQuiz')
        );

    }
    public function ImportQuiz(){

        global $wpdb,$QFC_QuizCourt;
        
        if(isset($_POST['submit'])){
            $product_id = intval($_POST['product_id']);
            //$variation_id = intval($_POST['variation_id']);
            $variation_ids = $_POST['variation_id'];
            $product_name = get_the_title($product_id);
            foreach($variation_ids as $variation_id){
                $variation = wc_get_product( $variation_id );
                if ( $variation && $variation->is_type('variation') ) {
                    $attributes = $variation->get_attributes();
                    if(isset($attributes["pa_hours"])){
                        $hours = $attributes["pa_hours"];
                        $hours     = str_replace('-hours', '-Hours', $hours);

                        $product_name = ($product_name ="Driving While Intoxicated 2nd Offender Class") ? "Driving Under The Influence 2nd Offender Class": $product_name;
                        $product_name = ($product_name ="Driving While Intoxicated 1st Offender Class") ? "Driving Under The Influence 1st Offender Class": $product_name;

                        $url = "https://virginia.ecoursesforcourt.com/wp-content/plugins/quiz-for-court/es-json-data/{$product_name}/{$hours}.json?nocahce";
                        $response = wp_remote_get($url);
                        if (!is_wp_error($response) ) {
                            $body = wp_remote_retrieve_body($response);
                            $json_data = mb_convert_encoding($body, 'UTF-8', 'UTF-8');
                            $data = json_decode($json_data, true);
                            if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
                                $tableQuiz = $QFC_QuizCourt->tableQuiz;
                                $tableQuestions = $QFC_QuizCourt->tableQuestions;

                                $i = 0;
                                foreach($data as $k=>$d){
                                    $quiz_name   = $d['quiz_name'];
                                    $description = wp_kses_post( $d['description'] );
                                    $questions = $d["questions"];
                                    
                                    if (!isset($questions[0]["explanation"])) {
                                        if($hours == "24-Hours"){
                                            if($quiz_name=="Conclusión"){
                                                $wpdb->update(
                                                    $this->tableQuizOptions,
                                                    ["conclusion_spanish"=>$description],
                                                    ["product_id"=>$product_id],
                                                    [ '%s' ],  
                                                    [ '%d' ]
                                                );
                                                
                                            }
                                            else if($quiz_name=="Introducción"){
                                                $wpdb->update(
                                                    $this->tableQuizOptions,
                                                    ["introduction_spanish"=>$description],
                                                    ["product_id"=>$product_id],
                                                    [ '%s' ],  
                                                    [ '%d' ]
                                                );
                                            }
                                        }
                                        
                                        continue;
                                    }
                                    
                                    //continue;
                                    
                                    
                                    $result = $wpdb->insert(
                                        $tableQuiz,
                                        array(
                                            'name'   => $quiz_name,
                                            'description'    => $description,
                                            'product_id'  => $product_id,
                                            'variation_id' => $variation_id,
                                            'language' => 'es'
                                        ),
                                        array( '%s', '%s', '%d', '%d', '%s' )
                                    );
                                    if(!$result){
                                        echo "<b>MySQL Error:</b> {$wpdb->last_error}<br>";
                                        echo "<b>Last Query:</b> {$wpdb->last_query}<br>";
                                    }
                                    else{

                                        $quiz_id   = $wpdb->insert_id;
                                        foreach($questions as $question){
                                            $question_text = sanitize_text_field( $question['question'] );
                                            $answers       = addslashes(json_encode( $question['answers'] ));
                                            $explanation   = sanitize_textarea_field( $question['explanation'] );

                                            $wpdb->insert(
                                                $tableQuestions,
                                                array(
                                                    'question'   => $question_text,
                                                    'answers'    => $answers,
                                                    'countCorrectAns'  => 1,
                                                    'quiz_id' => $quiz_id ,
                                                    'explanation'=> $explanation
                                                ),
                                                array( '%s', '%s', '%d', '%d', '%s' )
                                            );
                                        }
                                        $i++;
                                    }
                                }
                                $success[] = "{$i} Quiz Imported";
                            }
                            else{
                                $error[] = 'Invalid JSON format: ' . json_last_error_msg();
                            }
                        }
                        else{
                            $error[] = "Invalid JSON URL: $url";
                        }
                    }
                }
            }
        }
        
        $args = [
            'status' => 'publish',
            'limit' => -1, // Get all products
            'return' => 'objects', // Return full product objects
        ];

        $products = wc_get_products($args);

        if(isset($_GET['product_id'])){
            $product_id = intval($_GET['product_id']);
            $product = wc_get_product($product_id);

            if ($product && $product->is_type('variable')) {
                $variations = $product->get_children();
            }

        }

        ?>

        <div class="wrap">

            <h1 class="wp-heading-inline">Import Quiz</h1>

            <form method="post" action="" enctype="multipart/form-data" class="import_quiz">

                <?php 

                if ( isset( $success ) && is_array( $success ) ) {
                    foreach ( $success as $msg ) {
                        echo '<h5 class="success">' . esc_html( $msg ) . '</h5>';
                    }
                } 
                elseif ( isset( $error ) && is_array( $error ) ) {
                    foreach ( $error as $msg ) {
                        echo '<h5 class="error">' . esc_html( $msg ) . '</h5>';
                    }
                }

                ?>

                <select name="product_id" required >
                    <option>Select Course</option>
                    <?php 
                    foreach($products as $product){
                        $selected = ($product_id == $product->get_id()) ? "selected" : "";
                        echo '<option value="'.$product->get_id().'" '.$selected.'>'.$product->get_name().'</option>';
                    }
                    ?>
                </select>

                <br><br>

                <select name="variation_id[]" style="height:220px;" required multiple>

                    <?php 

                    foreach($variations as $variation_id){

                        $variation = wc_get_product($variation_id);
                        echo $variation->get_attribute( 'pa_hours' );
                        echo '<option value="'.$variation_id.'">'.$variation->get_name().'</option>';
                    }
                    ?>
                </select>

                <br><br>
                <input type="submit" name="submit" value="Import">

            </form>

        </div>

        <?php 

    }
    public function CertificateSetting(){

        $pages = get_pages();

        if (isset($_POST['submit_logo']))
        {

            if(isset($_POST['cfc_quiz_page'])){

                $cfc_quiz_page = $_POST['cfc_quiz_page'];

                update_option( 'cfc_quiz_page', $cfc_quiz_page );
            }
            if(isset($_POST['qfc_certificate_prefix'])){

                $qfc_certificate_prefix = $_POST['qfc_certificate_prefix'];

                update_option( 'qfc_certificate_prefix', $qfc_certificate_prefix );
            }
            if (isset($_FILES['uploaded_logo']) && !empty($_FILES['uploaded_logo']['name'])) {

                // Get file info

                $uploaded_logo = $_FILES['uploaded_logo'];

                $logo_name = $uploaded_logo['name'];

                $logo_tmp = $uploaded_logo['tmp_name'];

                $logo_size = $uploaded_logo['size'];

                $logo_type = $uploaded_logo['type'];

                // Validate file type and size (optional)

                $allowed_types = array('image/png');

                if (in_array($logo_type, $allowed_types) && $logo_size <= 2 * 1024 * 1024) { // 2MB limit

                    $upload_overrides = array(
                        'test_form' => false
                    );

                    // Handle file upload using WordPress function
			        $upload = wp_handle_upload($uploaded_logo,$upload_overrides);

                    if ($upload && !isset($upload['error'])) {

                        update_option( 'certificate_logo', $upload );

                        $success = "Logo uploaded successfully";

                    }
                    else{
                        $error = "No logo uploaded";
                    }
                }
                else{
                    $error = "Invalid logo type or size.";
                }
            }

        }

        $cfc_quiz_page = get_option( 'cfc_quiz_page');

        ?>

        <div class="wrap">

            <h1 class="wp-heading-inline">Quiz Setting </h1>

            <form method="post" action="" enctype="multipart/form-data">

                <?php

                $certificate_logo = get_option('certificate_logo');

                $qfc_certificate_prefix = get_option('qfc_certificate_prefix');

                if(!empty($certificate_logo)){

                    echo '<div style="width:102px;padding:10px 0px;"><img src="'.$certificate_logo['url'].'"></div>';

                }

                if(isset($error)) echo '<div style="color: #cf2e2e;padding: 10px 0px;font-size: 16px;font-weight: 500;">'.$error.'</div>';

                else if(isset($success)) echo '<div style="color: #008000;padding: 10px 0px;font-size: 16px;font-weight: 500;">'.$success.'</div>';

                ?>

                <div>

                    <label><b>Quiz Page:</b></label>

                    <select name="cfc_quiz_page" style="display:block;margin:10px; 0px;" required>

                        <option>-Select-</option>

                        <?php foreach($pages as $page){ ?>

                            <option value="<?php echo $page->ID; ?>" <?php selected($cfc_quiz_page,$page->ID); ?>><?php echo $page->post_title; ?></option>

                        <?php } ?>

                    </select>

                    <?php ?>

                </div>

                <div>

                    <label><b>Certificate's Prefix:</b></label>

                    <input type="text" value="<?php echo $qfc_certificate_prefix; ?>" maxlength="6" name="qfc_certificate_prefix" required>

                </div>

                <div style="margin:20px 0px;">

                    <input type="file" name="uploaded_logo" />

                    <input type="submit" name="submit_logo" value="Save Setting" class="button button-primary button-large" />

                </div>

            </form>

        </div>

        <?php

    }
    public function StudyMaterial(){

        global $wpdb;

        $tableQuiz = $this->tableQuiz;

        $sql = "SELECT DISTINCT product_id FROM $tableQuiz";

        $products = $wpdb->get_results($sql);

        if(isset($_POST['submit'])){

            $product_id = $_POST['product_id'];

            $study_materials = $_POST['study_materials'];

            $pdf_fields = ['study_materials_attach', 'study_materials_attach_es'];
            foreach ($pdf_fields as $field_key) {  
                if (empty($_FILES[$field_key]['name'])) {
                    continue;
                }  
                $file = $_FILES[$field_key];
                $file_type = wp_check_filetype_and_ext($file['tmp_name'], $file['name']);
                
                if (empty($file_type['ext']) || $file_type['ext'] !== 'pdf') {
                    $error = __('Only PDF files are allowed.', 'member-manager-pro');
                    continue;
                }
                $upload = wp_handle_upload($file, ['test_form' => false]);
                if (!empty($upload['error'])) {
                    $error = sprintf(__('Upload failed: %s'), esc_html($upload['error']));
                    continue;
                }
                $attachment = [
                    'post_mime_type' => sanitize_mime_type($upload['type']),
                    'post_title'     => sanitize_file_name($file['name']),
                    'post_content'   => '',
                    'post_status'    => 'inherit',
                ];

                $attach_id = wp_insert_attachment($attachment, $upload['file']);

                require_once ABSPATH . 'wp-admin/includes/image.php';
                $attach_data = wp_generate_attachment_metadata($attach_id, $upload['file']);
                wp_update_attachment_metadata($attach_id, $attach_data);

                // Save attachment ID into post meta
                $meta_key = ($field_key === 'study_materials_attach')
                    ? 'study_materials_attach_id'
                    : 'study_materials_attach_es_id';

                update_post_meta($product_id, $meta_key, $attach_id);
                
            }
            if(is_array($study_materials)){

                if(!$error){

                    update_post_meta($product_id,'study_materials',$study_materials);

                    $success = "Study materials saved successfully";

                } 

            }

            else{

                $error = "Getting some error";

            }

        }

        if(isset($_GET['product_id'])){

            $product_id = $_GET['product_id'];

            $study_materials = get_post_meta($product_id,'study_materials',true);

            $study_materials_attach_id = get_post_meta($product_id,'study_materials_attach_id',true);
            $study_materials_attach_es_id = get_post_meta($product_id,'study_materials_attach_es_id',true);

        }

        ?>

        <div class="wrap">
            <h1 class="wp-heading-inline">Study Material  </h1>
            <form  method="post" class="study-material" enctype="multipart/form-data">
                <?php
                if(isset($success)) echo '<h5 class="success">'.$success.'</h5>';
                else if(isset($error)) echo '<h5 class="error">'.$error.'</h5>';
                ?>
                <table width="100%">
                    <tbody>
                        <tr><td><b>Product</b></td></tr>
                        <tr>
                            <td>
                                <select name="product_id" style="width:100%">
                                    <option value="">Select Product</option>
                                    <?php foreach ($products as $key => $value) {
                                        $product = get_post($value->product_id);
                                    ?>
                                        <option value="<?php echo $value->product_id; ?>" <?php echo (isset($_GET['product_id'])) ? selected($_GET['product_id'],$value->product_id,false) : ""?>><?php echo $product->post_title; ?></option>

                                    <?php } ?>
                                </select>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <table class="study-material-data">
                    <thead>
                        <tr>
                            <td><b>Material Title</b></td>
                            <td><b>Material URL</b></td>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if(isset($study_materials) && is_array($study_materials))
                        { 

                            foreach($study_materials as $key=>$study_material){ ?>

                                <tr>

                                    <td><input type="text" name="study_materials[<?php echo $key; ?>][material_title]" value="<?php echo $study_material['material_title']?>" required ></td>

                                    <td><input type="url" name="study_materials[<?php echo $key; ?>][material_url]" value="<?php echo $study_material['material_url']?>" required></td>

                                </tr>

                            <?php 

                            }    

                        }
                        else{?>
                            <tr>
                                <td><input type="text" name="study_materials[0][material_title]" required ></td>
                                <td><input type="url" name="study_materials[0][material_url]" required></td>
                            </tr>
                        <?php } ?>

                    </tbody>

                    <tfoot>
                        <tr>
                            <td colspan="2">
                                <input type="button" id="remove_study_materials" value="Remove" class="button button-large">
                                <input type="button" id="add_study_materials" value="Add" class="button button-large">
                            </td>
                        </tr>
                    </tfoot>
                </table>
                <table class="study-material-pdf">
                    <tr>
                        <td><b>Study Material PDF</b></td> 
                    </tr>
                    <tr>
                        <td>
                            <input type="file" accept="application/pdf" name="study_materials_attach">
                            <input type="hidden" value="<?php if($study_materials_attach_id) echo $study_materials_attach_id; ?>" name="study_materials_attach_id">
                            <?php if(!empty($study_materials_attach_id)) {?>
                                <a href="<?php echo wp_get_attachment_url($study_materials_attach_id);?>" target="_blank" class="button button-large">View PDF</a>
                            <?php } ?>
                        </td>
                    </tr>
                    <tr>
                        <td><b>Study Material (Spanish) PDF</b></td> 
                    </tr>
                    <tr>
                        <td>
                            <input type="file" accept="application/pdf" name="study_materials_attach_es">
                            <input type="hidden" value="<?php if($study_materials_attach_es_id) echo $study_materials_attach_es_id; ?>" name="study_materials_attach_id">
                            <?php if(!empty($study_materials_attach_es_id)) {?>

                                <a href="<?php echo wp_get_attachment_url($study_materials_attach_es_id);?>" target="_blank" class="button button-large">View PDF</a>

                            <?php } ?>
                        </td>
                    </tr>
                </table>
                <input type="submit" value="Save" name="submit" class="button button-large">
            </form>
        </div>
        <?php
    }
    public function QuizSetting()
    {
        if(isset($_POST['submit']))
        {
            add_option( 'questions-length', $_POST['questions-length'], '', 'yes' );
            update_option( 'questions-length', $_POST['questions-length'], '', 'yes' );

            $success = "Questions length saved successfully";
        }

        ?>

        <div id="wpbody" role="main">

            <div id="wpbody-content">

                <div class="wrap nosubsub">

                    <h1 class="wp-heading-inline">Quiz Setting</h1>

                    <div id="col-container" class="wp-clearfix">

                    <div id="col-left">
                        <div class="col-wrap">
                            <div class="form-wrap">
                                <?php
                                if(isset($success))
                                {
                                    echo '<h5 class="success">'.$success.'</h5>';
                                }
                                ?>

                                <form method="post" >

                                    <div class="form-field form-required term-name-wrap">
                                        <label>Questions Length</label>
                                        <input name="questions-length"  type="number" value="<?php echo get_option('questions-length'); ?>" size="40" required min="1" >
                                    </div>

                                    <p class="submit">
                                        <input type="submit" name="submit" class="button button-primary" value="Save">  
                                    </p>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php    

    }
    public function getOptionCallback(){

        global $wpdb;

        $quiz_options = $this->tableQuizOptions;
        $product_id = $_POST['product_id'];
        $sql = "select * from $quiz_options where product_id=".$product_id;
        $row = $wpdb->get_row($sql);

        if($row){

            $row->conclusion = str_replace("\'","'",stripslashes($row->conclusion));
            $row->introduction_spanish = str_replace("\'","'",stripslashes($row->introduction_spanish));
            $row->introduction = str_replace("\'","'",stripslashes($row->introduction));
            $row->conclusion_spanish = str_replace("\'","'",stripslashes($row->conclusion_spanish));

            echo json_encode(array("data"=>$row,"count"=>1));
        }
        else{
            echo json_encode(array("data"=>$row,"count"=>0));
        }
        exit;
    }
    public function LoadAdminStyle()
    {
        wp_register_style( 'qfc-admin-css', QFC_PLUGIN_URL .'/css/admin-style.css', false, '1.0.0' );
        wp_enqueue_style( 'qfc-admin-css' );

        // Add the CSS inline
        $inline_css = '
            #toplevel_page_qfc-courses .wp-submenu a[href="admin.php?page=qfc-quiz"],
            #toplevel_page_qfc-courses .wp-submenu a[href="admin.php?page=qfc-addquestion"],
            #toplevel_page_qfc-courses .wp-submenu a[href="admin.php?page=qfc-questions"] {
                display: none !important;
            }
        ';

        wp_add_inline_style('qfc-admin-css', $inline_css);

        wp_enqueue_script( 'qfc-editor-admin-js',  QFC_PLUGIN_URL .'/js/ckeditor.js',array(),'1.0.0',true );

        wp_register_script('qfc-admin-script',QFC_PLUGIN_URL .'/js/admin-script.js',array(),'1.0.0',true);

        wp_localize_script(
            'qfc-admin-script',
            'url',
            array(
                'admin' => admin_url('admin.php'),
                'ajax' => admin_url('admin-ajax.php')
            )
        );

        $inline_js = "
            jQuery(document).ready(function($) {
                $(`.send-certificate`).click(function(e){
                    e.preventDefault();
                    var self = $(this);

                    $.ajax({
                        url: url.ajax, 
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            action: 'send_certificate',
                            order_id: self.data('id'),
                        },
                        success: function (response) {
                            if (response.status) {
                                self.closest('.form-field').prepend('<p style=\"color:green;\">' + response.message + '</p>');
                            } else {
                                self.closest('.form-field').prepend('<p style=\"color:red;\">' + response.message + '</p>');
                            }
                            setTimeout(function(){
                                self.closest('.form-field').find('p').remove();
                            }, 5000);
                        },
                        error: function () {

                        },
                    });
                });
                $(`.reset-course`).click(function(e){
                    e.preventDefault();
                    var self = $(this);
                    $.ajax({
                        url: url.ajax, 
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            action: 'reset_course',
                            order_id: self.data('id'),
                        },
                        success: function (response) {
                            if (response.status) {
                                self.closest('.form-field').prepend('<p style=\"color:green;\">' + response.message + '</p>');
                            } else {
                                self.closest('.form-field').prepend('<p style=\"color:red;\">' + response.message + '</p>');
                            }
                            setTimeout(function(){
                                window.location.reload()
                            }, 5000);
                        },
                        error: function () {

                        },
                    });
                });
            });
        ";
        wp_add_inline_script('qfc-admin-script', $inline_js);
        wp_enqueue_script('qfc-admin-script');
    }
    public function QuizOption(){

        $quiz_options = $this->tableQuizOptions;

        $tableQuiz = $this->tableQuiz;

        require_once(__DIR__.'/include/quizOption.php');

    }
    public function AddQuiz($row=array())
    {
        $tableQuiz = $this->tableQuiz;

        require_once(__DIR__.'/include/quiz.php');
    }
    public function QuestionList()
    {
        $tableQuestions = $this->tableQuestions;

        $tableQuiz = $this->tableQuiz;

        require_once(__DIR__.'/include/questionList.php');
    }
    public function ProductList(){

        $args = array(
            'post_type'      => 'product', // WooCommerce product post type
            'posts_per_page' => -1,        // Retrieve all products (you can set a number to limit results)
            'post_status'    => 'publish', // Only get published products
        );

        // Execute the query
        $product_query = new WC_Product_Query( $args );

        // Get the products
        $products = $product_query->get_products();

        require_once(__DIR__.'/include/productList.php');

    }
    public function QuizList()
    {

        $tableQuiz = $this->tableQuiz;

        $tableQuestions = $this->tableQuestions;

        require_once(__DIR__.'/include/quizList.php');

    }
    public function AddQuestion()
    {
        $tableQuiz =  $this->tableQuiz;

        $tableQuestions = $this->tableQuestions;

        require_once(__DIR__.'/include/question.php');
    }
}
?>