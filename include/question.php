<?php
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;



if(!isset($_REQUEST['quiz_id']) || empty($_REQUEST['quiz_id'])){

    wp_safe_redirect(admin_url('admin.php?page=qfc-quiz'));

    exit;

}

$quiz_id = $_REQUEST['quiz_id'];

$sql = "select count(*) from $tableQuiz where id=".$quiz_id;

$num = $wpdb->get_var($sql);

if($num==0){

    wp_safe_redirect(admin_url('admin.php?page=qfc-quiz'));

    exit;

}

if(isset($_POST['submit']))

{

    $error = false;

    $question = $wpdb->escape(trim($_POST['question']));

    $response_correct_answer = $wpdb->escape(trim($_POST['response_correct_answer']));

    $response_incorrect_answer = $wpdb->escape(trim($_POST['response_incorrect_answer']));

    $explanation = $wpdb->escape(trim($_POST['explanation']));

    if(empty($question)){

        $errorMsg[] = "Please Enter Question";

        $error = true;

    }

    foreach ($_POST['answers'] as $key => $answer) {

        if(empty($answer)){ 

            $errorMsg[] = "Please Enter Answer ".($key+1); 

            $error = true;

        }

    }
    if(!isset($_POST['isCorrect'])){
        $errorMsg[] = "Please Checked Correct Answer"; 
        $error = true;
    }
    if(!$error){
        $quiz_id = $_POST['quiz_id'];
        $answers = [];
        $countCorrectAns = 0;
        foreach ($_POST['answers'] as $key => $answer) {
            $isCorrect = 0;
            if(isset($_POST['isCorrectHidden'][$key]) && $_POST['isCorrectHidden'][$key]==1){ 
                $isCorrect = 1;
                $countCorrectAns++;
            }
            array_push($answers,array("answer" =>$answer ,"isCorrect"=>$isCorrect ));
        }
        $answers = addslashes(json_encode($answers));
        $data = array(
            "question" => $question,'answers'=>$answers , 'countCorrectAns' => $countCorrectAns , 'quiz_id'=> $quiz_id,'response_correct_answer'=>$response_correct_answer,'response_incorrect_answer'=>$response_incorrect_answer,'explanation'=>$explanation
        );

        if($_GET['action'] && $_GET['action']=='edit'){

            $wpdb->update($tableQuestions,$data,array('id'=>$_POST['id']));

        }

        else{

            $wpdb->insert($tableQuestions,$data);

        }

        //echo $wpdb->last_query;
        session_start();
        $_SESSION['success'] = 'Question Saved Successfully'; 
        wp_safe_redirect(admin_url('admin.php?page=qfc-questions&quiz_id='.$quiz_id));
        exit;
    }
}

