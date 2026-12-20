<?php
/**
 * اختبارات الموجه (app/Core/Router.php)
 */

use App\Core\Router;

class RouterTest extends TestCase
{
    private function makeRouter(): Router
    {
        $router = new Router();
        $router->get('hello', 'Tests\Fixtures\HelloController@index');
        $router->get('hello/:name', 'Tests\Fixtures\HelloController@greet');
        $router->get('users/:id', 'Tests\Fixtures\HelloController@show');
        return $router;
    }

    public function testDirectMatch(): void
    {
        $router = $this->makeRouter();
        $this->assertSame('index-ok', $router->direct('hello', 'GET'));
    }

    public function testParamMatchString(): void
    {
        $router = $this->makeRouter();
        $this->assertSame('Hello Ali', $router->direct('hello/Ali', 'GET'));
    }

    public function testParamMatchInteger(): void
    {
        $router = $this->makeRouter();
        $this->assertSame('id=42', $router->direct('users/42', 'GET'));
    }

    public function testUnknownRouteRenders404(): void
    {
        // تحقق سببي: في المشغّل الكامل تُطبع مخرجات الفئات السابقة قبل هذا
        // الاختبار، فيرفض PHP CLI تعيين كود الاستجابة (headers already sent)
        // ويُعيد 200 رغم أن ErrorController يضبط 404. نعزل الفحص في عملية
        // فرعية نظيفة بلا مخرجات مسبقة — بلا أي تعديل على كود الإنتاج.
        $script = $this->tempFile('php');
        $boot = var_export(APP_ROOT . '/tests/bootstrap.php', true);
        file_put_contents($script, '<?php
require ' . $boot . ';
$router = new \App\Core\Router();
$router->get("hello", "Tests\Fixtures\HelloController@index");
ob_start();
$router->direct("no/such/route", "GET");
$out = ob_get_clean();
echo "ROUTE_CODE=" . http_response_code() . PHP_EOL;
echo "ROUTE_HAS_404=" . (str_contains($out, "404") ? "1" : "0") . PHP_EOL;
');
        $res = $this->runCli([$script]);
        $this->assertSame(0, $res['exit'], 'العملية الفرعية فشلت: ' . $res['stderr']);
        $this->assertStringContainsString('ROUTE_CODE=404', $res['stdout'], 'يجب ضبط كود 404 للمسار غير المعروف.');
        $this->assertStringContainsString('ROUTE_HAS_404=1', $res['stdout'], 'يجب عرض صفحة 404.');
    }

    public function testMissingControllerThrowsException(): void
    {
        $router = new Router();
        $router->get('broken', 'No\Such\Namespace\MissingController@index');
        $this->assertThrows(fn () => $router->direct('broken', 'GET'), Exception::class);
    }

    public function testMissingActionThrowsException(): void
    {
        $router = new Router();
        $router->get('hello', 'Tests\Fixtures\HelloController@nonexistentMethod');
        $this->assertThrows(fn () => $router->direct('hello', 'GET'), Exception::class);
    }

    public function testStaticLoadReadsRouteFile(): void
    {
        $router = Router::load(APP_ROOT . '/routes/web.php');
        $this->assertInstanceOf(Router::class, $router);
    }
}
