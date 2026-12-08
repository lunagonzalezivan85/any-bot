<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Ayuda del botón "?" de la barra superior: qué es cada pantalla y cómo se usa.
 *
 * La clave es la ruta de la pantalla con los números como "*" (p. ej. "prospects/show/*"). Si una ruta no tiene
 * entrada propia se usa la de su sección ("prospects/edit/*" → "prospects/edit" → "prospects").
 * Para cambiar un texto basta con editarlo aquí; las vistas no se tocan.
 */
class Help extends BaseConfig
{
    /**
     * @var array<string, array{titulo: string, para_que: string, pasos: list<string>, consejo?: string}>
     */
    public array $screens = [
        // ── Principal ────────────────────────────────────────────────────────────
        'dashboard' => [
            'titulo'   => 'Dashboard',
            'para_que' => 'Es el resumen de tu negocio en un vistazo: cuántos prospectos tienes, cuántos hallazgos esperan revisión, cuántos mensajes de WhatsApp se movieron y cuántas búsquedas llevas en el mes.',
            'pasos'    => [
                'Revisa las tarjetas de arriba para ver los números del día.',
                'El embudo muestra cuántos prospectos hay en cada etapa (Nuevo → Ganado).',
                '"Fuentes que más convierten" te dice de dónde salen los clientes que terminan comprando.',
                '"Actividad reciente" y "Actividad por agente" muestran qué hizo cada persona del equipo.',
            ],
            'consejo' => 'Si "Hallazgos pendientes" crece, entra a Hallazgos y conviértelos en prospectos para no perder oportunidades.',
        ],
        'search' => [
            'titulo'   => 'Buscador de negocios',
            'para_que' => 'Aquí buscas negocios reales para venderles. El sistema los busca en Google Maps (y en tus directorios, si configuraste alguno) y trae nombre, teléfono, web, dirección y calificación.',
            'pasos'    => [
                'Escribe el rubro o palabra clave (por ejemplo "dentistas").',
                'Escribe la zona o ciudad (por ejemplo "Managua").',
                'Marca las fuentes a consultar y pulsa "Iniciar búsqueda".',
                'Espera a que el estado pase a "done" en el historial y pulsa "ver" para revisar lo encontrado.',
            ],
            'consejo' => 'Cada búsqueda cuenta para el límite mensual de tu plan ("Uso mensual"). Los teléfonos se guardan con el prefijo del país de tu empresa.',
        ],
        'findings' => [
            'titulo'   => 'Bandeja de hallazgos',
            'para_que' => 'Es la lista de negocios que trajeron tus búsquedas. Todavía no son prospectos: aquí decides cuáles valen la pena.',
            'pasos'    => [
                'Filtra por fuente, búsqueda o estado (Pendiente / Convertido).',
                'Pulsa "Detalle" para ver los datos completos, redes sociales y reseñas.',
                'Marca los que te interesan y pulsa "Convertir seleccionados a prospecto".',
            ],
            'consejo' => 'Si un hallazgo tiene el mismo teléfono que un prospecto que ya existe, no se duplica: se enlaza al existente.',
        ],
        'findings/*' => [
            'titulo'   => 'Detalle del hallazgo',
            'para_que' => 'Muestra todo lo que se encontró de un negocio: datos de contacto, redes sociales y reseñas.',
            'pasos'    => [
                'Revisa los datos para decidir si es un buen cliente potencial.',
                'Vuelve a la bandeja para convertirlo en prospecto.',
            ],
        ],
        'prospects' => [
            'titulo'   => 'Prospectos',
            'para_que' => 'Son tus clientes potenciales: los negocios con los que ya estás trabajando la venta. Aquí ves en qué etapa está cada uno.',
            'pasos'    => [
                'Busca por nombre o teléfono y filtra por etapa.',
                'Cambia entre vista de tabla y vista de embudo (pipeline) con el selector "Vista".',
                'Pulsa un prospecto para abrir su ficha completa.',
                'Usa "Crear prospecto" para cargarlo a mano, "Importar CSV" para subir muchos o "Exportar" para descargarlos.',
            ],
            'consejo' => 'Eliminar un prospecto archiva su chat de WhatsApp: el historial se guarda, pero ya no se le pueden enviar mensajes.',
        ],
        'prospects/create' => [
            'titulo'   => 'Nuevo prospecto',
            'para_que' => 'Formulario para cargar a mano un cliente potencial que no vino de una búsqueda (un referido, alguien que llamó, etc.).',
            'pasos'    => [
                'El nombre es obligatorio; el teléfono es el que se usará para WhatsApp.',
                'Puedes escribir el teléfono local (8956 7142): se le agrega el prefijo del país de tu empresa. Si es de otro país, escríbelo con "+".',
                'Elige la etapa y, si quieres, el agente responsable.',
                'Guarda. Si ya existe un prospecto con ese teléfono, te lleva a su ficha en lugar de duplicarlo.',
            ],
        ],
        'prospects/edit' => [
            'titulo'   => 'Editar prospecto',
            'para_que' => 'Corrige o completa los datos de un prospecto.',
            'pasos'    => [
                'Modifica los campos que necesites.',
                'El teléfono local recibe el prefijo del país de tu empresa; uno de otro país se escribe con "+".',
                'Guarda los cambios.',
            ],
        ],
        'prospects/show' => [
            'titulo'   => 'Ficha del prospecto',
            'para_que' => 'Es todo lo que sabes de un cliente potencial en un solo lugar: datos, etapa, responsable, etiquetas, cotizaciones, tickets y el historial de lo que se hizo.',
            'pasos'    => [
                'Cambia la etapa a medida que avanza la venta (Contactado, Interesado, Negociación, Ganado o Perdido).',
                'Asigna un agente responsable y ponle etiquetas para organizarte.',
                'Crea una cotización o un ticket de soporte desde sus paneles.',
                'Agrega notas de seguimiento: quedan en el historial con fecha y autor.',
            ],
        ],
        'prospects/import' => [
            'titulo'   => 'Importar prospectos',
            'para_que' => 'Sube muchos prospectos de una vez desde un archivo CSV (se puede exportar desde Excel con "Guardar como CSV").',
            'pasos'    => [
                'Prepara el archivo con una fila de encabezados: nombre, telefono, email, direccion, rubro, zona, fuente, etapa, notas.',
                'Al menos debe tener nombre o teléfono en cada fila.',
                'Elige el archivo (máximo 5 MB) y pulsa "Importar CSV".',
                'Al terminar verás cuántos se importaron, cuántos eran duplicados y cuántos se saltaron.',
            ],
            'consejo' => 'Los teléfonos repetidos no se importan dos veces. La importación se detiene si alcanzas el límite de prospectos de tu plan.',
        ],
        'chat' => [
            'titulo'   => 'WhatsApp 1-a-1',
            'para_que' => 'Aquí conversas por WhatsApp con tus prospectos desde la plataforma, y ves lo que respondió tu agente IA.',
            'pasos'    => [
                'La primera vez pulsa "Vincular QR" y escanea el código desde tu teléfono: WhatsApp → Dispositivos vinculados.',
                'Elige una conversación de la izquierda para ver el historial.',
                'Escribe y envía texto, imagen o documento; también puedes usar una plantilla guardada.',
                'Si tienes un agente IA activo, "Pausar IA" hace que deje de responder y tomes tú la conversación.',
            ],
            'consejo' => 'Si un número no tiene WhatsApp, el chat de ese prospecto queda deshabilitado.',
        ],
        'chat/prospect' => [
            'titulo'   => 'Conversación de WhatsApp',
            'para_que' => 'Es el chat con un prospecto: todo el historial de mensajes, tuyos, del cliente y del agente IA.',
            'pasos'    => [
                'Escribe abajo y pulsa "Enviar". Puedes mandar texto, imagen o documento.',
                'Usa una plantilla para no escribir lo mismo cada vez.',
                '"Pausar IA" hace que el agente IA deje de contestar a este cliente; "Reactivar IA" lo devuelve.',
                '"Ver ficha" abre los datos del prospecto.',
            ],
        ],
        'quotes' => [
            'titulo'   => 'Cotizaciones',
            'para_que' => 'Son los presupuestos o pedidos para tus clientes, creados por tu equipo o por un agente IA durante una conversación.',
            'pasos'    => [
                'Revisa el estado de cada una: borrador, enviada, aceptada o pagada.',
                'Pulsa una cotización para ver el detalle y cambiar su estado.',
                'Para crear una nueva, ve a la ficha del prospecto y pulsa "Nueva" en Cotizaciones.',
            ],
            'consejo' => 'Al marcar una cotización como aceptada o pagada, el prospecto pasa solo a "Ganado".',
        ],
        'quotes/new' => [
            'titulo'   => 'Nueva cotización',
            'para_que' => 'Arma un presupuesto con los productos de tu catálogo. Los precios y el total se calculan solos.',
            'pasos'    => [
                'Elige el prospecto.',
                'Indica la cantidad de cada producto (los que dejes en 0 no entran).',
                'Si corresponde, pon un descuento en % y un link de pago o de agenda.',
                'Pulsa "Crear cotización": queda en borrador para revisarla antes de enviarla.',
            ],
        ],
        'quotes/*' => [
            'titulo'   => 'Detalle de la cotización',
            'para_que' => 'Muestra los productos, cantidades, descuento y total de una cotización, y te deja avanzar su estado.',
            'pasos'    => [
                '"Enviar por WhatsApp" manda el resumen al cliente (necesita WhatsApp vinculado y un número válido).',
                'Usa "Marcar enviada", "Marcar aceptada" o "Marcar pagada" a medida que avanza.',
                'Aceptada o pagada mueve al prospecto a "Ganado".',
            ],
        ],
        'tickets' => [
            'titulo'   => 'Tickets de soporte',
            'para_que' => 'Son los casos o reclamos de tus clientes que hay que resolver. Los crea tu equipo o un agente IA cuando un cliente necesita ayuda.',
            'pasos'    => [
                'Filtra por estado (abierto, en proceso, resuelto), por prioridad o solo los tuyos.',
                'Los de prioridad alta aparecen primero.',
                'Pulsa "Nuevo ticket" para registrar un caso, o abre uno para trabajarlo.',
            ],
        ],
        'tickets/*' => [
            'titulo'   => 'Detalle del ticket',
            'para_que' => 'Aquí trabajas un caso de soporte hasta resolverlo.',
            'pasos'    => [
                'Lee el asunto y la descripción.',
                'Ajusta la prioridad, asigna un responsable y cambia el estado (En proceso, Resuelto).',
                'Pulsa "Guardar cambios". "Abrir chat" te lleva a la conversación con el cliente.',
            ],
        ],

        // ── Agentes IA ───────────────────────────────────────────────────────────
        'agents' => [
            'titulo'   => 'Agentes IA',
            'para_que' => 'Un agente IA es un vendedor o asistente automático que responde a tus clientes por WhatsApp, usando tu catálogo y tu información. (Las personas de tu equipo están en Configuración → Agentes.)',
            'pasos'    => [
                'Pulsa "Nuevo agente IA" y define su nombre, rol (ventas, soporte o mixto), tono, descuento máximo y horario.',
                'El agente se crea pausado: pruébalo primero en el Sandbox.',
                'Cuando responda bien, pulsa "Activar" para que atienda los WhatsApp.',
                'Cárgale información en Catálogo y Conocimiento para que responda mejor.',
            ],
            'consejo' => 'El agente nunca da más descuento que el máximo que le pongas. Si el cliente pide más, avisa a una persona.',
        ],
        'agents/keys' => [
            'titulo'   => 'API Keys de IA',
            'para_que' => 'Aquí guardas las claves de tu cuenta de OpenAI o Google Gemini, para que tus agentes IA usen tu propio servicio de inteligencia artificial. Se guardan cifradas y nunca se vuelven a mostrar completas.',
            'pasos'    => [
                'Pulsa "Nueva API Key", ponle un nombre que reconozcas, elige el proveedor y pega la clave.',
                'Ve a Agentes IA, edita un agente y elige la clave en el campo "API Key".',
                'Para dejar de usar una clave sin borrarla, pulsa "Desactivar".',
                'Si la eliminas, los agentes que la usaban vuelven a la configuración por defecto.',
            ],
            'consejo' => 'Si no agregas ninguna clave, los agentes usan la configuración por defecto del sistema.',
        ],
        'agents/sandbox' => [
            'titulo'   => 'Sandbox (prueba del agente IA)',
            'para_que' => 'Es un simulador: le escribes como si fueras un cliente y ves qué respondería el agente IA. No se envía nada por WhatsApp.',
            'pasos'    => [
                'Elige el agente a probar.',
                'Escribe un mensaje de cliente (por ejemplo "¿cuánto cuesta…?") y pulsa "Enviar al agente".',
                'Revisa la respuesta, la cotización que arma y las fuentes que usó.',
                'Si algo no está bien, ajusta el agente, el catálogo o el conocimiento y vuelve a probar.',
            ],
        ],
        'catalog' => [
            'titulo'   => 'Catálogo',
            'para_que' => 'Es la lista de productos y servicios que vendes, con su precio. Tus agentes IA y las cotizaciones solo usan los productos activos de aquí.',
            'pasos'    => [
                'Pulsa "Nuevo producto" e indica nombre, precio, moneda y stock.',
                'O súbelos todos juntos con "Importar CSV".',
                'Desactiva un producto para que deje de ofrecerse sin borrarlo.',
            ],
            'consejo' => 'Los productos que se extraen de tu sitio web llegan como "Borrador / inactivo": revísalos y pulsa "Aprobar".',
        ],
        'knowledge' => [
            'titulo'   => 'Conocimiento',
            'para_que' => 'Es lo que tus agentes IA saben de tu negocio: preguntas frecuentes, políticas (garantías, horarios, envíos) y documentos.',
            'pasos'    => [
                'Escribe una pregunta frecuente con su respuesta y pulsa "Guardar".',
                'Sube documentos PDF o TXT (máx. 5 MB) con "Subir", por ejemplo tus políticas.',
                'O pega la dirección de tu sitio web y pulsa "Extraer" para traer su contenido.',
                'Lo extraído queda en "Borradores por revisar": el agente no lo usa hasta que lo apruebes.',
            ],
            'consejo' => 'Esta información es solo de tu empresa; nunca se comparte con otras.',
        ],

        // ── Configuración ────────────────────────────────────────────────────────
        'config' => [
            'titulo'   => 'Configuración',
            'para_que' => 'Ajustes de tu empresa dentro de la plataforma.',
            'pasos'    => [
                'Agentes: las personas de tu equipo que atienden prospectos.',
                'Etiquetas: para clasificar prospectos (por ejemplo "VIP" o "Zona Norte").',
                'Plantillas WhatsApp: mensajes guardados para responder rápido.',
                'Directorios locales: sitios web extra donde buscar negocios.',
            ],
        ],
        'config/agents' => [
            'titulo'   => 'Agentes del equipo',
            'para_que' => 'Aquí das acceso a las personas de tu equipo comercial. Cada una entra con su correo y contraseña, y se le pueden asignar prospectos. (Los agentes automáticos están en Agentes IA.)',
            'pasos'    => [
                'Pulsa "Nuevo agente" y escribe nombre, correo y una contraseña inicial.',
                'Comparte esos datos con la persona para que entre.',
                'Desde la ficha de cada prospecto podrás asignarle el responsable.',
            ],
            'consejo' => 'La cantidad de agentes depende de tu plan.',
        ],
        'config/tags' => [
            'titulo'   => 'Etiquetas',
            'para_que' => 'Las etiquetas sirven para clasificar a tus prospectos a tu manera.',
            'pasos'    => [
                'Pulsa "Nueva etiqueta", ponle un nombre y un color.',
                'Luego asígnala desde la ficha de cada prospecto, en "Etiquetas".',
            ],
        ],
        'config/templates' => [
            'titulo'   => 'Plantillas de WhatsApp',
            'para_que' => 'Son mensajes que se escriben una vez y se reutilizan en el chat (bienvenida, seguimiento, horarios…).',
            'pasos'    => [
                'Pulsa "Nueva plantilla", dale un nombre y escribe el mensaje.',
                'En el chat, elige la plantilla en vez de escribir todo de nuevo.',
            ],
        ],
        'config/directories' => [
            'titulo'   => 'Directorios locales',
            'para_que' => 'Además de Google Maps, el buscador puede revisar directorios web de negocios (páginas amarillas, guías locales). Aquí los configuras.',
            'pasos'    => [
                'Pulsa "Nuevo directorio local" y escribe su nombre, la dirección web y el país.',
                'Los selectores son opcionales y técnicos: déjalos vacíos si no sabes qué poner.',
                'En el Buscador, marca la fuente "Directorios locales".',
            ],
        ],

        // ── Superadmin ───────────────────────────────────────────────────────────
        'superadmin' => [
            'titulo'   => 'Panel Superadmin',
            'para_que' => 'Es la vista del dueño de la plataforma: todas las empresas (tenants) que la usan y su actividad.',
            'pasos'    => [
                'Las tarjetas muestran empresas activas y suspendidas, prospectos y búsquedas del mes.',
                'Desde Tenants creas, editas o suspendes empresas.',
                'Desde Planes defines los límites de cada plan.',
            ],
        ],
        'superadmin/tenants' => [
            'titulo'   => 'Tenants (empresas)',
            'para_que' => 'Cada tenant es una empresa cliente de la plataforma, con sus propios datos, usuarios y plan.',
            'pasos'    => [
                'Pulsa "Crear tenant" para dar de alta una empresa junto con su usuario administrador.',
                'Edita una empresa para cambiar su plan, país o estado.',
                'Una empresa suspendida no puede iniciar sesión.',
            ],
        ],
        'superadmin/tenants/new' => [
            'titulo'   => 'Nuevo tenant',
            'para_que' => 'Da de alta una empresa cliente y su primer usuario administrador.',
            'pasos'    => [
                'Escribe el nombre de la empresa y elige su plan.',
                'País: código de 2 letras (NI, AR, MX…). Define el prefijo de los teléfonos de esa empresa.',
                'Escribe nombre, correo y contraseña inicial del administrador, y guarda.',
            ],
        ],
        'superadmin/tenants/*/edit' => [
            'titulo'   => 'Editar tenant',
            'para_que' => 'Cambia el plan, el país o el estado de una empresa.',
            'pasos'    => [
                'País: código de 2 letras (NI, AR, MX…). Define el prefijo de sus teléfonos.',
                'Estado "suspendido" bloquea el acceso de todos sus usuarios.',
                'Guarda los cambios.',
            ],
        ],
        'superadmin/plans' => [
            'titulo'   => 'Planes',
            'para_que' => 'Los planes definen cuánto puede usar cada empresa de la plataforma.',
            'pasos'    => [
                'Pulsa "Crear plan" o edita uno existente y fija sus límites.',
                'Asigna el plan a cada empresa desde Tenants.',
            ],
        ],
        'superadmin/plans/new' => [
            'titulo'   => 'Nuevo plan',
            'para_que' => 'Crea un plan con sus límites de uso.',
            'pasos'    => [
                'Búsquedas por mes: cuántas búsquedas puede lanzar la empresa en un mes.',
                'Máximo de prospectos y de agentes: tope de prospectos guardados y de usuarios del equipo.',
                'Conversaciones WA por día: tope diario de chats de WhatsApp.',
                'Marca "Plan activo" para poder asignarlo y guarda.',
            ],
        ],
        'superadmin/plans/*/edit' => [
            'titulo'   => 'Editar plan',
            'para_que' => 'Cambia los límites de un plan. Afecta a todas las empresas que lo tienen.',
            'pasos'    => [
                'Ajusta búsquedas por mes, máximo de prospectos, de agentes y de conversaciones de WhatsApp por día.',
                'Guarda los cambios.',
            ],
        ],
    ];
}
