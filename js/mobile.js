//   Copyright 2020-2026 Eric Vyncke
//
//   Licensed under the Apache License, Version 2.0 (the "License");
//  you may not use this file except in compliance with the License.
//   You may obtain a copy of the License at
//
//       http://www.apache.org/licenses/LICENSE-2.0
//
//   Unless required by applicable law or agreed to in writing, software
//   distributed under the License is distributed on an "AS IS" BASIS,
//   WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
//   See the License for the specific language governing permissions and
//   limitations under the License.

var
// $_SERVER['HTTP_USER_AGENT'] contains also "Android" or "iPad"
	browserOrientation = window.orientation,
	ephemerides = new Array(),
	isMobile = navigator.userAgent.match(/(iPhone|iPod|iPad|Android|BlackBerry)/); 
var browserWidth = window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth ;
var	browserHeight = window.innerHeight || document.documentElement.clientHeight || document.body.clientHeight;

function leadingZero(n) {
	if (n < 10)
		return '0' + n ;
	else
		return n ;
}

// Those functions are required because Internet Explorer does not give out a nice result for toLocalTimeString() by embedding unicode meta-character :-(
// Alas, getHours is giving the time in the local time zone, hence, it does not work outside European timezone...
function myDateGetHours(d) {
	return leadingZero(d.getHours()) ;
}

function myDateGetMinutes(d) {
	return leadingZero(d.getMinutes()) ;
}

function myDateGetHoursMinutes(d) {
	return leadingZero(d.getHours()) + ':' + leadingZero(d.getMinutes()) ;
}

