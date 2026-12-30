<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Services\Cms\ContentRepository;
use App\Services\Analytics\ProductMetricsService;
use App\Services\Catalog\PcCompatibilityService;
use App\Services\Payments\PayPalClient;
use App\Services\Security\Csrf;
use App\Support\Flash;
use App\Support\Session;

final class PageController extends Controller
{
    private ContentRepository $content;

    public function __construct()
    {
        $this->content = new ContentRepository();
    }

    public function home(): void
    {
        $settings = $this->content->getSettings();
        $products = $this->content->getHomeProducts();

        $this->view('public/home', compact('settings', 'products'));
    }

    public function products(): void
    {
        $counts = $this->content->productCategoryCounts();
        $subcats = $this->content->productSubcategories();
        $catalog = \App\Support\CatalogPage::search($this->content, $_GET);
        $this->view('public/products', compact('counts', 'subcats', 'catalog'));
    }

    public function loadProducts(): void
    {
        $catalog = \App\Support\CatalogPage::search($this->content, $_GET);
        ob_start();
        \App\Core\View::renderPartial('public/partials/product-grid', ['items' => $catalog['items']]);
        $html = ob_get_clean();
        Response::json([
            'html'    => $html,
            'total'   => $catalog['total'],
            'hasMore' => $catalog['hasMore'],
            'loaded'  => $catalog['loaded'],
        ]);
    }

    public function azienda(): void
    {
        $settings = $this->content->getSettings();
        $this->view('public/azienda', compact('settings'));
    }

    public function dove(): void
    {
        $settings = $this->content->getSettings();
        $this->view('public/dove', compact('settings'));
    }

    public function servizi(): void
    {
        $settings = $this->content->getSettings();
        $products = $this->content->getServiceShowcaseProducts(8);
        $this->view('public/servizi', compact('settings', 'products'));
    }

    public function sostenibilita(): void
    {
        $settings = $this->content->getSettings();
        $this->view('public/sostenibilita', compact('settings'));
    }

    public function product(string $slug): void
    {
        $product = $this->content->getProductBySlug($slug);

        if (!$product) {
            $current = $this->content->currentPcSlug($slug);
            if ($current !== null) {
                $language = str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/en/') ? '/en' : '';
                $this->redirect($language . '/products/' . rawurlencode($current));
            }
            http_response_code(404);
            $this->view('public/not-found');
            return;
        }

        (new ProductMetricsService(\App\Core\Database::connection()))->recordView((int)$product['id']);

        $pcConfigurator = null;
        try {
            $pcConfigurator = (new PcCompatibilityService(\App\Core\Database::connection()))
                ->configuratorForProduct((int)$product['id']);
        } catch (\Throwable) {
            $pcConfigurator = null;
        }
        if ($pcConfigurator !== null) {
            $available = $pcConfigurator['valid'] && $pcConfigurator['stock']['available'];
            $product['price'] = $available ? $pcConfigurator['total'] : null;
            $product['sale_price'] = null;
            $product['stock_status'] = $available ? 'disponibile' : 'sospeso';
            $product['stock_qty'] = $available ? $pcConfigurator['stock']['qty'] : 0;
            $product['catalog_available'] = $available;
        }

        $paymentCsrf = Csrf::token();
        $paypalPublicConfig = (new PayPalClient())->publicConfig();

        $this->view('public/product', compact('product', 'pcConfigurator', 'paymentCsrf', 'paypalPublicConfig'));
    }

    public function brandLanding(string $slug): void
    {
        $legacyProduct = $this->content->findLegacyShopProduct($slug);
        if ($legacyProduct !== null) {
            http_response_code(301);
            header('Location: /products/' . rawurlencode((string)$legacyProduct['slug']));
            exit;
        }

        $landing = $this->content->getBrandLanding($slug);
        if ($landing === null) {
            http_response_code(301);
            header('Location: /negozio');
            exit;
        }

        $this->view('public/brand-landing', compact('landing'));
    }

