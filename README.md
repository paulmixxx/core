# paulmixxx/core

Ядро DDD/CQRS-приложения на Symfony 8: агрегаты и доменные события, шины команд и запросов поверх Messenger, PSR-15 HTTP-хендлеры, тестовые дубли. Исходящие запросы через прокси — отдельный пакет `paulmixxx/outbound-http`.

## Установка

Пакет приватный, подключается из GitHub:

```json
{
    "repositories": [{"type": "vcs", "url": "git@github.com:paulmixxx/core.git"}],
    "require": {"paulmixxx/core": "^0.1"}
}
```

```php
// config/bundles.php
Paulmixxx\Core\CoreBundle::class => ['all' => true],
```

Бандл регистрирует шины Messenger — в `messenger.yaml` приложения остаются только транспорты и роутинг:

| Шина | Назначение | Middleware |
|---|---|---|
| `messenger.bus.default` | доменные события (по умолчанию) | стандартные |
| `messenger.bus.command` | команды, синхронно | `ValidationMiddleware`, `doctrine_transaction` |
| `messenger.bus.query` | запросы, синхронно | `ValidationMiddleware` |

## Что внутри

| Слой | Классы |
|---|---|
| Domain | `AggregateRoot`, `Event\DomainEvent`, `Event\EventDispatcher`, `Persistence\Flusher`, `Service\Clock`, исключения `NotFound`/`Conflict`/`Forbidden`/`Unauthorized`/`Validation` |
| Application | `CommandInterface`, `CommandHandlerInterface`, `CommandBusInterface`, `QueryInterface`, `QueryHandlerInterface`, `QueryBusInterface` |
| Infrastructure | реализации шин и диспатчера на Messenger, `DoctrineFlusher`, `SystemClock`, `StorageTimezone` |
| HTTP | `AbstractHandler`, `PsrJsonResponseFactory`, `PsrControllerDispatcher`, middleware `JsonBodyParser` и `CurrentUser`, `ApiExceptionListener` (доменные исключения → 401/403/404/409/422) |
| Testing | `CollectingEventDispatcher`, `InMemoryFlusher`, `FrozenClock` |

## Использование

### Агрегат и события

```php
final class Deck extends AggregateRoot
{
    public static function createForUser(UuidInterface $userId, string $name): self
    {
        $deck = new self(Uuid::uuid7(), $userId, $name);
        $deck->recordEvent(new DeckCreated($deck->id));

        return $deck;
    }
}

// Handler: события диспатчатся только после flush()
$this->repository->add($deck);
$this->flusher->flush();
foreach ($deck->releaseEvents() as $event) {
    $this->eventDispatcher->dispatch($event);
}
```

### Команды и запросы

```php
#[AsMessageHandler(bus: 'messenger.bus.command')]
final readonly class CreateDeckHandler implements CommandHandlerInterface
{
    public function __invoke(CreateDeckCommand $command): DeckResponse { ... }
}

$response = $this->commandBus->dispatch(new CreateDeckCommand(...));
$stats = $this->queryBus->ask(new GetStatsQuery(...));
```

Ограничения валидатора на команде/запросе проверяются до хендлера, нарушение — `ValidationException` (HTTP 422).

### HTTP-хендлер (PSR-15)

```php
final readonly class CreateDeckHandler extends AbstractHandler
{
    public function __construct(private CommandBusInterface $commandBus, PsrJsonResponseFactory $jsonResponse)
    {
        parent::__construct($jsonResponse);
    }

    #[Route('/api/decks', methods: ['POST'])]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $data = $this->jsonBody($request);
        $user = $this->currentUser($request, User::class);

        return $this->json($this->commandBus->dispatch(new CreateDeckCommand(...)), 201);
    }
}
```

Свой middleware — сервис с тегом `psr15.middleware` (чем выше `priority`, тем раньше выполняется; `JsonBodyParser` — 10, `CurrentUser` — 5). `CurrentUserMiddleware` подключается, только если в приложении есть SecurityBundle.

### Единый формат ответов Symfony API

Включите режим в конфигурации приложения и укажите `format: 'json'` у маршрутов API.

```yaml
# config/packages/paulmixxx_core.yaml
paulmixxx_core:
    unified_api_responses: true
```

Используйте `Paulmixxx\Core\Http\ApiResponse::success()` для успешных ответов.

```php
use Paulmixxx\Core\Http\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

return ApiResponse::success(
    data: $result,
    message: 'Deck created',
    status: Response::HTTP_CREATED,
);
```

Успешные ответы и ошибки содержат `success`, `message`, `data` и `errors`.
Неиспользуемые поля равны `null`. В режиме единого формата listener сохраняет HTTP-статусы и заголовки исключений и возвращает стандартные сообщения для `5xx`.
По умолчанию режим выключен. Для остальных маршрутов действует прежний формат доменных ошибок.

### Тесты

```php
$dispatcher = new CollectingEventDispatcher();
// ...
$dispatcher->assertDispatched(DeckCreated::class);
```

## Разработка

```bash
make install   # composer install в контейнере
make check     # composer validate, php-cs-fixer, phpstan (level 9), rector, phpunit
make fix       # то же с автоисправлением
```

Чтобы править пакет вместе с приложением, подключите его path-репозиторием — в `vendor/` будет симлинк:

```json
"repositories": [{"type": "path", "url": "../../symfony-kit/core", "options": {"symlink": true}}]
```
