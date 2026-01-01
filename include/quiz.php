<?php 
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;

if(isset($_POST['submit']))
{
    $name = $wpdb->escape(trim($_POST['name'])); 
    $product_id = $wpdb->escape(trim($_POST['product_id']));
    $description = $wpdb->escape(trim($_POST['description'])); 
    $variation_id = $_POST["variation_id"];

    if(empty($name)){
        $errorMsg[] = "Please Enter Quiz Name";
        $error = true;
    }

    if(empty($product_id)){
        $errorMsg[] = "Please Select Product";
        $error = true;
    }

    if(empty($description)){
        $errorMsg[] = "Please Enter Quiz Description";
        $error = true;
    }

    if(!$error){
        $name        = sanitize_text_field( $name );
        $product_id  = intval( $product_id );
        $description = wp_kses_post( $description );
        // Prepare the data array
        $QuizData = array(
            'name'        => $name,
            'product_id'  => $product_id,
            'variation_id'=> $variation_id,
            'description' => $description,
        );
        // Update or insert into the database
        if ( isset( $_POST['id'] ) && ! empty( $_POST['id'] ) ) {
            $id = intval( $_POST['id'] ); // Sanitize ID
            $wpdb->update( $tableQuiz, $QuizData, array( 'id' => $id ) );
        } else {
            $wpdb->insert( $tableQuiz, $QuizData );
        }

        if ( ! session_id() ) {
            session_start();
        }
        $_SESSION['success'] = 'Quiz Saved Successfully';
        wp_safe_redirect(admin_url('admin.php?page=qfc-quiz&product_id='.$product_id.'&variation_id='.$variation_id));
        exit;
    }
}

if(isset($_GET['action']) && $_GET['action']=='edit'){
    $id = $_GET['id'];
    $sql = $wpdb->prepare("SELECT * FROM $tableQuiz WHERE id = %d", $id);
    $row = $wpdb->get_row($sql);
}

$args = array(
    'post_type' => 'product',
    'posts_per_page' => -1,
    'status' => 'publish'
);
$products = new WP_Query( $args );
?>
<div class="wrap">
    <h1 class="wp-heading-inline">
        Add Quiz   
    </h1> 
    <?php if(isset($error)) {
        echo '<h5 class="error">';
            foreach($errorMsg as $message) echo '<div>'.$message.'</div>';
        echo '</h5>';
    } ?>
    <form  method="post" class="question-form" id="quiz-add-form">
        <table width="100%">
            <tbody>
                <tr>
                    <td><b>Quiz Name</b></td>
                </tr>
                <?php 
                if ( isset( $row->name ) && ! empty( $row->name ) ) {
                    $row->name = wp_unslash( str_replace( "\'", "'", $row->name));
                }
                ?>
                <tr>
                    <td>
                        <input type="text" value="<?php if(isset($row->name)) echo $row->name; ?>" name="name" style="width: 100%;">
                    </td>
                </tr>
                <tr>
                    <td><b>Product Name</b></td>
                </tr>
                <tr>
                    <td>
                        <select name="product_id">
                            <option value="">Select Product</option>
                            <?php 
                            while($products->have_posts())
                            {
                                $products->the_post();
                            ?>
                                <option value="<?php echo get_the_ID();?>" <?php if(isset($row->product_id) && $row->product_id==get_the_ID()) echo "selected";?>><?php the_title();?></option>
                            <?php 
                            } 
                            ?>
                        </select>  
                    </td> 
                </tr>
                <tr>
                    <td><b>Hours</b></td>
                </tr>
                <tr>
                    <td>
                        <select name="variation_id" >
                            <option value="">Select Hour</option>
                            <?php
                            if(isset($_GET["product_id"])){
                                $product = wc_get_product($_GET["product_id"]); 
                                foreach ($product->get_children() as $variation_id) {
                                    $variation = wc_get_product($variation_id);
                                    ?>
                                    <option value="<?php echo $variation_id; ?>" <?php selected($variation_id,$row->variation_id);?>><?php echo $variation->get_name(); ?></option>
                                    <?php
                                }
                            } 
                            else if($row->product_id){
                                $product = wc_get_product($row->product_id);  
                                foreach ($product->get_children() as $variation_id) {
                                    $variation = wc_get_product($variation_id);
                            ?>
                                    <option value="<?php echo $variation_id; ?>" <?php selected($variation_id,$row->variation_id);?>><?php echo $variation->get_name(); ?></option>
                            <?php
                                }
                            ?>
                            <?php }
                            
                            ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td><b>Quiz Description</b></td> 
                </tr>
                <?php
                if ( isset( $row->description ) && ! empty( $row->description ) ) {
                    $row->description = wp_unslash( str_replace( "\'", "'", $row->description ) );
                }
                ?>
                <tr>
                    <td>
                        <textarea name="description" class="editor" rows="5"><?php if(isset($row->description)) echo stripslashes($row->description); ?></textarea>
                    </td>
                </tr>
                <tr>
                    <td>
                        <?php
                        if(isset($_GET['id'])){
                            echo '<input type="hidden" value="'.$_GET['id'].'" name="id">';
                        }
                        ?>
                        <input type="submit" value="Save" name="submit" class="button button-primary button-large">
                    </td>
                </tr>
            </tbody>    
        </table>    
    </form>
</div>
<style>
.ck-editor__editable:not(.ck-editor__nested-editable) { 
    min-height: 200px;
}
</style>