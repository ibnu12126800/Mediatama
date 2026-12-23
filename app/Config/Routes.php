<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->post('login', 'Home::login');
$routes->post('logout', 'Home::logout');
$routes->post('customer', 'Home::customer');
$routes->post('video', 'Home::video');
$routes->post('hapus/(customer|video)/(:num)', 'Home::remove/$1/$2');
$routes->post('minta/(:num)', 'Home::ask/$1');
$routes->post('setujui/(:num)', 'Home::approve/$1');
$routes->get('tonton/(:num)', 'Home::stream/$1');
