<?php

namespace App\Controllers;

use App\Libraries\CartService;
use App\Models\CategoryModel;
use App\Models\UserNotificationModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    /**
     * @var CLIRequest|IncomingRequest
     */
    protected $request;

    protected $helpers = ['url', 'form', 'text', 'glow'];

    protected array $sharedData = [];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $user        = current_user();
        $cartService = new CartService();

        $unreadNotif = 0;
        if ($user && ! empty($user['id'])) {
            $unreadNotif = (new UserNotificationModel())
                ->where('user_id', (int) $user['id'])
                ->where('is_read', 0)
                ->countAllResults();
        }

        $this->sharedData = [
            'authUser'       => $user,
            'navCategories'  => (new CategoryModel())->getActiveCategories(),
            'cartCount'      => $cartService->getCartItemCount(),
            'unreadNotif'    => $unreadNotif,
            'storeName'      => glow_setting('store_name', 'GLOW BEAUTY STORE'),
            'announcement'   => glow_setting('announcement_bar', ''),
        ];
    }

    protected function renderFront(string $view, array $data = []): string
    {
        return view($view, array_merge($this->sharedData, $data));
    }
}
