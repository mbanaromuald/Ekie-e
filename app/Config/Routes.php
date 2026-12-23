<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setAutoRoute(false);

// Public
$routes->get('/', 'Home::index');
$routes->get('lang/(:alpha)', 'Home::lang/$1');
$routes->get('search', 'Pros::search');
$routes->get('pro/(:num)', 'Pros::show/$1');
$routes->get('plans', 'Home::plans');
$routes->get('api/cities/(:num)', 'Home::cities/$1');
$routes->get('offline', 'Home::offline');
$routes->get('terms', 'Pages::terms');
$routes->get('contract', 'Pages::contract');
$routes->post('consent', 'Pages::consent');
$routes->post('newsletter', 'Pages::newsletter');
$routes->get('report', 'Pages::report');
$routes->post('report', 'Pages::sendReport');
// Contacter un professionnel : ouvert à tous, sans compte (une identité « invité » est créée en coulisses par Messages::contact)
$routes->post('contact/(:num)', 'Messages::contact/$1');
$routes->get('newsletter/unsubscribe/(:segment)', 'Pages::unsubscribe/$1');
$routes->get('news', 'News::index');
$routes->get('news/unsubscribe/(:num)/(:segment)', 'News::unsubscribe/$1/$2');
$routes->get('news/subscribe/(:num)/(:segment)', 'News::resubscribe/$1/$2');
$routes->get('news/(:segment)', 'News::show/$1');
$routes->get('annonces', 'Announcements::index');
$routes->get('annonces/(:num)', 'Announcements::show/$1');
$routes->get('manifest.webmanifest', 'Home::manifest');

// Auth
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::doLogin');
$routes->get('register', 'Auth::register');
$routes->post('register', 'Auth::doRegister');
$routes->get('logout', 'Auth::logout');
$routes->get('g/(:segment)', 'Auth::guest/$1');
$routes->get('verify', 'Auth::verifyForm');
$routes->post('verify', 'Auth::verifyCode');
$routes->post('verify/resend', 'Auth::verifyResend');
$routes->get('forgot-password', 'Auth::forgot');
$routes->post('forgot-password', 'Auth::sendReset');
$routes->get('reset-password', 'Auth::resetForm');
$routes->get('reset-password/(:segment)', 'Auth::resetForm/$1');
$routes->post('reset-password', 'Auth::doReset');

// Messagerie (le professionnel, ou la personne qui a déjà contacté un pro et retrouvée par cookie / lien personnel)
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('messages', 'Messages::index');
    $routes->get('messages/team', 'Messages::team');
    $routes->get('messages/with/(:num)', 'Messages::withUser/$1');
    $routes->get('messages/(:num)', 'Messages::show/$1');
    $routes->post('messages/(:num)/send', 'Messages::send/$1');
    $routes->get('messages/(:num)/poll', 'Messages::poll/$1');
    $routes->post('messages/(:num)/sign', 'Messages::sign/$1');
    $routes->post('messages/(:num)/review', 'Messages::review/$1');
    $routes->get('notifications', 'Account::notifications');
    $routes->get('api/unread', 'Account::unread');
    $routes->post('api/push', 'Account::pushSubscribe'); // notifications push sur ce téléphone
});

// Espace professionnel
$routes->group('pro-area', ['filter' => 'auth:pro'], static function ($routes) {
    $routes->get('/', 'ProArea::dashboard');
    $routes->get('profile', 'ProArea::profile');
    $routes->post('profile', 'ProArea::saveProfile');
    $routes->post('media', 'ProArea::addMedia');
    $routes->post('media/(:num)/delete', 'ProArea::deleteMedia/$1');
    $routes->get('subscribe', 'ProArea::subscribe');
    $routes->post('subscribe', 'ProArea::pay');
    $routes->get('pay/(:segment)', 'ProArea::payStatus/$1');
    $routes->get('pay/(:segment)/check', 'ProArea::payCheck/$1');
    $routes->get('annonces', 'ProAnnouncements::mine'); // opportunités proposées par le pro, publiées après validation de l'admin
    $routes->get('annonces/new', 'ProAnnouncements::create');
    $routes->post('annonces', 'ProAnnouncements::submit');
    $routes->post('annonces/(:num)/delete', 'ProAnnouncements::withdraw/$1');
});

// Paiement (webhook public, vérifié côté serveur)
$routes->match(['get', 'post', 'put'], 'payment/webhook', 'ProArea::webhook'); // PUT : rappel MVola
$routes->match(['get', 'post'], 'campay/webhook', 'ProArea::webhook');
$routes->get('api/assistant', 'Pages::assistant');

