<?php
namespace App\Providers;

use App\Http\Middleware\ApiExceptionHandler;
use App\Models\RequestEmployee;
use App\Models\LabData;
use App\Models\TebKar;
use App\Models\HraQuestionnaireInstance;
use App\Observers\RequestEmployeeObserver;
use App\Observers\LabDataObserver;
use App\Observers\TebKarObserver;
use App\Observers\HraQuestionnaireInstanceObserver;
use App\Events\RequestEmployeeDataCompleted;
use App\Listeners\CalculateScoresListener;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Application service registrations

    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (env('APP_ENV') === 'production' || env('APP_ENV') === 'develop') {
            URL::forceScheme('https');
        }

        $router = $this->app['router'];
        $router->pushMiddlewareToGroup('api', ApiExceptionHandler::class);


        Request::macro('appendMessage', function ($message) {
            $request = Request::instance();
            $pipeMessages = $request->attributes->get('_pipe_messages', []);
            $pipeMessages[] = $message;
            $request->attributes->set('_pipe_messages', $pipeMessages);
        });

        Response::macro('appendMessage', function ($message) {
            Request::appendMessage($message);
        });

        Response::macro('allowNonApiResult', function () {
            $request = Request::instance();
            $request->headers->set('X-Internal-ApiResult', 'skip');
            return Response::getFacadeRoot();
        });

        Response::macro('apiResult', function (mixed $data = null, int $statusCode = 200, mixed $messages = [], mixed $metadata = null) {
            $res = [
                'ok' => $statusCode >= 200 && $statusCode < 300,
                'data' => $data,
                'messages' => [],
            ];

            $pipeMessages = Request::instance()->attributes->get('_pipe_messages');
            if ($pipeMessages && count($pipeMessages)) {
                $res['messages'] = $pipeMessages;
            }

            if (is_array($messages) && count($messages) > 0) {
                $res['messages'] = isset($res['messages'])
                    ? array_merge($res['messages'], $messages)
                    : $messages;
            } elseif (!is_array($messages)) {
                $res['messages'] = $messages;
            }

            if (!is_null($metadata) && config('app.debug')) {
                $res['metadata'] = $metadata;
            }

            return Response::json($res, $statusCode);
        });
    }
}
