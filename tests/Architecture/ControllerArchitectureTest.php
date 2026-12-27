<?php

/**
 * Controller Architecture Tests
 *
 * These tests enforce controller conventions across the application.
 * They ensure proper separation between Inertia and API controllers.
 */

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\PushSubscriptionController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Controller;

/*
|--------------------------------------------------------------------------
| Base Controller Tests
|--------------------------------------------------------------------------
*/

arch('all controllers extend base Controller')
    ->expect('App\Http\Controllers')
    ->classes()
    ->toExtend(Controller::class);

/*
|--------------------------------------------------------------------------
| Admin Controller Tests
|--------------------------------------------------------------------------
*/

// Note: Some admin controllers that only return JSON (PushSubscriptionController)
// may extend Controller directly. AuthController is also special.
// These are exceptions to the AdminController rule.
arch('admin controllers extend AdminController')
    ->expect('App\Http\Controllers\Admin')
    ->classes()
    ->toExtend(AdminController::class)
    ->ignoring([
        PushSubscriptionController::class,
        AuthController::class,
    ]);
