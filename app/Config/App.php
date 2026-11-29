<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class App extends BaseConfig
{
    public string $baseURL = 'http://localhost/glow-beauty-store/public/';

    public array $allowedHostnames = [];

    public string $indexPage = '';

    public string $uriProtocol = 'REQUEST_URI';

    public string $permittedURIChars = 'a-z 0-9~%.:_\-';

    public string $defaultLocale = 'id';

    public bool $negotiateLocale = false;

    public array $supportedLocales = ['id', 'en'];

    public string $appTimezone = 'Asia/Jakarta';

    public string $charset = 'UTF-8';

    public bool $forceGlobalSecureRequests = false;

    public array $proxyIPs = [];

    public bool $CSPEnabled = false;

    public function __construct()
    {
        parent::__construct();

        // Dynamically resolve baseURL for Laragon Apache, VirtualHost, or php spark serve
        if (trim($this->baseURL) === '') {
            if (PHP_SAPI !== 'cli' && ! empty($_SERVER['HTTP_HOST']) && preg_match('/^[a-zA-Z0-9.\-:]+$/', $_SERVER['HTTP_HOST'])) {
                $scheme        = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $scriptDir     = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
                $scriptDir     = rtrim($scriptDir, '/');
                $this->baseURL = $scheme . '://' . $_SERVER['HTTP_HOST'] . ($scriptDir !== '' ? $scriptDir . '/' : '/');
            } else {
                $this->baseURL = 'http://localhost/glow-beauty-store/public/';
            }
        }
    }
}
