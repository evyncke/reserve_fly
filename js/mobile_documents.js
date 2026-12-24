/*
   Copyright 2026 Eric Vyncke & Claude code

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

// Finder-like folder tree: folders are collapsed by default, click to expand/collapse
document.addEventListener('DOMContentLoaded', function() {
	document.querySelectorAll('.doc-folder').forEach(function(folder) {
		folder.addEventListener('click', function(event) {
			event.preventDefault() ;
			const idValue=folder.getAttribute("id");
			const children=document.getElementById(idValue+"_children");
			if (!children) return ;
			const icon = folder.querySelector('i.bi') ;
			const expanded = folder.getAttribute('aria-expanded') === 'true' ;

			//Display or Hide children
			children.classList.toggle('d-none', expanded) ;

			// Change the icon of the folder
			folder.setAttribute('aria-expanded', expanded ? 'false' : 'true') ;
			if (icon) {
				icon.classList.toggle('bi-folder', expanded) ;
				icon.classList.toggle('bi-folder2-open', !expanded) ;
			}

			const form=document.getElementById(idValue+"_form");
			if (!form) return ;
			form.classList.toggle('d-none', expanded) ;

		}) ;
	}) ;


	document.querySelectorAll('.pdf-upload-btn').forEach(function(uploadButton) {
		uploadButton.addEventListener('click', function(event) {
			event.preventDefault() ;
			const idValue=uploadButton.getAttribute("id");
			const form = uploadButton.closest('.pdf-upload-form');
    		const input = form.querySelector('.pdf-file-input');
			input.classList.toggle('d-none', false) ;
			//input.click();
		}) ;
	}) ;


	document.querySelectorAll('.delete-file-btn').forEach(function(deleteButton) {
		deleteButton.addEventListener('click', function(event) {
			event.preventDefault() ;
			const form = deleteButton.closest('.delete-form');
			const idForm=form.getAttribute("id");
			const fileName=idForm.substring(3,idForm.length-5);
				if (confirm('Confirmez que vous voulez supprimer ' + fileName +' ?')) {
					form.submit();
				} else {
					input.value = '';
				}
		}) ;
	}) ;
}) ;

// Envoi automatique après sélection du fichier
document.addEventListener('change', function(event) {

    if (!event.target.matches('.pdf-file-input')) {
        return;
    }

    const input = event.target;
    const form = input.closest('.pdf-upload-form');
	const idForm=form.getAttribute("id");
	const folderName=idForm.substring(3,idForm.length-5);
    if (input.files.length > 0) {

        const file = input.files[0];

        if (!file.name.toLowerCase().endsWith('.pdf')) {
            alert('Veuillez sélectionner un fichier PDF.');
            input.value = '';
            return;
        }

        if (file.size > 20 * 1024 * 1024) {
            alert('Le fichier dépasse la limite de 20 MB.');
            input.value = '';
            return;
        }

        if (confirm('Ajouter ' + file.name + ' dans le dossier '+ folderName +' ?')) {
            form.submit();
        } else {
            input.value = '';
        }
    }
});
