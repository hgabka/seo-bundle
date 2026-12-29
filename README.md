# hgabka/seo-bundle

SEO és közösségi megosztási metaadatok kezelése oldalakhoz: meta title/description/robots, OpenGraph és Twitter Card adatok, egyedi fejléc-tartalom, szerkeszthető `robots.txt`, valamint Google Analytics segédek (inicializálás, e-commerce követés). A `hgabka/node-bundle` oldalszerkesztőjébe egy SEO fülként illeszkedik. A Kunstmaan SeoBundle alapján készült.

## Telepítés

```bash
composer require hgabka/seo-bundle
```

```php
// config/bundles.php
Hgabka\SeoBundle\HgabkaSeoBundle::class => ['all' => true],
```

A `robots.txt` kiszolgálásához a `RobotsController` attribútum-route-jait be kell tölteni:

```yaml
# config/routes.yaml
HgabkaSeoBundle_robots:
    resource: '@HgabkaSeoBundle/Controller/RobotsController.php'
    type: attribute
```

Követelmények: PHP ^8.2, Symfony 7/8. Függőségek: `hgabka/utils-bundle`, `hgabka/media-bundle` (OG/Twitter kép), Sonata Admin, LiipImagine (a bundle `prepend`-del hozzáadja a saját szűrőit: `Resources/config/imagine_filters.yaml`). Táblák: `hg_seo_seo`, `hg_seo_robots`.

### Repók

A hgabka csomagok nem szerepelnek a Packagiten, ezért a projekt `composer.json`-jában fel kell venni a repóikat (a függőségek saját `repositories` mezőjét a Composer nem olvassa). A repók nyilvánosak, az `https` url-ekhez nem kell SSH kulcs. Aki GitHub SSH kulccsal dolgozik, használhatja a `git@github.com:hgabka/<név>.git` url-eket is. Kulcs nélkül az anonim GitHub API kérés-limit (60/óra) miatt a Composer előbb-utóbb tokent kérhet.

```json
"repositories": [
    {"type": "vcs", "url": "https://github.com/hgabka/utils-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/doctrine-translatable.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/doctrine-translatable-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/acl-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/security-acl.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/media-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/seo-bundle.git"}
]
```

## Konfiguráció

A bundle (`hgabka_seo`) saját konfigurációs fát nem definiál; a viselkedést paraméterek szabályozzák:

```yaml
parameters:
    google.analytics.account_id: 'UA-XXXXX-1'   # Google Analytics fiók (alapból üres)
    robots_default: "User-agent: *"             # a robots.txt alapértelmezett tartalma
    websitetitle: My site                       # kötelező: a weboldal címe (SeoManager)
```

A `SeoManager` a `websitetitle` konténer-paramétert (a weboldal címe) és a `kernel.project_dir`-t kapja – a `websitetitle` paramétert a projektben definiálni kell.

## Használat

### Entitás és admin

- `Entity\Seo` (`hg_seo_seo`) – oldalhoz (`ref_id` + `ref_entity_name`) kapcsolt rekord: `meta_title`, `meta_description`, `meta_author`, `meta_robots`, `og_*` (type, title, description, url, image, article author/publisher/section), `twitter_*` (title, description, site, creator, image), `extra_metadata` (szabad fejléc-HTML).
- `Entity\Robots` (`hg_seo_robots`) – a `robots.txt` szerkeszthető tartalma.
- Az `EventListener\NodeListener` a node-bundle oldalszerkesztő űrlapjára (`hgabka_node.adaptForm`) felteszi a SEO fület (`Form\SeoType`, `SocialType`); a `CloneListener` oldal-klónozáskor a SEO adatot is másolja.
- `Admin\SeoAdmin`, `Admin\RobotsAdmin` + menüpont (`Helper\Menu\SeoManagementMenuAdaptor`, `Admin\Menu\AdminMenuListener`); a robots.txt a `ROLE_SUPER_ADMIN` számára szerkeszthető (`HgabkaSeoBundle_settings_robots`).

### robots.txt

A `/robots.txt` útvonal sorrendben: az adatbázisban (`Robots`) tárolt tartalmat, majd a `robots.txt` fájlt, végül a `robots_default` paramétert adja vissza.

### Twig

A layout `<head>` részében:

```twig
{% if page is defined %}
    {{ render_seo_metadata_for(page) }}
{% endif %}
{{ render_general_seo_metadata() }}   {# az oldalfüggetlen alap SEO adatok #}
```

A cím meghatározása:

