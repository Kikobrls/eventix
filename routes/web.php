<?php

declare(strict_types=1);

/** @var App\Core\Router $router */

// ---------------------------------------------------------------------------
// Publik
// ---------------------------------------------------------------------------
$router->get('/', 'HomeController@index');
$router->get('/events', 'EventController@index');
$router->get('/events/{slug}', 'EventController@show');

$router->get('/checkout/{slug}', 'CheckoutController@form');
$router->post('/checkout/{slug}', 'CheckoutController@store');

$router->get('/order-lookup', 'OrderLookupController@index');
$router->post('/order-lookup', 'OrderLookupController@requestAccess');
$router->get('/order/access/{token}', 'OrderAccessController@consume');

$router->get('/order/{code}', 'CheckoutController@show');
$router->get('/payment/{code}', 'PaymentController@instructions');
$router->post('/payment/{code}/proof', 'PaymentController@uploadProof');
$router->get('/payment/{code}/gateway', 'PaymentController@gateway');
$router->get('/payment/{code}/gateway/finish', 'PaymentController@gatewayFinish');
$router->post('/webhook/midtrans', 'PaymentController@webhook', [], false);

$router->get('/ticket/{code}/print', 'TicketController@printAll');
$router->get('/ticket/{code}/pdf', 'TicketController@pdfAll');
$router->get('/ticket/{code}/{ticketId}', 'TicketController@show');
$router->get('/ticket/{code}/{ticketId}/pdf', 'TicketController@pdf');
$router->get('/ticket/{code}/{ticketId}/qr.png', 'TicketController@qr');

// ---------------------------------------------------------------------------
// Autentikasi
// ---------------------------------------------------------------------------
$router->get('/login', 'AuthController@loginForm');
$router->post('/login', 'AuthController@login');
$router->post('/logout', 'AuthController@logout');
$router->get('/forgot-password', 'AuthController@forgotForm');
$router->post('/forgot-password', 'AuthController@forgot');
$router->get('/reset-password', 'AuthController@resetForm');
$router->post('/reset-password', 'AuthController@reset');

// ---------------------------------------------------------------------------
// Profil pengguna internal
// ---------------------------------------------------------------------------
$internal = ['admin', 'kasir', 'petugas'];
$router->get('/profile', 'ProfileController@index', $internal);
$router->post('/profile', 'ProfileController@update', $internal);
$router->post('/profile/password', 'ProfileController@password', $internal);

// ---------------------------------------------------------------------------
// Dashboard Admin
// ---------------------------------------------------------------------------
$admin = ['admin'];
$router->get('/admin', 'Admin\DashboardController@index', $admin);

$router->get('/admin/events', 'Admin\EventController@index', $admin);
$router->get('/admin/events/create', 'Admin\EventController@create', $admin);
$router->post('/admin/events', 'Admin\EventController@store', $admin);
$router->get('/admin/events/{id}/edit', 'Admin\EventController@edit', $admin);
$router->post('/admin/events/{id}', 'Admin\EventController@update', $admin);
$router->post('/admin/events/{id}/status', 'Admin\EventController@status', $admin);
$router->post('/admin/events/{id}/delete', 'Admin\EventController@destroy', $admin);

$router->get('/admin/categories', 'Admin\CategoryController@index', $admin);
$router->post('/admin/categories', 'Admin\CategoryController@store', $admin);
$router->post('/admin/categories/{id}', 'Admin\CategoryController@update', $admin);
$router->post('/admin/categories/{id}/delete', 'Admin\CategoryController@destroy', $admin);

$router->get('/admin/events/{id}/tickets', 'Admin\TicketTypeController@index', $admin);
$router->post('/admin/events/{id}/tickets', 'Admin\TicketTypeController@store', $admin);
$router->post('/admin/ticket-types/{id}', 'Admin\TicketTypeController@update', $admin);
$router->post('/admin/ticket-types/{id}/delete', 'Admin\TicketTypeController@destroy', $admin);

