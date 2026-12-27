<?php
header('Access-Control-Allow-Origin: *'); 

$password = "<da musch dis super sicherheits pw setze bevor das uf dä server tuesch>";

function isNullOrEmptyString($question){
    return (!isset($question) || trim($question)==='');
}

function uploadImage($inputPassword, $imageObj) {
    if (!hash_equals($GLOBALS['password'], $inputPassword)) {
        throw new Exception("Falsches Passwort du Honk! Häts di halt glitzt.");
    }

    $targetDir = "../assets/litzes/";

    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $maxFileSizeMB = 12;
    $maxFileSizeByte = $maxFileSizeMB * 1024 * 1024;
    // if tmp_name is null / empty the file was not uploaded because it was too large (php.ini setting!)
    if (isNullOrEmptyString($imageObj["tmp_name"]) || $imageObj["size"] > $maxFileSizeByte) {
        throw new Exception("S'File isch z'gross. Glitzt.");
    }

    $check = @getimagesize($imageObj["tmp_name"]);
    if($check === false) {
        throw new Exception("Wetsch mi verarsche? Das isch gar keis Bild. En Litz direkt id Pfrässi git das!");
    }

    $imageFileType = strtolower(pathinfo($imageObj["name"], PATHINFO_EXTENSION));

    $allowedExtensions = array('gif');
    if(!in_array($imageFileType, $allowedExtensions)) {
         throw new Exception("Du Hornochs numme " . implode(',', $allowedExtensions) . " sind erlaubt. Und Zack häts di glitzt.");
    }

    $targetName = strtoupper(bin2hex(random_bytes(16))) . "." . $imageFileType;
    $targetFile = $targetDir . $targetName;

    if (!move_uploaded_file($imageObj["tmp_name"], $targetFile)) {
         throw new Exception("Tuet mer leid, irgend en random error isch uftrete. Häts di halt trotzdem glitzt.");
    }

    return $targetName;
}

try
{
    echo uploadImage((string)($_POST["password"] ?? ""), $_FILES["image"]);
} catch (Exception $ex) {
    header("HTTP/1.1 500 Internal Server Error");
    echo $ex->getMessage();
}

?>