else if(isset($_GET['action']) && $_GET['action']=='edit'){
    $id = $_GET['id'];
    $sql = "select * from $tableQuestions where id=".$id;
    $row = $wpdb->get_row($sql);

    $row->answers = json_decode(stripslashes($row->answers));

    //$row->answers = $answersJson;
}
?>
<div class="wrap">
	<h1 class="wp-heading-inline">
        <?php 
        if(isset($row->id)){  echo 'Edit Question';  }
        else{ echo 'Add New Question';  }
        ?>
    </h1>
    <?php if(isset($error)) {
        echo '<h5 class="error">';
            foreach($errorMsg as $message) echo '<div>'.$message.'</div>';
        echo '</h5>';
    } ?>

    <form  method="post" class="question-form">
        <table width="100%">
            <tbody>
                <tr>
                    <td colspan="2"><b>Question</b></td>
                </tr>
                <tr>
                    <td colspan="2">
                        <input type="text" 

                        value="<?php 

                            if ( isset( $row->question ) && ! empty( $row->question ) ) { 

                                echo esc_attr( stripslashes( $row->question ) ); 

                            } elseif ( isset( $_POST['question'] ) ) { 

                                echo esc_attr( wp_unslash( $_POST['question'] ) ); 

                            } 

                        ?>" 
                        name="question" style="width: 100%;">
                    </td>
                </tr>
                <tr>
                    <td><b>Answers</b></td>
                </tr>
                <?php
                if(isset($row->answers))
                {
                    foreach ($row->answers as $answer) 
                    { 
                        ?>
                            <tr class="answers">
                                <td><input type="text" name="answers[]" style="width: 100%;" value="<?php echo esc_attr(wp_unslash($answer->answer));?>"></td>
                                <td>
                                    <input type="checkbox" name="isCorrect[]" <?php if($answer->isCorrect && $answer->isCorrect==1) echo "Checked"; ?>>
                                    <input type="hidden" name="isCorrectHidden[]" value="<?php if($answer->isCorrect){ echo $answer->isCorrect;}else{ echo 0;} ?>"> Correct
                                </td>
                            </tr>
                        <?php
                    }
                }
                else if(isset($_POST['answers'])){

                    foreach ($_POST['answers'] as $key=>$answer)
                    {
                        ?> 
                            <tr class="answers">
                                <td><input type="text" name="answers[]" style="width: 100%;" placeholder="Answer 1" value="<?php echo $answer;?>"></td>
                                <td>
                                    <input type="checkbox" name="isCorrect[]" <?php if($_POST['isCorrect'][$key]) echo "Checked";?>> 
                                    <input type="hidden" name="isCorrectHidden[]" value="<?php if($_POST['isCorrect'][$key]){ echo $_POST['isCorrect'][$key];}else{ echo 0;} ?>"> Correct
                                </td>
                            </tr>
                        <?php 
                    }
                }
                else{
                ?>
                    <tr class="answers">
                        <td><input type="text" name="answers[]" style="width: 100%;" placeholder="" value=""></td>
                        <td><input type="checkbox" name="isCorrect[]">  <input type="hidden" name="isCorrectHidden[]" value="0">Correct</td>
                    </tr>
                    <tr class="answers">
                        <td><input type="text" name="answers[]" style="width: 100%;" placeholder=""></td>
                        <td><input type="checkbox" name="isCorrect[]"> <input type="hidden" name="isCorrectHidden[]" value="0">Correct</td>
                    </tr>
                    <tr class="answers">
                        <td><input type="text" name="answers[]" style="width: 100%;" placeholder=""></td>
                        <td><input type="checkbox" name="isCorrect[]"> <input type="hidden" name="isCorrectHidden[]" value="0">Correct</td>
                    </tr>
                    <tr class="answers">
                        <td><input type="text" name="answers[]" style="width: 100%;" placeholder=""></td>
                        <td><input type="checkbox" name="isCorrect[]"> <input type="hidden" name="isCorrectHidden[]" value="0">Correct</td>
                    </tr>
                <?php 
                }  
                ?>
                <tr>
                    <td>
                        <button class="add_answer button button-primary" type="button">+ Answer</button> 
                        <button class="remove_answer button button-primary" type="button">- Answer</button>
                    </td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="2"><b>Explanation to Correct Answer</b></td>
                </tr>
                <tr>
                    <td colspan="2">
                        <textarea name="explanation" style="width: 100%; height: 100px;"><?php if ( isset( $row->explanation ) && ! empty( $row->explanation ) ) { echo esc_textarea( stripslashes( $row->explanation ) );} elseif ( isset( $_POST['explanation'] ) ) { echo esc_textarea( wp_unslash( $_POST['explanation'] ) );}
                        ?></textarea>	
                    </td> 
                </tr>
                <tr style="display: none;">
                    <td colspan="2">
                        <textarea name="response_correct_answer" style="width: 100%;height: 100px;"><?php if($row->response_correct_answer){ echo $row->response_correct_answer;}else if(isset($_POST['response_correct_answer'])){ echo $_POST['response_correct_answer']; } ?></textarea>   
                    </td> 
                </tr>
                <tr style="display: none;">
                    <td colspan="2">
                        <textarea name="response_incorrect_answer" style="width: 100%;height: 100px;"><?php if($row->response_incorrect_answer){ echo $row->response_incorrect_answer;}else if(isset($_POST['response_incorrect_answer'])){ echo $_POST['response_incorrect_answer']; } ?></textarea>   
                    </td> 
                </tr>
                <tr>
                    <?php
                    if(isset($row->id) || isset($_POST['id'])){
                        if(isset($_POST['id'])) $row->id = $_POST['id'];
                        echo '<input type="hidden" value="'.$row->id.'" name="id">';
                    } 
                    ?>
                    <input type="hidden" value="<?php echo $_GET['quiz_id']?>" name="quiz_id">
                    <td><input type="submit" value="<?php if(isset($row->id) || isset($_POST['id'])){ echo 'Save';} else{ echo 'Save';}?>" name="submit" class="button button-primary button-large"></td>
                </tr>
            </tbody>
        </table>
    </form>
</div>



<script>

jQuery( document ).ready(function() {

    jQuery(".add_answer").click(function(){

        var answers = jQuery(".answers").length;

        if(answers<5){

            jQuery(".answers:last" ).after(`<tr class="answers">

                            <td><input type="text" name="answers[]" style="width: 100%;" placeholder="" ></td>

                            <td><input type="checkbox" name="isCorrect[]"> <input type="hidden" name="isCorrectHidden[]" value="0">Correct</td>

                        </tr>`);

        }

        if(jQuery(".answers").length==5) jQuery(this).addClass('disabled');

        if(jQuery(".answers").length>2) jQuery(".remove_answer").removeClass('disabled');

    })

    jQuery(".remove_answer").click(function(){
        var answers = jQuery(".answers").length;
        if(answers>2){
            jQuery(".answers:last" ).remove();
        }
        if(jQuery(".answers").length==2) jQuery(this).addClass('disabled');
        if(jQuery(".answers").length<5) jQuery(".add_answer").removeClass('disabled');
    });
    jQuery( "body" ).on( "click", "input[name='isCorrect[]']", function() {
        if(jQuery(this).is(":checked")){
            jQuery(this).next().val(1);
        }
        else{
            jQuery(this).next().val(0);
        }
    });
    if(jQuery(".answers").length==5) jQuery(".add_answer").addClass('disabled');
    else if(jQuery(".answers").length==2) jQuery(".remove_answer").addClass('disabled');
});
</script>