function displayMobileMETAR(station) {
	var XHR=new XMLHttpRequest();

	document.getElementById('metarMessage').innerHTML = '<em style="font-size: 8wv;"> <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> ... fetching data over the Internet ...</em>' ;
	document.getElementById('metarMessage').className = 'col-12 text-bg-secondary' ;
	if (window.location.search.search('kiosk') >= 0)
		document.getElementById('metarMessage').style.fontSize = "3vw" ;
	else
		document.getElementById('metarMessage').style.fontSize = "1em" ;
	XHR.onreadystatechange = function() {
		if(this.readyState  == 4) {
			if(this.status  == 200 || this.status == 304) { // OK or not modified
				var elem = document.getElementById('metarMessage') ;
				elem.className = 'col-12 ' ;
				try {
					var response = eval('(' + this.responseText.trim() + ')') ;
				} catch(err) {
					return ;
				}
				if (window.location.search.search('kiosk') >= 0)
					elem.style.fontSize = "3vw" ;
				else
					elem.style.fontSize = "1em" ;
				if (response.error != '') {
					elem.innerHTML = response.error ;
				} else {
					setTimeout(function () { displayMobileMETAR(station);} , 1000 * 60 * 5) ; // Refresh every 5 minutes
					console.log('Response received for METAR ' + station + ': ' + response.METAR + ", condition: " + response.condition + ", age: " + response.age + ' minutes, error: ' + response.error) ;
					if (response.condition != null && response.condition == 'VMC')
						elem.className += 'text-bg-success' ;
					else if (response.condition != null && response.condition == 'TVMC')
						elem.className += 'text-bg-success text-bg-opacity-50' ;
					else if (response.condition != null && response.condition == 'MMC')
						elem.className += 'text-bg-warning' ;
					else if (response.condition != null && response.condition == 'IMC')
						elem.className += 'text-bg-danger' ;
					else
						elem.className += 'text-bg-secondary' ;
					elem.innerHTML = '<b>' + response.METAR + '</b>' ;
					document.getElementById('sourceId').innerText = response.source ;
					if (station == 'EBSP') {
						elem.innerHTML += '<br/>Density altitude at ' + response.station + ': ' +
							response.density_altitude + ' ft, elevation: ' + response.elevation + ' ft';
						if (response.wind_velocity != null && response.wind_direction != null && response.wind_direction != 'VRB' && runwaysQFU.length > 0) {
							elem.innerHTML += '<br/><b>Wind components</b>' ;
							var ul = document.createElement('ul');
							elem.appendChild(ul);
							ul.style.display = 'inherit' ; // CSS magic to avoid empty space before first list item
	
							for (i = 0; i < runwaysQFU.length ; i++) {
								var qfuWindAngle = (runwaysQFU[i] - response.wind_direction) *  2 * Math.PI / 360 ; // In radians
								var qfuComponent =  Math.round(response.wind_velocity * Math.cos(qfuWindAngle)) ;
								var crossComponent =  Math.round(response.wind_velocity * Math.sin(qfuWindAngle)) ;
								if (response.wind_gust) {
									var qfuGustComponent =  Math.round(response.wind_gust * Math.cos(qfuWindAngle)) ;
									var crossGustComponent =  Math.round(response.wind_gust * Math.sin(qfuWindAngle)) ;
								}
								var li = document.createElement('li') ; 
								ul.appendChild(li) ;
								li.innerHTML = 'Runway ' + Math.round(runwaysQFU[i]/10) + ': ' ;
								if (qfuComponent >= 0) {
									li.innerHTML += 'headwind = ' + qfuComponent ;
									if (response.wind_gust) li.innerHTML +=  ' g' + qfuGustComponent ;
									li.innerHTML +=  ', ' ;
								} else {
									li.innerHTML += 'tailwind = ' + (-qfuComponent) ;
									if (response.wind_gust) li.innerHTML +=  ' g' + (-qfuGustComponent) ;
									li.innerHTML +=  ', ' ;
								}
								if (crossComponent >= 0) {
									li.innerHTML += 'left crosswind = ' + crossComponent  ;
									if (response.wind_gust) li.innerHTML +=  ' g' + crossGustComponent ;
									li.innerHTML +=  ' kt' ;
								} else {
									li.innerHTML += 'right crosswind = ' + (-crossComponent) ;
									if (response.wind_gust) li.innerHTML +=  ' g' + (-crossGustComponent) ;
									li.innerHTML +=  ' kt' ;
								}
								if (response.wind_gust && Math.abs(crossGustComponent) > 15)
									li.innerHTML += ' <b>!Caution!</b>' ;
								else if (Math.abs(crossComponent) > 15)
									li.innerHTML += ' <b>!Caution!</b>' ;
								if (Math.abs(crossComponent) >= 25) {
									elem.style.backgroundColor = 'pink' ;
								} else if (Math.abs(crossComponent) >= 15 && elem.style.backgroundColor != 'pink') { // Need to prevent changing red into orange ;-)
									elem.style.backgroundColor = 'orange' ;
								}
							}
						}
					}
				}
			}
		}
	}
	var requestUrl = 'metar.php?station=' + station ;
	XHR.open("GET", requestUrl, true) ;
	XHR.send(null) ;
}

function refreshEphemerides(planningYear, planningMonth, planningDay) {
	var XHR=new XMLHttpRequest();
	XHR.onreadystatechange = function() {
		if(this.readyState  == 4) {
			if(this.status  == 200) {
				try {
					var response = eval('(' + this.responseText.trim() + ')') ;
				} catch(err) {
					return ;
				}
				// Received data in AJAX is in seconds since 1-1-1970 while Date() is in msec
				// Issue is that Date() objects are created in the browser time zone...
				// response.timezone_offset is the UTC offset in seconds (positive is EAST, e.g. Spa CEST = 7200
				// Date().getTimezoneOffset() is the UTC offset in minute (positive is WEST, e.g. PST = 420)
				offsetBrowserAirfield = (0 + parseInt(response.timezone_offset) + 60 * (new Date().getTimezoneOffset())) * 1000 ;
				ephemerides.aero_sunrise = new Date(response.aero_sunrise * 1000 + offsetBrowserAirfield) ;
				ephemerides.sunrise = new Date(response.sunrise * 1000 + offsetBrowserAirfield) ;
				ephemerides.airport_open = new Date(response.airport_open * 1000 + offsetBrowserAirfield) ;
				ephemerides.airport_close = new Date(response.airport_close * 1000 + offsetBrowserAirfield) ;
				ephemerides.aero_sunset = new Date(response.aero_sunset * 1000 + offsetBrowserAirfield) ;
				ephemerides.sunset = new Date(response.sunset * 1000 + offsetBrowserAirfield) ;
				var ephemeridesTable = document.getElementById('ephemeridesTable') ;
				document.getElementById('aeroDay').innerHTML = myDateGetHoursMinutes(ephemerides.aero_sunrise) ;
				document.getElementById('aeroNight').innerHTML = myDateGetHoursMinutes(ephemerides.aero_sunset) ;
				document.getElementById('civilDay').innerHTML = myDateGetHoursMinutes(ephemerides.sunrise) ;
				document.getElementById('civilNight').innerHTML = myDateGetHoursMinutes(ephemerides.sunset) ;
				document.getElementById('airportDay').innerHTML = myDateGetHoursMinutes(ephemerides.airport_open) ;
				document.getElementById('airportNight').innerHTML = myDateGetHoursMinutes(ephemerides.airport_close) ;
			}
		}
	}
	document.getElementById('displayDate').innerHTML = planningYear + '/' + planningMonth + '/' + planningDay ;
	try {
		XHR.open("GET", "get_ephemerides.php?year=" + planningYear + '&month=' + planningMonth + '&day=' + planningDay, true) ;
		XHR.send(null) ;
	} catch(err) {
		console.log('Cannot open() or send() in refreshEphemerides()...') ;
	}
}