| Függvény | Sorrend |
|---|---|
| `get_title_for(page)` | SEO title → oldal címe → üres string |
| `get_title_for_page_or_default(page, 'Alap cím')` | SEO title → megadott alapérték → oldal címe |
| `get_title()` | az általános (weboldal) cím |

További függvények: `get_seo_for(page)` (a nyers `Seo` objektum), `get_absolute_url(url)`, `get_image_dimensions(src)`.

A kimenet a `Resources/views/SeoTwigExtension/metadata.html.twig` sablonnal módosítható (felülírható a projekt `templates/bundles/HgabkaSeoBundle/` mappájában).

### Canonical és hreflang

```twig
{{ render_seo_links() }}   {# a <head>-ben #}
```

- `canonical`: a kért cím, query string nélkül.
- `hreflang`: az aktuális oldal minden nyelven, amelyen létezik (legalább két nyelv esetén), plusz `x-default` az alapnyelvre. CMS oldalnál a node fordítása számít (csak publikált), más útvonalnál ugyanaz az útvonal az adott `_locale`-lal; ha az útvonal címében nincs nyelv, nem kerül be.
- Hibaoldal és előnézet nem kap semmit.

A nyers adatot a `get_seo_links()` adja (`canonical`, `alternates`, `xDefault`), a sablon a `SeoTwigExtension/links.html.twig`. Ha egy oldal `extra_metadata` mezőjében kézzel írt canonical van, az megduplázódik: onnan ki kell venni.

### JSON-LD

```twig
{{ render_json_ld(page is defined ? page : null) }}   {# a <head>-ben #}
```

`Organization` és `WebSite` minden oldalon, CMS oldalnál `BreadcrumbList` a node fából (mappák és nem publikált oldalak nélkül), `Article` a `JsonLd\ArticlePageInterface`-t megvalósító oldalakon. Hibaoldal és előnézet nem kap semmit.

```yaml
hgabka_seo:
    json_ld:
        organization:
            name: null              # alapból a websitetitle paraméter
            logo: /images/logo.png
            same_as: ['https://www.linkedin.com/company/...']
```

Ha nem az aktuális kérés oldaláról van szó (headless API), a `JsonLdBuilder::buildFor()` adja ugyanezt a megadott címekkel.

Saját elemet vagy módosítást a `JsonLd\JsonLdEvent` figyelője adhat hozzá (`$event->graph['product'] = [...]`).

### Google Analytics

A `google_analytics_initialize` és `google_analytics_track_order` Twig függvények a `analytics.js`-re (jQuery-függő; a bundle `Resources/public/js/analytics.js`) támaszkodnak.

```twig
{{ google_analytics_initialize() }}                                  {# a google.analytics.account_id paraméterrel #}
{{ google_analytics_initialize({'account_id': 'UA-XXXXX-1'}) }}      {# vagy explicit fiókkal #}
```

Debug módban a script nem tölt be, csak a konzolra írja a kéréseket. Automatikusan követi a letöltéseket, külső linkeket, email linkeket és a gombkattintásokat; a közösségi események követéséhez az SDK-k betöltése után hívd meg: `googleAnalyticsApi.trackSocial('optional pageurl', 'optional trackername')`.

E-commerce követés: állíts össze egy `Helper\Order` objektumot `Helper\OrderItem` tételekkel, add át a sablonnak, majd:

```php
$order = (new Order())->setShippingTotal(5)->setTransactionID('ORD2013-00231');
$order->orderItems[] = (new OrderItem())
    ->setName('ACME 3000 Starter Kit')->setQuantity(20)->setUnitPrice(13.5)
    ->setTaxes((20 * 13.5) * 0.21)->setCategoryorVariation('World Domination')->setSKU('ACM300-SK');
```

```twig
{{ google_analytics_track_order(order) }}
```

## Tesztek

A `require-dev` tartalmazza a szükséges csomagokat, a hgabka bundle-ök repóit a `composer.json` `repositories` szekciója adja, így a bundle önmagában is telepíthető és tesztelhető (a `git@github.com:...` url-ekhez SSH kulcs kell, kulcs nélkül cseréld őket `https://github.com/...`-ra):

```bash
composer install
vendor/bin/phpunit
```

## Licenc

MIT, lásd: [LICENSE](LICENSE).

## 8.1.0: PHP 8.4 és típusos property-k

- Minimum PHP 8.4.
- Az osztályok property-i natív típust kaptak (ahol a kód ezt megengedi), a konstruktorban csak értékül adott paraméterek konstruktor-promóciót.
- BC: ha egy osztály felülír egy ilyen property-t, a felülíró deklarációnak ugyanazt a típust kell viselnie (a PHP property-típusok invariánsak). Minimum `hgabka/utils-bundle` ^8.5.

