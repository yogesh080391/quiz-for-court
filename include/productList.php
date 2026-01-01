<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap">
    <h1 class="wp-heading-inline">Courses</h1> 
    <table class="wp-list-table widefat fixed striped table-view-list questions-list" style="width:auto">
        <thead>
            <tr>
                <td>Course</td>
                <td>Durations</td>
            </tr>
        </thead>
        <tbody>
            <?php foreach ( $products as $product ) {?>
                <tr>
                    <td><?php echo $product->get_name(); ?></td>
                    <td><a href="<?php echo admin_url('admin.php?page=qfc-quiz&product_id='.$product->get_id());?>" class="button">Durations</a></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>