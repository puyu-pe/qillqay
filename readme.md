# PUYU.PE QILLQAY
## Libreria para generar representación de CPE

** LIBRERIA EN PRUEBAS **

Libreria para generar documentos en formatos A4 y ticket en PDF y HTML:

Documentos electrónicos:
- Facturas
- Boletas
- Notas de Crédito
- Guias de remisión (solo a4)

Documentos personalizados (desde el mismo formato de objeto y/o html):
- Requiere datos adicionales (ver generación de objeto)

---

# Utilización

## Quick-start (containerized)

Prerequisites: **Podman** and **podman-compose** (or `podman-docker`).

```bash
make build     # Build the PHP + wkhtmltopdf image
make install   # composer install (vendor/ is gitignored)
make test      # Run the full PHPUnit suite
```

| Target | Purpose |
|--------|---------|
| `make build` | Build the container image |
| `make up` / `make down` | Start / stop the container |
| `make shell` | Open an interactive bash shell in the container |
| `make install` | Run `composer install` |
| `make test` | Full PHPUnit suite |
| `make test-guia-remision-publico` | `GuiaRemisionPublicoTest` only |
| `make test-guia-remision-privado` | `GuiaRemisionPrivadoTest` only |
| `make clean` | Remove containers and volumes |

`make up` keeps a persistent container running in the background — use it
when you expect to run several `make shell` or `make test` commands in a row
without waiting for a cold start each time. `make down` stops it.

> The `vendor/` directory lives on the host filesystem but is **gitignored**.
> Re-run `make install` after changing `composer.json`.

## Requerimientos (host / bare-metal)

- PHP 7.4
- Binario wkhtmltopdf 0.12.6 (mínimo) https://wkhtmltopdf.org/

## Unit-price decimals

In both ticket and A4 documents, unit prices use at least two decimal places.
Additional significant decimals are preserved without rounding; unnecessary
trailing zeros are removed: `12.000000` becomes `12.00`, `12.300000` becomes
`12.30`, and `12.345600` becomes `12.3456`.

For custom documents, this rule applies to the `mtoPrecioUnitario` field,
including columns declared as `currency` or `number`; their `decimals` setting
does not truncate unit prices. Other custom fields, quantities, totals and
calculations retain their existing behavior and formatting. Existing thousands
separators are preserved for each output path.

## Ticket summary alignment

Custom ticket summaries align their amounts with the last product column.
The label uses the preceding column and remaining columns are spanned
automatically; legacy `detailsSummary[].colspan` values do not shift the summary.
Single-column tickets keep label and amount in the same cell. Summary values,
standard tickets and A4 output are unchanged by this alignment rule.

## Automatic ticket height

PDF tickets generated with `Generate::fromObject()` use the complete printed
content to determine their height. Product descriptions, logos, totals and the
footer fit on one continuous page; the existing 80 mm width and print scaling
are preserved. A4 output, HTML output and explicit heights supplied to
`Generate::fromHtml()` are unchanged.

Sizing renders a temporary 5000 mm ticket, reads an end-of-content link's printed
PDF coordinates, then renders the original HTML at the measured height. The
temporary link is not included in the delivered PDF. This requires two renderer
invocations rather than one and is validated with wkhtmltopdf 0.12.6.

Tickets must fit below 5000 mm. Forced page breaks and CSS that depends on page
height, as well as assets that change between the two renders, are not supported
for continuous sizing. Measurement failures or a final PDF with multiple pages
are rejected through the existing generation error path rather than falling
back to the product-count estimate. No additional production dependency is needed.

## Instalación
- Ejecutar el comando:

```
composer require puyu-pe/qillqay
```
## Utilización

