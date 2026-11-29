<?php

function show_alert($title, $message, $type, $url = null)
{


    if ($url !== null) {
        echo '<script>swal('
            . json_encode($title, JSON_HEX_TAG) . ', '
            . json_encode($message, JSON_HEX_TAG) . ', '
            . json_encode($type, JSON_HEX_TAG) . ')
        .then(function () {
            window.location.href = ' . json_encode($url, JSON_HEX_TAG) . ';
            });</script>';
    } else {
        echo '<script>swal(' . json_encode($title, JSON_HEX_TAG) . ', '
            . json_encode($message, JSON_HEX_TAG) . ', '
            . json_encode($type, JSON_HEX_TAG) . ');</script>';
    }
}
