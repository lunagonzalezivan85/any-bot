# TSK-21 — Chat WhatsApp 1-a-1 + WaClient

- **Wave:** 2
- **Estado:** done
- **Agente:** ia-chat
- **Fecha:** 2026-12-03

## Ownership
- `app/Libraries/WaClient.php`
- `app/Controllers/Chat.php`
- `app/Views/chat/**`
- `app/Config/Routes/Chat.php`
- `tests/chat/ChatTest.php`
- `docs/tareas/TSK-21.md`

## Resumen de implementación
- `app/Libraries/WaClient.php`: Cliente HTTP hacia `ARM_WHATSAPP_URL` (`http://127.0.0.1:3102`) con header `X-Internal-Token` (`ARM_INTERNAL_TOKEN`) y timeouts cortos (`connect_timeout = 2`, `timeout = 5`) para tolerar el servicio offline. Implementa `getSession($tenantId)`, `logoutSession($tenantId)`, `sendMessage($payload)` y `getUnread($tenantId)`.
- `app/Controllers/Chat.php`: Bandeja de entrada `/chat` (prospectos del tenant ordenados por último mensaje + estado de sesión WA + botón vincular QR / desconectar para `tenant_admin`), vista/panel 1-a-1 `/chat/prospect/{id}` con historial `wa_messages` y plantillas `wa_templates` del tenant, y envío `POST /chat/send` con validación de `wa_valid = 1`, soporte de texto e imagen/documento, registro en `wa_messages` y `activities`, manejo de `limit_reached`, `not_on_whatsapp` (actualiza `wa_valid = 0`), `no_session` y servicio Node offline. Todo filtrado por `TenantContext::requireId()`.
- `app/Views/chat/index.php`: Vista basada en `layouts/main` (Silva + One UI, modo claro/oscuro), en español, con `esc()`, `csrf_field()`, burbujas de chat, selector de plantillas y modal QR.
- `app/Config/Routes/Chat.php`: Rutas bajo `['filter' => ['auth', 'tenant']]` con prefijo `/chat`.
- `tests/chat/ChatTest.php`: Pruebas de `/chat` HTTP 200 con servicio offline, aislamiento multi-tenant, bloqueo de prospecto con `wa_valid = 0`, envío con `WaClient` mockeado, y manejo de `limit_reached` y `not_on_whatsapp`.

## Verificación
Comando ejecutado:
```
C:\Users\ILUNA\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe vendor/bin/phpunit --no-coverage tests/chat/ChatTest.php
```
Salida:
```
PHPUnit 10.5.67 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.37
Configuration: C:\Repositorios\ARM\any-bot\phpunit.dist.xml

.....                                                               5 / 5 (100%)

Time: 00:00.150, Memory: 16.00 MB

OK (5 tests, 49 assertions)
```
