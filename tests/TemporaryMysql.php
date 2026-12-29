<?php

namespace Tests;

use PDO;
use PDOException;
use RuntimeException;

/**
 * A MySQL server only for the tests: started in a temporary folder, stopped and deleted afterwards. The MySQL server
 * of this computer is never used, so no test database has to exist there.
 *
 * TEST_MYSQL_PORT uses a temporary server that runs already; TEST_PART (1 to 9) lets several runs share it.
 */
final class TemporaryMysql
{
    private const PREFIX = 'playsphere-tests-';

    private const USER = 'playsphere_app';

    public static function start(): void
    {
        $port = (int) getenv('TEST_MYSQL_PORT');

        if (! $port) {
            self::removeOldFolders();
            $port = self::startServer();
            self::set('TEST_MYSQL_PORT', (string) $port);
        }

        $database = 'playsphere_tests'.(preg_match('/^[1-9]$/D', (string) getenv('TEST_PART')) ? '_'.getenv('TEST_PART') : '');
        self::createDatabase(self::connect($port), $database);

        foreach (['DB_URL' => '', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => (string) $port, 'DB_DATABASE' => $database, 'DB_USERNAME' => self::USER, 'DB_PASSWORD' => ''] as $name => $value) {
            self::set($name, $value);
        }
    }

    /** True only for a server whose files are in the temporary folder of this computer. */
    public static function isTemporary(string $folder): bool
    {
        $plain = fn (string $path) => strtolower(rtrim(str_replace('\\', '/', $path), '/')).'/';

        return str_starts_with($plain($folder), $plain((string) realpath(sys_get_temp_dir())));
    }

    private static function startServer(): int
    {
        $program = self::program();
        $folder = realpath(sys_get_temp_dir()).DIRECTORY_SEPARATOR.self::PREFIX.bin2hex(random_bytes(6));
        mkdir($folder);
        $data = '--datadir='.$folder.DIRECTORY_SEPARATOR.'data';
        $log = $folder.DIRECTORY_SEPARATOR.'server.log';

        // a free port, chosen by the system
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        proc_close(self::run([$program, '--no-defaults', '--initialize-insecure', $data], $log));
        $server = self::run([
            $program, '--no-defaults', $data, "--port=$port", '--bind-address=127.0.0.1', '--mysqlx=OFF', '--skip-log-bin',
            '--innodb-flush-log-at-trx-commit=2', '--innodb-redo-log-capacity=32M', '--innodb-buffer-pool-size=64M', '--performance-schema=OFF', '--console',
        ], $log);

        register_shutdown_function(function () use ($server, $port, $folder) {
            try {
                self::connect($port)->exec('SHUTDOWN');
            } catch (PDOException) {
                proc_terminate($server);
            }
            proc_close($server);
            self::remove($folder);
        });

        for ($i = 0; $i < 150; $i++) {
            try {
                self::connect($port);

                return $port;
            } catch (PDOException) {
                if (! proc_get_status($server)['running']) {
                    break;
                }
                usleep(200_000);
            }
        }

        throw new RuntimeException("The temporary MySQL server did not start:\n".substr((string) file_get_contents($log), -1500));
    }

    /** The same rights as on the real server, and a foreign database to prove that it stays closed. */
    private static function createDatabase(PDO $root, string $database): void
    {
        if (! self::isTemporary((string) $root->query('select @@datadir')->fetchColumn())) {
            throw new RuntimeException('Stopped for safety: TEST_MYSQL_PORT is not a temporary MySQL server.');
        }

        $user = "'".self::USER."'@'127.0.0.1'";
        $root->exec("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
        $root->exec('CREATE DATABASE IF NOT EXISTS `playsphere`');
        $root->exec('CREATE TABLE IF NOT EXISTS `playsphere`.`users` (id INT PRIMARY KEY)');
        $root->exec("CREATE USER IF NOT EXISTS $user IDENTIFIED BY ''");
        $root->exec('GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES ON `'.str_replace('_', '\_', $database)."`.* TO $user");
    }

    private static function connect(int $port): PDO
    {
        return new PDO("mysql:host=127.0.0.1;port=$port", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
    }

    /** @return resource */
    private static function run(array $command, string $log)
    {
        $pipes = [];
        $process = proc_open($command, [['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], ['file', $log, 'a'], ['file', $log, 'a']], $pipes, null, null, ['bypass_shell' => true]);

        return $process ?: throw new RuntimeException('The program mysqld could not be started.');
    }

    private static function program(): string
    {
        $file = PHP_OS_FAMILY === 'Windows' ? 'mysqld.exe' : 'mysqld';
        $places = array_map(fn (string $folder) => $folder.DIRECTORY_SEPARATOR.$file, explode(PATH_SEPARATOR, (string) getenv('PATH')));
        $laragon = array_merge(glob('D:/laragon/bin/mysql/*/bin/mysqld.exe') ?: [], glob('C:/laragon/bin/mysql/*/bin/mysqld.exe') ?: []);

        foreach (array_filter([getenv('TEST_MYSQLD'), ...$places, ...array_reverse($laragon), '/usr/sbin/mysqld']) as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        throw new RuntimeException('The tests need the program mysqld of MySQL 8. Set TEST_MYSQLD to its full path.');
    }

    /** Folders that stayed behind because a run was stopped by force. */
    private static function removeOldFolders(): void
    {
        foreach (glob(sys_get_temp_dir().DIRECTORY_SEPARATOR.self::PREFIX.'*', GLOB_ONLYDIR) ?: [] as $folder) {
            if (filemtime($folder) < time() - 86400) {
                self::remove($folder);
            }
        }
    }

    private static function remove(string $folder): void
    {
        foreach (array_diff(scandir($folder) ?: [], ['.', '..']) as $name) {
            $path = $folder.DIRECTORY_SEPARATOR.$name;
            is_dir($path) && ! is_link($path) ? self::remove($path) : @unlink($path);
        }
        @rmdir($folder);
    }

    private static function set(string $name, string $value): void
    {
        putenv("$name=$value");
        $_ENV[$name] = $_SERVER[$name] = $value;
    }
}