function displayClock() {
	nowTimestamp = nowTimestamp + 60 ; // Do not trust browser time but the server time
	var nowDate = new Date(nowTimestamp * 1000) ;
	var nowHour = nowDate.getHours() ;	
	var	nowMinute = nowDate.getMinutes() ;
	
	document.getElementById('hhmmLocal').innerHTML = ('0' + nowHour).substr(-2, 2) + ':' + ('0' + nowMinute).substr(-2, 2) ;
	if (nowHour - utcOffset > 0)
		document.getElementById('hhmmUTC').innerHTML = ('0' + (nowHour - utcOffset)).substr(-2, 2) + ':' + ('0' + nowMinute).substr(-2, 2) + 'Z';
	else
		document.getElementById('hhmmUTC').innerHTML = ('0' + (24 + nowHour - utcOffset)).substr(-2, 2) + ':' + ('0' + nowMinute).substr(-2, 2) + 'Z' ;
	setTimeout(displayClock, 1000 * 60) ; // Refresh every 60 seconds
}

function redirect(id, auth) {
	window.location.href = 'mobile.php?id=' + id + '&auth=' + auth ;
}

function logbookClick (id, auth) {
	window.location.href = 'mobile_logbook.php?id=' + id + '&auth=' + auth ;
}

function newLogbookClick (id, auth) {
	window.location.href = 'IntroCarnetVol.php?id=' + id + '&auth=' + auth ;
}

function modifyClick(id, auth) {
	window.location.href = 'mobile_book.php?id=' + id + '&auth=' + auth ;
}

function cancelConfirm(id, auth) {
	var XHR=new XMLHttpRequest();
	XHR.onreadystatechange = function() {
		if(this.readyState  == 4) {
			if(this.status  == 200) {
				try {
					var response = eval('(' + this.responseText.trim() + ')') ;
				} catch(err) {
					return ;
				}
				if (response.error != '') {
					document.getElementById('confirmCancellation').innerHTML = response.error ;
				} else {
					document.getElementById('confirmCancellation').innerHTML = response.message ;
				}
			}
		}
	}
	var requestUrl = "cancel_booking.php?id=" + id + "&auth=" + auth + "&reason=mobile" ;
	XHR.open("GET", requestUrl, true) ;
	XHR.send(null) ;

}

function abandonCancel() {
	document.getElementById('confirmCancellation').style.visibility = 'hidden' ;
	document.getElementById('confirmCancellation').style.display = 'none' ;
	document.getElementById('bookingTable').style.visibility = 'visible' ;
	document.getElementById('bookingTable').style.display = 'table' ;
	document.getElementById('cancelButton').style.visibility = 'visible' ;
	document.getElementById('cancelButton').style.display = 'inline' ;
}

