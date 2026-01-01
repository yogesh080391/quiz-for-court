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

session_start();
if(isset($_GET['action']) && $_GET['action']=='delete')
{
	$id = $_GET['id'];
    $sql = "delete from $tableQuestions where id=".$id;
    $wpdb->query($sql);
    $_SESSION['success'] = 'Question Deleted Successfully'; 
    wp_safe_redirect(admin_url('admin.php?page=qfc-quiz'));
    exit;
}

if(isset($_POST['delete_all']) && isset($_POST['question_id'])){
	$question_ids = implode(',', $_POST['question_id']);
	$sql = "delete from $tableQuestions where id IN($question_ids)";
    $wpdb->query($sql);
    $_SESSION['success'] = 'Questions Deleted Successfully'; 
    wp_safe_redirect(admin_url('admin.php?page=qfc-quiz'));
    exit;
}

$sql = $wpdb->prepare("
		SELECT q.*, quiz.name AS quiz FROM {$tableQuestions} q
		JOIN {$tableQuiz} quiz ON q.quiz_id = quiz.id
		WHERE q.quiz_id = %d ORDER BY q.id DESC", 
	$quiz_id);

$questions = $wpdb->get_results($sql);
?>
<div class="wrap">
    <h1 class="wp-heading-inline">Questions</h1>
	<a href="<?php echo admin_url("admin.php?page=qfc-addquestion&quiz_id={$quiz_id}")?>" class="button add_btn">Add Question</a>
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
	                    <th class="manage-column">Question</th>
	                    <th class="manage-column">Quiz</th>
	                    <th class="manage-column action-column" >Action</th>
	                </tr>
	            </thead>
	            <tbody>
	                <?php
	                if(sizeof($questions)>0){
	                    foreach($questions as $key=>$row){?>
	                        <tr>
	                            <td><input type="checkbox" value="<?php echo $row->id; ?>" name="question_id[]"></td>
	                            <td><?php echo stripslashes($row->question); ?></td>
	                            <td><?php echo $row->quiz ?></td>
	                            <td>
									<div class="action-icons">
	                                	<a href="<?php echo admin_url('admin.php?page=qfc-addquestion&id='.$row->id.'&action=edit&quiz_id='.$quiz_id);?>" class="edit-icon"></a>
	                                	<a href="<?php echo admin_url('admin.php?page=qfc-questions&id='.$row->id.'&action=delete&quiz_id='.$quiz_id);?>" class="delete-icon"></a>
									</div>
	                            </td>
	                        </tr>
	                <?php 
	                    }
	                }
	                else{
	                    echo '<tr><td colspan="4">No Questions Found</td></tr>';
	                }
	                ?>
	            </tbody>
	        </table>
	        <?php
	        if(sizeof($questions)>0){
	            echo '<input type="submit" name="delete_all" value="Delete Selected" class="button button-primary button-large delete-all" >';
	        }
	        ?>    
    </form>
</div>

<script>
    var checkbox  = document.getElementById('check_all');
    checkbox .addEventListener("change", function(event){
        questions = document.getElementsByName('question_id[]');
        if (event.currentTarget.checked) {
            for (var i =0;i< questions.length; i++) {
                questions[i].checked = true
            }
        } 
        else {
            for (var i =0;i< questions.length; i++) {
                questions[i].checked = false
            }
        }
    });
</script>