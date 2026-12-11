<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->get('api/state', 'Api::state');
$routes->post('api/master/(:segment)', 'Api::createMaster/$1');
$routes->delete('api/master/(:segment)/(:num)', 'Api::deleteMaster/$1/$2');
$routes->post('api/orders', 'Api::createOrder');
$routes->post('api/orders/(:num)/start', 'Api::startOrder/$1');
$routes->post('api/orders/(:num)/production', 'Api::addProduction/$1');
$routes->post('api/orders/(:num)/inspections', 'Api::addInspection/$1');
$routes->post('api/reset', 'Api::reset');
