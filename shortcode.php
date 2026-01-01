<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if (!is_user_logged_in() ) {
    $my_account_url = wc_get_page_permalink('myaccount');
    echo '<h5>Please <a href="'.$my_account_url.'" style="text-decoration:none;color:inherit;">login</a> for Quiz</h5>';
    return;
}
if($order_id && $order_id>0){

    $order = wc_get_order($order_id);
    $order_user_id = $order->get_customer_id();

    if(get_current_user_id() != $order_user_id){
        echo "Not allow access";
        return;
    } 

    $is_demo_user = get_user_meta(get_current_user_id(),'_is_demo_user',true);

    $product_id = "";
    $product_title = "";

    foreach ($order->get_items() as $item ) {
        $product = $item->get_product();
        $product_title = $product->get_title();
        $product_id = $item->get_product_id();
        $product_variation_id = $item->get_variation_id();
    }

    $language = isset($_COOKIE['qz_lang']) ? $_COOKIE['qz_lang'] : 'en';

    if($product_variation_id>0){
        $variation = wc_get_product($product_variation_id);
        $attributes = $variation->get_variation_attributes();
    }
    
    $qz_disclaimer_heading = '<h3>'.$lang_label[$language]["disclaimer"].'</h3>';

    $confirm_reattempt = get_post_meta($order_id,'confirm_reattempt',true);

    $qz_reattempt_heading = '<h3>'.$lang_label[$language]["note"].':</h3>';

    $qz_reattempt = '<p>'.$lang_label[$language]["reattempt_line1"].':</p>

    <ul>
        <li>'.$lang_label[$language]["reattempt_line2"].'</li>
        <li>'.$lang_label[$language]["reattempt_line3"].'</li>
        <li>'.$lang_label[$language]["reattempt_line4"].'</li>
    </ul>

    <p>'.$lang_label[$language]["reattempt_line5"].'</p>
    <form id="reattempt-form" method="post">
        <input type="hidden" name="order" value="'.$order_id.'">
        <input type="button" name="confirm_reattempt" value="'.$lang_label[$language]["confirm"].'" class="confirm_reattempt_btn">
    </form>';



    $qz_disclaimer = '<p>'.$lang_label[$language]["disclaimer_line1"].':</p>

    <ul>
        <li>'.str_replace("%hours%",$attributes['attribute_pa_hours'],$lang_label[$language]["disclaimer_line2"]).'</li>
        <li>'.$lang_label[$language]["disclaimer_line3"].'</li>
        <li>'.$lang_label[$language]["disclaimer_line4"].'</li>
        <li>'.$lang_label[$language]["disclaimer_line5"].'</li>
    </ul>';

    $sql = $wpdb->prepare(
        "SELECT COUNT(*) as count FROM $tableQuiz WHERE product_id = %d  AND variation_id = %d AND language = %s",
        $product_id,
        $product_variation_id,
        $language
    );

    $quiz = $wpdb->get_row($sql);

    $sql = $wpdb->prepare(
        "SELECT * FROM $tableQuizResult WHERE order_id = %d",
        $order_id
    );

    $quizResult = $wpdb->get_row($sql);

    if($quizResult){
        $current_quiz = $quizResult->current_quiz;
        $id = $quizResult->id;
    }
    else{

        $data = array(
            "order_id" => $order_id,"current_question"=>0,'result'=>'','quiz_start'=> date('Y-m-d H:i:s'),'quiz_end'=> date('Y-m-d H:i:s')
        );

        $wpdb->insert($tableQuizResult,$data);
        $id = $wpdb->insert_id;
        $current_quiz = 0;
    }

    if(isset($quizResult) && $quizResult->current_step==2){

        $certicficate = get_post_meta($order_id,'certificate_url',true);

        echo '<div class="row">';
            echo '<div class="quiz_content">';
                echo '<div class="quiz_main">';
                    echo '<div id="div1" class="col-lg-12 div1 download_certificate_main">';
                    $image_id  = get_post_thumbnail_id( $product_id );
                    $quiz_short_description = get_post_meta($product_id,"quiz_short_description",true);
                    
                    $certificate_holder = get_post_meta($order_id,"certificate_holder",true);
                ?>
                        <div class="quiz_heading">
                            <div class="lang-toggle">
                                <input type="checkbox" id="langSwitch" <?php if($language == "es") echo "checked"; ?>>
                                <label for="langSwitch" class="toggle-label <?php echo $language; ?>">
                                    <span class="lang en"><?php echo $lang_label[$language]["spanish"];?></span>
                                    <span class="lang es"><?php echo $lang_label[$language]["english"];?></span>
                                    <div class="toggle-ball"></div>
                                </label>
                            </div>
                            <div class="quiz_heading_img">
                                <?php 
                                if(!empty($image_id)){
                                    $image_url = wp_get_attachment_image_url( $image_id, 'full' );    
                                ?>
                                    <img src="<?php echo $image_url; ?>" class="course_image">
                                <?php } ?>
                            </div>
                            <div class="quiz_heading_content">
                                <h1 class="course_title"><?php echo $product_title;?></h1>
                                <h6 class="short_line"><?php echo $quiz_short_description; ?></h6>
                            </div>
                        </div>
                    <?php echo '<div class="download_certificate_section">'; ?>
                        <div class="download_certificate_content">
                            <h2><?php echo $lang_label[$language]["congratulations"];?> <?php echo $certificate_holder; ?>!</h2>
                            <p><?php echo $lang_label[$language]["achievement_text"]; ?></p>
                            <h3><?php echo $product_title;?></h3>
                            <p><?php echo $lang_label[$language]["fantastic_achievement_text"]; ?></p>
                            <div class="button_outter">
                                <a href="<?php echo $certicficate; ?>" download class="download-certicficate"><?php echo $lang_label[$language]["download_certicficate"]; ?></a>
                                <a href="#" class="download-certicficate" id="print_certicficate" ><?php echo $lang_label[$language]["print_certicficate"]; ?></a>
                            </div>
                        </div>
                        <div class="download_certificate_img">
                            <div class="certificate_img">
                                <?php echo '<img src="'.$certicficate.'" id="certicficate_image">'; ?>
                            </div>
                        </div>
                        <div class="popup-column download_certificate_popup">
                            <div class="popup-content-outer">
                                <div class="popup-content">
                                    <span id="popup-close">
                                        <svg width="23" height="23" viewBox="0 0 23 23" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M21.8413 3.65798L14.2651 11.2341L21.8413 18.8103C22.2432 19.2121 22.4689 19.7572 22.4689 20.3255C22.4689 20.8938 22.2432 21.4389 21.8413 21.8407C21.4394 22.2426 20.8944 22.4684 20.3261 22.4684C19.7577 22.4684 19.2127 22.2426 18.8108 21.8407L11.2347 14.2646L3.65854 21.8407C3.25668 22.2426 2.71164 22.4684 2.14331 22.4684C1.57499 22.4684 1.02995 22.2426 0.628085 21.8407C0.226221 21.4389 0.000457202 20.8938 0.000456928 20.3255C0.000457392 19.7572 0.226221 19.2121 0.628085 18.8103L8.20423 11.2341L0.628086 3.65799C0.226222 3.25612 0.000457813 2.71108 0.00045815 2.14276C0.000457803 1.57444 0.226223 1.02939 0.628086 0.627529C1.02995 0.225666 1.57499 -0.000100808 2.14332 -0.000100461C2.71164 -0.000100124 3.25668 0.225665 3.65854 0.627528L11.2347 8.20367L18.8108 0.627528C19.2127 0.225664 19.7577 -0.000101304 20.3261 -0.000101304C20.8944 -0.000101978 21.4394 0.225664 21.8413 0.627528C22.2432 1.02939 22.4689 1.57443 22.4689 2.14276C22.4689 2.71108 22.2432 3.25612 21.8413 3.65798Z" fill="white"/>
                                        </svg>
                                    </span>
                                    <div class="popup-title">
                                        <div class="button_outter">
                                            <a href="<?php echo $certicficate; ?>" download class="download-certicficate"><?php echo $lang_label[$language]["download_certicficate"]; ?></a>
                                            <a href="#" class="download-certicficate" id="print_certicficate" ><?php echo $lang_label[$language]["print_certicficate"]; ?></a>
                                        </div>
                                    </div>
                                    <div class="popup-body">
                                        <div class="certificate_popup_img">
                                            <img src="<?php echo $certicficate; ?>" id="">
                                        </div>
                                    </div>
                                </div>
                            </div>		
                        </div>
                    <?php
                        echo '</div>';
                    echo '</div>';
                echo '</div>';
            echo '</div>';
		echo '</div>';
        ?>
        <form method="post" id="after_quiz">
            <input type="hidden" name="order" value="<?php echo $order_id; ?>">
        </form>
        <?php 
    }
    else{
        $image_id  = get_post_thumbnail_id( $product_id );
        
        $sql = $wpdb->prepare(
            "SELECT * FROM $tableQuizOptions WHERE product_id = %d" ,
            $product_id
        );

        $quizOptions = $wpdb->get_row($sql);

        if(isset($_POST['quiz_number'])){
            $current_quiz =   $_POST['quiz_number'];                            
        }

        $quiz_total =  $quiz->count;

        $sql = $wpdb->prepare(
            "SELECT * FROM $tableQuiz WHERE product_id = %d AND variation_id = %d AND language = %s  LIMIT 0, %d",
            $product_id,
            $product_variation_id,
            $language,
            $current_quiz

        );

        $quizzes = $wpdb->get_results($sql);

        $quiz_short_description = get_post_meta($product_id,"quiz_short_description",true);

?>

	<div class="quiz_content">
        <div class="row">
        	<div id="div1" class="col-lg-12">
        		<div class="quiz_main">
                    <div class="quiz_heading">
                        <div class="lang-toggle">
                            <input type="checkbox" id="langSwitch" <?php if($language == "es") echo "checked"; ?>>
                            <label for="langSwitch" class="toggle-label <?php echo $language; ?>">
                                <span class="lang en"><?php echo $lang_label[$language]["spanish"];?></span>
                                <span class="lang es"><?php echo $lang_label[$language]["english"];?></span>
                                <div class="toggle-ball"></div>
                            </label>
                        </div>
						<div class="quiz_heading_img">
							<?php 
							if(!empty($image_id)){
								$image_url = wp_get_attachment_image_url( $image_id, 'full' );    
							?>
								<img src="<?php echo $image_url; ?>" class="course_image">
							<?php } ?>
						</div>
						<div class="quiz_heading_content">
							<h1 class="course_title"><?php echo $product_title;?></h1>
							<h6 class="short_line"><?php echo $quiz_short_description; ?></h6>
						</div>
                    </div>
        			<div class="panel panel-default quiz_panel_body">
        				<div  class="panel-body question-des">
                            <div id="content">
                                <div class="quiz" id="quiz-1" style="display:none;">
                                    <h2><?php echo str_replace("%quiz total%",$quiz_total,$lang_label[$language]["introduction_main"]); ?></h2>
                                    <div class="quiz-inner">
                                        <h3><?php echo $lang_label[$language]["introduction"]; ?></h3>
                                        <?php echo ($language == "es") ? str_replace("\'","'",stripslashes($quizOptions->introduction_spanish)) : str_replace("\'","'",stripslashes($quizOptions->introduction)); ?>
                                    </div>
                                </div>

                                <?php

                                //New Update Strat
                                if($current_quiz && $current_quiz>0)
                                { 

                                    $study_materials = get_post_meta($product_id,'study_materials',true);  

                                    $study_materials_attach_id = get_post_meta($product_id,'study_materials_attach_id',true);
                                    $study_materials_attach_es_id = get_post_meta($product_id,'study_materials_attach_es_id',true);
                                    $study_materials_attach_id = ($language == "es") ? $study_materials_attach_es_id : $study_materials_attach_id;
                                    $study_materials_attach = (!empty($study_materials_attach_id)) ? wp_get_attachment_url($study_materials_attach_id) : "";

                                    $pdfLink = '';

                                    if (!empty($study_materials_attach)) {
                                        $pdfLink = '<a href="'.$study_materials_attach.'" target="_blank" class="view-pdf">'.$lang_label[$language]["view_pdf"].' <svg width="16" height="20" viewBox="0 0 16 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9 7H14.5L9 1.5V7ZM2 0H10L16 6V18C16 18.5304 15.7893 19.0391 15.4142 19.4142C15.0391 19.7893 14.5304 20 14 20H2C1.46957 20 0.960859 19.7893 0.585786 19.4142C0.210714 19.0391 0 18.5304 0 18V2C0 1.46957 0.210714 0.960859 0.585786 0.585786C0.960859 0.210714 1.46957 0 2 0ZM6.93 10.44C7.34 11.34 7.86 12.08 8.46 12.59L8.87 12.91C8 13.07 6.8 13.35 5.53 13.84L5.42 13.88L5.92 12.84C6.37 11.97 6.7 11.18 6.93 10.44ZM13.41 14.25C13.59 14.07 13.68 13.84 13.69 13.59C13.72 13.39 13.67 13.2 13.57 13.04C13.28 12.57 12.53 12.35 11.29 12.35L10 12.42L9.13 11.84C8.5 11.32 7.93 10.41 7.53 9.28L7.57 9.14C7.9 7.81 8.21 6.2 7.55 5.54C7.46927 5.46161 7.37378 5.40003 7.26907 5.35883C7.16435 5.31763 7.0525 5.29764 6.94 5.3H6.7C6.33 5.3 6 5.69 5.91 6.07C5.54 7.4 5.76 8.13 6.13 9.34V9.35C5.88 10.23 5.56 11.25 5.05 12.28L4.09 14.08L3.2 14.57C2 15.32 1.43 16.16 1.32 16.69C1.28 16.88 1.3 17.05 1.37 17.23L1.4 17.28L1.88 17.59L2.32 17.7C3.13 17.7 4.05 16.75 5.29 14.63L5.47 14.56C6.5 14.23 7.78 14 9.5 13.81C10.53 14.32 11.74 14.55 12.5 14.55C12.94 14.55 13.24 14.44 13.41 14.25ZM13 13.54L13.09 13.65C13.08 13.75 13.05 13.76 13 13.78H12.96L12.77 13.8C12.31 13.8 11.6 13.61 10.87 13.29C10.96 13.19 11 13.19 11.1 13.19C12.5 13.19 12.9 13.44 13 13.54ZM3.83 15C3.18 16.19 2.59 16.85 2.14 17C2.19 16.62 2.64 15.96 3.35 15.31L3.83 15ZM6.85 8.09C6.62 7.19 6.61 6.46 6.78 6.04L6.85 5.92L7 5.97C7.17 6.21 7.19 6.53 7.09 7.07L7.06 7.23L6.9 8.05L6.85 8.09Z" fill="#EF5350"/></svg> </a>';
                                    }

                                ?>

                                    <div class="quiz" id="quiz-2" style="display:none;">

                                        <?php if($study_materials && is_array($study_materials)){

                                            echo '<div class="disclaim-info-wrapper">';
                                                echo '<div class="disclaim-info-head">
                                                    <h3>'.$lang_label[$language]["download_material_heading"].'</h3>
                                                    '.$pdfLink.'
                                                </div>';
												echo '<div class="disclaim-info-body">';
                                                foreach($study_materials as $study_material){
                                                ?>
                                                <div class="disclaim-info">
                                                    <p><?php echo $study_material['material_title']; ?></p>
                                                    <a href="<?php echo $study_material['material_url']; ?>" target="_blank" ><?php echo $lang_label[$language]["click_here_btn"];?></a>
                                                </div>
                                                <?php 
                                                }
												echo '</div>';
                                            echo '</div>';
                                        } ?>
                                    </div>
                                <?php
                                }

                                $i = 2;

                                $result = json_decode($quizResult->result);
                                
                                $quiz_number = 1;

                                $question_total = "";

                                $question_number = 1;

                                $quiz_id = "";

                                $step = "introduction";

                                if(sizeof($quizzes)>0) $quiz_number = 0;
                                
                                foreach ($quizzes as $key => $quizz) 
                                { 

                                    $i++;

                                    $quiz_number++;

                                    $quiz_id = $quizz->id;

                                    $step = "quiz";

                                    $question_number = 1;

                                    $quizz->description = str_replace("\'","'",stripslashes($quizz->description));

                                    $quizz->description = str_replace('\"','"',$quizz->description);
                                    $module_no = $key+1;
                                ?>

                                    <div class="quiz" style="display:none;" id="quiz-<?php echo $i; ?>">
                                        <div class="quiz-intro">
                                            <h3><?php echo $lang_label[$language]["module"]." $module_no: ".$quizz->name; ?></h3>
                                            <?php echo $quizz->description; ?></div>
                                        </div>
                                    
                                        <?php

                                        if($quiz_number == $quizResult->current_quiz){
                                            $sql2 = "select * from $tableQuestions where quiz_id = $quizz->id limit 0,".$quizResult->current_question;
                                        }
                                        else{
                                            $sql2 = "select * from $tableQuestions where quiz_id =".$quizz->id;
                                        }

                                        $questions = $wpdb->get_results($sql2);
                                        $question_row = $wpdb->get_row("select count(*) as total from $tableQuestions where quiz_id =".$quizz->id);
                                        $question_total = $question_row->total;



                                    foreach ($questions as $key2 => $question) {

                                        $i++;

                                        $step = "question";
                                        $question_number++;                                        
                                        $answers = json_decode(stripslashes($question->answers));
                                        $checkedAnswer = $result[$key][$key2];
                                        $disabled = !isset($checkedAnswer) ? "" : "disabled='disabled'";
                                        $question_no = $key2+1;
                                    ?>

                                        <div class="quiz" style="display:none;" id="quiz-<?php echo $i; ?>">
                                            <h3 class="qz-title"><?php echo "Module $module_no: ".$quizz->name; ?></h3>
											<div class="quiz_question_answer">
												<div id="question"><p><?php echo $lang_label[$language]["question_prefix"].$question_no.'. '.$question->question?></p></div>
												<ol class="answers" >
													<?php 
													$correctAnswer = "";
													$answersIndex = ["A","B","C","D","E","F"];

													foreach ($answers as $key3 => $answer) 
													{
														if($answer->isCorrect == 1){ 
															$correctAnswer = $answersIndex[$key3].". ".$answer->answer;
															$correctAnswerVal = $key3;
														}
														$label_class = "";
														if (isset($checkedAnswer) && $checkedAnswer == $key3) {
															if ($checkedAnswer != $correctAnswerVal) {
																$label_class = "incorrect-checked"; 
															}
															else{
																$label_class = "correct-answer";
															}
														}
														// if($answer->isCorrect == 1){ 
														//     $correctAnswer = $answersIndex[$key3].". ".$answer->answer;
														//     $correctAnswerVal = $key3;
														//     if(isset($checkedAnswer)){
														//         $label_class = "correct-answer";
														//     }
															
														// }

													?>
														<label class="<?php echo $label_class; ?>">
															<div class='custom-chekbox radio'>
																<input type='radio' name='answers<?php echo $question->id; ?>' class='answer' value='<?php echo $key3; ?>' <?php echo $disabled; ?> <?php if($key3==$checkedAnswer && isset($checkedAnswer)) echo 'checked';?> data-correct="<?php echo $answer->isCorrect; ?>">
																<span></span>
															</div>
															<span><?php echo $answersIndex[$key3].". ".wp_unslash($answer->answer); ?></span>
														</label>
													<?php 
													} 
													?>
												</ol>
											</div>

                                            <div class="explanation" >
                                                <div class="explanation_inner" <?php if(empty($checkedAnswer) || $checkedAnswer==$correctAnswerVal){ echo 'style="display:none"';}?>>
                                                    <h5><span><?php echo $lang_label[$language]["correct_answer"]?>: </span><?php echo stripslashes($correctAnswer); ?></h5>
                                                    <?php if(!empty($question->explanation)){

                                                        $question->explanation = stripslashes($question->explanation);
                                                    ?> 

                                                        <h5><span><?php echo $lang_label[$language]["response_correct_answer"]?>: </span><?php echo $question->explanation; ?></h5>

                                                <?php } ?>
                                                </div>   
                                            </div>
                                            
                                        </div>
                                    <?php   
                                    }
                                }
                                if(isset($quizResult) && $quizResult->current_step==1){
                                    

                                    $quizz->description = str_replace("\'","'",stripslashes($quizz->description));

                                    $i++;

                                    $step = "conclusion";

                                    echo '<div class="quiz" style="display:none;" id="quiz-'.$i.'">';
                                        echo '<div class="quiz-conclusion">';
                                            echo '<h3>'.$lang_label[$language]["conclusion"].'</h3>';
                                            echo ($language == "es") ? str_replace("\'","'",stripslashes($quizOptions->conclusion_spanish)) :  str_replace("\'","'",stripslashes($quizOptions->conclusion));

                                        ?>

                                            <div id="qz_disclaimer_btns" class="link-group link-group-<?php echo $language; ?>">
                                                <div id="disclaimer_link"><span><?php echo $lang_label[$language]["check_disclaimer"];?></span></div>
                                                <div class="popup-column disclaimer-column">
                                                    <div class="disclaimer-content-outer">
                                                        <div class="disclaimer-content">
                                                            <span id="close_disclaimer">
																<svg width="23" height="23" viewBox="0 0 23 23" fill="none" xmlns="http://www.w3.org/2000/svg">
																	<path d="M21.8413 3.65798L14.2651 11.2341L21.8413 18.8103C22.2432 19.2121 22.4689 19.7572 22.4689 20.3255C22.4689 20.8938 22.2432 21.4389 21.8413 21.8407C21.4394 22.2426 20.8944 22.4684 20.3261 22.4684C19.7577 22.4684 19.2127 22.2426 18.8108 21.8407L11.2347 14.2646L3.65854 21.8407C3.25668 22.2426 2.71164 22.4684 2.14331 22.4684C1.57499 22.4684 1.02995 22.2426 0.628085 21.8407C0.226221 21.4389 0.000457202 20.8938 0.000456928 20.3255C0.000457392 19.7572 0.226221 19.2121 0.628085 18.8103L8.20423 11.2341L0.628086 3.65799C0.226222 3.25612 0.000457813 2.71108 0.00045815 2.14276C0.000457803 1.57444 0.226223 1.02939 0.628086 0.627529C1.02995 0.225666 1.57499 -0.000100808 2.14332 -0.000100461C2.71164 -0.000100124 3.25668 0.225665 3.65854 0.627528L11.2347 8.20367L18.8108 0.627528C19.2127 0.225664 19.7577 -0.000101304 20.3261 -0.000101304C20.8944 -0.000101978 21.4394 0.225664 21.8413 0.627528C22.2432 1.02939 22.4689 1.57443 22.4689 2.14276C22.4689 2.71108 22.2432 3.25612 21.8413 3.65798Z" fill="white"/>
																</svg>
															</span>
                                                            <div class="disclaimer-title"><?php echo $qz_disclaimer_heading; ?></div>
                                                            <div class="popup-body disclaimer-body"><?php echo $qz_disclaimer;?></div>
                                                        </div>
                                                    </div>		
                                                </div>

                                                <?php if($confirm_reattempt !=1){?> 

                                                    <div id="reattempt_link"><span><?php echo $lang_label[$language]["reattempt"];?></span></div> 
                                                    <div class="popup-column reattempt-column">
                                                        <div class="reattempt-content-outer">
                                                            <div class="reattempt-content">
                                                                <span id="close_reattempt">
																	<svg width="23" height="23" viewBox="0 0 23 23" fill="none" xmlns="http://www.w3.org/2000/svg">
																		<path d="M21.8413 3.65798L14.2651 11.2341L21.8413 18.8103C22.2432 19.2121 22.4689 19.7572 22.4689 20.3255C22.4689 20.8938 22.2432 21.4389 21.8413 21.8407C21.4394 22.2426 20.8944 22.4684 20.3261 22.4684C19.7577 22.4684 19.2127 22.2426 18.8108 21.8407L11.2347 14.2646L3.65854 21.8407C3.25668 22.2426 2.71164 22.4684 2.14331 22.4684C1.57499 22.4684 1.02995 22.2426 0.628085 21.8407C0.226221 21.4389 0.000457202 20.8938 0.000456928 20.3255C0.000457392 19.7572 0.226221 19.2121 0.628085 18.8103L8.20423 11.2341L0.628086 3.65799C0.226222 3.25612 0.000457813 2.71108 0.00045815 2.14276C0.000457803 1.57444 0.226223 1.02939 0.628086 0.627529C1.02995 0.225666 1.57499 -0.000100808 2.14332 -0.000100461C2.71164 -0.000100124 3.25668 0.225665 3.65854 0.627528L11.2347 8.20367L18.8108 0.627528C19.2127 0.225664 19.7577 -0.000101304 20.3261 -0.000101304C20.8944 -0.000101978 21.4394 0.225664 21.8413 0.627528C22.2432 1.02939 22.4689 1.57443 22.4689 2.14276C22.4689 2.71108 22.2432 3.25612 21.8413 3.65798Z" fill="white"/>
																	</svg>
																</span>
                                                                <div class="reattempt-title"><?php echo $qz_reattempt_heading; ?></div>
                                                                <div class="popup-body reattempt-body"><?php echo $qz_reattempt; ?></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="qz_result_text"><?php echo $lang_label[$language]["final_result_text"];?></div>
                                                <?php } ?>
                                                
                                            </div>
                                    <?php
                                        echo '</div>';  
                                    echo '</div>';
                                    ?>

                                    <form method="post" id="next_quiz" action="<?php echo site_url('?rest_route=/certificate/get'); ?>" class="holder_name_form">

                                        <input type="hidden" id="quiz_total" value="<?php echo $quiz_total; ?>">
                                        <input type="hidden" id="question_total" value="<?php echo $question_total; ?>">
                                        <input type="hidden" id="quiz_number" value="<?php echo $quiz_number; ?>">
                                        <input type="hidden" id="question_number" value="<?php echo $question_number; ?>">
                                        <input type="hidden" id="product_id" value="<?php echo $product_id; ?>">
                                        <input type="hidden" id="varition_id" value="<?php echo $product_variation_id; ?>">
                                        <input type="hidden" id="quiz_id" value="<?php echo $quiz_id;?>">
                                        <input type="hidden" id="id" value="<?php echo $id;?>">
                                        <input type="hidden" id="step" value="<?php echo $step; ?>">
                                        <input type="hidden" name="order" value="<?php echo $order_id; ?>">
                                        <input type="hidden" name="is_demo_user" value="<?php echo $is_demo_user; ?>">

                                        <label id="certificate-holder-label"><?php echo $lang_label[$language]["enter_certificate_name"]?></label>
                                        <input type="text" name="certificate_holder" value="<?php if($is_demo_user){ echo $lang_label[$language]["demo_user"]; }?>" <?php if($is_demo_user){ echo "readonly"; } ?> placeholder="<?php echo $lang_label[$language]["certificate_holder"];?>" required >

                                       
                                        <button id="conclusion"  disabled><?php echo $lang_label[$language]['submit_btn']?></button>
                                        <div class="form-control disclaimer-check" style="display:none;">
                                            <input type="checkbox" id="disclaimer-check" name="disclaimer-check">
                                            <label for="disclaimer-check"><?php echo str_replace("%hours%",$attributes['attribute_pa_hours'],$lang_label[$language]["confirmation_course_completed"]); ?></label>
                                        </div>
                                    </form>

                                    <form method="post" id="after_quiz">
                                        <input type="hidden" name="order" value="<?php echo $order_id; ?>">
                                    </form>

                                    <?php
                                }
                                else
                                {
                                    $complted_quiz = ($question_number > $question_total) ? $quiz_number : $quiz_number-1;
                                    $progress = round(($complted_quiz/$quiz_total)*100);
                                    $search = ["%complted%","%total%"];
                                    $replace = [$complted_quiz,$quiz_total];
                                ?>
                                    
                                    <form method="post" id="next_quiz" action="<?php echo site_url('?rest_route=/certificate/get'); ?>" class="holder_name_form" style="display:none;">
                                        <input type="hidden" id="quiz_total" value="<?php echo $quiz_total; ?>">
                                        <input type="hidden" id="question_total" value="<?php echo $question_total; ?>">
                                        <input type="hidden" id="quiz_number" value="<?php echo $quiz_number; ?>">
                                        <input type="hidden" id="question_number" value="<?php echo $question_number; ?>">
                                        <input type="hidden" id="product_id" value="<?php echo $product_id; ?>">
                                        <input type="hidden" id="varition_id" value="<?php echo $product_variation_id; ?>">
                                        <input type="hidden" id="quiz_id" value="<?php echo $quiz_id;?>">
                                        <input type="hidden" id="id" value="<?php echo $id;?>">
                                        <input type="hidden" id="step" value="<?php echo $step; ?>">
                                        <input type="hidden" name="order" value="<?php echo $order_id; ?>">
                                        <input type="hidden" name="is_demo_user" value="<?php echo $is_demo_user; ?>">

                                        <label id="certificate-holder-label"><?php echo $lang_label[$language]["enter_certificate_name"]?></label>
                                        <input type="text" name="certificate_holder" value="<?php if($is_demo_user){ echo "Demo User"; }?>" <?php if($is_demo_user){ echo "readonly"; } ?> placeholder="<?php echo $lang_label[$language]["certificate_holder"];?>" required style="display: none;">
                                        <!---New Update Start--->
                                        
                                        <!---New Update End--->
                                        <button id="conclusion" style="display: none;" disabled><?php echo $lang_label[$language]["submit_btn"];?></button>
                                        <div class="form-control disclaimer-check" style="display:none;">
                                            <input type="checkbox" id="disclaimer-check" name="disclaimer-check">
                                            <label for="disclaimer-check"><?php echo str_replace("%hours%",$attributes['attribute_pa_hours'],$lang_label[$language]["confirmation_course_completed"]); ?></label>
                                        </div>
                                    </form>

                                    <form method="post" id="after_quiz">
                                        <input type="hidden" name="order" value="<?php echo $order_id; ?>">
                                    </form>
                                    <div class="quiz_footer">
										<div class="quiz_footer_content">
											<div class="progress-card <?php if(!in_array($step,["question","quiz"])) echo "progress-card-hidden"; ?>">
												<div class="progress-circle" style="--value: <?php echo $progress;?>;">
													<span><?php echo "$progress%";?></span>
												</div>
												<div class="progress-text">
													<h4><?php echo $lang_label[$language]["progress_text_1"];?></h4>
													<p><?php echo str_replace($search,$replace,$lang_label[$language]["progress_text_2"]);?></p>
												</div>

											</div>
											<div class="quiz_footer_btns">
												<button id="back" style="display: none;">
													<img src="<?php echo QFC_PLUGIN_URL .'/images/arrow-left.svg'; ?>" class="img-fluid">
													<?php echo $lang_label[$language]["prev_btn"];?>
												</button>
												<button id="next" style="display: none;">
													<?php echo $lang_label[$language]["next_btn"];?>
													<img src="<?php echo QFC_PLUGIN_URL .'/images/arrow-right.svg'; ?>" class="img-fluid">
												</button>
											</div>
										</div>
									</div>
                                <?php } ?>
                            </div>
        				</div>
        			</div>
        		</div>
        	</div>
        </div>

        <div id="conclusion_content" style="display: none;">
            <?php echo '<h3>'.$lang_label[$language]["conclusion"].'</h3>'; ?>
            <?php echo ($language == "es") ? str_replace("\'","'",stripslashes($quizOptions->conclusion_spanish)) :  str_replace("\'","'",stripslashes($quizOptions->conclusion)); ?>
        </div>

        <!---New Update Start--->
        <div id="qz_disclaimer" style="display: none;">
            <div id="qz_disclaimer_btns" class="link-group link-group-<?php echo $language; ?>">
                <div id="disclaimer_link"><span><?php echo $lang_label[$language]["check_disclaimer"];?></span></div>
                <div class="popup-column disclaimer-column">
                    <div class="disclaimer-content-outer">
                        
                        <div class="disclaimer-content">
                            <span id="close_disclaimer">
                                <svg width="23" height="23" viewBox="0 0 23 23" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M21.8413 3.65798L14.2651 11.2341L21.8413 18.8103C22.2432 19.2121 22.4689 19.7572 22.4689 20.3255C22.4689 20.8938 22.2432 21.4389 21.8413 21.8407C21.4394 22.2426 20.8944 22.4684 20.3261 22.4684C19.7577 22.4684 19.2127 22.2426 18.8108 21.8407L11.2347 14.2646L3.65854 21.8407C3.25668 22.2426 2.71164 22.4684 2.14331 22.4684C1.57499 22.4684 1.02995 22.2426 0.628085 21.8407C0.226221 21.4389 0.000457202 20.8938 0.000456928 20.3255C0.000457392 19.7572 0.226221 19.2121 0.628085 18.8103L8.20423 11.2341L0.628086 3.65799C0.226222 3.25612 0.000457813 2.71108 0.00045815 2.14276C0.000457803 1.57444 0.226223 1.02939 0.628086 0.627529C1.02995 0.225666 1.57499 -0.000100808 2.14332 -0.000100461C2.71164 -0.000100124 3.25668 0.225665 3.65854 0.627528L11.2347 8.20367L18.8108 0.627528C19.2127 0.225664 19.7577 -0.000101304 20.3261 -0.000101304C20.8944 -0.000101978 21.4394 0.225664 21.8413 0.627528C22.2432 1.02939 22.4689 1.57443 22.4689 2.14276C22.4689 2.71108 22.2432 3.25612 21.8413 3.65798Z" fill="white"></path>
                                </svg>
                            </span>
                            <div class="disclaimer-title"><?php echo $qz_disclaimer_heading; ?></div>
                            <div class="popup-body  disclaimer-body"><?php echo $qz_disclaimer;?></div>
                        </div>
                    </div>
                </div>

                <?php if($confirm_reattempt !=1){?>    
                    <div id="reattempt_link"><span><?php echo $lang_label[$language]["reattempt"];?></span></div>                   
                    <div class="popup-column reattempt-column">
                        <div class="reattempt-content-outer">
                            
                            <div class="reattempt-content">
                                <span id="close_reattempt">
                                    <svg width="23" height="23" viewBox="0 0 23 23" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M21.8413 3.65798L14.2651 11.2341L21.8413 18.8103C22.2432 19.2121 22.4689 19.7572 22.4689 20.3255C22.4689 20.8938 22.2432 21.4389 21.8413 21.8407C21.4394 22.2426 20.8944 22.4684 20.3261 22.4684C19.7577 22.4684 19.2127 22.2426 18.8108 21.8407L11.2347 14.2646L3.65854 21.8407C3.25668 22.2426 2.71164 22.4684 2.14331 22.4684C1.57499 22.4684 1.02995 22.2426 0.628085 21.8407C0.226221 21.4389 0.000457202 20.8938 0.000456928 20.3255C0.000457392 19.7572 0.226221 19.2121 0.628085 18.8103L8.20423 11.2341L0.628086 3.65799C0.226222 3.25612 0.000457813 2.71108 0.00045815 2.14276C0.000457803 1.57444 0.226223 1.02939 0.628086 0.627529C1.02995 0.225666 1.57499 -0.000100808 2.14332 -0.000100461C2.71164 -0.000100124 3.25668 0.225665 3.65854 0.627528L11.2347 8.20367L18.8108 0.627528C19.2127 0.225664 19.7577 -0.000101304 20.3261 -0.000101304C20.8944 -0.000101978 21.4394 0.225664 21.8413 0.627528C22.2432 1.02939 22.4689 1.57443 22.4689 2.14276C22.4689 2.71108 22.2432 3.25612 21.8413 3.65798Z" fill="white"></path>
                                    </svg>
                                </span>
                                <div class="reattempt-title"><?php echo $qz_reattempt_heading; ?></div>
								<div class="popup-body reattempt-body"><?php echo $qz_reattempt; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="qz_result_text"><?php echo $lang_label[$language]["final_result_text"];?></div>
                <?php } ?>
                
            </div>
            
        </div> 
	</div>

    <!---New Update End--->
<?php  
    }   
} 
else{
    $order_page_url = wc_get_endpoint_url( 'orders', '', wc_get_page_permalink( 'myaccount' ) );
    wp_safe_redirect($order_page_url);
    exit;
}
?>