- Incluir la libreria
```
use PuyuPe\Qillqay\Generate;
```
- Generar el objeto $data, el cual es el objeto $invoice que se usa para enviar a nexus (https://github.com/puyu-pe/nexus/blob/develop/docs/api.md)
- Se puede usar el comando json_encode en caso de tener el json en una variable de tipo string 
```
$data = json_decode([JSON]) 
```
- Caso contrario generar el objeto:

```
$data = (object) [
    'company' => (object) [
        'ruc' => '20527056579',
        'razonSocial' => 'NOMBRE DE LA EMPRESA',
        'nombreComercial' => null,
        'address' => (object) [
            'ubigueo' => '030109',
            'codigoPais' => 'PE',
            'departamento' => 'Apurímac',
            'provincia' => 'Abancay',
            'distrito' => 'Abancay',
            'urbanizacion' => null,
            'direccion' => 'Av. Garcilazo de la Vega S/N',
            'codLocal' => '0000',
        ],
        'email' => null,
        'telephone' => '083-321965',
    ],
    'tipoOperacion' => '0101',
    'formato' => 'ticket',
    'tipoDoc' => '03',
    'tipoDocNombre' => '', // REQUERIDO SI tipoDoc = 00 
    'codLocal' => '0000',
    'serie' => 'B001',
    'correlativo' => '25735',
    'fechaEmision' => '2023-09-19 09:12:58',
    'fechaVencimiento' => '2023-09-19',
    'tipoMoneda' => 'PEN',
    'mtoOperGravadas' => '0.00',
    'mtoOperExoneradas' => '6.00',
    'mtoOperInafectas' => '0.00',
    'mtoIGV' => '0.00',
    'totalImpuestos' => '0.00',
    'valorVenta' => '6.00',
    'subTotal' => '6.00',
    'mtoImpVenta' => '6.00',
    'formaPago' => (object) [
        'moneda' => 'PEN',
        'tipo' => 'Contado',
        'monto' => '6.0000',
    ],
    'cuotas' => [],
    'client' => (object) [
        'tipoDoc' => '1',
        'numDoc' => '70430738',
        'rznSocial' => 'LUIS ALFREDO HUAMANI QUISPE',
        'address' => (object) [
            'direccion' => null
        ]
    ],
    'cashier' => (object) [
        'tipoDoc' => 1,
        'numDoc' => '-',
        'rznSocial' => 'ucaja'
    ],
    'detailsHeader' => //REQUERIDO SI tipoDoc = 00
        [ // ENCABEZADO A MOSTRAR => DATO EN details
            (object) [
             'title ' => 'CODIGO',
             'field' => 'codProducto',
             'align' => 'left' //Alineación de items, opcional, por defecto derecha (right)
             ],
            (object) [
             'title ' => 'UNIDAD',
             'field' => 'unidad'
             ],
            (object) [
             'title ' => 'DESCRIPCION',
             'field' => 'descripcion'
             ],
            (object) [
             'title ' => 'CANTIDAD',
             'field' => 'cantidad'
             ],
            (object) 
            [ 'title ' => 'PRECIO ,
            'field' UNITARIO' => 'mtoPrecioUnitario'
            ],
            (object) [
             'title ' => 'TOTAL',
             'field' => 'total'
             ],
        ],
    'details' => [ //DE ACUERDO A detailsHeader, si tipodoc = 00 incluir todos los mencionados en field
        (object) [
            'codProducto' => '1.3.23.14.1',
            'unidad' => 'NIU',
            'descripcion' => 'CONSTANCIA DE NOTAS POR SEMESTRE',
            'cantidad' => '1.00',
            'mtoValorUnitario' => '6.00',
            'mtoValorVenta' => '6.00',
            'mtoBaseIgv' => '6.00',
            'porcentajeIgv' => 0,
            'igv' => 0,
            'tipAfeIgv' => '20',
            'totalImpuestos' => 0,
            'mtoPrecioUnitario' => '6.00',
            'total' => '6.00' //REQUERIDO SI tipoDoc = 00
        ],
    ],
    'detailsSummary' => [ //REQUERIDO SI tipoDoc = 00
        (object) [ // TOTALES O RESUMEN A MOSTRAR
            'title' => 'TOTAL',
            'value' => '6.00',
            'colspan' => 2 //Requerido para formato ticket
        ],
    ],
    'legends' => [
        (object) [
            'code' => '1000',
            'value' => 'SEIS  CON 00/100 SOLES.',
        ],
    ],
    'observation' => null,
    'documentFooter' => null,
    'params' => [VER CAMPO ADICIONAL]
];
```
- Adicionar un campo params al objeto, debe contener la siguiente estructura:
```
$data->params = (object) [
    'system' => (object) [
        'hash' => 'm70vBMajaapHr5ByjkwEER8tCjc=',
        'background' => '#000000',
        'appMessage' => 'Emitido desde YUBIZ.PUYU.PE', //Requerido en formato ticket
        'customCss' => '[CSS adicional para modificar estilos del documento, opcional]',
        'anulled' => false,
        'rejected' => false,
        'production' => true,
    ],
    'user' => (object) [
        //mensaje genérico para todos
        'footer' => 'MUCHAS GRACIAS POR SU PREFERENCIA</br></br><div>Consulte el documento electrónico en :</br>http://localhost:8080/10123456789</div><br>',
        'extras' => [
            (object) [
                'name' => 'FORMA DE PAGO',
                'value' => 'Contado PEN 36.00',
            ],
            (object) [
                'name' => 'CAJERO',
                'value' => 'nombre',
            ],
            (object) [
                'name' => 'OBSERVACIÓN',
                'value' => '[Mensaje final u observación del documento, puede ser nulo]',
            ],
        ],
        'logo' => 'data:image/png;base64,[codigo]', 
    ],
    'stringQr' => '', //Cadena a generar codigo QR, requerido para CPE
    'documentFooter' => null, //Mensaje adicional para documentos, como numeros de cuenta o números de contacto.
];
```
- Se requieren los siguientes parámetros al momento de llamar a una de las funciones:

```
$data = Objeto de datos para generar el documento, para la función fromObject.
$html = Cadena html para generar el documento, para la función fromHtml.
$format = Formato de retorno del objeto (Opcional)
          [pdf : Valor por defecto, stream pdf, html: Cadena html, file : Archivo en disco temporal (en pruebas)]
$size = Tamaño del documento a generar (ticket, a4), solo para función fromHtml (Valor por defecto : a4).
$wkhtmlPath = Ruta del archivo binario o ejecutable, valor por defecto 'wkhtmltopdf'. (Opcional)
$env = Entorno de ejecución, solo usado para pruebas unitarias (Opcional, Valor por defecto run)
```
- Llamar a la función fromObject usando el siguiente codigo:
``` 
$data = [OBJETO DE DATOS]

return Generate::fromObject($data); //Stream de archivo pdf (tamaño segun parametro de objeto)
return Generate::fromObject($data, 'pdf', 'ruta/a/wkhtmltopdf'); //Stream de archivo pdf indicando la ruta del binario/ejecutable
$html = Generate::fromObject($data, 'html'); //Generar string formato html
$location = Generate::fromObject($data, 'file'); //Archivo temporal en pdf (En pruebas)
```
- Llamar a la función fromHtml (debe incluir el css):
- fromHtml($html, $format = 'pdf', $size = 'a4', $height = 210, $wkhtmlPath = 'wkhtmltopdf', $env = 'run')

``` 
$html = [cadena html a generar]

return Generate::fromHtml($html); //Stream de archivo pdf en tamaño a4
return Generate::fromHtml($html, 'pdf', 'ticket'); //Stream de archivo pdf en tamaño ticket
return Generate::fromHtml($html, 'pdf', 'ticket', tamaño); //Generar archivo en formato ticket indicando alto de la página
return Generate::fromHtml($html, 'pdf', 'a4', 'ruta/a/wkhtmltopdf'); //Stream de archivo pdf en tamaño a4 indicando la ruta del binario/ejecutable
```
Se genera un stream del archivo, asi que no es necesario agregar return o asignarlo a una variable


## Documentos personalizados (tipoDoc = `00`)

> Los documentos “custom” se procesan cuando el tipo de documento es `00`.
> La plantilla Twig evalúa esta condición con:

```twig
{% set isCustom = doc.tipoDoc in ['00'] %}
```

### Datos adicionales requeridos para `tipoDoc = 00`

Además del objeto estándar, se **requiere**:

* `doc.tipoDocNombre` (string): nombre visible del documento custom.
* `doc.detailsHeader` (array de objetos): define el **encabezado** y mapea columnas de `details`.
  Campos soportados por columna:

    * `field` (string, **requerido**): clave presente en cada item de `details`.
    * `title` (string, recomendado): etiqueta a mostrar en el encabezado.
    * `type` (string, opcional): uno de `text` (default), `number`, `currency`, `boolean`, `date`.
    * `decimals` (int, opcional): número de decimales para `number`/`currency` (por defecto: `number=0`, `currency=2`).
    * `format` (string, opcional): formato para `date` (por defecto: `d/m/Y`).
    * `align` (string, opcional): `left|center|right`. Si se omite, se infiere por `type` (`number/currency=right`, `boolean=center`, demás `left`).
    * `null_as` (string, opcional): placeholder si el valor es `null` o vacío.
* `doc.details` (array de objetos): filas del detalle. **Cada objeto debe incluir** los campos listados en `detailsHeader[*].field`.
* `doc.detailsSummary` (array de objetos, opcional): totales/resumen. Para `ticket`, incluya `colspan`.

### Ejemplo mínimo de configuración

```php
$data->tipoDoc       = '00';
$data->tipoDocNombre = 'CONSTANCIA';
$data->detailsHeader = [
    (object) ['title' => 'CÓDIGO',      'field' => 'codProducto', 'type' => 'text',    'align' => 'left'],
    (object) ['title' => 'DESCRIPCIÓN', 'field' => 'descripcion', 'type' => 'text'],
    (object) ['title' => 'CANT.',       'field' => 'cantidad',    'type' => 'number',  'decimals' => 0],
    (object) ['title' => 'P. UNIT',     'field' => 'precio',      'type' => 'currency','decimals' => 2],
    (object) ['title' => 'TOTAL',       'field' => 'total',       'type' => 'currency'],
];
$data->details = [
    (object) [
        'codProducto' => '1.3.23.14.1',
        'descripcion' => 'CONSTANCIA DE NOTAS POR SEMESTRE',
        'cantidad'    => '1',
        'precio'      => '6.00',
        'total'       => '6.00',
    ],
];
$data->detailsSummary = [
    (object) ['title' => 'TOTAL', 'value' => '6.00', 'colspan' => 2],
];
```


### Vista previa

![img.png](img.png)
