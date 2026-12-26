<?php
/*
   Copyright 2026 Eric Vyncke & Patrick Reginster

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

MustBeLoggedIn() ;
$modifyAuthorisation=in_array($userId, array(62,66,46,118));

// Protection CSRF
if (empty($_SESSION['documents_csrf'])) {
    $_SESSION['documents_csrf'] = bin2hex(random_bytes(32));
}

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

$directory = DOCUMENTS_DIRECTORY ;

uploadFile($directory );
removeFile($directory );

?>
<div class="container-fluid">
<h2>Documents pour les membres</h2>
<p>Les documents PDF disponibles sont listés ci-dessous. Cliquez sur un lien pour télécharger le document.</p>
<?php

// Recursive function to scan directories and list PDF files
function listPdfFiles($dir, $relativeDir = '', $collapsed = false, $targetDir='') {
    global $modifyAuthorisation;

    $files = @scandir($dir);
    if ($files === false) { // Unreadable folder
        echo '<ul><li><i>Dossier illisible</i></li></ul>';
        return;
    }
    $documentsRoot = realpath(DOCUMENTS_DIRECTORY);
    echo '<ul' . ($collapsed ? ' class="d-none"' : '') . ' id="' . htmlspecialchars('id_' . $relativeDir . '_children') . '">';
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') {
            continue; // Skip current and parent directory links
        }
        $filePath = $dir . '/' . $file;
        // Symbolic links pointing outside of the documents directory are neither listed nor followed
        $realPath = realpath($filePath);
        if ($realPath === false || !$documentsRoot
            || !($realPath === $documentsRoot || str_starts_with($realPath, $documentsRoot . DIRECTORY_SEPARATOR))) {
            continue;
        }
        if (is_dir($filePath)) {
            $subDir = ($relativeDir === '')
                ? $file
                : $relativeDir . '/' . $file;
            // The folder where a file has just been uploaded/deleted (and its parents) is displayed open
            $open = ($targetDir !== '' && ($targetDir === $subDir || str_starts_with($targetDir, $subDir . '/')));
            $idAttr = htmlspecialchars('id_' . $subDir); // Names of folders & files are never trusted in an HTML attribute
            echo '<li>';
                echo '<div class="d-flex align-items-center gap-2">';

                    // If it's a directory, create a nested list
                    echo '<a href="#" id="' . $idAttr . '" class="doc-folder text-decoration-none" role="button" aria-expanded="' . ($open ? 'true' : 'false') . '"><i class="bi ' . ($open ? 'bi-folder2-open' : 'bi-folder') . '"></i>&nbsp;' . htmlspecialchars($file) . '</a>';
                    if($modifyAuthorisation) {
                            // Bouton upload
                            echo '<form class="pdf-upload-form d-inline-flex' . ($open ? '' : ' d-none') . '"
                                    id="' . htmlspecialchars('id_' . $subDir . '_form') . '" 
                                    method="POST"
                                    enctype="multipart/form-data">';

                                echo '<input type="hidden" name="upload_pdf" value="1">';
                                echo '<input type="hidden" name="csrf_token" value="'
                                    . htmlspecialchars($_SESSION['documents_csrf']) . '">';
                                echo '<input type="hidden" name="target_dir" value="'
                                    . htmlspecialchars($subDir) . '">';

                                echo '<button type="button"
                                            id="' . htmlspecialchars('id_' . $subDir . '_button') . '" 
                                            class="btn btn-sm btn-outline-primary pdf-upload-btn"
                                            title="Ajouter un PDF dans ce dossier">';

                                echo '<i class="bi bi-upload"></i>';
                                echo '</button>';
                                echo '&nbsp;<input type="file" name="pdf_file"
                                        accept=".pdf,application/pdf"
                                        class="pdf-file-input d-none"
                                        required>';
                            echo '</form>';

                    }
                echo '</div>';

                listPdfFiles($filePath, $subDir, !$open, $targetDir); // Recursive call, collapsed by default
            echo '</li>';
        } 
        elseif (pathinfo($file, PATHINFO_EXTENSION) === 'pdf') {
            // If it's a PDF file, list it
            $filenameWithoutExtension = pathinfo($file, PATHINFO_FILENAME);
            $filenameWithExtension = pathinfo($file, PATHINFO_BASENAME);
            echo '  <li>
                        <a href="/www/' . htmlspecialchars(implode('/', array_map('rawurlencode', explode('/', $filePath)))) . '"  target="_blank" rel="noopener">
                            <i class="bi bi-file-earmark-pdf"></i> ' . htmlspecialchars($filenameWithoutExtension) .
                        '</a>' .
                        ' <small class="text-muted">(' . number_format(filesize($filePath) / 1024, 0, ',', ' ') . ' kB, ' . date('Y-m-d', filemtime($filePath)) . ')</small>
                ';

            if($modifyAuthorisation) {
                            // Bouton delete
                            echo '&nbsp;<form class="delete-form d-inline-flex"
                                    id="' . htmlspecialchars('id_' . $relativeDir . '/' . $filenameWithExtension . '_form') . '" 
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
// CSRF: the token of the session must be posted back (strings only, constant-time comparison)
function documentsCsrfValid() {
    return isset($_SESSION['documents_csrf'], $_POST['csrf_token'])
        && is_string($_SESSION['documents_csrf']) && is_string($_POST['csrf_token'])
        && hash_equals($_SESSION['documents_csrf'], $_POST['csrf_token']);
}

// ============================
// Function:
// Target:
// ==============================
function uploadFile($directory ) {
    global $modifyAuthorisation, $userId;

    $uploadMessage = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST'
        && isset($_POST['upload_pdf'])) {

        if (! $modifyAuthorisation) {
            $uploadMessage = 'Pas autorisé' ;
        } elseif (!documentsCsrfValid()) {
            $uploadMessage = 'Erreur de sécurité.';
        } elseif (!isset($_FILES['pdf_file'])
            || $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {
            $uploadMessage = 'Erreur lors du transfert du fichier.';
        } else {
            $root = realpath($directory );
            $relativeDir = $_POST['target_dir'] ?? '';
            if (!is_string($relativeDir) || str_contains($relativeDir, "\0")) { // e.g. target_dir[]=x
                $relativeDir = '..'; // Invalid: refused by the check below
            }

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
        print('<div class="text-danger"><b>Upload message: ' . htmlspecialchars($uploadMessage, ENT_QUOTES, 'UTF-8') . '</b></div>');
        journalise($userId, "I", $uploadMessage) ;
    }
}
// ============================
// Function:removeFile
// Target: Remove a file
// ==============================
function removeFile($directory ) {
    global $modifyAuthorisation, $userId;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['delete_pdf'])) {
        return;
    }
    $targetDir = $_POST['target_dir'] ?? null;
    $targetFile = $_POST['target_file'] ?? null;
    // What is shown and journalised is never the raw input: control characters removed, length limited
    $shown = (is_string($targetDir) && is_string($targetFile))
        ? substr(preg_replace('/[\x00-\x1f\x7f]/', '', ltrim($targetDir . '/' . $targetFile, '/')), 0, 200) : '?';

    if (! $modifyAuthorisation) {
        $removeMessage = 'Pas autorisé';
    } elseif (!documentsCsrfValid()) {
        $removeMessage = 'Erreur de sécurité.';
    } elseif (!is_string($targetDir) || !is_string($targetFile) || $targetFile === ''
        || str_contains($targetDir, "\0") || str_contains($targetFile, "\0")) {
        $removeMessage = 'Paramètres invalides : le fichier n\'a pas été supprimé.';
    } else {
        // The file must be a PDF located (after resolving '..' and symbolic links) inside the documents directory
        $root = realpath($directory);
        $dir = $root ? realpath($root . DIRECTORY_SEPARATOR . trim(str_replace('\\', '/', $targetDir), '/')) : false;
        $file = $dir ? realpath($dir . DIRECTORY_SEPARATOR . $targetFile) : false;
        if (!$root || !$dir || !$file
            || !($dir === $root || str_starts_with($dir, $root . DIRECTORY_SEPARATOR))
            || !is_dir($dir) || !is_file($file)
            || dirname($file) !== $dir
            || strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'pdf') {
            $removeMessage = 'Fichier introuvable ou non autorisé : ' . $shown . ' n\'a pas été supprimé.';
        } elseif (@unlink($file)) {
            $removeMessage = 'Le fichier ' . $shown . ' a été supprimé.';
        } else {
            $removeMessage = 'Impossible de supprimer le fichier ' . $shown . '.';
        }
    }
    print('<div class="text-danger"><b>' . htmlspecialchars($removeMessage, ENT_QUOTES, 'UTF-8') . '</b></div>');
    journalise($userId, "I", "Delete document : " . $removeMessage);
}

if (is_dir($directory)) {
    $relativeDir="";
    if(isset($_POST['target_dir']) && is_string($_POST['target_dir'])) {
        $relativeDir=trim(str_replace('\\', '/', $_POST['target_dir']), '/');
    }
    listPdfFiles($directory, '', false, $relativeDir);
} else {
    echo '<p>Le répertoire des documents est introuvable.</p>';
}
?>
</body>
</html>