    public function createPcQuote(string $slug): void
    {
        $token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
        if (!Csrf::verify($token)) {
            Response::json(['ok' => false, 'message' => 'Sessione scaduta. Ricarica la scheda PC.'], 419);
            return;
        }
        try {
            $input = json_decode((string)($_POST['selection'] ?? ''), true);
            if (!is_array($input['selected'] ?? null) || !is_array($input['quantities'] ?? null) || !is_numeric($input['total'] ?? null)) {
                throw new \DomainException('Controlla la configurazione prima di continuare.');
            }
            $quotes = new \App\Services\Catalog\PcQuoteService(\App\Core\Database::connection());
            $ref = $quotes->create($slug, $input['selected'], $input['quantities'], (string)$input['total']);
            Response::json(['ok' => true, 'reference' => $ref, 'csrf' => Csrf::token()]);
        } catch (\DomainException $error) {
            Response::json(['ok' => false, 'message' => $error->getMessage(), 'csrf' => Csrf::token()], 409);
        } catch (\Throwable $error) {
            \App\Core\Logger::error('PC quote unavailable', ['type' => get_class($error)]);
            Response::json(['ok' => false, 'message' => 'Impossibile salvare la configurazione. Riprova tra poco.', 'csrf' => Csrf::token()], 503);
        }
    }

    public function productConfiguratorOptions(string $slug): void
    {
        $product = $this->content->getProductBySlug($slug);
        if (!$product) {
            Response::json(['ok' => false, 'error' => 'not_found'], 404);
            return;
        }

        try {
            $service = new PcCompatibilityService(\App\Core\Database::connection());
            $configurator = $service->configuratorForProduct((int)$product['id'], false);
            if ($configurator === null) {
                Response::json(['ok' => false, 'error' => 'not_configurable'], 404);
                return;
            }

            $selected = (array)($configurator['selected'] ?? []);
            $quantities = (array)($configurator['quantities'] ?? []);
            if (isset($_GET['ram_quantity'])) {
                $quantity = filter_var($_GET['ram_quantity'], FILTER_VALIDATE_INT);
                if (!in_array($quantity, [1, 2, 4], true)) {
                    Response::json(['ok' => false, 'error' => 'invalid_ram_quantity'], 422);
                    return;
                }
                $quantities['ram'] = $quantity;
            }
            foreach (PcCompatibilityService::SLOT_LABELS as $slot => $_label) {
                if (!array_key_exists($slot, $_GET)) {
                    continue;
                }
                $value = (int)($_GET[$slot] ?? 0);
                if ($value > 0) {
                    $selected[$slot] = $value;
                } else {
                    unset($selected[$slot]);
                }
            }

            $quantities = array_intersect_key($quantities, $selected);
            Response::json(['ok' => true] + $service->selectionSummary($selected, $quantities));
        } catch (\Throwable) {
            Response::json(['ok' => false, 'error' => 'configurator_unavailable'], 503);
        }
    }

    public function blog(): void
    {
        $posts = $this->content->getBlogPosts();
        $this->view('public/blog', compact('posts'));
    }

    public function blogPost(string $slug): void
    {
        $post = $this->content->getBlogPostBySlug($slug);

        if (!$post) {
            http_response_code(404);
            $this->view('public/not-found');
            return;
        }

        $this->view('public/blog-post', compact('post'));
    }

    public function agents(): void
    {
        $agents = $this->content->getAgents();
        $this->view('public/agents', compact('agents'));
    }

    public function team(): void
    {
        $team = $this->content->getTeamMembers();
        $this->view('public/team', compact('team'));
    }

    public function partners(): void
    {
        $partners = $this->content->getPartners();
        $this->view('public/partners', compact('partners'));
    }

    public function clients(): void
    {
        $caseStudies = $this->content->getCaseStudies();
        $this->view('public/clients', compact('caseStudies'));
    }

    public function commands(): void
    {
        $commands = $this->content->getCommands();
        $this->view('public/commands', compact('commands'));
    }

    public function socialProof(): void
    {
        $items = $this->content->getSocialProofItems();
        $this->view('public/social-proof', compact('items'));
    }

    public function roadmap(): void
    {
        $phases = $this->content->getRoadmapPhases();
        $tracks = $this->content->getAlwaysOnTracks();
        $settings = $this->content->getSettings();

        $this->view('public/roadmap', [
            'phases' => $phases,
            'tracks' => $tracks,
            'vision' => $settings['roadmap_vision'] ?? '',
        ]);
    }

    public function tokenomics(): void
    {
        $this->view('public/tokenomics');
    }

    public function transparency(): void
    {
        $settings = $this->content->getSettings();
        $wallets = $this->content->getTransparencyWallets();
        $reports = $this->content->getTransparencyReports();

        $this->view('public/transparency', [
            'settings' => $settings,
            'wallets' => $wallets,
            'reports' => $reports,
        ]);
    }

    public function apiPlugins(): void
    {
        $this->view('public/api-plugins');
    }

    public function press(): void
    {
        $assets = $this->content->getPressAssets();
        $this->view('public/press', compact('assets'));
    }

    public function legal(): void
    {
        $settings = $this->content->getSettings();
        $sections = $this->content->getLegalSections();

        $this->view('public/legal', [
            'settings' => $settings,
            'sections' => $sections,
        ]);
    }

