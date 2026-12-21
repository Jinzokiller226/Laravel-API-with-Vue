<?php
use App\Models\User;
use App\Models\Roles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\PatientInfoController;
use App\Http\Controllers\Api\AppointmentController;


// Route::get('/users',function (Request $request) {
//     return User::all();

// });

Route::get('/whoami', fn (Request $r) => [
    'web'      => auth('web')->check(),
    'sanctum'  => auth('sanctum')->check(),
    'cookies'  => array_keys($r->cookies->all()),
]);

Route::apiResource('users', UserController::class);
Route::middleware(['auth:sanctum', 'role:Admin|Branch Manager,web'])->get('/user', function (Request $request) {
    $user = $request->user();
        return response()->json([
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'user' => $user,
        'roles' => $user->getRoleNames(), // Returns a collection of role names
        'permissions' => $user->getAllPermissions()->pluck('name'), // Direct + role permissions
    ]);
    
});
// Route::get('/roles',function (Request $request) {
//     return Roles::all();

// });

// Route Roles
// Public
Route::apiResource('roles', RoleController::class)->only(['show']);

// Protected (Requires valid Sanctum token AND 'admin' role on the 'sanctum' guard)
Route::middleware(['auth:sanctum', 'role:Admin|Branch Manager,web'])->group(function () {
    Route::get('/roles', [RoleController::class, 'index']);
    Route::apiResource('roles', RoleController::class)->only(['store', 'update', 'destroy']);
});

// Route Branches
    // Public
    Route::apiResource('branches', BranchController::class)->only(['show'] );
    Route::middleware('auth:sanctum' , 'role:Admin|Branch Manager,web')->get('/branches', [BranchController::class, 'index']);
    // Route::middleware('auth:sanctum','role:admin')->get('/branches', [BranchController::class, 'index']);
    // Protected
    Route::middleware('auth:sanctum' , 'role:Admin|Branch Manager,web' )->group(function () {
            Route::apiResource('branches', BranchController::class)->only(['store', 'update', 'destroy']);
       });

// Route Doctors
    // Public
    Route::apiResource('doctors', DoctorController::class)->only(['show'] );
    Route::middleware('auth:sanctum' , 'role:Admin|Branch Manager,web' )->get('/doctors', [DoctorController::class, 'index']);
    // Protected
    Route::middleware('auth:sanctum' , 'role:Admin|Branch Manager,web')->group(function () {
            Route::apiResource('doctors', DoctorController::class)->only(['store', 'update', 'destroy']);
       });

// Route Patient_Record
     Route::apiResource('patient-info', PatientInfoController::class)->only(['show'] );
    Route::middleware('auth:sanctum', 'role:Admin|Branch Manager,web')->get('/patient-info', [PatientInfoController::class, 'index']);
    // Protected
    Route::middleware('auth:sanctum', 'role:Admin|Branch Manager,web')->group(function () {
            Route::apiResource('patient-info', PatientInfoController::class)->only(['store', 'update', 'destroy']);
       });

        Route::apiResource('appointments', AppointmentController::class)->only(['show'] );
    Route::middleware('auth:sanctum', 'role:Admin|Branch Manager|Receptionist,web')->get('/appointments', [AppointmentController::class, 'index']);
    // Protected
    Route::middleware('auth:sanctum', 'role:Admin|Branch Manager,web')->group(function () {
            Route::apiResource('appointments', AppointmentController::class)->only(['store', 'update', 'destroy']);
       });


       