function cancelFirstClick () {
	document.getElementById('confirmCancellation').style.visibility = 'visible' ;
	document.getElementById('confirmCancellation').style.display = 'block' ;
	document.getElementById('bookingTable').style.visibility = 'hidden' ;
	document.getElementById('bookingTable').style.display = 'none' ;
	document.getElementById('cancelButton').style.visibility = 'hidden' ;
	document.getElementById('cancelButton').style.display = 'none' ;
}

function createBooking() {
	var plane = document.getElementById("planeSelect").value ;
	var bookingStart = document.getElementById("startDayInput").value ;
	bookingStart += ' ' + document.getElementById("startHourInput").value + ":00";
	var bookingEnd = document.getElementById("endDayInput").value ;
	bookingEnd += ' ' + document.getElementById("endHourInput").value + ":00";
	var comment = document.getElementById("commentTextArea").value ;
	var pilotId = document.getElementById("pilotSelect").value ;
	var instructorId = document.getElementById("instructorSelect").value ;
	var departingAirport = document.getElementById("departingAirport").value ;
	var destinationAirport = document.getElementById("destinationAirport").value  ;
	var via1Airport = document.getElementById("via1Airport").value  ;
	var via2Airport = document.getElementById("via2Airport").value  ;
	// Display the spinner if any
	var spinnerElement = document.getElementById('spinner') ;
	if (spinnerElement) spinnerElement.classList.remove('d-none');

	var XHR=new XMLHttpRequest();
	XHR.onreadystatechange = function() {
		if(this.readyState  == 4) {
			if(this.status  == 200) {
				// Hide the spinner if any
				var spinnerElement = document.getElementById('spinner') ;
				if (spinnerElement) spinnerElement.classList.add('d-none');
				try {
					var response = eval('(' + this.responseText.trim() + ')') ;
				} catch(err) {
					return ;
				}
				if (response.error != '') {
					document.getElementById("bookingMessageSpan").innerHTML = response.error ;
					document.getElementById("bookingMessageDiv").className = 'alert alert-warning alert-dismissible' ;
				} else {
					document.getElementById("bookingMessageSpan").innerHTML = response.message ;
					document.getElementById("bookingMessageDiv").className = 'alert alert-success  alert-dismissible' ;
				}
				document.getElementById("bookingMessageDiv").style.visibility = 'visible' ;
				document.getElementById("bookingMessageDiv").style.display = 'block' ;
			}
		}
	}
	if (userIsInstructor)
		bookingType = bookingTypeInstructor ;
	else if (userIsAdmin)
		bookingType = bookingTypeAdmin ;
	else
		bookingType = bookingTypePilot ;
	var requestUrl = "create_booking.php?plane=" + plane + '&pilotId=' + pilotId +  '&instructorId=' + instructorId +
		'&start=' + bookingStart + '&end=' + bookingEnd +
		'&type=' + bookingType + '&comment=' + encodeURIComponent(comment) + 
		'&fromApt=' + encodeURIComponent(departingAirport) + '&toApt=' + encodeURIComponent(destinationAirport) +
		'&via1Apt=' + encodeURIComponent(via1Airport) + '&via2Apt=' + encodeURIComponent(via2Airport) ;
	XHR.open("GET", requestUrl, true) ;
	XHR.send(null) ;
}

