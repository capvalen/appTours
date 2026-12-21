const base = window.location.hostname === 'grupoeuroandino.com'
	? 'https://grupoeuroandino.com/app/api/'
	: 'http://localhost/appTours/api/';

window.lugarApi = window.lugarApi.replace(/\/+$/, '') + '/';
