# Checklist QA: Pagos con Dispositivo POS (Virtualpos Cloud to Cloud)

## 1. Archivos a desplegar

**Nuevos**
- `src/Controller/PosCloudController.php`
- `src/Controller/PosDispositivoController.php`
- `src/Service/VirtualPosC2CClient.php`
- `src/Service/PosOperacionService.php`
- `src/Entity/PosDispositivo.php` y `src/Entity/PosOperacion.php`
- `src/Repository/PosDispositivoRepository.php` y `src/Repository/PosOperacionRepository.php`
- `src/Migrations/Version20261209120000.php`
- `templates/pago/new_pos.html.twig`
- `templates/pos_dispositivo/index.html.twig`

**Modificados**
- `src/Controller/PagoController.php`
- `src/Entity/PagoTipo.php`
- `src/Entity/Configuracion.php`

No se tocaron `security.yaml` ni `services.yaml`.

## 2. Pasos en el servidor QA

- [ ] Respaldar la BD.
- [ ] Ejecutar `php bin/console doctrine:migrations:migrate` (debe correr solo `Version20261209120000`; si QA tiene otras migraciones pendientes, se ejecutarán también).
- [ ] Limpiar caché: `php bin/console cache:clear`.
- [ ] Verificar que existe el tipo "Dispositivo POS" en `pago_tipo` con `codigo = 'pos_cloud'` y `estado = 1`.

## 3. Datos y credenciales (integración, no producción)

Pedir al ejecutivo de Virtualpos:
- [ ] API key de integración.
- [ ] Secreto del webhook.
- [ ] Serial del POS virtual.
- [ ] Acceso al simulador: https://c2c-console.virtualpos-dev.com/c2c-console/

Cargar en la tabla `configuracion`, fila id 1:
- [ ] `c2c_url` = `https://ms-payment-c2c.virtualpos-dev.com/ms-payment-c2c`
- [ ] `c2c_api_key`
- [ ] `c2c_webhook_secret`

Registrar el POS:
- [ ] En `/pos_dispositivo/` (no tiene enlace en el menú; se entra por URL).

## 4. Requisitos de red

- [ ] QA tiene URL **HTTPS pública** (Virtualpos solo envía webhooks a HTTPS). Sin ella el sistema funciona solo con polling; el detalle de tarjeta se obtiene con `callback-event` tras ~20 s.
- [ ] Informar a Virtualpos si hay que habilitar `https://<qa>/pos-cloud/webhook`.
- [ ] Firewall/WAF de QA deja pasar el POST sin sesión y sin token CSRF.

## 5. Casos de prueba

| # | Caso | Resultado esperado | OK |
|---|------|--------------------|----|
| 1 | Nuevo pago, tipo "Dispositivo POS" | Monto precargado con el saldo de la primera cuota no pagada y el N° de cuota | [ ] |
| 2 | Enviar y aprobar en el simulador | Se crea un solo `Pago`, asociado a la cuota; redirige a `verpagos_index` | [ ] |
| 3 | Revisar el `Pago` creado | `ncomprobante` = código de autorización; observación con marca y últimos 4 dígitos | [ ] |
| 4 | Rechazar en el simulador | Mensaje de rechazo; no se crea `Pago` | [ ] |
| 5 | Webhook duplicado (reenviado desde el simulador) | Un solo `Pago` | [ ] |
| 6 | Webhook con firma inválida o timestamp viejo | Responde 401 | [ ] |
| 7 | Sin webhook, esperar más de 20 s | El polling recupera el estado y crea el `Pago` | [ ] |
| 8 | Segundo cobro con el mismo POS pendiente | Mensaje "POS con cobro pendiente" | [ ] |
| 9 | POS apagado | Estado FAILED y mensaje claro | [ ] |
| 10 | Monto 0 o vacío | Error de validación | [ ] |
| 11 | Sin configuración en `configuracion` | Aviso de que no está configurado | [ ] |
| 12 | Usuario de otra empresa | No ve los POS de la primera empresa; 403 si fuerza el endpoint | [ ] |
| 13 | Tipos de pago manuales (efectivo, transferencia) | Siguen funcionando igual que antes | [ ] |

## 6. Riesgos conocidos

- El webhook y el formato de la firma no se pudieron comparar con la colección Postman (no los incluye). Es la parte menos verificada; el caso 6 es el más importante.
- No hay cierre manual para un POS trabado: se destraba desde el equipo o con Virtualpos.
- El tipo "Dispositivo POS" se inserta sin `empresa`, por lo que lo ven todas las empresas; solo se puede usar con POS cargados en la empresa activa.
- La migración no se ejecutó contra una base de datos. Si falla, revisar los nombres de las tablas referenciadas: `empresa`, `contrato`, `usuario`, `pago`, `pago_tipo`.