function modifyBooking(id, auth) {
	var plane = document.getElementById("planeSelect").value ;
	var bookingStart = document.getElementById("startDayInput").value ;
	bookingStart += ' ' + document.getElementById("startHourInput").value + ":00";
	var bookingEnd = document.getElementById("endDayInput").value ;
	bookingEnd += ' ' + document.getElementById("endHourInput").value + ":00";
	var comment = document.getElementById("commentTextArea").value ;
	var pilotId = document.getElementById("pilotSelect").value ;
	var instructorId = document.getElementById("instructorSelect").value ;
	var departingAirport = document.getElementById("departingAirport").value ;
	var destinationAirport = document.getElementById("destinationAirport").value  ;
	var via1Airport = document.getElementById("via1Airport").value  ;
	var via2Airport = document.getElementById("via2Airport").value  ;

	var XHR=new XMLHttpRequest();
	XHR.onreadystatechange = function() {
		if(this.readyState  == 4) {
			if(this.status  == 200) {
				try {
					var response = eval('(' + this.responseText.trim() + ')') ;
				} catch(err) {
					return ;
				}
				if (response.error != '') {
					document.getElementById("bookingMessageSpan").innerHTML = response.error ;
					document.getElementById("bookingMessageDiv").className = 'alert alert-warning alert-dismissible' ;
				} else {
					document.getElementById("bookingMessageSpan").innerHTML = response.message ;
					document.getElementById("bookingMessageDiv").className = 'alert alert-success  alert-dismissible' ;
				}
				document.getElementById("bookingMessageDiv").style.visibility = 'visible' ;
				document.getElementById("bookingMessageDiv").style.display = 'block' ;
			}
		}
	}
	var requestUrl = "modify_booking.php?booking=" + id + "&plane=" + plane + '&pilotId=' + pilotId + '&instructorId=' + instructorId +
		'&start=' + bookingStart + '&end=' + bookingEnd +
		'&comment=' + encodeURIComponent(comment) + 
		'&fromApt=' + encodeURIComponent(departingAirport) + '&toApt=' + encodeURIComponent(destinationAirport) +
		'&via1Apt=' + encodeURIComponent(via1Airport) + '&via2Apt=' + encodeURIComponent(via2Airport) ;
	XHR.open("GET", requestUrl, true) ;
	XHR.send(null) ;
}

function prefillDropdownMenus(selectName, valuesArray, selectedValue) {
	var select = document.getElementsByName(selectName)[0] ;

	for (var i = 0; i < valuesArray.length; i++) {
		var option = document.createElement("option");
		if ('last_name' in valuesArray[i])
			option.innerHTML = valuesArray[i].last_name + ' ' + valuesArray[i].first_name ;
		else
			option.innerHTML = valuesArray[i].name ;
		option.value = valuesArray[i].id ;
		if (valuesArray[i].id == selectedValue) {
			option.selected = true ;
			option.innerHTML = option.innerHTML + '    &#8964;' ;
		} else {
			option.selected = false ;
		}
		select.add(option) ;
	}
}

function listenBootstrapModal() {
	var dynamicModal = document.getElementById('dynamicModal');
	dynamicModal.addEventListener('show.bs.modal', function (event) {	
		// Reset the modal content
		var modalTitleElement = dynamicModal.querySelector('.modal-title');
		var modalBodyElement = dynamicModal.querySelector('.modal-body');
		modalTitleElement.textContent = '';
		modalBodyElement.innerHTML = '<p>Chargement du contenu...</p>'; // Show loading message while fetching
		// Button that triggered the modal
		var button = event.relatedTarget;

		// Extract info from data-bs-* attributes
		var contentUrl = button.getAttribute('data-content-url');
		var modalTitle = button.getAttribute('data-modal-title');

		// Update the modal's content.
		modalTitleElement.textContent = modalTitle;
		modalBodyElement.innerHTML = '<p>Chargement du contenu...</p>'; // Show loading message while fetching

		if (contentUrl) {
			fetch(contentUrl)
				.then(response => {
					if (!response.ok) {
						throw new Error('Network response for dynamic model was not ok ' + response.statusText);
					}
					return response.text(); // Get the response as plain text/HTML
				})
				.then(data => {
					modalBodyElement.innerHTML = data; // Insert fetched HTML into modal body
				})
				.catch(error => {
					console.error('Error fetching content for dynamic modal:', error);
					modalBodyElement.innerHTML = '<p class="text-danger">Impossible de charger le contenu. Essayer à nouveau plus tard.</p>';
				});
		} else {
			modalBodyElement.innerHTML = '<p class="text-danger">URL de contenu non spécifiée.</p>';
		}
	});
}