## 8.2.0: natív típusok a visszatérési értékeken, paramétereken, property-ken

- Újabb natív visszatérési típusok (a kódból, PHPStan-nal levezetve), paramétertípusok (a nem felülírt metódusokon) és property-típusok.
- BC: ha egy osztály felülír egy ilyen metódust vagy property-t, a deklarációnak kompatibilisnek kell lennie (a property-típusok invariánsak). Minimum `hgabka/utils-bundle` ^8.6.

## 8.3.0: típusos osztálykonstansok és további típusok

- Minden literális értékű osztálykonstans natív típust kapott (`public const string X = ...`, PHP 8.3+).
- További visszatérési, paraméter- és property-típusok (PHPStan-nal levezetve, a docblockokból és az alapértékekből).
- BC: ha egy osztály felülír egy típusos konstanst, a típusnak egyeznie vagy szűkebbnek kell lennie; a felülíró metódusok paramétere nem lehet szűkebb a szülőnél. Minimum `hgabka/utils-bundle` ^8.8.

## 8.4.0: további típusok, hibajavítások

- Docblock-javítások.
- BC: lásd a fentieket; a felülíró metódusok paramétere nem lehet szűkebb a szülőnél. Minimum `hgabka/utils-bundle` ^8.9.

## 8.4.1

- Négy osztály `readonly class` lett.

## 8.9.4

- Javítás: egy SEO adattal rendelkező oldal duplikálása 500-as hibát adott (a `CloneListener` a most klónozott `Seo`-t is megkereste, a `SeoRepository::findFor()` viszont `EntityInterface`-t vár). Mostantól csak `EntityInterface` entitásokhoz keres SEO adatot.
- Minimum: `hgabka/utils-bundle` ^8.9.4, `hgabka/media-bundle` ^8.9.4.

## 8.10.0

- Kódkarbantartás: PHPStan 5-7. szint hibamentes, `AbstractSingletonAdminController` a duplikált admin controllerek helyett.

## 8.11.0

- Új: sitemap. Bekapcsolás: `resource: '@HgabkaSeoBundle/Resources/config/routing_sitemap.yaml'` (`/sitemap.xml`; prefix és nyelvi előtag nélkül). A CMS oldalak (node-bundle) maguktól benne vannak, hreflang párokkal.
- Más tartalom (termék, kategória) egy `Hgabka\SeoBundle\Sitemap\SitemapProviderInterface`-t megvalósító szolgáltatással kerül be, tartalomtípusonként eggyel; regisztrálni nem kell (autoconfigure). A `getUrls()` `SitemapUrl` objektumokat ad (nyelv => URL, módosítás ideje), nagy mennyiségnél generátorral.
- 50 000 bejegyzés fölött a `/sitemap.xml` sitemap index lesz, forrásonként lapozott fájlokkal (`/sitemap-{név}-{oldal}.xml`).
- HTTP cache mellett a saját entitásokat fel kell venni a `hgabka_http_cache.purge_on_change` listába.

## 8.11.1

- A `CmsSitemapProvider` mindig igaz `instanceof` ellenőrzése kikerült (a repository osztályát a leképezés adja).

## 8.12.0

- Új: `DiscardDraftListener`: ha a `node-bundle` (8.15-től) elvet egy piszkozatot, törli az oldal SEO adatát.

## 8.12.1

- Javítás: a `DiscardDraftListener` egyszerűsítve (felesleges null- és instanceof-vizsgálat kikerült, PHPStan 7-es szint).
- Új: GitHub Actions CI (tesztek és PHPStan 7-es szint), a fejlesztői függőségek között a vizsgált csomagokkal.

## 8.13.0

- Új: `render_seo_links()` és `get_seo_links()`: canonical és hreflang tagek. Bekötés nélkül semmi nem változik; aki saját canonical megoldást használ, a kettő közül csak az egyiket hívja.
- A sitemap `hreflang` értékeiben az aláhúzásos nyelvkód kötőjelesen jelenik meg (`en_GB` → `en-GB`).

## 8.14.0

- Új: `render_json_ld()`: Organization, WebSite, BreadcrumbList és Article JSON-LD, `JsonLdEvent`-tel bővíthető. Bekötés nélkül semmi nem változik.

## 8.15.0

- Új: `JsonLdBuilder::buildFor()`: a JSON-LD egy nem az aktuális kéréshez tartozó oldalra, megadott címekkel (a node-bundle headless API-ja használja).
