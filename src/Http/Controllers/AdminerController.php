<?php

namespace Onecentlin\Adminer\Http\Controllers;

use Illuminate\Routing\Controller;

class AdminerController extends Controller
{
    protected $adminer;
    protected $version;

    public function __construct()
    {
        // add custom middleware to restrict access permission
        $this->middleware(config('adminer.middleware', 'adminer'));

        // adminer version
        $this->version = '5.0.4';
        // default adminer
        $this->adminer = $this->getAdminerFileName();
    }

    public function index()
    {
        // Autologin
        $db_connection = config('database.default');
        if (config('adminer.autologin') && empty($_POST['auth']) && empty($_POST['logout']) && empty($_COOKIE['adminer_sid'])) {
            $driver = config("database.connections.{$db_connection}.driver");
            $host = config("database.connections.{$db_connection}.host");
            $port = config("database.connections.{$db_connection}.port");

            $_POST['auth']['driver'] = $this->getDatabaseDriver($driver);
            $_POST['auth']['server'] = $host ? ($port ? $host . ':' . $port : $host) : '';
            $_POST['auth']['db'] = (string) config("database.connections.{$db_connection}.database");
            $_POST['auth']['username'] = (string) config("database.connections.{$db_connection}.username");
            $_POST['auth']['password'] = (string) config("database.connections.{$db_connection}.password");
        }

        $locale = strtolower(app()->getLocale());

        // localization
        switch ($locale) {
            case 'zh-tw':
            case 'zh_tw':
            case 'zh-hant':
                $this->adminer = $this->getAdminerFileName('zh-tw');

                break;
        }

        // Ensure Adminer sees the full request URI (including subfolder prefix)
        // so its session/cookie path matches the actual route.
        $uri = request()->getRequestUri();
        $base = rtrim((string) parse_url((string) config('app.url'), PHP_URL_PATH), '/');
        if ($base !== '' && $base !== '/' && !str_starts_with($uri, $base . '/') && $uri !== $base) {
            $uri = $base . $uri;
        }
        $_SERVER['REQUEST_URI'] = $uri;

        include_once __DIR__ . '/../../../resources/plugin-loader.php';
        include_once __DIR__ . '/../../../resources/' . $this->adminer;
    }

    private function getAdminerFileName($locale = 'en')
    {
        return sprintf('adminer-%s-%s.php', $this->version, strtolower($locale));
    }

    /**
     * Mapping laravel connection driver to adminer driver
     *
     * @param $driver
     * @return string
     */
    private function getDatabaseDriver($driver)
    {
        /*
            Adminer driver options

            <option value="server">MySQL</option>
            <option value="sqlite">SQLite 3</option>
            <option value="sqlite2">SQLite 2</option>
            <option value="pgsql">PostgreSQL</option>
            <option value="oracle">Oracle (beta)</option>
            <option value="mssql">MS SQL (beta)</option>
            <option value="firebird">Firebird (alpha)</option>
            <option value="simpledb">SimpleDB</option>
            <option value="mongo">MongoDB</option>
            <option value="elastic">Elasticsearch (beta)</option>
            <option value="clickhouse">ClickHouse (alpha)</option>
        */

        switch ($driver) {
            case 'mysql':
                return 'server';
            case 'sqlsrv':
                return 'mssql';
            default:
                if (is_null($driver)) {
                    return 'server';
                }

                return $driver;
        }
    }
}