    public function workshopTerms(): void
    {
        $this->view('public/ritiro');
    }

    public function withdrawal(): void
    {
        $settings = $this->content->getSettings();
        $csrfToken = Csrf::token();
        $success = Flash::pull('withdrawal_success');
        $error = Flash::pull('withdrawal_error');

        $this->view('public/recesso', compact('settings', 'csrfToken', 'success', 'error'));
    }

    public function faq(): void
    {
        $faqs = $this->content->getFaqItems();
        $this->view('public/faq', compact('faqs'));
    }

    public function contact(): void
    {
        $settings = $this->content->getSettings();
        $csrfToken = Csrf::token();
        $success = Flash::pull('contact_success');
        $error = Flash::pull('contact_error');

        $this->view('public/contact', compact('settings', 'csrfToken', 'success', 'error'));
    }

    public function customerArea(): void
    {
        Session::ensureStarted();

        if (empty($_SESSION['user_email'])) {
            Flash::set('auth_notice', 'Accedi per consultare la tua area riservata.');
            $this->redirect('/login');
        }

        $this->view('public/customer-area', [
            'name' => (string)($_SESSION['user_name'] ?? 'Cliente Bisped'),
            'email' => (string)($_SESSION['user_email'] ?? ''),
            'role' => (string)($_SESSION['user_role'] ?? 'cliente'),
        ]);
    }

    public function teleassistenza(): void
    {
        $settings = $this->content->getSettings();
        $this->view('public/teleassistenza', compact('settings'));
    }

    public function aiServices(): void
    {
        $local = in_array(rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'), ['/ai-locale', '/en/local-ai'], true);
        $this->view('public/ai-services', ['local' => $local, 'settings' => $this->content->getSettings()]);
    }

    public function sitemap(): void
    {
        $db = \App\Core\Database::connection();
        $config = \App\Services\Catalog\CatalogPricing::configuration($db, (array)(\App\Core\Container::get('config', [])['catalog'] ?? []));
        $visible = \App\Services\Catalog\CatalogSaleGuard::visibilitySql($db, $config);
        $products = $db->query("SELECT slug, updated_at FROM products WHERE $visible AND stock_qty>0
            AND stock_status IN ('disponibile','instock','in-stock','1','true')
            AND COALESCE(NULLIF(sale_price,0),price,0)>0 ORDER BY id");
        // Preserve the last successful index during a supplier outage.
        if ($db->query("SELECT EXISTS(SELECT 1 FROM products WHERE supplier_status='active')
            AND NOT EXISTS(SELECT 1 FROM products WHERE supplier_status='active' AND $visible)")->fetchColumn()) {
            http_response_code(503);
            header('Retry-After: 1800');
            return;
        }
        $posts = $db->query("SELECT slug, updated_at, (title_en<>'' AND content_html_en<>'') AS translated
            FROM blog_posts WHERE is_published=1 ORDER BY published_at DESC");
        $brands = $this->content->getBrandLandingIndex();
        header('Content-Type: application/xml; charset=utf-8');
        header('X-Robots-Tag: noindex');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        $emit = static function(string $url, ?string $date = null, bool $both = true): void {
            $locations = $both ? (\App\Support\I18n::routePair($url) ?? [$url]) : [$url];
            foreach ($locations as $path) {
                echo '<url><loc>https://bisped.net' . htmlspecialchars($path, ENT_XML1, 'UTF-8') . '</loc>';
                if ($date && preg_match('/^\d{4}-\d{2}-\d{2}/', $date, $day)) echo '<lastmod>'.$day[0].'</lastmod>';
                echo "</url>\n";
            }
        };
        foreach (['/', '/products', '/ai', '/ai-locale', '/blog', '/servizi', '/sostenibilita', '/teleassistenza', '/aiuto',
            '/azienda', '/dove', '/contatti', '/faq', '/legal', '/ritiro', '/recesso'] as $path) $emit($path);
        $emit('/energia');
        $emit('/telefonia');
        foreach (array_keys(\App\Services\Telephony\Operators::all()) as $slug) $emit('/telefonia/'.$slug);
        foreach ($products as $p) $emit('/products/'.rawurlencode($p['slug']), $p['updated_at']);
        foreach ($brands as $brand) $emit('/negozio/'.rawurlencode($brand['slug']), null, false);
        foreach ($posts as $post) $emit('/blog/'.rawurlencode($post['slug']), $post['updated_at'], (bool)$post['translated']);
        echo '</urlset>';
    }
}
