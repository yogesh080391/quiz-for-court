<?php
if ( ! defined( 'ABSPATH' ) ) exit;
require __DIR__.'/qrcode/qrlib.php';

class QRHelper
{
    public static function getMatrix($text, $level = QR_ECLEVEL_L, $size = 3, $margin = 4)
    {
        $binaryRows = QRcode::text($text);
        $matrix = [];
        foreach ($binaryRows as $row) {
            $matrix[] = str_split($row);
        }
        return $matrix;
    }
}