function init() {
	// Fill in the Planes dropdown menu with the content of data/planes.js

	lastPart = window.location.pathname.split('/').filter(Boolean).pop() || '/';
	var planesDropdown = document.getElementById('planesDropdown') ;
	if (planesDropdown) {
		for (var plane = 0; plane < planes.length; plane++) {
			var option = document.createElement('li');
			option.innerHTML = '<a class="dropdown-item" href="mobile_plane.php?plane=' + planes[plane].name + '">' + planes[plane].name;
			planesDropdown.appendChild(option) ;
		}
	}
	// same for allPlanes
	var allPlanesDropdown = document.getElementById('allPlanesDropdown') ;
	if (allPlanesDropdown) {
		for (var plane = 0; plane < allPlanes.length; plane++) {
			var option = document.createElement('li');
			option.innerHTML = '<a class="dropdown-item" href="mobile_plane.php?plane=' + allPlanes[plane].name + '">' + allPlanes[plane].name;
			allPlanesDropdown.appendChild(option) ;
		}
	}
	// And for the dropdown select of planes
	var planeSelect = document.getElementById('planeSelect') ;
	if (planeSelect && typeof planes !== 'undefined') {
	// Dropdown selected the plane
		// Initiliaze planeSelect from data/planes.js
		for (var i = 0; i < planes.length; i++) {
				var option = document.createElement("option");
				option.innerHTML = planes[i].name ;
				option.value = planes[i].id ;
				planeSelect.add(option) ;
		}
		if (typeof selectedPlane !== 'undefined' && selectedPlane != null)
			planeSelect.value = selectedPlane ;
	}

	var pilotSelect = document.getElementById('pilotSelect') ;
	if (pilotSelect) {
	// Dropdown selected the pilot
	// TODO should it rather be from data/pilots.js ?
		// Initiliaze pilotSelect from data/members.js
		for (var member = 0; member < members.length; member++) {
				if (pilotSelect.getAttribute('data-paid-membership') && pilotSelect.getAttribute('data-paid-membership') === 'true' && !members[member].membership)
					continue; // Skip unpaid members
				var option = document.createElement("option");
				if (members[member].last_name == '')
						option.innerHTML = members[member].name ;
				else
						option.innerHTML = members[member].last_name + ', ' + members[member].first_name ;
				if (members[member].student) {  // Add a student icon was &#x1f4da;
						option.innerHTML += ' &#x1F393;' ;
				}
				option.value = members[member].id ;
				pilotSelect.add(option) ;
		}
		pilotSelect.value = selectedUserId ;
		pilotSelect.disabled = ! (userIsAdmin || userIsInstructor || lastPart == 'mobile_profile.php') ;
	}

	var memberSelect = document.getElementById('memberSelect') ;
	if (memberSelect) {
	// Dropdown selected the member
		// Initiliaze memberSelect from members.js
		for (var member = 0; member < members.length; member++) {
				if (memberSelect.getAttribute('data-paid-membership') && memberSelect.getAttribute('data-paid-membership') === 'true' && !members[member].membership)
					continue; // Skip unpaid members
				var option = document.createElement("option");
				if (members[member].last_name == '')
						option.innerHTML = members[member].name ;
				else
						option.innerHTML = members[member].last_name + ', ' + members[member].first_name ;
				if (members[member].student) {  // Add a student icon was &#x1f4da;
						option.innerHTML += ' &#x1F393;' ;
				}
				option.value = members[member].id ;
				memberSelect.add(option) ;
		}
		memberSelect.value = selectedUserId ;
		memberSelect.disabled = ! (userIsAdmin || userIsInstructor || lastPart == 'mobile_profile.php') ;
	}

	var instructorSelect = document.getElementById('instructorSelect') ;
	if (instructorSelect && typeof instructors !== 'undefined') {
	// Dropdown selected the instructor
		// Initiliaze instructorSelect from data/members.js
		for (var i = 0; i < instructors.length; i++) {
				var option = document.createElement("option");
				option.innerHTML = instructors[i].name ;
				option.value = instructors[i].id ;
				instructorSelect.add(option) ;
		}
	}

	// Replace the generic HTML title but a more specific one based on the 2nd <h2> tag (the first one is used by the banner)
	var h2Tag = document.getElementsByTagName('h2')[1] ;
	if (h2Tag) {
		var titleString = h2Tag.innerText ;
		if (titleString)
			document.title = titleString ;
	}
	listenBootstrapModal() ; // Listen to the Bootstrap modal events
	if (window.location.search.search('kiosk') >= 0) {
		// Hide the main Navbar
		var elem = document.getElementById('navBarId') ;
		if (elem)
			elem.style.display = 'none' ;
		var kioskURIs = [ 
//			{ path: 'mobile_metar.php', duration: 10},			
//			{ path: 'mobile_webcam.php?cam=1', duration: 10}, // Seems to often cause time-out
// Removing map as WebGL does not work on the old Ubuntu in the clubhouse (the NVIDIA card is too old and the 'nouveau' driver is buggy
			{ path: 'mobile_fleet_map_no_gl.php', duration: 10}, 
			{ path: 'mobile_ephemerides.php', duration: 15},
			{ path: 'mobile_dept_board.php', duration: 7},
			{ path: 'mobile_local_flights_no_gl.php', duration: 15}, // Local flights map without WebGL, hence, should work on the old Ubuntu in the clubhouse
			{ path: 'mobile_wx_map.php', duration: 15},
//			{ path: 'mobile_mymap.php?user=all&period=1m&auth=3293a7509955277ae6b674be7898bab9', duration: 15},
		] ;
		var thisPath = window.location.pathname.substring(window.location.pathname.lastIndexOf('/')+1) ; // Extract the script name
		var currentIndex = kioskURIs.findIndex(function (kioskURI) { 
			return kioskURI.path.split('?')[0] == thisPath ; // Ignoring the query string. TODO not perfect as cam=0 and cam=1 look the same then...
		}) ;
		var duration, nextURI ;
		if (currentIndex >= 0) {
			duration = kioskURIs[currentIndex].duration ;
			nextURI = kioskURIs[(currentIndex + 1) % kioskURIs.length].path ; // Loop around
		} else { // Current page is not part of the kiosk loop (e.g., commented out above): stay a bit then join the loop at the default page
			duration = 7 ;
			nextURI = 'mobile_dept_board.php' ;
		}
		// Redirect to the next page after the specified duration
		setTimeout(function () { 
				window.location.href = nextURI + (nextURI.includes('?') ? '&kiosk' : '?kiosk') ;
			},
			duration * 1000) ;
	}
}

