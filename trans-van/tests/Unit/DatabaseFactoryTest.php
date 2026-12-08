<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use PHPUnit\Framework\TestCase;

class DatabaseFactoryTest extends TestCase
{
    public function testRelativeSqlitePathIsResolvedFromProjectRoot(): void
    {
        $projectRoot = dirname(__DIR__, 2);
        $relativePath = 'app/cache/database_factory_' . uniqid('', true) . '.sqlite';
        $databasePath = $projectRoot . DIRECTORY_SEPARATOR . $relativePath;
        $originalDirectory = getcwd();

        $this->assertNotFalse($originalDirectory);

        try {
            chdir(sys_get_temp_dir());

            $database = DatabaseFactory::create(new Config([
                'database' => [
                    'driver' => 'sqlite',
                    'file_path' => $relativePath,
                ],
            ]));

            $database->exec('CREATE TABLE path_check (id INTEGER PRIMARY KEY)');

            $this->assertFileExists($databasePath);
            $this->assertSame(0, (int) $database->fetchField('SELECT COUNT(*) FROM path_check'));
        } finally {
            chdir($originalDirectory);
            if (is_file($databasePath)) {
                unlink($databasePath);
            }
        }
    }
}