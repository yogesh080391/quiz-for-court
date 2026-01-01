<?php 

if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;



session_start();



if(isset($_GET['action']) && $_GET['action']=='delete')

{

    $id = intval($_GET['id']);

    $product_id = intval($_GET['product_id']);



    $wpdb->delete($tableQuiz, ['id' => $id], ['%d']);

    $wpdb->delete($tableQuestions, ['quiz_id' => $id], ['%d']);

    $_SESSION['success'] = 'Quiz Deleted Successfully'; 

    wp_safe_redirect(admin_url('admin.php?page=qfc-quiz&product_id='.$product_id));

    exit;

}

else if(isset($_GET['action']) && $_GET['action']=='copy'){



    $id = intval($_GET['id']);

    $product_id = intval($_GET['product_id']);



    $sql = $wpdb->prepare("SELECT * FROM $tableQuiz WHERE id = %d", $id);

    $quiz = $wpdb->get_row($sql);



    $sql = $wpdb->prepare("SELECT * FROM $tableQuestions WHERE quiz_id = %d", $id);

    $questions = $wpdb->get_results($sql);



    $QuizData = array('name'=>$quiz->name,'product_id'=>$quiz->product_id,'description'=>$quiz->description); 

    $wpdb->insert($tableQuiz,$QuizData);

    $quiz_id = $wpdb->insert_id;



    foreach($questions as $value){

        $data = array(

            "question" => $value->question,

            'answers'=>$value->answers , 

            'countCorrectAns' => $value->countCorrectAns , 

            'quiz_id'=> $quiz_id,

            'response_correct_answer'=>$value->response_correct_answer,

            'response_incorrect_answer'=>$value->response_incorrect_answer,

            'explanation'=>$value->explanation

        );

        $wpdb->insert($tableQuestions,$data);

    }

    $_SESSION['success'] = 'Quiz Copied Successfully'; 

    wp_safe_redirect(admin_url('admin.php?page=qfc-quiz&product_id='.$product_id));

    exit;

}

if(isset($_POST['delete_all']) && isset($_POST['quiz_id'])){

    $quiz_ids = implode(',', $_POST['quiz_id']);

    $product_id = $_GET['product_id'];

    $sql = "delete from $tableQuiz where id IN($quiz_ids)";

    $wpdb->query($sql);



    $sql = "delete from $tableQuestions where quiz_id IN($quiz_ids)";

    $wpdb->query($sql);

    $_SESSION['success'] = 'Quiz Deleted Successfully'; 

    wp_safe_redirect(admin_url('admin.php?page=qfc-quiz&product_id='.$product_id));

    exit;

}

if(isset($_GET['product_id']) && isset($_GET['variation_id'])){

    $product_id = intval($_GET['product_id']);

    $variation_id = intval($_GET['variation_id']);

    $sql = $wpdb->prepare(

        "SELECT * FROM $tableQuiz WHERE product_id = %d and variation_id = %d  ORDER BY id ASC", 

        $product_id,

        $variation_id

    );

}

else if(isset($_GET['product_id'])){

    $product_id = intval($_GET['product_id']);

    $sql = $wpdb->prepare(

        "SELECT * FROM $tableQuiz WHERE product_id = %d ORDER BY id ASC", 

        $product_id

    );

    $product_variations = true;

}

else{

    $sql = "select * from $tableQuiz order by id ASC";

}



if($product_variations)

{

    $product = wc_get_product($product_id);

    if ($product && $product->is_type('variable')) {

        $variation_ids = $product->get_children();

        ?>

        <div class="wrap">

            <h1 class="wp-heading-inline">Quiz</h1> 

            <a href="<?php echo admin_url("admin.php?page=qfc-addquiz")?>" class="button add_btn">Add Quiz Section</a>

            <table class="wp-list-table widefat striped table-view-list questions-list" style="width:auto">

                <thead>

                    <tr>

                        <th class="manage-column">Course</th>

                        <th class="manage-column">Quiz Sections</td>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach($variation_ids as $variation_id){

                        $variation = get_post($variation_id); 

                    ?>

                        <tr>

                            <td class="manage-column"><?php echo $variation ->post_title;?></td>

                            <td class="manage-column">

                                <a href="<?php echo admin_url('admin.php?page=qfc-quiz&product_id='.$product_id.'&variation_id='.$variation_id);?>" class="button">Quiz Sections</a>

                            </td>

                        </tr>



                    <?php } ?>

                </tbody>

            </table>

        </div>

        <?php

        

        

    }

}

else if(!$product_variations){

    $results = $wpdb->get_results($sql);
    

?>

    <div class="wrap">

        <h1 class="wp-heading-inline">Quiz</h1> 

        <a href="<?php echo admin_url("admin.php?page=qfc-addquiz")?>" class="button add_btn">Add Quiz Section</a>

        <?php

        if(isset($_SESSION['success']))

        {

            echo '<h5 class="success">'.$_SESSION['success'].'</h5>';

            unset($_SESSION['success']);

        }

        ?>

        <form method="post">

            <table class="wp-list-table widefat striped table-view-list questions-list">

                <thead>

                    <tr>
                        <th class="manage-column manage-column-checkbox"><input type="checkbox" id="check_all"></th>
                        <th class="manage-column">Quiz Name</th>
                        <th class="manage-column">Course</th>
                        <th class="manage-column">Language</th>
                        <th class="manage-column">Add Question</th>
                        <th class="manage-column">View Questions</th>
                        <th class="manage-column action-column" >Action</th>
                    </tr>

                </thead>

                <tbody>

                    <?php

                    foreach($results as $result)

                    {

                        $variation = get_post($result->variation_id);

                        $result->name = stripslashes($result->name);

                    ?>

                        <tr>
                            <td class="check-column"><input type="checkbox" value="<?php echo $result->id; ?>" name="quiz_id[]"></td>
                            <td class="manage-column"><?php echo $result->name;?></td>
                            <td class="manage-column"><?php echo $variation->post_title; ?></td>
                            <td><?php echo ($result->language == "es") ? "Spanish" : "English";?>
                            <td class="manage-column">

                                <a href="<?php echo admin_url('admin.php?page=qfc-addquestion&quiz_id='.$result->id);?>" class="button">Add Question</a>

                            </td>

                            <td class="manage-column">

                                <a href="<?php echo admin_url('admin.php?page=qfc-questions&quiz_id='.$result->id);?>" class="button">View Questions</a>

                            </td>

                            <td>

                                <div class="action-icons">

                                    <a href="<?php echo admin_url('admin.php?page=qfc-quiz&id='.$result->id.'&action=copy&product_id='.$result->product_id);?>" class="copy-icon"></a>

                                    <a href="<?php echo admin_url('admin.php?page=qfc-addquiz&id='.$result->id.'&action=edit');?>" class="edit-icon"></a>

                                    <a href="<?php echo admin_url('admin.php?page=qfc-quiz&id='.$result->id.'&action=delete&product_id='.$result->product_id);?>" class="delete-icon"></a>

                                </div>

                            </td>

                        </tr>

                    <?php

                    }

                    ?>

                </tbody>

            </table>

            <?php 

            if(sizeof($results)>0){

                echo '<input type="submit" name="delete_all" value="Delete Selected" class="button button-primary button-large delete-all" >';

            }

            ?>

        </form>

    </div>

    <script>

        jQuery(`#check_all`).on('change', function() {

            jQuery(`input[name="quiz_id[]"]`).prop('checked', this.checked);

        });

    </script>

<?php } ?>