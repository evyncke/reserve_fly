/*
   Copyright 2026 Eric Vyncke & Claude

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

// Banner about the optional cookies (Matomo). The choice is sent to cookie_consent.php
document.addEventListener('DOMContentLoaded', function() {
	const banner = document.getElementById('cookieBanner') ;
	if (!banner) return ;
	const error = document.getElementById('cookieBannerError') ;

	// Matomo cookies of the browser are removed when the consent is refused or withdrawn
	function deleteMatomoCookies() {
		document.cookie.split(';').forEach(function(c) {
			const name = c.split('=')[0].trim() ;
			if (name.startsWith('_pk_') || name.startsWith('mtm_') || name.startsWith('matomo_')) {
				[location.hostname, '.' + location.hostname, ''].forEach(function(domain) {
					document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + (domain ? '; domain=' + domain : '') ;
				}) ;
			}
		}) ;
	}

	banner.querySelectorAll('[data-cookie-choice]').forEach(function(button) {
		button.addEventListener('click', function() {
			const choice = button.dataset.cookieChoice ;
			const previous = banner.dataset.analytics ; // '1' accepted, '0' refused, '' not asked yet
			error.classList.add('d-none') ;
			fetch('cookie_consent.php', {
				method: 'POST',
				credentials: 'same-origin',
				headers: {'Content-Type': 'application/x-www-form-urlencoded'},
				body: 'choice=' + encodeURIComponent(choice)
			}).then(function(response) {
				return response.json() ;
			}).then(function(result) {
				if (!result.ok) throw new Error('refused') ;
				banner.dataset.analytics = String(result.analytics) ;
				banner.classList.add('d-none') ;
				if (choice === 'refuse') deleteMatomoCookies() ;
				// Matomo is added by the server only when accepted: the page is loaded again (as GET) when its state changes
				if (choice === 'accept' || previous === '1') location.href = location.href.split('#')[0] ;
			}).catch(function() {
				error.classList.remove('d-none') ;
			}) ;
		}) ;
	}) ;

	// "Gérer mes cookies": shows the banner again
	document.querySelectorAll('[data-cookie-manage]').forEach(function(link) {
		link.addEventListener('click', function(event) {
			event.preventDefault() ;
			banner.classList.remove('d-none') ;
			const first = banner.querySelector('[data-cookie-choice]') ;
			if (first) first.focus() ;
		}) ;
	}) ;
}) ;
