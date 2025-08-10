<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$url = "https://www.apicountries.com/countries";
$response = @file_get_contents($url);

if ($response === FALSE) {
    echo json_encode(["error" => "Unable to fetch data"]);
    exit;
}

echo $response;
