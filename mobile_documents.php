<?php
/*
   Copyright 2026 Eric Vyncke

   Licensed under the Apache License, Version 2.0 (the "License");
   you may not use this file except in compliance with the License.
   You may obtain a copy of the License at

       http://www.apache.org/licenses/LICENSE-2.0

   Unless required by applicable law or agreed to in writing, software
   distributed under the License is distributed on an "AS IS" BASIS,
   WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
   See the License for the specific language governing permissions and
   limitations under the License.

*/

require_once "dbi.php" ;
// Initialisation de la session si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Protection CSRF
if (empty($_SESSION['documents_csrf'])) {
    $_SESSION['documents_csrf'] = bin2hex(random_bytes(32));
}

MustBeLoggedIn() ; ;
$header_postamble = '<script data-cfasync="true" src="js/mobile_documents.js"></script>
<style>
    ul {
        list-style-type: none; /* Remove default bullet points */
    }
    li {
        margin-bottom: 5px; /* Add spacing between items */
    }
</style>
' ;
require_once 'mobile_header5.php' ;
//if ($userId != 66) journalise($userId, "D", "Using documents page") ;

//var_dump($_POST);
//print("<br>");
//var_dump($_FILES);
//print("<br>");

$directory = DOCUMENTS_DIRECTORY ;

uploadFile($directory );
removeFile($directory );

?>
<h2>Documents pour les membres</h2>
<p>Les documents PDF disponibles sont listés ci-dessous. Cliquez sur un lien pour télécharger le document.</p>
<?php


