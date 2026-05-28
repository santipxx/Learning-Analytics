from __future__ import annotations

from pathlib import Path

from PIL import Image as PILImage
from reportlab.lib import colors
from reportlab.lib.enums import TA_CENTER
from reportlab.lib.pagesizes import letter
from reportlab.lib.styles import ParagraphStyle, getSampleStyleSheet
from reportlab.lib.units import inch
from reportlab.platypus import Image, KeepTogether, PageBreak, Paragraph, SimpleDocTemplate, Spacer, Table, TableStyle

from build_c4_corrected_doc import DOCS_DIR, generate_diagrams


OUT_PDF = DOCS_DIR / "Diseno_C4_Proyecto2_Learning_Analytics_Laravel_APA_corregido.pdf"


def styles():
    base = getSampleStyleSheet()
    base.add(
        ParagraphStyle(
            name="TitleCover",
            parent=base["Title"],
            fontName="Helvetica-Bold",
            fontSize=21,
            leading=25,
            alignment=TA_CENTER,
            spaceAfter=10,
        )
    )
    base.add(
        ParagraphStyle(
            name="SubtitleCover",
            parent=base["Normal"],
            fontName="Helvetica",
            fontSize=12,
            leading=15,
            textColor=colors.HexColor("#4B5563"),
            alignment=TA_CENTER,
            spaceAfter=18,
        )
    )
    base.add(
        ParagraphStyle(
            name="H1Custom",
            parent=base["Heading1"],
            fontName="Helvetica-Bold",
            fontSize=15,
            leading=18,
            textColor=colors.HexColor("#2E74B5"),
            spaceBefore=12,
            spaceAfter=7,
        )
    )
    base.add(
        ParagraphStyle(
            name="H2Custom",
            parent=base["Heading2"],
            fontName="Helvetica-Bold",
            fontSize=12.5,
            leading=15,
            textColor=colors.HexColor("#2E74B5"),
            spaceBefore=10,
            spaceAfter=6,
        )
    )
    base.add(
        ParagraphStyle(
            name="H3Custom",
            parent=base["Heading3"],
            fontName="Helvetica-Bold",
            fontSize=11,
            leading=13,
            textColor=colors.HexColor("#1F4D78"),
            spaceBefore=8,
            spaceAfter=5,
        )
    )
    base.add(
        ParagraphStyle(
            name="BodyCustom",
            parent=base["BodyText"],
            fontName="Helvetica",
            fontSize=10,
            leading=13,
            spaceAfter=6,
        )
    )
    base.add(
        ParagraphStyle(
            name="CaptionCustom",
            parent=base["BodyText"],
            fontName="Helvetica-Oblique",
            fontSize=8.5,
            leading=11,
            textColor=colors.HexColor("#4B5563"),
            alignment=TA_CENTER,
            spaceAfter=10,
        )
    )
    return base


STYLES = styles()


def p(text: str, style: str = "BodyCustom") -> Paragraph:
    return Paragraph(text, STYLES[style])


def header_footer(canvas, doc):
    canvas.saveState()
    canvas.setFont("Helvetica", 8)
    canvas.setFillColor(colors.HexColor("#6B7280"))
    canvas.drawRightString(7.5 * inch, 10.35 * inch, "Proyecto 2 - Learning Analytics | C4 corregido")
    canvas.drawCentredString(4.25 * inch, 0.45 * inch, f"Universidad Autonoma de Bucaramanga - Pagina {doc.page}")
    canvas.restoreState()


def table(headers: list[str], rows: list[list[str]], widths: list[float]) -> Table:
    data = [[p(f"<b>{h}</b>", "BodyCustom") for h in headers]]
    for row in rows:
        data.append([p(str(cell), "BodyCustom") for cell in row])
    t = Table(data, colWidths=widths, hAlign="LEFT", repeatRows=1)
    t.setStyle(
        TableStyle(
            [
                ("GRID", (0, 0), (-1, -1), 0.45, colors.HexColor("#AEB7C4")),
                ("BACKGROUND", (0, 0), (-1, 0), colors.HexColor("#F2F4F7")),
                ("TEXTCOLOR", (0, 0), (-1, 0), colors.HexColor("#1F4D78")),
                ("VALIGN", (0, 0), (-1, -1), "MIDDLE"),
                ("LEFTPADDING", (0, 0), (-1, -1), 6),
                ("RIGHTPADDING", (0, 0), (-1, -1), 6),
                ("TOPPADDING", (0, 0), (-1, -1), 5),
                ("BOTTOMPADDING", (0, 0), (-1, -1), 5),
            ]
        )
    )
    return t


