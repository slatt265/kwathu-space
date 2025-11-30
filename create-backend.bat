@echo off

mkdir kwathuspace-backend
cd kwathuspace-backend

mkdir src\Config
mkdir src\Controllers
mkdir src\Models
mkdir src\Middleware
mkdir src\Services
mkdir src\Utils
mkdir src\Exceptions
mkdir routes
mkdir public\uploads\properties
mkdir public\uploads\documents
mkdir public\uploads\avatars
mkdir tests\Unit
mkdir tests\Integration
mkdir scripts\migrations
mkdir scripts\backups
mkdir docs

type nul > .env.example
type nul > .htaccess
type nul > composer.json
type nul > composer.lock
type nul > index.php
type nul > README.md

type nul > src\Config\Database.php
type nul > src\Config\Cors.php
type nul > src\Config\Environment.php

type nul > src\Controllers\AuthController.php
type nul > src\Controllers\PropertyController.php
type nul > src\Controllers\UserController.php
type nul > src\Controllers\PaymentController.php
type nul > src\Controllers\VerificationController.php
type nul > src\Controllers\AdminController.php

type nul > src\Models\User.php
type nul > src\Models\Property.php
type nul > src\Models\Payment.php
type nul > src\Models\Verification.php
type nul > src\Models\BaseModel.php

type nul > src\Middleware\AuthMiddleware.php
type nul > src\Middleware\ValidationMiddleware.php
type nul > src\Middleware\RateLimitMiddleware.php
type nul > src\Middleware\CorsMiddleware.php

type nul > src\Services\AuthService.php
type nul > src\Services\PaymentService.php
type nul > src\Services\EmailService.php
type nul > src\Services\FileUploadService.php
type nul > src\Services\SmsService.php
type nul > src\Services\VerificationService.php

type nul > src\Utils\Response.php
type nul > src\Utils\Validator.php
type nul > src\Utils\Security.php
type nul > src\Utils\Helpers.php
type nul > src\Utils\Logger.php

type nul > src\Exceptions\ApiException.php
type nul > src\Exceptions\ValidationException.php
type nul > src\Exceptions\AuthException.php

type nul > routes\api.php
type nul > routes\web.php
type nul > routes\auth.php

type nul > public\index.php
type nul > public\.htaccess

type nul > tests\Unit\UserTest.php
type nul > tests\Unit\PropertyTest.php
type nul > tests\Integration\AuthTest.php
type nul > tests\Integration\PaymentTest.php

type nul > scripts\setup-database.sql

type nul > docs\API.md
type nul > docs\SETUP.md
type nul > docs\SECURITY.md

echo Project structure created successfully!