# Notification Service

Микросервис для массовых SMS/Email-рассылок с приоритизацией, историей статусов, ретраями и дедупликацией.

## Архитектура
- `POST /api/v1/broadcasts` принимает массовую рассылку.
- На каждый получатель создается `Notification` со статусом `queued`.
- В Kafka публикуется сообщение с `notification_id` (топик зависит от приоритета).
- Воркер `notifications:consume` читает Kafka и вызывает mock-провайдера.
- Статусы записываются в `notification_statuses`.

Приоритет реализован через разные топики:
- `notifications.transactional`
- `notifications.marketing`

## Быстрый старт

```bash
cd notification-service

docker-compose up --build
```

API будет доступен на `http://localhost:8000`.

## API

- `POST /api/v1/broadcasts`

Пример:
```bash
curl -X POST http://localhost:8000/api/v1/broadcasts \
  -H 'Content-Type: application/json' \
  -H 'Idempotency-Key: demo-123' \
  -d '{
    "channel": "sms",
    "message": "Hello",
    "recipients": [1,2,3,10],
    "priority": "transactional"
  }'
```

- `GET /api/v1/subscribers/{id}/notifications`

Пример:
```bash
curl http://localhost:8000/api/v1/subscribers/1/notifications
```

OpenAPI: `openapi.yaml`.

## Статусы
- `queued` — принято и ожидает отправки
- `sent` — передано провайдеру
- `delivered` — подтверждено провайдером
- `discarded` — ошибка доставки или невалидный контакт

## Дедупликация
Идемпотентность обеспечивается через заголовок `Idempotency-Key` и Redis. Повторный запрос с тем же ключом вернет существующую рассылку.

## Ретраи
Временные ошибки провайдера приводят к повторной публикации сообщения в Kafka. После `MAX_RETRY_ATTEMPTS` уведомление помечается как `discarded`.

## Тесты

```bash
docker-compose run --rm app php artisan test
```

Тесты проверяют:
- создание рассылки
- идемпотентность
- обновление статусов после обработки

## Провайдеры
Провайдеры — моки:
- `subscriber_id % 10 == 0` -> `discarded`
- `subscriber_id % 7 == 0` -> временная ошибка (ретраи)
- иначе `delivered`