def figure(path: Path, caption: str):
    with PILImage.open(path) as img:
        width, height = img.size
    target_width = 6.45 * inch
    target_height = target_width * height / width
    return KeepTogether([Image(str(path), width=target_width, height=target_height), p(caption, "CaptionCustom")])


def build_pdf() -> Path:
    DOCS_DIR.mkdir(exist_ok=True)
    diagrams = generate_diagrams()
    doc = SimpleDocTemplate(
        str(OUT_PDF),
        pagesize=letter,
        rightMargin=0.72 * inch,
        leftMargin=0.72 * inch,
        topMargin=0.82 * inch,
        bottomMargin=0.72 * inch,
        title="Diseno C4 Proyecto 2 Learning Analytics corregido",
        author="Santiago Perez Florez; Martin Santiago Rodriguez Quesada",
    )
    story = []

    story.append(Spacer(1, 0.2 * inch))
    story.append(p("Sistema Nacional de Learning Analytics para Prediccion de Riesgo Academico en Educacion Tecnologica", "TitleCover"))
    story.append(p("Diseno arquitectonico C4 corregido con microservicios en Laravel", "SubtitleCover"))
    story.append(
        table(
            ["Campo", "Detalle"],
            [
                ["Estudiantes", "Santiago Perez Florez; Martin Santiago Rodriguez Quesada"],
                ["Institucion", "Universidad Autonoma de Bucaramanga"],
                ["Asignatura", "Arquitectura de Software"],
                ["Docentes", "Mg. Fabian Suarez y Mg. Javier Pinzon"],
                ["Fecha", "Mayo de 2026"],
                ["Correccion aplicada", "Nivel 1 C4 ajustado como contexto del sistema; Nivel 3 C4 ampliado con un diagrama de componentes por cada microservicio."],
            ],
            [1.45 * inch, 4.95 * inch],
        )
    )
    story.append(Spacer(1, 0.12 * inch))
    story.append(
        table(
            ["Nota de correccion"],
            [["El nivel 1 se presenta como contexto: actores, sistemas externos y limite del sistema. Los microservicios, bases de datos y componentes internos se dejan para los niveles 2 y 3."]],
            [6.4 * inch],
        )
    )
    story.append(PageBreak())

    story.append(p("1. Alcance del diseno", "H1Custom"))
    story.append(p("Este documento presenta la version corregida del diseno arquitectonico del Proyecto 2. La propuesta se representa mediante el modelo C4 y se organiza en cinco microservicios Laravel, cada uno con responsabilidad propia y base de datos independiente."))
    story.append(p("La correccion solicitada se aplica en dos puntos: el nivel 1 muestra solamente el contexto del sistema completo frente a actores y fuentes externas; el nivel 3 se detalla con un diagrama de componentes especifico para cada microservicio."))

    story.append(p("2. Funcionalidades principales del proyecto", "H1Custom"))
    story.append(
        table(
            ["Funcionalidad", "Descripcion"],
            [
                ["Gestion de usuarios e instituciones", "Registro de instituciones, programas, cursos, docentes, coordinadores y estudiantes. Manejo de roles, permisos y autenticacion con Laravel Sanctum."],
                ["Captura de eventos academicos", "Recepcion de eventos desde TEMA/LMS, evaluadores automaticos, sistemas de Pair Programming y repositorios de codigo mediante API o webhooks."],
                ["Normalizacion de datos", "Conversion de eventos externos a un formato comun para que puedan ser procesados por los modulos internos del sistema."],
                ["Telemetria academica", "Calculo de metricas como inactividad, entregas tardias, frecuencia de acceso, rendimiento por curso y evolucion del estudiante."],
                ["Prediccion de riesgo academico", "Clasificacion del riesgo bajo, medio o alto a partir de indicadores academicos y un modelo inicial de regresion logistica implementado en Laravel."],
                ["Alertas tempranas", "Generacion de notificaciones para docentes o coordinadores cuando un estudiante presenta senales de riesgo academico."],
                ["Dashboards institucionales", "Visualizacion de indicadores por estudiante, curso, programa e institucion mediante paneles web."],
                ["Reportes academicos", "Generacion de reportes en JSON y CSV, con diseno extensible a PDF o Excel."],
                ["Historico educativo", "Almacenamiento de datos agregados e historicos para analisis posteriores."],
            ],
            [2.08 * inch, 4.32 * inch],
        )
    )

    story.append(p("3. Microservicios propuestos", "H1Custom"))
    story.append(
        table(
            ["Codigo", "Microservicio", "Responsabilidad", "Tecnologia"],
            [
                ["MS-01", "Usuarios e Instituciones", "Usuarios, roles, instituciones, cursos, estudiantes y autenticacion.", "Laravel API, Sanctum, PostgreSQL"],
                ["MS-02", "Captura e Integracion LMS", "Recibe, valida, normaliza y publica eventos academicos.", "Laravel API, Webhooks, Outbox"],
                ["MS-03", "Telemetria Academica", "Procesa eventos, deduplica y calcula metricas estudiantiles.", "Laravel API, Services, PostgreSQL"],
                ["MS-04", "Riesgo y Alertas", "Calcula riesgo, patrones de desercion y alertas tempranas.", "Laravel API, RiskEngine, PostgreSQL"],
                ["MS-05", "Dashboards y Reportes", "Presenta paneles, filtros, snapshots y reportes.", "Laravel Blade, API, PostgreSQL"],
            ],
            [0.62 * inch, 1.45 * inch, 2.85 * inch, 1.48 * inch],
        )
    )

    story.append(p("4. Modelo C4 del sistema", "H1Custom"))
    story.append(p("El modelo C4 separa el sistema en niveles de detalle. Esta version usa nivel 1 para contexto, nivel 2 para contenedores y nivel 3 para componentes internos de cada microservicio Laravel."))
    story.append(p("4.1 Nivel 1: contexto del sistema", "H2Custom"))
    story.append(p("En el nivel 1 el sistema se representa como una sola caja. No se muestran microservicios, bases de datos ni infraestructura interna, porque esos elementos pertenecen a niveles mas detallados del C4."))
    story.append(figure(diagrams["context"], "Figura 1. Diagrama de contexto C4 corregido."))
    story.append(p("4.2 Nivel 2: contenedores", "H2Custom"))
    story.append(p("El nivel 2 muestra clientes, API Gateway Nginx, cinco microservicios Laravel, bases de datos independientes y mecanismo de eventos o colas."))
    story.append(figure(diagrams["containers"], "Figura 2. Diagrama de contenedores C4 con cinco microservicios Laravel."))
    story.append(p("4.3 Nivel 3: componentes por microservicio", "H2Custom"))
    story.append(p("Cada microservicio se detalla con rutas, controladores, servicios de dominio, modelos, persistencia y salidas hacia otros modulos."))

    sections = [
        ("4.3.1 MS-01 Usuarios e Instituciones", "MS-01 concentra la identidad academica del sistema.", "ms01", "Figura 3. Componentes internos del MS-01."),
        ("4.3.2 MS-02 Captura e Integracion LMS", "MS-02 recibe eventos desde TEMA/LMS, evaluadores, repositorios y pair programming.", "ms02", "Figura 4. Componentes internos del MS-02."),
        ("4.3.3 MS-03 Telemetria Academica", "MS-03 transforma eventos normalizados en metricas agregadas.", "ms03", "Figura 5. Componentes internos del MS-03."),
        ("4.3.4 MS-04 Riesgo y Alertas", "MS-04 ejecuta la IA predictiva inicial y genera alertas tempranas.", "ms04", "Figura 6. Componentes internos del MS-04."),
        ("4.3.5 MS-05 Dashboards y Reportes", "MS-05 presenta la experiencia de docentes y estudiantes con vistas Blade y reportes.", "ms05", "Figura 7. Componentes internos del MS-05."),
    ]
    for heading, body, key, caption in sections:
        story.append(PageBreak())
        story.append(p(heading, "H3Custom"))
        story.append(p(body))
        story.append(figure(diagrams[key], caption))

    story.append(PageBreak())
    story.append(p("5. Flujo principal del sistema", "H1Custom"))
    story.append(
        table(
            ["Paso", "Descripcion"],
            [
                ["1", "Una fuente externa envia un evento academico."],
                ["2", "El API Gateway redirige la solicitud hacia MS-02."],
                ["3", "MS-02 valida, normaliza, guarda y publica el evento."],
                ["4", "MS-03 calcula indicadores academicos."],
                ["5", "MS-04 calcula probabilidad de riesgo y genera alertas."],
                ["6", "MS-05 presenta dashboards, portal estudiante y reportes."],
            ],
            [0.55 * inch, 5.85 * inch],
        )
    )

    story.append(p("6. Justificacion de arquitectura orientada a eventos", "H1Custom"))
    story.append(
        table(
            ["Tema", "Justificacion"],
            [
                ["Eventos masivos", "MS-02 registra, normaliza y publica eventos sin bloquear el portal."],
                ["Mensajeria", "La version academica usa publicacion HTTP y Outbox; a escala nacional se complementa con Redis Streams, RabbitMQ, Kafka o Redpanda."],
                ["Desacoplamiento", "Telemetria, riesgo y dashboards consumen contratos de datos, no tablas internas de otros servicios."],
                ["Predicciones", "MS-04 usa promedio, inactividad, entregas tardias, accesos, repositorios, pair programming e historial disponible."],
                ["Fallas", "El outbox conserva eventos pendientes y la deduplicacion por UUID evita reprocesos duplicados."],
                ["Patrones", "Event Notification, Event-Carried State Transfer, Outbox, Consumer Idempotente, Retry, DLQ conceptual, Database per Service y CQRS basico."],
            ],
            [1.55 * inch, 4.85 * inch],
        )
    )

    story.append(p("7. Linea de produccion CI/CD", "H1Custom"))
    story.append(p("Cada microservicio puede evolucionar de forma independiente con GitHub Actions, Docker y un ambiente de pruebas antes de produccion."))
    story.append(
        table(
            ["Etapa", "Actividad"],
            [
                ["Codigo", "El equipo sube cambios al repositorio del microservicio."],
                ["CI", "Se ejecutan validaciones de dependencias, estilo, analisis y pruebas."],
                ["Pruebas", "Pruebas unitarias e integracion con PHPUnit o Pest."],
                ["Imagen Docker", "Imagen por microservicio para despliegues reproducibles."],
                ["Staging", "Prueba del flujo completo antes de produccion."],
                ["Produccion", "Publicacion y monitoreo del servicio."],
            ],
            [1.35 * inch, 5.05 * inch],
        )
    )

    story.append(p("8. Prueba del Mono aplicada al diseno", "H1Custom"))
    story.append(
        table(
            ["Experimento", "Resultado esperado"],
            [
                ["Caida de MS-03 o MS-04", "Los eventos quedan pendientes y se reprocesan cuando el servicio vuelve."],
                ["Latencia en Gateway", "El cliente recibe respuesta controlada."],
                ["Fallo del bus de eventos", "El outbox conserva eventos hasta recuperar mensajeria."],
                ["Fallo de base de datos", "El servicio registra error y permite reintento."],
                ["Acceso no autorizado", "Sanctum y middleware rechazan endpoints sin token valido."],
            ],
            [2.1 * inch, 4.3 * inch],
        )
    )

    story.append(p("9. Cierre del diseno", "H1Custom"))
    story.append(p("La propuesta queda organizada como una arquitectura C4 con cinco microservicios Laravel. Con la correccion del nivel 1 y la ampliacion del nivel 3, el documento diferencia correctamente contexto, contenedores y componentes internos."))
    story.append(p("Referencias", "H1Custom"))
    for ref in [
        "Kleppmann, M. (2017). Designing data-intensive applications. O'Reilly Media.",
        "Newman, S. (2021). Building microservices: Designing fine-grained systems (2nd ed.). O'Reilly Media.",
        "Richardson, C. (2018). Microservices patterns. Manning Publications.",
        "Universidad Autonoma de Bucaramanga. (2026). Informe tecnico de diseno de microservicios fase 1 de 2.",
    ]:
        story.append(p(ref))

    doc.build(story, onFirstPage=header_footer, onLaterPages=header_footer)
    return OUT_PDF


if __name__ == "__main__":
    print(build_pdf())