// Recursive function to scan directories and list PDF files
function listPdfFiles($dir, $relativeDir = '', $collapsed = false, $targetDir='') {
    global $userId;

    //print("listPdfFiles($dir, $relativeDir , $collapsed, $targetDir)");
    $modifyAuthorisation=in_array($userId, array(62,66,46,118));
    $files = scandir($dir);
    //var_dump($files);
    //print("<br>collapsed=$collapsed<br>");
    if($targetDir==$relativeDir) {
        //print("Target dir found<br>");
        $collapsed=false;
    }
    echo '<ul' . ($collapsed ? ' class="d-none"' : '') . ' id="id_'.$relativeDir.'_children">';
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') {
            continue; // Skip current and parent directory links
        }
        //print("File=$file<br>");
        $filePath = $dir . '/' . $file;
        if (is_dir($filePath)) {
            $subDir = ($relativeDir === '')
                ? $file
                : $relativeDir . '/' . $file;
            echo '<li>';
                echo '<div class="d-flex align-items-center gap-2">';

                    // If it's a directory, create a nested list
                    echo '<a href="#" id="id_'.$subDir.'" class="doc-folder text-decoration-none" role="button" aria-expanded="false"><i class="bi bi-folder"></i>&nbsp;' . htmlspecialchars($file) . '</a>';
                    if($modifyAuthorisation) {
                            // Bouton upload
                            echo '<form class="pdf-upload-form d-inline-flex d-none"
                                    id="id_'.$subDir.'_form" 
                                    method="POST"
                                    enctype="multipart/form-data">';

                                echo '<input type="hidden" name="upload_pdf" value="1">';
                                echo '<input type="hidden" name="csrf_token" value="'
                                    . htmlspecialchars($_SESSION['documents_csrf']) . '">';
                                echo '<input type="hidden" name="target_dir" value="'
                                    . htmlspecialchars($subDir) . '">';

                                echo '<button type="button"
                                            id="id_'.$subDir.'_button" 
                                            class="btn btn-sm btn-outline-primary pdf-upload-btn"
                                            title="Ajouter un PDF dans ce dossier">';

                                echo '<i class="bi bi-upload"></i>';
                                echo '</button>';
                                echo '&nbsp;<input type="file" name="pdf_file"
                                        accept=".pdf,application/pdf"
                                        class="pdf-file-input d-none" placeholder="Choisir un fichier pdf"
                                        required>';
                            echo '</form>';

                    }
                echo '</div>';

                listPdfFiles($filePath, $subDir, true, $targetDir); // Recursive call, collapsed by default
            echo '</li>';
        } 
        elseif (pathinfo($file, PATHINFO_EXTENSION) === 'pdf') {
            //print("pdf File=$file<br>");
            // If it's a PDF file, list it
            $filenameWithoutExtension = pathinfo($file, PATHINFO_FILENAME);
            $filenameWithExtension = pathinfo($file, PATHINFO_BASENAME);
            echo '  <li>
                        <a href="/www/' . htmlspecialchars($filePath) . '"  target="_blank" >
                            <i class="bi bi-file-earmark-pdf"></i> ' . htmlspecialchars($filenameWithoutExtension) .
                        '</a>' .
                        ' <small class="text-muted">(' . number_format(filesize($filePath) / 1024, 0, ',', ' ') . ' kB, ' . date('Y-m-d', filemtime($filePath)) . ')</small>
                ';

            if($modifyAuthorisation) {
                            // Bouton delete
                            echo '&nbsp;<form class="delete-form d-inline-flex"
                                    id="id_'.$relativeDir.'/'.$filenameWithExtension.'_form" 
                                    method="POST"
                                    enctype="multipart/form-data">';

                                echo '<input type="hidden" name="delete_pdf" value="1">';
                                echo '<input type="hidden" name="csrf_token" value="'
                                    . htmlspecialchars($_SESSION['documents_csrf']) . '">';
                                echo '<input type="hidden" name="target_dir" value="'
                                    . htmlspecialchars($relativeDir) . '">'; 
                                echo '<input type="hidden" name="target_file" value="'
                                    . htmlspecialchars($filenameWithExtension) . '">';

                                echo '<button type="button"
                                            class="btn btn-sm btn-outline-primary delete-file-btn"
                                            title="supprimer un PDF dans ce dossier">';

                                echo '<i class="bi bi-trash"></i>';
                                echo '</button>';
                            echo '</form>';
                    }
            echo ' </li>';
        }
    }
    echo '</ul>';
}
// ============================
// Function:
// Target:
// ==============================
function uploadFile($directory )
{
    $uploadMessage = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST'
        && isset($_POST['upload_pdf'])) {

        if (!isset($_POST['csrf_token'])
            || !hash_equals($_SESSION['documents_csrf'], $_POST['csrf_token'])) {
            $uploadMessage = 'Erreur de sécurité.';
        }
        elseif (!isset($_FILES['pdf_file'])
            || $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {
            $uploadMessage = 'Erreur lors du transfert du fichier.';
        }
        else {
            $root = realpath($directory );
            $relativeDir = $_POST['target_dir'] ?? '';

            // Vérification du chemin demandé
            $relativeDir = str_replace('\\', '/', $relativeDir);
            $parts = explode('/', trim($relativeDir, '/'));

            $validPath = true;
            foreach ($parts as $part) {
                if ($part === '..' || $part === '.' || $part === '') {
                    if ($part !== '') {
                        $validPath = false;
                    }
                }
            }

            $target = $root;

            if ($validPath && $relativeDir !== '') {
                $target = realpath($root . DIRECTORY_SEPARATOR . $relativeDir);
            }

            if (!$validPath || !$root || !$target
                || !is_dir($target)
                || !str_starts_with($target, $root . DIRECTORY_SEPARATOR)
                    && $target !== $root) {
                $uploadMessage = 'Dossier de destination invalide.';
            }
            else {
                $originalName = basename($_FILES['pdf_file']['name']);
                $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($_FILES['pdf_file']['tmp_name']);

                if ($extension !== 'pdf' || $mime !== 'application/pdf') {
                    $uploadMessage = 'Seuls les fichiers PDF sont autorisés.';
                }
                elseif ($_FILES['pdf_file']['size'] > 20 * 1024 * 1024) {
                    $uploadMessage = 'Le fichier dépasse la limite de 20 MB.';
                }
                else {
                    // Nettoyage du nom de fichier
                    $filename = preg_replace(
                        '/[^A-Za-z0-9._-]/',
                        '_',
                        $originalName
                    );

                    $filename = trim($filename, '._-');

                    if ($filename === '') {
                        $filename = 'document.pdf';
                    }

                    // Éviter d'écraser un document existant
                    $base = pathinfo($filename, PATHINFO_FILENAME);
                    $filename = $base . '.pdf';
                    $counter = 1;
                    $targetFile=$target . "/". $filename;
                    while (file_exists($targetFile=$target . "/". $filename)) {
                        $filename = $base . '_' . $counter . '.pdf';
                        $counter++;
                    }
                    //print("targetFile=$targetFile<br>");
                    //print("Target=.$target<br>");
                    //print("directory=$directory<br>");
                    //print("filename=$filename<br>");
                    //print('Document ajouté avec succès : ' . $filename. ' in '.$targetFile);
                    if (1 && move_uploaded_file(
                        $_FILES['pdf_file']['tmp_name'],
                        $targetFile
                    )) {
                        $uploadMessage = 'Document ajouté avec succès : ' . $filename. " dans ".$targetFile;
                    }
                    else {
                        $uploadMessage = 'Impossible d\'enregistrer le document.';
                    }
                }
            }
        }
        print('<div class="text-danger"><b>Upload message: '.$uploadMessage.'</b></div>');
    }
}
// ============================
// Function:removeFile
// Target: Remove a file
// ==============================
function removeFile($directory )
{
    global $userId;
    $removeMessage = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST'
        && isset($_POST['delete_pdf'])) {
            if(!isset($_POST['target_dir']) || !isset($_POST['target_file'])) {
                $removeMessage ='Something wrong: Le fichier '.$_POST['target_dir'].'/'.$_POST['target_file'].' n\'a pas été supprimé.';
            }
            else {
                $deleteFile=$directory.'/'.$_POST['target_dir'].'/'.$_POST['target_file'];
                //print("Remove file: $deleteFile<br>");
                if(file_exists($deleteFile)) {
                    //print("unlink($deleteFile)<br>");
                    if(1) {
                        unlink($deleteFile);
                        journalise($userId, "I", "Suppression d'un fichier dans documents : $deleteFile");
                    }
                    $removeMessage = 'Le fichier '.$_POST['target_dir'].'/'.$_POST['target_file'].' a été supprimé.';
                }
                else {
                    $removeMessage ='Something wrong: Le fichier '.$_POST['target_dir'].'/'.$_POST['target_file'].' n\'existe pas !';
                }
            }
            print('<div class="text-danger"><b>'.$removeMessage.'</b></div>');
    }
 }

if (is_dir($directory)) {
    $relativeDir="";
    if(isset($_POST['target_dir'])) {
        $relativeDir=$_POST['target_dir'];
    }
    listPdfFiles($directory, '', false, $relativeDir);
} else {
    echo '<p>Le répertoire des documents est introuvable.</p>';
}
?>
<div class="container-fluid">
</body>
</html>