<?php
/**
 * StudyBuddy – Route Definitions (Reserved)
 *
 * This file is reserved for a future front-controller router.
 * Currently the app uses file-based routing via /public/pages/.
 *
 * Planned structure when router is implemented:
 *
 * Route::get('/',                    'HomeController@index');
 *
 * // Auth
 * Route::get('/auth/login',          'AuthController@loginForm');
 * Route::post('/auth/login',         'AuthController@login');
 * Route::get('/auth/register',       'AuthController@registerForm');
 * Route::post('/auth/register',      'AuthController@register');
 * Route::get('/auth/logout',         'AuthController@logout');
 *
 * // Student
 * Route::get('/student/dashboard',   'StudentController@dashboard');
 * Route::get('/student/tutors',      'StudentController@tutors');
 * Route::get('/student/book',        'StudentController@bookForm');
 * Route::post('/student/book',       'StudentController@book');
 * Route::get('/student/bookings',    'StudentController@bookings');
 * Route::post('/student/cancel',     'StudentController@cancel');
 *
 * // Tutor
 * Route::get('/tutor/dashboard',     'TutorController@dashboard');
 * Route::get('/tutor/schedule',      'TutorController@schedule');
 * Route::post('/tutor/schedule',     'TutorController@saveSchedule');
 * Route::get('/tutor/sessions',      'TutorController@sessions');
 * Route::post('/tutor/sessions',     'TutorController@handleSession');
 *
 * // Admin
 * Route::get('/admin/dashboard',     'AdminController@dashboard');
 * Route::get('/admin/users',         'AdminController@users');
 * Route::post('/admin/users',        'AdminController@handleUser');
 * Route::get('/admin/bookings',      'AdminController@bookings');
 * Route::post('/admin/bookings',     'AdminController@handleBooking');
 * Route::get('/admin/tutors',        'AdminController@tutors');
 * Route::post('/admin/tutors',       'AdminController@handleTutor');
 *
 * // API
 * Route::get('/api/slots',           'ApiController@slots');
 */