<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ThrottleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $throttler = service('throttler');
        $limit     = isset($arguments[0]) ? (int) $arguments[0] : 20;
        $seconds   = isset($arguments[1]) ? (int) $arguments[1] : 60;

        $ip  = $request->getIPAddress();
        $uri = trim($request->getUri()->getPath(), '/');
        $key = 'rate_' . md5($ip . '|' . $uri);

        if ($throttler->check($key, $limit, $seconds) === false) {
            if ($request->isAJAX() || str_starts_with($uri, 'api/') || str_starts_with($uri, 'webhook/')) {
                return service('response')
                    ->setStatusCode(429)
                    ->setJSON([
                        'status'  => false,
                        'message' => 'Terlalu banyak permintaan. Silakan coba lagi dalam beberapa saat.',
                    ]);
            }

            return redirect()->back()->with('error', 'Terlalu banyak percobaan. Silakan tunggu beberapa saat sebelum mencoba lagi.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
