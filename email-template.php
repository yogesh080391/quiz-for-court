<?php 
if ( ! defined( 'ABSPATH' ) ) exit;
function get_email_template($name,$link){
    
    return '<html>
        <body style="background-color: #f7f7f7; margin: 0; padding: 70px 0; width: 100%; font-family: Helvetica, Arial, sans-serif;">
            <table role="presentation" style="width: 100%; border: none; border-collapse: collapse;">
                <tr>
                    <td align="center">
                        <!-- Main content container -->
                        <table role="presentation" style="width: 600px; background-color: #ffffff; border: 1px solid #dedede; border-radius: 6px;">
                            <tr>
                                <!-- Header section -->
                                <td style="background-color: #c00e31; border-radius: 6px 6px 0 0; text-align: center; padding: 36px 48px;">
                                    <h1 style="font-weight: 300; font-size: 30px; color: #ffffff; margin: 0;">Thank You for Learning With Us</h1>
                                </td>
                            </tr>
                            <tr>
                                <!-- Body content section -->
                                <td style="padding: 48px 48px 32px; color: #505050; font-size: 12px;">
                                    <p style="margin: 0 0 16px;">Hi ' . esc_html($name) . ',</p>
                                    <p style="margin: 0 0 16px;">Congratulations on finishing the course! Your certificate is attached along with a PDF copy of the study material for your future reference. We would love to know about your experience, so please take a moment to leave a review by clicking on the link given below.</p>
                                    <p style="margin: 0 0 16px; font-size: 14px;">' . esc_url($link) . '</p>
                                    <p style="margin: 0 0 16px; font-size: 14px;font-weight: bold;">Note: Please make sure you are logged in to post your review.</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
    </html>';
}
function get_adminemail_template($name){

    return '<html>
        <body style="background-color: #f7f7f7; margin: 0; padding: 70px 0; width: 100%; font-family: Helvetica, Arial, sans-serif;">
            <table role="presentation" style="width: 100%; border: none; border-collapse: collapse;">
                <tr>
                    <td align="center">
                        <!-- Main content container -->
                        <table role="presentation" style="width: 600px; background-color: #ffffff; border: 1px solid #dedede; border-radius: 6px;">
                            <tr>
                                <!-- Header section -->
                                <td style="background-color: #c00e31; border-radius: 6px 6px 0 0; text-align: center; padding: 36px 48px;">
                                    <h1 style="font-weight: 300; font-size: 30px; color: #ffffff; margin: 0;">Thank You for Learning With Us</h1>
                                </td>
                            </tr>
                            <tr>
                                <!-- Body content section -->
                                <td style="padding: 48px 48px 32px; color: #505050; font-size: 12px;">
                                    <p style="margin: 0 0 16px;">Hi ' . esc_html($name) . ',</p>
                                    <p style="margin: 0 0 16px;">We noticed that you requested a resend of your course certificate. We’re happy to assist you. Please find your certificate attached to this email.</p>   
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
    </html>';

}
?>
