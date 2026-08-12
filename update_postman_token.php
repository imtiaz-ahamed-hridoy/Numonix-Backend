<?php
$file = 'Leemcwest.postman_collection.json';
$json = json_decode(file_get_contents($file), true);
foreach ($json['variable'] as &$var) {
    if (isset($var['key']) && $var['key'] === 'token') {
        if (isset($var['0'])) unset($var['0']);
        $var['value'] = '1|ck1FjUmrScnvdceJ7ljv2Nma28HL90OzVe8GWiKjab355d41';
    }
}
file_put_contents($file, json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo "Token updated successfully.";
