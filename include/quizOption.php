<?php 

if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;

// Start session if not already started

if ( ! session_id() ) {

    session_start();

}



if(isset($_POST['submit'])){



	$product_id = $wpdb->escape(trim($_POST['product_id']));

	$introduction = $wpdb->escape(trim($_POST['introduction']));

	$conclusion = $wpdb->escape(trim($_POST['conclusion']));

	$certificate_content = $wpdb->escape(trim($_POST['certificate_content']));



	if(empty($product_id)){

        $errorMsg[] = "Please Select Product";

        $error = true;

    }



    if(!$error){

        $product_id          = intval( $product_id );

        $introduction        = wp_kses_post( $introduction );

        $conclusion          = wp_kses_post( $conclusion );

        $certificate_content = wp_kses_post( $certificate_content );

        // Prepare the data for insertion or update

        $QuizData = array(

            'product_id'          => $product_id,

            'introduction'        => $introduction,

            'conclusion'          => $conclusion,

            'certificate_content' => $certificate_content,

        );

        // Update or insert data

        if ( isset( $_POST['id'] ) && ! empty( $_POST['id'] ) ) {

            $id = intval( $_POST['id'] ); // Sanitize the ID

            $wpdb->update( $quiz_options, $QuizData, array( 'id' => $id ) );

        } 

        else {

            $wpdb->insert( $quiz_options, $QuizData );

        }

        // Set a success message

        $_SESSION['success'] = __( 'Quiz Option Saved Successfully', 'text-domain' );

        // Redirect to the options page

        wp_safe_redirect( admin_url( 'admin.php?page=qfc-option' ) );

        exit;

    }	

}



$sql = "SELECT DISTINCT product_id FROM $tableQuiz";



$products = $wpdb->get_results($sql);

?>



<div class="wrap">

	<h1 class="wp-heading-inline">Quiz Option</h1>



    <?php if(isset($error)) {

        echo '<h5 class="error">';

            foreach($errorMsg as $message) echo '<div>'.$message.'</div>';

        echo '</h5>';

    } 



    if(isset($_SESSION['success'])){

        echo '<h5 class="success">';

            echo $_SESSION['success'];

        echo '</h5>';

        unset($_SESSION['success']);

    }

    ?>

    <form  method="post" class="question-form">
    	<table width="100%">
            <tbody>
                <tr>
                	<td><b>Product</b></td>
                </tr>
                <tr>
                	<td>
	                	<select name="product_id" style="width:100%">
	                		<option value="">Select Product</option>
	                		<?php foreach ($products as $key => $value) {
	                			$product = get_post($value->product_id);
	                			echo '<option value="'.$value->product_id.'">'.$product->post_title.'</option>';
	                		}?>
	                		<?php ?>
	                	</select>
                	</td>
                </tr>

                <tr>
                	<td><b>Introduction</b></td>
                </tr>

                <tr>
                	<td>
                		<textarea name="introduction" row="5" style="width: 100%;height: 100px;" id="introduction"></textarea>
                	</td>
                </tr>

                <tr>
                	<td><b>Introduction (Spanish)</b></td>
                </tr>

                <tr>
                	<td>
                		<textarea name="introduction_spanish" row="5" style="width: 100%;height: 100px;" id="introduction_spanish"></textarea>
                	</td>
                </tr>

                <tr>
                	<td><b>Conclusion</b></td>
                </tr>

                <tr>
                	<td>
                		<textarea name="conclusion" row="5" style="width: 100%;height: 100px;" id="conclusion"></textarea>
                	</td>
                </tr>

                <tr>
                	<td><b>Conclusion (Spanish)</b></td>
                </tr>

                <tr>
                	<td>
                		<textarea name="conclusion_spanish" row="5" style="width: 100%;height: 100px;" id="conclusion_spanish"></textarea>
                	</td>
                </tr>

                <tr>
                	<td><b>Certificate Content</b></td>
                </tr>
                <tr>
                	<td>
                		<textarea name="certificate_content" row="5" style="width: 100%;height: 100px;" word-limit="true" max-words="70"></textarea>
                		<div class="writing_error"></div>
                	</td>
                </tr>

                <tr>
                	<td>
                		<input type="hidden" name="id">
                		<input type="submit" value="Save" name="submit" class="button button-primary button-large">
                	</td>
                </tr>
            </tbody>
        </table>
    </form> 
</div>