// Agents de terrain
$routes->group('agent', ['filter' => 'auth:agent,admin'], static function ($routes) {
    $routes->get('/', 'Agent::index');
    $routes->post('pros', 'Agent::createPro');
});

// Administration
$routes->group('admin', ['filter' => 'auth:admin'], static function ($routes) {
    $routes->get('/', 'Admin::index');
    $routes->get('users', 'Admin::users');
    $routes->get('users/(:num)', 'Admin::userEdit/$1');
    $routes->post('users/(:num)', 'Admin::userSave/$1');
    $routes->post('users/(:num)/delete', 'Admin::userDelete/$1');
    $routes->post('users/(:num)/plan', 'Admin::userPlan/$1');
    $routes->post('users/(:num)/verify-account', 'Admin::userVerifyAccount/$1');
    $routes->post('repair-pros', 'Admin::repairPros');
    $routes->post('users/(:num)/toggle', 'Admin::toggleUser/$1');
    $routes->post('users/(:num)/verify', 'Admin::verify/$1');
    $routes->get('plans', 'Admin::plans');
    $routes->post('plans/(:num)', 'Admin::savePlan/$1');
    $routes->get('payments', 'Admin::payments');
    $routes->post('grant', 'Admin::grant');
    $routes->post('payments/(:num)/cash', 'Admin::cashDecision/$1'); // espèces : encaissé / refusé
    $routes->get('broadcast', 'Admin::broadcast'); // messages aux pros : individuels ou groupés, messagerie et WhatsApp
    $routes->post('broadcast', 'Admin::broadcastSend');
    $routes->get('sms', 'Admin::sms');
    $routes->post('sms/test', 'Admin::smsTest');
    $routes->get('newsletter', 'Admin::newsletter');
    $routes->post('newsletter', 'Admin::newsletterCreate');
    $routes->post('newsletter/test', 'Admin::newsletterTest');
    $routes->post('newsletter/(:num)/send', 'Admin::newsletterSend/$1');
    $routes->get('newsletter/export', 'Admin::newsletterExport');
    $routes->get('annonces', 'AdminAnnouncements::index');
    $routes->get('annonces/new', 'AdminAnnouncements::edit');
    $routes->post('annonces', 'AdminAnnouncements::save');
    $routes->get('annonces/(:num)', 'AdminAnnouncements::edit/$1');
    $routes->post('annonces/(:num)', 'AdminAnnouncements::save/$1');
    $routes->post('annonces/(:num)/delete', 'AdminAnnouncements::delete/$1');
    $routes->post('annonces/(:num)/reject', 'AdminAnnouncements::reject/$1');
    $routes->get('news', 'AdminNews::index');
    $routes->get('news/new', 'AdminNews::edit');
    $routes->post('news', 'AdminNews::save');
    $routes->get('news/(:num)', 'AdminNews::edit/$1');
    $routes->post('news/(:num)', 'AdminNews::save/$1');
    $routes->post('news/(:num)/delete', 'AdminNews::delete/$1');
    $routes->post('news/(:num)/test', 'AdminNews::test/$1');
    $routes->post('news/(:num)/send', 'AdminNews::send/$1');
    $routes->get('professions', 'Admin::professions');
    $routes->post('professions', 'Admin::professionCreate');
    $routes->post('professions/(:num)', 'Admin::professionSave/$1');
    $routes->post('professions/(:num)/merge', 'Admin::professionMerge/$1');
    $routes->post('professions/(:num)/delete', 'Admin::professionDelete/$1');
    $routes->get('reports', 'Admin::reports');
    $routes->post('reports/(:num)', 'Admin::reportUpdate/$1');
    $routes->get('leads', 'Admin::leads');
    $routes->post('leads/(:num)/notify', 'Admin::leadNotify/$1');
    $routes->post('leads/(:num)/close', 'Admin::leadClose/$1');
    $routes->get('categories', 'Admin::categories');
    $routes->post('categories', 'Admin::categoryCreate');
    $routes->post('categories/(:num)', 'Admin::categorySave/$1');
    $routes->post('categories/(:num)/delete', 'Admin::categoryDelete/$1');
    $routes->get('cities', 'Admin::cities');
    $routes->post('cities/import', 'Admin::importCities');
    $routes->post('cities/add', 'Admin::addCity');
    $routes->get('settings', 'Admin::settings');
    $routes->post('settings', 'Admin::saveSettings');
    $routes->get('assistant', 'Admin::assistant');
    $routes->post('assistant', 'Admin::assistantSave');
    $routes->post('assistant/test', 'Admin::assistantTest');
});
