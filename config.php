<?php
// Dominio principal del sitio. En Heroku se define con:
//   heroku config:set APP_URL=https://yoliloop.site
// En local (XAMPP) no hace falta definirlo: se usa http://localhost.
define('APP_URL', rtrim(getenv('APP_URL') ?: 'http://localhost', '/'));
define('APP_HOST', parse_url(APP_URL, PHP_URL_HOST) ?: 'localhost');
