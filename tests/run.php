<?php

declare(strict_types=1);

use App\Autoloader;
use Tests\Integration\AccountRecoveryFlowTest;
use Tests\Integration\EndToEndFlowTest;
use Tests\Security\FormSecurityTest;
use Tests\TestRunner;
use Tests\Unit\AccountRecoveryTest;
use Tests\Unit\AdminServiceTest;
use Tests\Unit\AuthServiceTest;
use Tests\Unit\BookingCancellationTest;
use Tests\Unit\BookingServiceTest;
use Tests\Unit\NotificationServiceTest;
use Tests\Unit\ReviewServiceTest;
use Tests\Unit\SchemaMigrationTest;
use Tests\Unit\TranslatorTest;

$basePath = dirname(__DIR__);
require_once $basePath . '/src/Autoloader.php';
Autoloader::register($basePath);

require_once __DIR__ . '/TestRunner.php';
require_once __DIR__ . '/TestCase.php';
require_once __DIR__ . '/Unit/SchemaMigrationTest.php';
require_once __DIR__ . '/Unit/TranslatorTest.php';
require_once __DIR__ . '/Unit/AuthServiceTest.php';
require_once __DIR__ . '/Unit/BookingCancellationTest.php';
require_once __DIR__ . '/Unit/BookingServiceTest.php';
require_once __DIR__ . '/Unit/ReviewServiceTest.php';
require_once __DIR__ . '/Unit/NotificationServiceTest.php';
require_once __DIR__ . '/Unit/AdminServiceTest.php';
require_once __DIR__ . '/Unit/AccountRecoveryTest.php';
require_once __DIR__ . '/Security/FormSecurityTest.php';
require_once __DIR__ . '/Integration/EndToEndFlowTest.php';
require_once __DIR__ . '/Integration/AccountRecoveryFlowTest.php';

$runner = new TestRunner();
$exitCode = $runner->run([
    SchemaMigrationTest::class,
    TranslatorTest::class,
    AuthServiceTest::class,
    BookingCancellationTest::class,
    BookingServiceTest::class,
    ReviewServiceTest::class,
    NotificationServiceTest::class,
    AdminServiceTest::class,
    AccountRecoveryTest::class,
    FormSecurityTest::class,
    EndToEndFlowTest::class,
    AccountRecoveryFlowTest::class,
]);

exit($exitCode);
