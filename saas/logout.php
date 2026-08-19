<?php
declare(strict_types=1);require_once dirname(__DIR__).'/app/bootstrap.php';\App\Core\SaasAuth::logout();redirect('saas/login.php');