async function getDeviceBrowserLabel() {
  const os = await detectOS();
  const browser = detectBrowser();
  const formFactor = detectFormFactor();
  const displayMode = detectDisplayMode();
  return `${os} · ${browser} · ${formFactor} · ${displayMode}`;
}

function detectBrowser() {
  // Modern path
  if ('userAgentData' in navigator) {
    const brands = navigator.userAgentData.brands;
    const main = brands.find(b => !/^Not.A.Brand/.test(b.brand)) ?? brands[0];
    return main.brand;
  }

  // Legacy fallback
  const ua = navigator.userAgent;
  if (/Edg\//.test(ua)) return 'Microsoft Edge';
  if (/OPR\//.test(ua)) return 'Opera';
  if (/Firefox\//.test(ua)) return 'Firefox';
  if (/Chrome\//.test(ua)) return 'Google Chrome';
  if (/Safari\//.test(ua)) return 'Safari';

  return 'Unknown';
}

async function detectOS() {
  if ('userAgentData' in navigator) {
    return navigator.userAgentData.platform;
  }

  const ua = navigator.userAgent;

  if (/Windows/.test(ua)) return 'Windows';
  if (/Mac OS X/.test(ua) && !/like Mac OS X/.test(ua)) return 'macOS';
  if (/Android/.test(ua)) return 'Android';
  if (/iPhone|iPad|iPod/.test(ua)) return 'iOS';
  if (/Linux/.test(ua)) return 'Linux';

  return 'Unknown OS';
}

function detectFormFactor() {
  if ('userAgentData' in navigator) {
    return navigator.userAgentData.mobile ? 'mobile' : 'desktop';
  }

  return /Mobi|Android|iPhone|iPad/.test(navigator.userAgent)
    ? 'mobile'
    : 'desktop';
}

function detectDisplayMode() {
  if (window.matchMedia('(display-mode: standalone)').matches) {
    return 'PWA';
  }

  // iOS legacy
  if (window.navigator.standalone === true) {
    return 'PWA';
  }

  return 'browser';
}