$router->get('/admin/media', 'Admin\MediaController@index', $admin);
$router->post('/admin/media', 'Admin\MediaController@store', $admin);
$router->post('/admin/media/{id}/delete', 'Admin\MediaController@destroy', $admin);

$router->get('/admin/events/{id}/media', 'Admin\EventMediaController@index', $admin);
$router->post('/admin/events/{id}/media', 'Admin\EventMediaController@attach', $admin);
$router->post('/admin/events/{id}/media/{mediaId}/detach', 'Admin\EventMediaController@detach', $admin);

$router->get('/admin/orders', 'Admin\OrderController@index', $admin);
$router->get('/admin/orders/{id}', 'Admin\OrderController@show', $admin);
$router->post('/admin/orders/{id}/cancel', 'Admin\OrderController@cancel', $admin);
$router->post('/admin/orders/{id}/refunds', 'Admin\RefundController@store', $admin);
$router->get('/admin/refunds', 'Admin\RefundController@index', $admin);
$router->post('/admin/refunds/{id}/approve', 'Admin\RefundController@approve', $admin);
$router->post('/admin/refunds/{id}/reject', 'Admin\RefundController@reject', $admin);
$router->post('/admin/refunds/{id}/complete', 'Admin\RefundController@complete', $admin);

$router->get('/admin/payments', 'Admin\PaymentController@index', $admin);
$router->post('/admin/payments/{id}/verify', 'Admin\PaymentController@verify', $admin);
$router->get('/admin/proofs/{id}', 'Admin\PaymentController@proof', $admin);

$router->get('/admin/customers', 'Admin\CustomerController@index', $admin);
$router->get('/admin/checkins', 'CheckinController@history', ['admin', 'petugas']);

$router->get('/admin/users', 'Admin\UserController@index', $admin);
$router->get('/admin/users/create', 'Admin\UserController@create', $admin);
$router->post('/admin/users', 'Admin\UserController@store', $admin);
$router->get('/admin/users/{id}/edit', 'Admin\UserController@edit', $admin);
$router->post('/admin/users/{id}', 'Admin\UserController@update', $admin);
$router->post('/admin/users/{id}/toggle', 'Admin\UserController@toggle', $admin);

$router->get('/admin/reports/sales', 'Admin\ReportController@sales', $admin);
$router->get('/admin/reports/events', 'Admin\ReportController@events', $admin);
$router->get('/admin/reports/payments', 'Admin\ReportController@payments', $admin);
$router->get('/admin/reports/cashiers', 'Admin\ReportController@cashiers', $admin);
$router->get('/admin/reports/ticket-types', 'Admin\ReportController@ticketTypes', $admin);
$router->get('/admin/reports/checkins', 'Admin\ReportController@checkins', $admin);
$router->get('/admin/reports/export', 'Admin\ReportController@export', $admin);

$router->get('/admin/settings', 'Admin\SettingController@index', $admin);
$router->post('/admin/settings', 'Admin\SettingController@update', $admin);
$router->get('/admin/integrations', 'Admin\IntegrationController@index', $admin);
$router->post('/admin/integrations', 'Admin\IntegrationController@update', $admin);
$router->get('/admin/activity', 'Admin\ActivityController@index', $admin);

// ---------------------------------------------------------------------------
// Kasir
// ---------------------------------------------------------------------------
$cashier = ['admin', 'kasir'];
$router->get('/cashier', 'CashierController@index', $cashier);
$router->post('/cashier/sale', 'CashierController@sale', $cashier);
$router->get('/cashier/history', 'CashierController@history', $cashier);
$router->get('/cashier/orders/{id}', 'CashierController@order', $cashier);

// ---------------------------------------------------------------------------
// Petugas Check-in
// ---------------------------------------------------------------------------
$scanner = ['admin', 'petugas'];
$router->get('/checkin', 'CheckinController@index', $scanner);
$router->get('/checkin/scanner', 'CheckinController@scanner', $scanner);
$router->post('/checkin/scan', 'CheckinController@scan', $scanner);
$router->get('/checkin/history', 'CheckinController@history', $scanner);
